-- sql/seed.sql
-- Synthetic seed data for SmartCampus Learning (USTED ITE).
-- IMPORTANT: All data is fictional. Do not use real student records.
-- Default passwords (change after first login in production):
--   Admin: Admin@123 | Lecturers: Lecturer@123 | Students: Student@123

USE smartcampus_db;

SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE notifications;
TRUNCATE TABLE messages;
TRUNCATE TABLE quiz_attempts;
TRUNCATE TABLE quiz_questions;
TRUNCATE TABLE quizzes;
TRUNCATE TABLE materials;
TRUNCATE TABLE submissions;
TRUNCATE TABLE assignments;
TRUNCATE TABLE enrollments;
TRUNCATE TABLE courses;
TRUNCATE TABLE users;
SET FOREIGN_KEY_CHECKS = 1;

-- Users: 1 admin, 3 lecturers, 10 students (IDs 1-14)
INSERT INTO users (id, full_name, email, password_hash, role, created_at) VALUES
(1,  'System Administrator',      'admin@smartcampus.edu.gh',           '$2b$10$Kh1NKS8hZla1tnQLQ6fU0e1eJvfvK56x7UHDlppO1Di96LeWbTFvy', 'admin',   '2026-01-05 08:00:00'),
(2,  'Dr. Kwame Asante',          'kwame.asante@smartcampus.edu.gh',    '$2b$10$5Dgad/oXxW.YB3kXcjgZTeD6fvlUnnIY1w6GIXlgrn5e6chyxEXJy',  'lecturer','2026-01-05 08:10:00'),
(3,  'Ms. Ama Mensah',            'ama.mensah@smartcampus.edu.gh',      '$2b$10$5Dgad/oXxW.YB3kXcjgZTeD6fvlUnnIY1w6GIXlgrn5e6chyxEXJy',  'lecturer','2026-01-05 08:15:00'),
(4,  'Mr. Kofi Owusu',            'kofi.owusu@smartcampus.edu.gh',      '$2b$10$5Dgad/oXxW.YB3kXcjgZTeD6fvlUnnIY1w6GIXlgrn5e6chyxEXJy',  'lecturer','2026-01-05 08:20:00'),
(5,  'Akua Boateng',              'student1@smartcampus.edu.gh',        '$2b$10$sYQN0d/veTf03eQTGoCHo.1qycPy6AuWKVmKjyxf/pKUQ0ij/8EKe',  'student', '2026-01-10 09:00:00'),
(6,  'Yaw Adjei',                 'student2@smartcampus.edu.gh',        '$2b$10$sYQN0d/veTf03eQTGoCHo.1qycPy6AuWKVmKjyxf/pKUQ0ij/8EKe',  'student', '2026-01-10 09:05:00'),
(7,  'Efua Sarpong',              'student3@smartcampus.edu.gh',        '$2b$10$sYQN0d/veTf03eQTGoCHo.1qycPy6AuWKVmKjyxf/pKUQ0ij/8EKe',  'student', '2026-01-10 09:10:00'),
(8,  'Kojo Appiah',               'student4@smartcampus.edu.gh',        '$2b$10$sYQN0d/veTf03eQTGoCHo.1qycPy6AuWKVmKjyxf/pKUQ0ij/8EKe',  'student', '2026-01-10 09:15:00'),
(9,  'Abena Darko',               'student5@smartcampus.edu.gh',        '$2b$10$sYQN0d/veTf03eQTGoCHo.1qycPy6AuWKVmKjyxf/pKUQ0ij/8EKe',  'student', '2026-01-10 09:20:00'),
(10, 'Kweku Baah',                'student6@smartcampus.edu.gh',        '$2b$10$sYQN0d/veTf03eQTGoCHo.1qycPy6AuWKVmKjyxf/pKUQ0ij/8EKe',  'student', '2026-01-10 09:25:00'),
(11, 'Adwoa Frimpong',            'student7@smartcampus.edu.gh',        '$2b$10$sYQN0d/veTf03eQTGoCHo.1qycPy6AuWKVmKjyxf/pKUQ0ij/8EKe',  'student', '2026-01-10 09:30:00'),
(12, 'Nana Osei',                 'student8@smartcampus.edu.gh',        '$2b$10$sYQN0d/veTf03eQTGoCHo.1qycPy6AuWKVmKjyxf/pKUQ0ij/8EKe',  'student', '2026-01-10 09:35:00'),
(13, 'Ama Serwaa',                'student9@smartcampus.edu.gh',        '$2b$10$sYQN0d/veTf03eQTGoCHo.1qycPy6AuWKVmKjyxf/pKUQ0ij/8EKe',  'student', '2026-01-10 09:40:00'),
(14, 'Kwabena Tetteh',            'student10@smartcampus.edu.gh',       '$2b$10$sYQN0d/veTf03eQTGoCHo.1qycPy6AuWKVmKjyxf/pKUQ0ij/8EKe',  'student', '2026-01-10 09:45:00');

