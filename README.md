# GramConnect 2.0 — Digital Gram Panchayat Portal

Bilingual (**English + ಕನ್ನಡ**) digital Gram Panchayat and village governance platform built with **PHP 8.4+**, **MySQL 8.4**, **PDO prepared statements**, **HTML5**, **CSS3**, and vanilla **JavaScript**.

> **Note:** College project prototype — use only verified public scheme and notice information. Not an official government website.

## Features

- **Bilingual UI (English + ಕನ್ನಡ):** Centralized translation system (`includes/i18n.php`, `includes/lang/en.php`, `includes/lang/kn.php`) with persistent language switching (`lang.php`) across sessions, cookies, and user profiles. User-generated content and canonical DB values are never auto-translated.
- **Citizen Portal:** Registration, login, dashboard with live KPIs, submit complaints with unique ticket numbers (`GCyymmddXXXXXX`), track complaint status and timeline (`track.php`), full profile with avatar upload/initials & password change (`profile.php`), searchable government schemes & announcements, in-app notifications.
- **Administrator Portal:** Separate hardened login & auto-locking one-time setup (`admin_setup.php`), dashboard with live statistics & real-data status chart, complaint search/filter/validated status transitions & official remarks, Scheme CRUD, Announcement CRUD (with citizen broadcast notifications), Citizen Directory (`admin_users.php`), Admin Profile with avatar/password/activity history (`admin_profile.php`).
- **QR Scanner (`scanner.php`):** Responsive camera scanner with permission/HTTPS/error handling, camera switch, manual ticket lookup fallback, direct GramConnect ticket recognition, and safe HTTP/HTTPS link preview before opening.
- **Security Hardening:** `password_hash()` / `password_verify()`, PDO prepared statements with `EMULATE_PREPARES = false`, CSRF tokens on all state-changing forms, `ENT_QUOTES` UTF-8 output escaping, strict `HttpOnly`/`SameSite=Lax` sessions with ID regeneration, login rate limiting (5 attempts / 15-min lockout), safe magic-byte + `getimagesize()` avatar uploads served via `avatar.php`, security headers + CSP, `.htaccess` + `router.php` protection for private directories.

## Environment Variables

Do **not** hardcode credentials in PHP files. Set environment variables in PowerShell or copy `.env.example` to `.env`:

```powershell
$env:GRAMCONNECT_DB_HOST = "127.0.0.1"
$env:GRAMCONNECT_DB_PORT = "3306"
$env:GRAMCONNECT_DB_NAME = "gramconnect"
$env:GRAMCONNECT_DB_USER = "gramconnect_app"
$env:GRAMCONNECT_DB_PASSWORD = "<your-password>"
```

## Database Backup & Migration (Existing GramConnect 1.0 Database)

**Never** drop or reset your existing `gramconnect` database. Always back up first, then run the idempotent migration script:

```powershell
# 1. Back up the existing database
mysqldump -u root -p --single-transaction --routines --triggers gramconnect > gramconnect_backup.sql

# 2. Apply the safe, idempotent GramConnect 2.0 migration
mysql -u root -p gramconnect < database\migrations\001_gramconnect_2_0.sql
```

*(GramConnect 2.0 also includes runtime schema detection in `includes/schema.php`, so the app runs cleanly against the original 5 tables even before migration 001 is applied; avatars, remarks history, notifications, audit logs, and DB rate limiting activate automatically once migrated.)*

For a **brand-new empty database** only, import `database/gramconnect.sql`.

## Run Locally (PowerShell + PHP 8.4 Built-in Server)

```powershell
cd C:\Users\User\Projects\GramConnect\gramconnect
$env:GRAMCONNECT_DB_PASSWORD = "<your-password>"
php -S 127.0.0.1:8000 router.php
```

Open: `http://127.0.0.1:8000/`

## Rollback

A backup copy of all 24 original GramConnect 1.0 files is preserved in `backups/v1_original/` (blocked from HTTP access by both `.htaccess` and `router.php`).
