-- job_portal.sql
CREATE DATABASE job_portal;
USE job_portal;

-- Users table
CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('candidate', 'admin', 'employer') DEFAULT 'candidate',
    profile_picture VARCHAR(255),
    resume_path VARCHAR(255),
    headline VARCHAR(255),
    bio TEXT,
    location VARCHAR(100),
    phone VARCHAR(20),
    website VARCHAR(255),
    github VARCHAR(100),
    linkedin VARCHAR(100),
    twitter VARCHAR(100),
    skills TEXT,
    experience TEXT,
    education TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    last_login TIMESTAMP,
    status ENUM('active', 'inactive') DEFAULT 'active'
);

-- Jobs table
CREATE TABLE jobs (
    job_id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    company VARCHAR(255) NOT NULL,
    location VARCHAR(100) NOT NULL,
    job_type ENUM('full-time', 'part-time', 'contract', 'internship', 'remote') DEFAULT 'full-time',
    salary DECIMAL(10, 2),
    description TEXT NOT NULL,
    requirements TEXT NOT NULL,
    benefits TEXT,
    application_url VARCHAR(255),
    posted_by INT,
    status ENUM('active', 'inactive', 'filled') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    expires_at DATE,
    FOREIGN KEY (posted_by) REFERENCES users(user_id) ON DELETE SET NULL
);

-- Applications table
CREATE TABLE applications (
    application_id INT AUTO_INCREMENT PRIMARY KEY,
    job_id INT NOT NULL,
    user_id INT NOT NULL,
    cover_letter TEXT,
    resume_path VARCHAR(255),
    status ENUM('submitted', 'under_review', 'accepted', 'rejected', 'withdrawn') DEFAULT 'submitted',
    applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    notes TEXT,
    FOREIGN KEY (job_id) REFERENCES jobs(job_id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- Saved jobs table
CREATE TABLE saved_jobs (
    saved_id INT AUTO_INCREMENT PRIMARY KEY,
    job_id INT NOT NULL,
    user_id INT NOT NULL,
    saved_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    notes TEXT,
    FOREIGN KEY (job_id) REFERENCES jobs(job_id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    UNIQUE KEY unique_save (job_id, user_id)
);

-- Notifications table
CREATE TABLE notifications (
    notification_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('application', 'message', 'alert', 'update') DEFAULT 'alert',
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    link VARCHAR(255),
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- Companies table
CREATE TABLE companies (
    company_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    website VARCHAR(255),
    logo_path VARCHAR(255),
    industry VARCHAR(100),
    size ENUM('1-10', '11-50', '51-200', '201-500', '501-1000', '1000+'),
    founded_year YEAR,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Job categories table
CREATE TABLE job_categories (
    category_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Add category_id to jobs table
ALTER TABLE jobs ADD COLUMN category_id INT AFTER job_type;
ALTER TABLE jobs ADD FOREIGN KEY (category_id) REFERENCES job_categories(category_id) ON DELETE SET NULL;

-- Insert sample data
INSERT INTO job_categories (name, description) VALUES 
('Technology', 'Jobs in software development, IT, and tech industries'),
('Marketing', 'Marketing, advertising, and PR roles'),
('Design', 'Graphic design, UX/UI, and creative roles'),
('Business', 'Business development, management, and operations'),
('Healthcare', 'Medical, nursing, and healthcare positions');

-- Insert sample admin user
INSERT INTO users (name, email, password, role) VALUES 
('Admin User', 'admin@careerhub.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- Insert sample jobs
INSERT INTO jobs (title, company, location, job_type, category_id, salary, description, requirements, posted_by, status) VALUES
('Senior Web Developer', 'Tech Solutions Inc.', 'San Francisco, CA', 'full-time', 1, 120000, 'We are looking for an experienced web developer to join our team...', '5+ years of experience with JavaScript, React, and Node.js...', 1, 'active'),
('Marketing Manager', 'Creative Minds LLC', 'New York, NY', 'full-time', 2, 95000, 'Join our marketing team to develop and execute innovative campaigns...', 'Bachelor''s degree in Marketing or related field, 3+ years experience...', 1, 'active');