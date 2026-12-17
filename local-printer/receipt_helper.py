"""Local ESC/POS printing for SNC. No database connection or external dependencies except pywin32."""
import argparse
import base64
import hashlib
import hmac
import json
import os
import re
import secrets
import threading
import time
import unicodedata
from decimal import Decimal, InvalidOperation
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from pathlib import Path
from textwrap import wrap

ROOT = Path(__file__).resolve().parents[1]
SECRET_FILE = ROOT / 'config' / 'local-printer-secret.php'
JOBS_FILE = ROOT / 'local-printer' / 'jobs.json'
ALLOWED_ORIGINS = {'http://localhost', 'http://127.0.0.1'}
ESC = b'\x1b'


def load_secret():
    if not SECRET_FILE.exists():
        secret = secrets.token_hex(32)
        try:
            with SECRET_FILE.open('x', encoding='ascii') as file:
                file.write("<?php\nreturn ['secret'=>'" + secret + "'];\n")
        except FileExistsError:
            pass
    match = re.fullmatch(r"<\?php\s+return \['secret'=>'([a-f0-9]{64})'\];\s*", SECRET_FILE.read_text(encoding='ascii'))
    if not match:
        raise ValueError('Invalid config/local-printer-secret.php. Restore its original helper-generated content.')
    return match[1]


def plain(value):
    # ASCII avoids code-page ambiguity and prevents text from injecting printer commands.
    value = str(value).replace('₱', 'PHP ').replace('×', 'x').replace('–', '-').replace('—', '-')
    value = unicodedata.normalize('NFKD', value).encode('ascii', 'ignore').decode('ascii')
    return ''.join(char if 32 <= ord(char) <= 126 else ' ' for char in value).strip()


def money(value):
    try:
        amount = Decimal(str(value))
        if not amount.is_finite() or abs(amount) > Decimal('99999999.99'):
            raise ValueError('Invalid receipt amount.')
        return f'{amount:,.2f}'
    except (InvalidOperation, TypeError):
        raise ValueError('Invalid receipt amount.') from None


def receipt_bytes(receipt, columns=32):
    order = receipt['order']
    profile = receipt['profile']
    items = receipt['items']
    if not isinstance(items, list) or not 1 <= len(items) <= 100:
        raise ValueError('Receipt must contain 1 to 100 item rows.')
    lines = []

    def text(value='', center=False):
        for paragraph in str(value).splitlines() or ['']:
            for line in wrap(plain(paragraph), columns, break_long_words=True, break_on_hyphens=False) or ['']:
                lines.append(line.center(columns) if center else line)

    def pair(label, value):
        label, value = plain(label), plain(value)
        if len(label) + len(value) + 1 <= columns:
            lines.append(label + ' ' * (columns - len(label) - len(value)) + value)
        else:
            text(label)
            lines.append(value.rjust(columns) if len(value) <= columns else value[:columns])

    text(profile.get('business_name', 'SNC 2018'), True)
    for key in ('receipt_header', 'business_address', 'contact_number'):
        if profile.get(key):
            text(profile[key], True)
    text('TRANSACTION SUMMARY', True)
    text('-' * columns)
    text('Order: ' + plain(order['order_number']))
    text('Paid: ' + plain(order['paid_at']))
    text('Cashier: ' + plain(order.get('cashier_name') or 'Staff'))
    text('Takeout' if order['order_type'] == 'takeout' else 'Dine-In')
    if order.get('table_or_note'):
        text('Table / Customer: ' + plain(order['table_or_note']))
    text('-' * columns)
    for item in items:
        quantity = int(item['quantity'])
        if not 1 <= quantity <= 99:
            raise ValueError('Invalid item quantity.')
        text(item['item_name'])
        pair(f'{quantity} x {money(item["unit_price"])}', money(item['line_total']))
        if item.get('notes'):
            text('Note: ' + plain(item['notes']))
    text('-' * columns)
    pair('Subtotal PHP', money(order['subtotal']))
    discount = receipt.get('discount') or {}
    if Decimal(str(order['discount_amount'])) > 0:
        pair(discount.get('name') or 'Discount', '-' + money(order['discount_amount']))
    pair('TOTAL PHP', money(order['total_amount']))
    pair('Payment method', {'cash': 'Cash', 'gcash': 'GCash', 'card': 'Card'}.get(order['method'], plain(order['method'])))
    pair('Payment status', 'Paid')
    pair('Amount received', money(order['amount_tendered']))
    pair('Change PHP', money(order['change_amount']))
    for key, label in (('reason', 'Discount reason'), ('approved_by', 'Approved by')):
        if discount.get(key):
            text(label + ': ' + plain(discount[key]))
    text('-' * columns)
    text('For inventory purposes only.', True)
    text('This is not an official receipt.', True)
    text('Please ask the cashier if you need an official receipt.', True)
    if profile.get('receipt_footer'):
        text(profile['receipt_footer'], True)
    # Small font with normal line spacing. Only four trailing feed lines, no page-length commands.
    return ESC + b'@' + ESC + b'M\x00' + ESC + b'2' + ESC + b'a\x00' + ('\n'.join(lines) + '\n' * 4).encode('ascii')


def verify_envelope(envelope, secret, now=None):
    raw = base64.b64decode(envelope['payload'], validate=True)
    if len(raw) > 100_000:
        raise ValueError('Receipt too large.')
    expected = hmac.new(secret.encode('ascii'), raw, hashlib.sha256).hexdigest()
    if not hmac.compare_digest(expected, str(envelope['signature'])):
        raise ValueError('Receipt authorization failed.')
    receipt = json.loads(raw)
    issued = receipt.get('issued_at')
    if not isinstance(issued, int) or abs((time.time() if now is None else now) - issued) > 120:
        raise ValueError('Receipt authorization expired. Click Print Receipt again.')
    if receipt.get('version') != 1 or not re.fullmatch('[a-f0-9]{32}', str(receipt.get('job_id', ''))):
        raise ValueError('Invalid receipt authorization.')
    return receipt


