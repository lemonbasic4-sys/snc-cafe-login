# Local USB receipt printing

This uses the same Windows RAW ESC/POS path as the working OC58H Python example.
It does not access or change the database. It sends ASCII text, PHP amounts,
32 columns and four trailing line feeds. No long page size or cutter command is sent.
Browser printing remains available separately.

## Setup on the cashier PC

1. Cancel old print jobs and confirm the printer queue name is `justinerovira`.
2. If pywin32 is missing, run in PowerShell from the project folder:

   ```powershell
   python -m pip install -r local-printer/requirements.txt
   ```

3. Double-click `start-helper.cmd`, or run:

   ```powershell
   python local-printer/receipt_helper.py --printer "justinerovira" --columns 32
   ```

4. Keep the helper running. Reload the receipt page at
   `http://localhost/snc-cafe-login/` (or `http://127.0.0.1/snc-cafe-login/`).
5. Select **Print Receipt (USB)** for one receipt. Verify actual paper output.

Starting the helper does **not** print a test or change Windows defaults.
USB RAW printing uses 58 mm formatting regardless of the browser preview width.
Use 42 or 48 columns only if the physical printer supports that width.

## Print results and reprints

“Sent to queue” is confirmation from Windows, not proof that paper printed.
Check paper, power and the queue if nothing appears. The same job can be retried
without sending it twice. Uncertain jobs are blocked from automatic replay.
**Reprint Receipt** explicitly authorizes a fresh job after checking the printer.
There is no automatic fallback to browser printing.

Keep `jobs.json`: it prevents duplicates across helper restarts. Do not remove it
while a job result is uncertain. The log stores job IDs and states, not receipt text.

## Local authorization

On first start the helper creates `config/local-printer-secret.php`, which PHP
uses to sign fresh receipts. Keep it local and out of Git. The helper validates
the signature and a two-minute expiry and binds only to `127.0.0.1:8765`.
Only the exact `http://localhost` and `http://127.0.0.1` origins are allowed.
Receipts require a signed-in cashier and a CSRF-protected request to the website.
The local-printer folder is denied web access by `.htaccess`.

This setup assumes XAMPP and the printer helper run on the **same Windows PC**.
LAN clients, HTTPS deployments, Bluetooth and automatic startup are not configured.
Do not expose port 8765 externally. Stop the helper with Ctrl+C when finished.
