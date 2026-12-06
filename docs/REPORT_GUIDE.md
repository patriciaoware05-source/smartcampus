# SmartCampus Learning - Report & Screenshot Guide

## Suggested report structure
1. **Introduction** - USTED ITE e-learning need; SmartCampus Learning purpose.
2. **Objectives** - simple, functional, web-based platform for students/lecturers/admin.
3. **Tools & Technologies** - HTML5, CSS3, Bootstrap 5 CDN, vanilla JS, Chart.js, PHP 8, MySQL/PDO, XAMPP/phpMyAdmin, local uploads, simple PDF generator.
4. **System Architecture** - 3-tier web app (browser/frontend, PHP backend, MySQL DB), role-based access.
5. **Database Design** - ER/tables: users, courses, enrollments, assignments, submissions, materials, quizzes, quiz_questions, quiz_attempts, messages, notifications. Include `sql/schema.sql`.
6. **Key Features** - auth, admin management, enrollment, assignments, materials, quizzes, messaging/notifications, reports, transcript PDF.
7. **Security Measures** - hashing, sessions, CSRF, prepared statements, escaping, upload validation, access control.
8. **Testing** - use `docs/TESTING.md` matrix; include pass/fail evidence.
9. **Screenshots** - see list below.
10. **Challenges & Limitations** - local XAMPP setup, simple PDF library, no framework/WebSockets/cloud.
11. **Conclusion & Future Work** - email notifications, richer analytics, LMS standards, better PDF library.

## Screenshot checklist
- Login page, registration page, invalid login message.
- Student/Lecturer/Admin dashboards.
- Admin users management and courses+lecturer assignment.
- Student browse/enroll courses; duplicate enrollment warning.
- Lecturer create assignment; student submission; lecturer grading/feedback.
- Materials upload/download; access denied for non-enrolled user.
- Quiz creation, question management, student attempt, score result.
- Messages inbox/send, notifications page.
- Admin reports charts.
- Transcript page and downloaded PDF.
- phpMyAdmin tables showing hashed passwords and seed data.
