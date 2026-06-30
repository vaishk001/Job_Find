-- Seed data for job_portal
USE job_portal;

-- Insert admin (replace PASSWORD_HASH_ADMIN with a real password_hash output)
INSERT INTO users (name, email, password, role, created_at)
VALUES
('Admin User', 'admin@example.com', 'PASSWORD_HASH_ADMIN', 'admin', NOW());

-- Insert candidates (replace PASSWORD_HASH_X with real hashes)
INSERT INTO users (name, email, password, role, skills, location, experience, created_at)
VALUES
('Alice Candidate', 'alice@example.com', 'PASSWORD_HASH_ALICE', 'candidate', 'javascript,php,react', 'New York, USA', 3, NOW()),
('Bob Candidate', 'bob@example.com', 'PASSWORD_HASH_BOB', 'candidate', 'python,django,sql', 'London, UK', 5, NOW());

-- Sample jobs (posted_by should reference the admin id, likely 1)
INSERT INTO jobs (title, company, description, category, location, salary_min, salary_max, experience_required, is_active, posted_by, created_at)
VALUES
('Frontend Engineer', 'Acme Labs', 'Build modern UIs with React and CSS. Experience with animations and responsive design.', 'Engineering', 'New York, USA', 70000, 110000, 2, 1, 1, NOW()),
('Backend Developer', 'DataWorks', 'API development in PHP or Python, comfortable with MySQL and scaling.', 'Engineering', 'Remote', 80000, 120000, 3, 1, 1, NOW()),
('Product Designer', 'Studio UX', 'Design beautiful interfaces and work with product teams.', 'Design', 'London, UK', 60000, 90000, 2, 1, 1, NOW());

-- Sample applications (job_id, user_id)
INSERT INTO applications (job_id, user_id, resume_path, cover_letter, status, applied_at)
VALUES
(1, 2, NULL, 'Excited to apply for this frontend role.', 'Applied', NOW()),
(2, 3, NULL, 'Experienced backend engineer here.', 'Under Review', NOW());

-- Sample saved jobs
INSERT INTO saved_jobs (user_id, job_id, saved_at)
VALUES (2, 1, NOW());

-- Sample announcements
INSERT INTO announcements (admin_id, title, body, is_active, created_at)
VALUES (1, 'Welcome to JobPortal', 'We launched a new job matching algorithm and realtime notifications!', 1, NOW());

-- Sample notifications
INSERT INTO notifications (user_id, message, type, is_read, created_at)
VALUES
(2, 'New job posted: Frontend Engineer at Acme Labs', 'job', 0, NOW()),
(3, 'Your application for Backend Developer moved to Under Review', 'status', 0, NOW());