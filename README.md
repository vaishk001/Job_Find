# 💼 JobFind — Premium Job Portal Platform

Welcome to **JobFind**, a modern, feature-rich Job Portal system built with a PHP backend and a highly polished, responsive frontend featuring modern glassmorphism design, transition animations, and dark/light mode toggles.

JobFind provides separate tailored dashboards and workflows for **Candidates** and **Administrators** to streamline the hiring process from job posting to application review.

---

## 🚀 Key Features

### 👤 Candidate Features
*   **Modern Interactive Dashboard**: Smooth layout featuring quick statistics, recommended jobs, and real-time announcements.
*   **Job Discovery**: Powerful real-time search and multi-criteria filters (role, location, category).
*   **Profile Customization**: Detailed profile editor covering headlines, bios, locations, contact info, skills, education, and experience.
*   **Application Pipeline**: Upload PDF/Word resumes, submit tailored cover letters, and track real-time application statuses (Applied, Under Review, Shortlisted, Rejected, Hired).
*   **Notification Bell & Drawer**: Stay updated immediately when application statuses shift or new jobs match your preferences.

### 🛡️ Admin Features
*   **Interactive Metrics**: Visual breakdown of total jobs, active candidates, applications, and pending action items.
*   **Job Management**: Complete CRUD operations for jobs (creating, editing, deleting, and active/inactive toggles).
*   **Applicant Tracker**: Grid and list views of all applications, with quick actions to shortlist or reject candidates.
*   **Real-time Push Notifications**: Real-time notifications powered by Pusher.
*   **Peer Admin Approvals**: Multi-tenant admin hierarchy where new admin accounts must be verified and approved by an existing super administrator before gaining dashboard access.

---

## 📂 Project Structure

```text
job_portal/
├── admin/
│   └── approve_admins.php    # Admin approval screen (PHP/CSS)
├── api/
│   ├── admin_approve.php     # REST API for super-admin verification
│   ├── applications.php      # REST API for job applications
│   ├── auth.php              # REST API for login, logout, and registration
│   ├── db.php                # Database helper (PDO adapter)
│   ├── fix_database.php      # Migration script for missing columns
│   ├── jobs.php              # REST API for job listings & CRUD
│   ├── notifications.php     # REST API for user notifications
│   ├── profile.php           # REST API for profile read/write
│   └── pusher.php            # Real-time event notifications helper
├── auth/                     # Frontend authentication routines
├── includes/
│   ├── auth.php              # Shared session validation & credentials
│   ├── db.php                # Database helper (mysqli adapter)
│   ├── footer.php            # Common footer layout
│   ├── functions.php         # Global utility & sanitization helpers
│   └── header.php            # Common header configuration
├── public/
│   ├── assets/
│   │   ├── css/
│   │   │   ├── admin.css     # Styling for administration layouts
│   │   │   ├── dashboard.css # Styling for client dashboards
│   │   │   └── style.css     # Global stylesheets and CSS tokens
│   │   └── js/
│   │       ├── admin.js      # Admin interactive JS actions
│   │       └── main.js       # Client core utilities
│   ├── admin_dashboard.php   # Main administrator panel
│   ├── admin_login.php       # Admin login screen
│   ├── admin_register.php    # Admin registration request screen
│   ├── candidate_dashboard.php # Candidate dashboard panel
│   ├── candidate_login.php   # Candidate login screen
│   ├── candidate_register.php # Candidate register screen
│   ├── index.html            # Main public landing page
│   ├── logout.php            # Logout controller
│   ├── manage_jobs.php       # Job post management page
│   ├── profile.php           # Candidate profile view
│   └── upload_resume.php     # Resume file upload handler
├── setup/
│   └── create_admin.php      # One-time super admin account seeding
└── sql/
    ├── schema.sql            # Simple database layout (ID-based)
    ├── job_portal_schema.sql # Complex database layout (prefixed-keys)
    └── seed.sql              # Core seed data
```

---

## 🗄️ Database Configurations & Schema Discrepancy

This repository contains two database helper files and two separate database schema options.

### 1. Connection Drivers
*   **API Directory (`api/db.php`)**: Uses **PDO** for secure prepared statements in JSON API requests.
*   **Includes Directory (`includes/db.php`)**: Uses **mysqli** for traditional PHP pages.