-- Courses (4 courses assigned to lecturers)
INSERT INTO courses (id, code, title, description, lecturer_id, created_at) VALUES
(1, 'ITE301', 'Web Technologies', 'HTML, CSS, JavaScript and modern web development fundamentals for education.', 2, '2026-01-12 10:00:00'),
(2, 'ITE302', 'Database Systems', 'Relational database design, SQL, normalization and data management.', 3, '2026-01-12 10:05:00'),
(3, 'ITE303', 'Educational Technology', 'Integrating digital tools and platforms into teaching and learning.', 4, '2026-01-12 10:10:00'),
(4, 'ITE304', 'Programming Fundamentals', 'Problem solving, algorithms and introductory programming concepts.', 2, '2026-01-12 10:15:00');

-- Enrollments (sample: students spread across courses; unique pair enforced)
INSERT INTO enrollments (student_id, course_id, enrolled_at) VALUES
(5,1,'2026-01-15 08:00:00'), (5,2,'2026-01-15 08:05:00'), (5,4,'2026-01-15 08:10:00'),
(6,1,'2026-01-15 08:15:00'), (6,3,'2026-01-15 08:20:00'),
(7,1,'2026-01-15 08:25:00'), (7,2,'2026-01-15 08:30:00'), (7,3,'2026-01-15 08:35:00'),
(8,2,'2026-01-15 08:40:00'), (8,4,'2026-01-15 08:45:00'),
(9,1,'2026-01-15 08:50:00'), (9,3,'2026-01-15 08:55:00'),
(10,2,'2026-01-15 09:00:00'), (10,4,'2026-01-15 09:05:00'),
(11,1,'2026-01-15 09:10:00'), (11,2,'2026-01-15 09:15:00'),
(12,3,'2026-01-15 09:20:00'), (12,4,'2026-01-15 09:25:00'),
(13,1,'2026-01-15 09:30:00'), (13,2,'2026-01-15 09:35:00'), (13,3,'2026-01-15 09:40:00'),
(14,2,'2026-01-15 09:45:00'), (14,4,'2026-01-15 09:50:00');

-- Assignments
INSERT INTO assignments (id, course_id, title, instructions, deadline, max_marks, allow_resubmission, created_at) VALUES
(1, 1, 'HTML Portfolio Page', 'Create a single-page portfolio using semantic HTML and CSS. Upload as ZIP or PDF.', '2026-12-20 23:59:00', 100, 1, '2026-02-01 10:00:00'),
(2, 1, 'JavaScript Form Validation', 'Implement client-side validation for a registration form using vanilla JavaScript.', '2026-12-22 23:59:00', 100, 0, '2026-02-05 10:00:00'),
(3, 2, 'ER Diagram Design', 'Design an ER diagram for a library management system and submit as PDF/image.', '2026-12-21 23:59:00', 100, 1, '2026-02-03 10:00:00'),
(4, 3, 'EdTech Tool Review', 'Write a 2-page review of one educational technology tool and its classroom use.', '2026-12-23 23:59:00', 100, 1, '2026-02-04 10:00:00');

-- Submissions (sample; unique assignment_id+student_id)
INSERT INTO submissions (assignment_id, student_id, file_path, submitted_at, marks, feedback) VALUES
(1, 5, 'uploads/submissions/sample_akua_portfolio.pdf', '2026-02-10 14:30:00', 85.00, 'Good structure. Improve mobile responsiveness.'),
(1, 6, 'uploads/submissions/sample_yaw_portfolio.pdf',  '2026-02-11 09:15:00', 78.00, 'Clear content. Add more semantic tags.'),
(3, 5, 'uploads/submissions/sample_akua_er.pdf',        '2026-02-12 16:00:00', 92.00, 'Excellent entity relationships and cardinality.'),
(3, 7, 'uploads/submissions/sample_efua_er.pdf',        '2026-02-13 11:20:00', NULL,  NULL);

