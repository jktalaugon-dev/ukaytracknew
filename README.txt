UkayTrack - inventory and POS for a small ukay-ukay store
Runs on XAMPP (Apache, PHP 7.4 or newer, MySQL/MariaDB).

Setup
1. Install XAMPP and start Apache and MySQL in the XAMPP Control Panel.
2. Copy the "ukaytrack" folder into C:\xampp\htdocs\  (so you have C:\xampp\htdocs\ukaytrack\).
3. Open http://localhost/phpmyadmin, click the Import tab, choose database.sql, and click Import.
   (If you already imported an earlier version of UkayTrack and want to keep your data, import upgrade.sql instead.
   If you do not need the old data, you can drop the ukaytrack database first and import database.sql.)
4. If your MySQL root account has a password, edit config.php.
5. Open http://localhost/ukaytrack/ . On first run you create the owner account.
6. Log in, then add cashier accounts under Users.

Optional demo data
After creating the owner account, import sample_data.sql the same way (step 3). It adds one bale with pieces per category and 8 racks,
so you can see the "left to put on racks" counts when adding a new rack.

Using it on other devices in the store
Find the computer's local IP (run "ipconfig"), then open http://<that-ip>/ukaytrack/ from the cashier's device.
Allow Apache through the Windows firewall if asked.

Backup
Every day after closing: phpMyAdmin > ukaytrack > Export > Go. Keep the .sql file on a USB drive or cloud folder.
To restore: create/import in phpMyAdmin the same way as step 3.

Notes
- Change store_name in config.php; it appears on receipts.
- Stock is kept by rack, not by piece. A rack has a code, a category, one price per piece, and a count of pieces.
  At the POS the cashier picks a rack and enters how many pieces were sold; the rack count goes down.
  Use Stock to add pieces, remove pieces, or set the count after counting the rack.
- Passwords are stored hashed. Never share the owner account.

Fonts
The interface uses "SF Pro Rounded" (on Apple devices) and falls back to the device's system font (Segoe UI on Windows),
the same stack as UniCare. Receipts use IBM Plex Mono, which loads from Google Fonts, so the computer needs internet
the first time. Without internet, receipts fall back to a standard monospace font and everything else still works.

Discounts, refunds, and quantities
- POS: pick Percent or Amount under Discount. The discount applies to the whole sale and shows on the receipt.
- Refunds: open Refunds, type the receipt number, pick the receipt, choose how many pieces to refund from each rack, and
  choose whether the pieces go back on the rack or are damaged (not restocked). The money returned is based on what the
  customer really paid per piece, after any discount.
- Bales: enter the pieces per category when you save a bale. When you add a rack from that bale, the system shows how many
  are left to put on racks and fills in the count.
- Wherever a number of pieces is asked, use the minus and plus buttons, or just type the number.

Alerts
Errors, saved items, completed sales, refunds, and low-stock warnings show in a centered dialog with an OK button.
Press OK, Enter, or Esc to close it. Several alerts in a row show one after another.
