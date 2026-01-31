Admin Dashboard — Setup & Usage

Files:
- `backend/admin/login.php` — Admin login
- `backend/admin/dashboard.php` — View and filter enquiries
- `backend/admin/export.php` — Export CSV
- `backend/admin/logout.php` — Logout
- `backend/admin/auth.php` — Authentication helper

Setup
1) Set an admin password hash in `backend/config.php`:
   - Generate a hash: php -r "echo password_hash('YourStrongPassword', PASSWORD_DEFAULT);"
   - Paste the hash into the `admin_pass_hash` field.
   - Default `admin_user` is `admin` (change if desired).

2) Secure the admin folder with HTTPS and (optionally) IP allow-lists.

Security & Features
- Sessions are used for authentication; ensure PHP sessions are stored securely.
- Exports produce a CSV of filtered enquiries for easy offline processing.
- Dashboard supports filtering by date range, source, and search text.

Next steps (recommended)
- Add 2FA for admin login (TOTP or SMS) for higher security.
- Add audit logs for admin actions (exports, deletes).
- Use role-based access control if you anticipate multiple admin users.

Notes
- The admin login will fail if `admin_pass_hash` is not set. Set the hash before first login.
- For large datasets, consider paginating with server-side queries (currently basic pagination).