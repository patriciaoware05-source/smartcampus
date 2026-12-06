# Setup - SmartCampus Learning

## What's in the project
- MySQL schema (`sql/schema.sql`) and synthetic seed data (`sql/seed.sql`).
- PDO connection (`config/db.php`) and shared includes in `includes/`.
- Login, role dashboards, admin/lecturer/student features and API endpoints.
- Local upload storage with script-execution protection (`uploads/.htaccess`).

## Prerequisites
- XAMPP or Laragon with PHP 8+ and MySQL/MariaDB.
- phpMyAdmin (bundled with XAMPP/Laragon).
- A current browser (Chrome, Edge or Firefox).

## Run locally (XAMPP)
1. Copy the `smartcampus` folder to `C:\xampp\htdocs\smartcampus`.
2. Start Apache and MySQL in the XAMPP control panel.
3. Open `http://localhost/phpmyadmin`, import `sql/schema.sql`, then `sql/seed.sql`.
4. Check the database settings in `config/db.php` (defaults below).
5. Open `http://localhost/smartcampus/`.

Default local database settings: host `127.0.0.1`, port `3307`, database `smartcampus_db`, user `root`, empty password, charset `utf8mb4`. Adjust them to match your local MySQL instance.

## Seed accounts (synthetic)
| Role | Email | Password |
|---|---|---|
| Admin | admin@smartcampus.edu.gh | Admin@123 |
| Lecturer | kwame.asante@smartcampus.edu.gh | Lecturer@123 |
| Lecturer | ama.mensah@smartcampus.edu.gh | Lecturer@123 |
| Lecturer | kofi.owusu@smartcampus.edu.gh | Lecturer@123 |
| Students | student1@smartcampus.edu.gh to student10@smartcampus.edu.gh | Student@123 |

## Quick checks
| Check | Expected result |
|---|---|
| Open `/smartcampus/index.php` | Login page loads; seeded accounts can sign in. |
| Open `/smartcampus/register.php` | Registration form loads. |
| Import `schema.sql` | Tables created; no SQL errors. |
| Import `seed.sql` | Rows inserted; no duplicate or foreign-key errors. |
| Check the `users` table | 14 users: 1 admin, 3 lecturers, 10 students. |
| Repeat an enrollment or submission insert | Rejected by the UNIQUE constraint. |
| Open `/smartcampus/student/dashboard.php` while logged out | Redirects to login. |
| Check `uploads/.htaccess` | Script execution denied in the uploads directory. |

## Notes
- Passwords in `seed.sql` are bcrypt hashes, never plaintext.
- All seed data is synthetic and for academic project use only.
