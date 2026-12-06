# Testing and Security Verification - SmartCampus Learning

## Automated checks
- PHP syntax lint: `C:\xampp\php\php.exe -l` on every `.php` file.
- Role guards: pages in `student/`, `lecturer/` and `admin/` call `require_login()`/`require_role()`.
- API auth: files in `api/` call `require_login()`.
- CSRF: POST handlers call `require_csrf()`/`verify_csrf()`.
- Prepared statements: queries use PDO placeholders; no user input is concatenated into SQL.

Re-run these checks after any code change rather than relying on a previous result.

## Manual test matrix (XAMPP)

### 1. Setup/import
- Copy `smartcampus` to `C:\xampp\htdocs\smartcampus`.
- Start Apache and MySQL in XAMPP.
- Import `sql/schema.sql`, then `sql/seed.sql` in phpMyAdmin.
- Open `http://localhost/smartcampus/`.

### 2. Auth and access control
- Register a new student; confirm the stored password is hashed, not plaintext.
- Log in as admin, lecturer and student; each lands on the correct dashboard.
- An invalid login shows a generic error.
- Logout destroys the session.
- While logged out or with the wrong role, open `/admin/users.php`, `/lecturer/assignments.php`, `/student/quizzes.php` and `/api/download.php`; each should redirect to login or return 403.

### 3. Admin
- Users CRUD: create/edit/delete students and lecturers; email uniqueness is enforced; your own admin account cannot be demoted or deleted.
- Courses CRUD: course codes are unique; lecturers can be assigned and reassigned.

### 4. Student and lecturer core
- A student browses and enrolls in courses; a duplicate enrollment shows a warning.
- A lecturer sees only assigned courses.
- A lecturer creates an assignment; a student submits and resubmits when allowed; the lecturer grades and adds feedback; the student sees the result.
- A lecturer uploads a file or link; an enrolled student downloads it through `api/download.php`; a non-enrolled student is denied.
- A lecturer creates a quiz and questions; an enrolled student takes the quiz and the score is stored in `quiz_attempts`.
- A lecturer can delete only their own quizzes; deleting someone else's quiz reports "Quiz not found."

### 5. Messaging, notifications and reports
- Send a message between users; the inbox refresh shows it and incoming messages are marked read.
- Notifications list, mark read and mark all read work.
- Admin reports render the Chart.js charts.

### 6. Transcript
- The student transcript shows a row per enrolled course with averages and grades.
- Downloading the PDF produces the same rows and grades as the on-screen transcript.

## Security checklist
- [x] `password_hash()` / `password_verify()` for authentication.
- [x] `session_regenerate_id(true)` on login.
- [x] Role checks on protected pages and APIs.
- [x] PDO prepared statements.
- [x] `e()` / `htmlspecialchars()` for output escaping.
- [x] CSRF tokens on forms and API POST actions.
- [x] Server-side and HTML5 validation.
- [x] Upload allowlist, MIME check, size limit, random filenames and path-traversal checks.
- [x] `uploads/.htaccess` denies script execution.
- [x] Central error logging (`logs/app.log`) with a safe DB error message to users.