-- Materials
INSERT INTO materials (id, course_id, title, type, file_path_or_url, uploaded_by, uploaded_at) VALUES
(1, 1, 'Week 1 - HTML Basics Slides', 'pdf',   'uploads/materials/html_basics.pdf', 2, '2026-01-20 08:00:00'),
(2, 1, 'CSS Flexbox Guide',          'link',  'https://developer.mozilla.org/en-US/docs/Learn/CSS/CSS_layout/Flexbox', 2, '2026-01-22 08:00:00'),
(3, 2, 'Database Normalization Notes','pdf',  'uploads/materials/normalization.pdf', 3, '2026-01-21 08:00:00'),
(4, 3, 'EdTech Trends 2026',         'link',  'https://example.edu/edtech-trends', 4, '2026-01-23 08:00:00'),
(5, 4, 'Intro to Algorithms',        'pdf',   'uploads/materials/algorithms_intro.pdf', 2, '2026-01-24 08:00:00');

-- Quizzes
INSERT INTO quizzes (id, course_id, title, time_limit_minutes, created_at) VALUES
(1, 1, 'HTML & CSS Basics Quiz', 15, '2026-02-01 09:00:00'),
(2, 2, 'SQL Fundamentals Quiz',  20, '2026-02-02 09:00:00');

-- Quiz questions
INSERT INTO quiz_questions (quiz_id, question_text, option_a, option_b, option_c, option_d, correct_option, marks) VALUES
(1, 'Which HTML tag is used for the largest heading?', '<h6>', '<heading>', '<h1>', '<head>', 'C', 1),
(1, 'Which CSS property changes text color?', 'font-color', 'text-color', 'color', 'foreground', 'C', 1),
(1, 'Which tag creates a hyperlink?', '<a>', '<link>', '<href>', '<url>', 'A', 1),
(1, 'CSS stands for Cascading Style Sheets.', 'True', 'False', NULL, NULL, 'A', 1),
(2, 'Which SQL command retrieves data?', 'GET', 'SELECT', 'FETCH', 'OPEN', 'B', 1),
(2, 'Which clause filters rows in SQL?', 'ORDER BY', 'GROUP BY', 'WHERE', 'HAVING', 'C', 1),
(2, 'A primary key can contain NULL values.', 'True', 'False', NULL, NULL, 'B', 1),
(2, 'Which normal form removes transitive dependency?', '1NF', '2NF', '3NF', 'UNF', 'C', 1);

-- Quiz attempts
INSERT INTO quiz_attempts (quiz_id, student_id, score, attempted_at) VALUES
(1, 5, 4.00, '2026-02-14 10:00:00'),
(1, 6, 3.00, '2026-02-14 10:30:00'),
(2, 5, 3.00, '2026-02-15 11:00:00'),
(2, 7, 4.00, '2026-02-15 11:20:00');

-- Messages
INSERT INTO messages (sender_id, receiver_id, body, is_read, sent_at) VALUES
(5, 2, 'Good day Dr. Asante, please when is Assignment 2 due?', 0, '2026-02-16 09:00:00'),
(2, 5, 'Hello Akua, it is due on 2026-12-22 at 23:59.', 1, '2026-02-16 09:30:00'),
(7, 3, 'Ms. Mensah, may I resubmit my ER diagram?', 0, '2026-02-16 10:00:00');

-- Notifications
INSERT INTO notifications (user_id, message, is_read, created_at) VALUES
(5, 'Your submission for "HTML Portfolio Page" was graded: 85/100.', 0, '2026-02-11 08:00:00'),
(6, 'Your submission for "HTML Portfolio Page" was graded: 78/100.', 0, '2026-02-11 08:05:00'),
(5, 'New material uploaded in Web Technologies: CSS Flexbox Guide.', 1, '2026-01-22 08:10:00'),
(7, 'New assignment posted in Database Systems: ER Diagram Design.', 0, '2026-02-03 10:05:00');
