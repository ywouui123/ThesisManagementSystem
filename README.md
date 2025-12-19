# Thesis Management - File Uploads (PDF and ZIP)

This is a minimal PHP-based system to let students upload capstone PDF documents and system ZIP archives, and lets admins manage them.

⚠️ This is a simple reference implementation. For production, harden authentication, use HTTPS, and store files in protected storage.

## Features
- Upload PDF (capstone) or ZIP (system) files
- Store files on server and metadata in MySQL
- List, download, and delete (admin) uploaded files

## Quick setup
1. Copy the project into your webserver directory (e.g., XAMPP `htdocs` or WAMP `www`).
2. Edit `config.php` to update DB credentials and admin password.
3. Create database and table:
   - Run `init_db.sql` (e.g., `mysql -u root -p < init_db.sql`) or import via phpMyAdmin.
4. Ensure `uploads/` is writable by the web server.
5. Run database migrations if the schema is older: visit `migrate.php` and `migrate_students.php` in your browser (or run them from CLI) to add approval-related columns and the `students` table if needed.
6. Start the app and open `student_register.php` or `login.php` to create an account and log in.

### Student accounts & login
- Students sign up with a **Student ID** and name. The default password is the Student ID (can be changed later).
- Students must be **logged in** to upload capstone/system files. Their uploads will be associated with their Student ID.
- The uploads are **pending** by default; admins can approve or reject them.

### Approval workflow
- Uploaded files are marked **pending** by default.
- Admins can log in at `admin.php` and **approve** or **reject** uploads from `list.php`.
- Only **approved** uploads are available for public download (admins can still download pending/rejected items).

## Notes
- Max file size is set to 100 MB in `config.php` (adjust using `MAX_FILE_SIZE`).
- Allowed extensions: `.pdf`, `.zip`.
- Admin login uses simple password in `config.php` (change it and consider using proper auth).

## Security recommendations
- Use HTTPS
- Use stronger auth (role-based, passwords stored hashed)
- Scan/validate zip contents if you will extract them server-side
- Consider storing files in cloud storage (S3) or outside webroot for extra protection

## Testing
- Upload a PDF (capstone) and a ZIP (system) via `upload.php`.
- Admin: open `login.php` and select the **Admin** tab to log in and manage uploads.
 
## Quick test checklist ✅
- Run DB import (PowerShell): `mysql -u root -p < init_db.sql`
- Start local PHP server (for quick testing): `php -S localhost:8000` then open `http://localhost:8000/` (the site will show the unified `login.php` page)
- Try valid uploads: a small PDF (<25MB) and a ZIP (<200MB).
- Try invalid uploads: rename an `.exe` to `.zip` and confirm the magic-byte check blocks it.
- Login as admin at `admin.php` using the password in `config.php` and delete a file.

If all tests pass, mark the work as complete.

Good luck! If you want, I can extend this with AJAX progress, user accounts, or S3 integration.