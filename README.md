Samuels Pharmaceuticals — Enquiry System

Overview
- Multifaceted enquiry system supporting:
  * Email notifications (via PHP/PHPMailer)
  * MySQL storage (PHP backend)
  * Google Sheets storage (Google Apps Script)
  * WhatsApp quick enquiry button

Files added
- `assets/js/enquiry.js` — client-side handler (configurable to POST to PHP and/or Apps Script)
- `assets/css/enquiry.css` — floating WhatsApp button styles
- `backend/config.php` — configuration template (DB and SMTP)
- `backend/submit.php` — secure endpoint to save to DB and send email
- `backend/create_table.sql` — SQL to create `enquiries` table
- `docs/GOOGLE_APPS_SCRIPT.md` — Google Apps Script instructions

Quick setup
1) Database
   - Create a MySQL database and run `backend/create_table.sql`.
   - Edit `backend/config.php` with DB credentials.
2) PHP
   - Install PHPMailer (recommended): `composer require phpmailer/phpmailer` and ensure `vendor/autoload.php` is accessible.
   - Edit SMTP settings in `backend/config.php`. For Gmail, use an App Password and TLS port 587.
3) Google Apps Script (optional)
   - Follow `docs/GOOGLE_APPS_SCRIPT.md` and set `ENQUIRY_CONFIG.appsScriptUrl` in `assets/js/enquiry.js`.
4) Frontend
   - Ensure `assets/js/enquiry.js` and `assets/css/enquiry.css` are linked in your `samuels.html` (this was added automatically by the update).
   - Configure `ENQUIRY_CONFIG` flags in `assets/js/enquiry.js` for the desired endpoints.

Security recommendations
- Use HTTPS for your website and Apps Script endpoint.
- Use App Passwords/OAuth for SMTP credentials (do not use your main password).
- Secure `backend/config.php` and never commit real credentials to source control. Prefer env vars.
- Add reCAPTCHA or use the included honeypot and server-side rate limiter to reduce spam.
- Validate inputs server-side (already included) and use prepared statements for DB access.
- Admin dashboard is available in `backend/admin/` (see `docs/ADMIN_DASHBOARD.md`) for secure viewing, searching and exporting enquiries.
- Auto-reply emails are sent to users confirming receipt of their enquiry (configurable via SMTP settings).
- WhatsApp clicks are routed via `/backend/wa.php` which records the click as a short enquiry and redirects to WhatsApp (helps track demand and source).

Testing
- Submit an enquiry from the form and check:
  - Response from `backend/submit.php` (saved and/or emailed)
  - Row appended to Google Sheet if Apps Script is enabled
  - Email received at `samuelspharmaceuticals@gmail.com`

Support
If you want, I can add reCAPTCHA integration, server-side CSRF tokens, or an admin dashboard to view enquiries. Request which feature you'd like next.