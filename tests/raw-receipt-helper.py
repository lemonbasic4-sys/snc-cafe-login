"""No printer, browser, database or pywin32 required."""
import base64
import hashlib
import hmac
import importlib.util
import json
from pathlib import Path
import secrets
from contextlib import contextmanager
import time
import unittest

spec = importlib.util.spec_from_file_location('receipt_helper', Path(__file__).resolve().parents[1] / 'local-printer' / 'receipt_helper.py')
helper = importlib.util.module_from_spec(spec)
spec.loader.exec_module(helper)
SECRET = 'a' * 64


def receipt():
    return {
        'version': 1, 'issued_at': int(time.time()), 'job_id': 'b' * 32,
        'profile': {'business_name': 'SNC Café', 'receipt_header': 'CAFÉ & RESTO', 'receipt_footer': 'Thank you!'},
        'order': {'order_number': 'SNC-20261217-0001', 'paid_at': '2026-12-17 12:00:00', 'order_type': 'dine_in',
                  'cashier_name': 'Cashier', 'table_or_note': 'Table 4', 'subtotal': '20.00', 'discount_amount': '2.00',
                  'total_amount': '18.00', 'method': 'cash', 'amount_tendered': '50.00', 'change_amount': '32.00'},
        'items': [{'item_name': 'Very long coffee name that must wrap safely', 'quantity': 2, 'unit_price': '10.00', 'line_total': '20.00', 'notes': 'Less ice\x1b@'}],
        'discount': {'name': 'Promo', 'reason': 'Courtesy'}
    }


def envelope(data):
    raw = json.dumps(data, ensure_ascii=False).encode()
    return {'payload': base64.b64encode(raw).decode(), 'signature': hmac.new(SECRET.encode(), raw, hashlib.sha256).hexdigest()}


@contextmanager
def temporary_jobs():
    file = helper.ROOT / 'local-printer' / ('qa-jobs-' + secrets.token_hex(8) + '.json')
    try:
        yield file
    finally:
        file.unlink(missing_ok=True)
        file.with_suffix('.tmp').unlink(missing_ok=True)


class ReceiptTests(unittest.TestCase):
    def test_fixed_width_and_no_untrusted_commands(self):
        data = helper.receipt_bytes(receipt())
        prefix = b'\x1b@\x1bM\x00\x1b2\x1ba\x00'
        self.assertTrue(data.startswith(prefix))
        text = data[len(prefix):].decode('ascii')
        self.assertTrue(all(len(line) <= 32 for line in text.splitlines()))
        self.assertNotIn('\x1b', text)
        self.assertIn('TOTAL PHP', text)
        self.assertIn('18.00', text)
        self.assertIn('Promo', text)
        self.assertIn('Less ice', text)
        self.assertTrue(data.endswith(b'\n' * 4))
        self.assertNotIn(b'\x1dV', data)  # no automatic cutter command

    def test_authentication_and_expiry(self):
        data = receipt()
        self.assertEqual(helper.verify_envelope(envelope(data), SECRET)['job_id'], data['job_id'])
        invalid = envelope(data); invalid['signature'] = '0' * 64
        with self.assertRaises(ValueError):
            helper.verify_envelope(invalid, SECRET)
        data['issued_at'] -= 121
        with self.assertRaises(ValueError):
            helper.verify_envelope(envelope(data), SECRET)

    def test_duplicate_jobs_survive_restart(self):
        with temporary_jobs() as file:
            writes = []
            service = helper.PrintService(SECRET, 'test-printer', 32, file, lambda printer, data: writes.append(data))
            job = envelope(receipt())
            service.print_envelope(job)
            service.print_envelope(job)
            helper.PrintService(SECRET, 'test-printer', 32, file, lambda *_: self.fail('Duplicate print')).print_envelope(job)
            self.assertEqual(len(writes), 1)

    def test_uncertain_write_never_replays_automatically(self):
        with temporary_jobs() as file:
            def failure(*_):
                raise OSError('Spooler unavailable')
            service = helper.PrintService(SECRET, 'test', 32, file, failure)
            job = envelope(receipt())
            with self.assertRaises(RuntimeError):
                service.print_envelope(job)
            service = helper.PrintService(SECRET, 'test', 32, file, lambda *_: self.fail('Uncertain job replayed'))
            with self.assertRaises(RuntimeError):
                service.print_envelope(job)

    def test_origin_and_host_restrictions(self):
        request = object.__new__(helper.Handler)
        request.headers = {'Origin': 'http://localhost', 'Host': '127.0.0.1:8765'}
        self.assertTrue(request.allowed())
        request.headers['Origin'] = 'https://untrusted.example'
        self.assertFalse(request.allowed())
        request.headers = {'Origin': 'http://localhost', 'Host': 'untrusted.example:8765'}
        self.assertFalse(request.allowed())


if __name__ == '__main__':
    unittest.main()