Ensure both configuration files are modified to match your local MySQL credentials:
```php
// In includes/db.php and api/db.php:
$host = "localhost";
$user = "root";
$pass = "YOUR_PASSWORD"; // Update with your MySQL password
$db   = "job_portal";
```

### 2. Schema Selection
*   **Detailed Prefixed Schema (`sql/job_portal_schema.sql`)**: 
    Uses specific key structures like `user_id` (primary key for `users`), `job_id` (primary key for `jobs`), and `application_id` (primary key for `applications`). **This is the recommended schema** as it matches the schema expectations in traditional pages (e.g., `public/admin_dashboard.php` and `admin/approve_admins.php`).
*   **Simple Schema (`sql/schema.sql`)**: 
    Uses unified `id` primary keys across all tables.

> [!NOTE]  
> The frontend scripts (such as `candidate_dashboard.php` and `api/jobs.php`) are built with fallback logic (`j.id || j.job_id`) to maintain compatibility with both database structures. However, for a fully working dashboard out-of-the-box, import `job_portal_schema.sql`.

---

## 🛠️ Installation & Setup

1.  **Clone the Repository**:
    Place the project folder inside your local web server's root directory (e.g., `C:/xampp/htdocs/job_portal` or `/var/www/html/job_portal`).

2.  **Start MySQL & Web Server**:
    Ensure Apache and MySQL services are running (e.g., via XAMPP Control Panel, WampServer, or system services).

3.  **Setup Database**:
    *   Open phpMyAdmin or your database manager client.
    *   Create a new database named `job_portal`.
    *   Import the SQL schema file `sql/job_portal_schema.sql`.
    *   *(Optional)* Import `sql/seed.sql` to populate default initial items.

4.  **Configure Database Connections**:
    *   Update database connection parameters in `includes/db.php` and `api/db.php` with your database user credentials.

5.  **Run Schema Fix Tool**:
    Open your browser and navigate to `http://localhost/job_portal/api/fix_database.php`. This will audit your database schema and automatically ensure required columns (such as admin status fields) are set up.

6.  **Create Initial Administrator**:
    *   Run `http://localhost/job_portal/setup/create_admin.php` in your browser.
    *   This will automatically seed a master administrator account:
        *   **Email**: `admin@jobfind.com`
        *   **Password**: `admin123`
    *   *Security Warning*: Once setup is complete, delete the `setup/create_admin.php` script from the server for security.

---

## 📡 REST API Reference

JobFind uses REST JSON endpoints located in the `/api` directory for all AJAX dashboard routines:

| Endpoint | Method | Action Query | Description |
| :--- | :--- | :--- | :--- |
| **`api/auth.php`** | `POST` | `register` | Registers a new candidate account |
| **`api/auth.php`** | `POST` | `admin_register` | Submits a new admin request (starts as `pending`) |
| **`api/auth.php`** | `POST` | `login` | Standard account login |
| **`api/auth.php`** | `GET` | `me` | Retrieves the currently active user session details |
| **`api/jobs.php`** | `GET` | `list` | Lists all jobs (supports search queries `q`, `location`, `category`) |
| **`api/jobs.php`** | `POST` | `create` | Creates a new job posting (admin privileges required) |
| **`api/applications.php`** | `POST` | `apply` | Candidate submits application to a job post |
| **`api/applications.php`** | `GET` | `list` | Fetches applications (lists candidate's own, or all for admin) |
| **`api/notifications.php`** | `GET` | `list` | Lists user's alerts and application status change messages |

---

## 🔔 Real-time Integration (Pusher)

Real-time notifications (such as alert updates when new jobs are created or status changes occur) are wired through Pusher.
If you wish to configure live notifications, update the credentials inside `api/pusher.php`:

```php
// api/pusher.php
$app_id = 'YOUR_APP_ID';
$key = 'YOUR_APP_KEY';
$secret = 'YOUR_APP_SECRET';
$cluster = 'YOUR_CLUSTER';
```

---

## 🔒 Security Best Practices
*   **Password Hashing**: Passwords are securely hashed using `PASSWORD_DEFAULT` (bcrypt) inside PHP before insertion.
*   **SQL Injection Prevention**: Connection variables use parameterized inputs and prepared statements for all dynamic user input.
*   **Admin Isolation**: Standard candidates cannot access administrative views; a session-level check enforces roles before executing admin CRUD actions.
*   **Sanitization**: User input is filtered using HTML entity conversion to prevent Cross-Site Scripting (XSS).