def write_raw(printer_name, data):
    import win32print
    printer = win32print.OpenPrinter(printer_name)
    started = False
    try:
        win32print.StartDocPrinter(printer, 1, ('SNC Receipt', None, 'RAW'))
        started = True
        win32print.StartPagePrinter(printer)
        written = win32print.WritePrinter(printer, data)
        if written != len(data):
            raise OSError('Incomplete RAW write.')
        win32print.EndPagePrinter(printer)
        win32print.EndDocPrinter(printer)
        started = False
    finally:
        if started:
            try:
                win32print.AbortPrinter(printer)
            except Exception:
                pass
        win32print.ClosePrinter(printer)


class PrintService:
    def __init__(self, secret, printer, columns, jobs_file=JOBS_FILE, writer=write_raw):
        self.secret, self.printer, self.columns = secret, printer, columns
        self.jobs_file, self.writer = jobs_file, writer
        self.lock = threading.Lock()
        self.jobs = json.loads(jobs_file.read_text()) if jobs_file.exists() else {}

    def remember(self, job, state):
        self.jobs[job] = state
        temporary = self.jobs_file.with_suffix('.tmp')
        with temporary.open('w', encoding='ascii') as file:
            json.dump(self.jobs, file)
            file.flush()
            os.fsync(file.fileno())
        temporary.replace(self.jobs_file)

    def print_envelope(self, envelope):
        receipt = verify_envelope(envelope, self.secret)
        data = receipt_bytes(receipt, self.columns)
        job = receipt['job_id']
        with self.lock:
            if self.jobs.get(job) == 'sent':
                return {'ok': True, 'message': 'This receipt was already sent to the printer queue.'}
            if job in self.jobs:
                raise RuntimeError('Earlier print result is uncertain. Check the printer and queue before reprinting.')
            # Persist before touching the spooler so restarting never blindly duplicates an uncertain job.
            self.remember(job, 'pending')
            try:
                self.writer(self.printer, data)
                self.remember(job, 'sent')
            except Exception:
                raise RuntimeError('Print result uncertain. Check printer power, paper and queue before reprinting.') from None
        return {'ok': True, 'message': 'Receipt sent to the Windows printer queue. Check the printed paper.'}


class Handler(BaseHTTPRequestHandler):
    def setup(self):
        super().setup()
        self.connection.settimeout(15)

    def log_message(self, *_):
        pass  # Never log receipt contents or signatures.

    def allowed(self):
        return self.headers.get('Origin') in ALLOWED_ORIGINS and self.headers.get('Host') in {'127.0.0.1:8765', 'localhost:8765'}

    def reply(self, status, data):
        self.send_response(status)
        if self.allowed():
            self.send_header('Access-Control-Allow-Origin', self.headers['Origin'])
            self.send_header('Vary', 'Origin')
        self.send_header('Cache-Control', 'no-store')
        self.send_header('Content-Type', 'application/json')
        self.end_headers()
        self.wfile.write(json.dumps(data).encode('utf-8'))

    def do_OPTIONS(self):
        if not self.allowed() or self.path != '/print':
            self.reply(403, {'ok': False, 'message': 'Origin not allowed.'})
            return
        self.send_response(204)
        self.send_header('Access-Control-Allow-Origin', self.headers['Origin'])
        self.send_header('Access-Control-Allow-Methods', 'POST, OPTIONS')
        self.send_header('Access-Control-Allow-Headers', 'Content-Type')
        self.send_header('Access-Control-Allow-Private-Network', 'true')
        self.send_header('Vary', 'Origin')
        self.end_headers()

    def do_POST(self):
        if not self.allowed() or self.path != '/print':
            self.reply(403, {'ok': False, 'message': 'Origin not allowed.'})
            return
        try:
            if self.headers.get_content_type() != 'application/json':
                raise ValueError('JSON required.')
            length = int(self.headers.get('Content-Length', '0'))
            if not 0 < length <= 150_000:
                raise ValueError('Invalid receipt size.')
            envelope = json.loads(self.rfile.read(length))
            result = self.server.service.print_envelope(envelope)
            self.reply(200, result)
        except RuntimeError as error:
            self.reply(409, {'ok': False, 'uncertain': True, 'message': str(error)})
        except Exception:
            self.reply(422, {'ok': False, 'message': 'Invalid or expired receipt. Reload the receipt page and try again.'})


def main():
    parser = argparse.ArgumentParser(description='SNC local RAW ESC/POS receipt helper')
    parser.add_argument('--printer', default='justinerovira')
    parser.add_argument('--columns', type=int, choices=(32, 42, 48), default=32)
    args = parser.parse_args()
    import win32print
    printer = win32print.OpenPrinter(args.printer)
    win32print.ClosePrinter(printer)
    secret = load_secret()
    service = PrintService(secret, args.printer, args.columns)
    server = ThreadingHTTPServer(('127.0.0.1', 8765), Handler)
    server.service = service
    print(f'SNC receipt helper ready: {args.printer}, {args.columns} columns. No test print sent.')
    print('Keep this running while printing from the local cashier website. Ctrl+C stops it.')
    try:
        server.serve_forever()
    except KeyboardInterrupt:
        pass
    finally:
        server.server_close()


if __name__ == '__main__':
    main()
