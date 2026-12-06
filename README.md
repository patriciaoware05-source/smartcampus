# SmartCampus Learning

Simple, functional web-based e-learning platform for USTED ITE (school project).

## My role in this project

I'm Patricia Oware. I worked on the front end — the layouts for the student, lecturer and admin screens, the styling, and the small interactions that make those screens usable.

I built the pages with HTML5 and CSS3, using Bootstrap 5 from a CDN for the grid, navigation and form components so they hold up on smaller screens too. The project-specific styles are in `assets/css/style.css`. For the inbox, sending messages and marking notifications as read, I used plain JavaScript with `fetch()` — there's no front-end framework here. The admin charts are drawn with Chart.js, also from a CDN.

The PHP/PDO and database side was the rest of the team's work, but I had to make the pages fit it: role-based navigation, form feedback, flash messages and the data coming back from the API all had to line up. It's a school assignment, so I kept the front end simple and easy to read instead of adding tools we didn't need.

## Stack (fixed)
- Frontend: HTML5, CSS3, vanilla JS (fetch), Bootstrap 5 CDN, Chart.js CDN
- Backend: plain PHP 8+ (no framework), PDO
- DB: MySQL/MariaDB via XAMPP/phpMyAdmin
- PDF: local lightweight generator `libs/simple_pdf.php` (no Composer)
- Storage: local `uploads/` with script-execution protection

## Setup (XAMPP)
1. Copy `smartcampus/` to `C:\xampp\htdocs\smartcampus`.
2. Start Apache + MySQL.
3. phpMyAdmin: import `sql/schema.sql`, then `sql/seed.sql`.
4. Check `config/db.php` (default: host `127.0.0.1`, db `smartcampus_db`, user `root`, pass empty).
5. Open `http://localhost/smartcampus/`.

## Seed accounts (synthetic)
- Admin: `admin@smartcampus.edu.gh` / `Admin@123`
- Lecturers: `kwame.asante@smartcampus.edu.gh`, `ama.mensah@smartcampus.edu.gh`, `kofi.owusu@smartcampus.edu.gh` / `Lecturer@123`
- Students: `student1@smartcampus.edu.gh` ... `student10@smartcampus.edu.gh` / `Student@123`

## Implemented features
- Auth: register/login/logout, `password_hash/verify`, `session_regenerate_id`, role guards.
- Admin: user CRUD, course CRUD, lecturer assignment.
- Student: browse/enroll courses, assignments submit/resubmit, materials access, quizzes attempt/auto-grade, transcript view/PDF, messages/notifications.
- Lecturer: assigned courses, assignment create/grade/feedback, material upload/delete, quiz/question management, messages/notifications.
- Reports: admin Chart.js charts.
- Security: PDO prepared statements, CSRF tokens, output escaping, server-side validation, upload allowlist/MIME/size/random names, path-traversal checks, `uploads/.htaccess`, app logging.

## Docs
- `docs/SETUP.md` - local setup
- `docs/TESTING.md` - test matrix and security checklist
- `docs/REPORT_GUIDE.md` - report/screenshot guide
- `docs/USER_MANUAL.md` - role-based user manual

## Known limitations
- Simple built-in PDF generator for transcripts (portable; can be replaced with FPDF/Dompdf).
- Local XAMPP environment only; no Docker/cloud/WebSockets.
- Messaging/notifications are simple polling/fetch implementations.
