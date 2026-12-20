GRAMCONNECT — ENGLISH EDITION + ADMIN PANEL

FEATURES
- English-language citizen registration and login
- Citizen dashboard and complaint submission with tracking number
- Citizen complaint history and status display
- Public government schemes and village announcements
- QR code display and QR scanner with safer URL handling
- Admin login and one-time first-admin setup
- Admin dashboard with counts for citizens, complaints, schemes and notices
- Admin can review complaints and update status (Pending / In Progress / Resolved / Rejected)
- Admin can add, edit and delete schemes and notices
- Responsive green-and-gold interface for mobile and desktop

INSTALLATION (XAMPP)
1. Extract the gramconnect folder into C:\xampp\htdocs\
2. Start Apache and MySQL in XAMPP.
3. Open http://localhost/phpmyadmin
4. Import gramconnect/database/gramconnect.sql.
5. Check db.php. Default XAMPP MySQL user is root and password is usually blank.
6. Open http://localhost/gramconnect/
7. Register a citizen account and test the user login.
8. Open http://localhost/gramconnect/admin_setup.php and create the first admin account. Use a unique password of at least 10 characters.
9. Sign in through http://localhost/gramconnect/admin_login.php

QR SCANNER IMPORTANT
- A phone cannot open your computer's localhost address. For another phone, both devices must be on the same Wi-Fi and the QR code must contain the computer's LAN IP address, or the site must be deployed to HTTPS hosting.
- Camera access normally requires localhost or HTTPS. Allow camera permission.
- The QR scanner opens valid HTTP/HTTPS links; it does not make a localhost-only site available to other devices.

LANGUAGE
- The interface is in English. The supplied starter project did not contain Kannada text, so no Kannada-to-English translations were required in these files.

SECURITY / PROJECT NOTE
- This is a college-project prototype, not an official government service.
- Use only verified public scheme and notice information. Do not store real Aadhaar numbers, bank details, passwords belonging to others, or sensitive documents.
- For real deployment add CSRF protection, stronger validation, HTTPS, backups, audit logs, privacy notice and access controls.
