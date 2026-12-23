# AIRVAULT — Airline Management System

A role-based web application for managing airline operations, aircraft records, flight schedules, maintenance activities, notifications, and employee accounts through a centralized platform.

![PHP](https://img.shields.io/badge/PHP-Backend-777BB4?logo=php&logoColor=white) ![MySQL](https://img.shields.io/badge/MySQL-Database-4479A1?logo=mysql&logoColor=white) ![Bootstrap](https://img.shields.io/badge/Bootstrap-5-7952B3?logo=bootstrap&logoColor=white)

## Overview

AIRVAULT provides a unified interface for airline personnel to manage operational information while enforcing role-based access to administrative and operational functions. The application focuses on internal airline management rather than passenger reservations or ticket sales.

## Core Features

| Module | Functionality |
| --- | --- |
| Administration | System overview, employee account management, account activation and deactivation, password resets |
| Aircraft Management | Aircraft records, registration details, capacity, operational status, search and filtering |
| Flight Management | Flight schedules, aircraft assignments, departure and arrival information, flight status |
| Maintenance Management | Issue reporting, priority levels, technician assignments, status tracking and resolution notes |
| Notifications | Role-based notifications for aircraft, flights, and maintenance updates, with read and unread status |
| Account Management | Authentication, role-based navigation, personal password changes and logout |

## Roles and Permissions

| Capability | Admin | Operations Staff | Maintenance Staff |
| --- | --- | --- | --- |
| Access role-specific dashboard | Yes | Yes | Yes |
| View aircraft and flights | Yes | Yes | Yes |
| Manage aircraft and flights | Yes | Yes | No |
| View and report maintenance issues | Yes | Yes | Yes |
| Update maintenance records | Yes | No | Assigned records only |
| Delete maintenance records | Yes | No | No |
| Manage employee accounts | Yes | No | No |
| Receive notifications | Yes | Yes | Yes |
| Change own password | Yes | Yes | Yes |

## Security Design

- **Authentication:** active-account verification and PHP password verification.
- **Password storage:** salted password hashes generated with `password_hash()`; plaintext passwords are not stored.
- **Role-based access control (RBAC):** server-side authorization checks on protected pages.
- **SQL injection mitigation:** PDO prepared statements for parameterized database queries.
- **XSS mitigation:** HTML output encoding using `htmlspecialchars()`.
- **CSRF protection:** session-bound tokens for state-changing requests, password changes, login and logout.
- **Session management:** session ID regeneration, 15-minute inactivity timeout, eight-hour maximum session lifetime, and HttpOnly/SameSite cookie settings. Secure cookies are enabled when HTTPS is detected.
- **Session revalidation:** protected requests check current account status, role and password fingerprint against the database.
- **Data integrity:** validation, foreign keys and application-level checks to prevent deletion of employee accounts associated with operational records.

These controls are intended to reduce common web application risks; they do not constitute a comprehensive security audit or production security guarantee.

## Technology Stack

| Layer | Technology |
| --- | --- |
| Frontend | HTML5, CSS3, JavaScript, Bootstrap 5, Bootstrap Icons |
| Backend | PHP, PDO |
| Database | MySQL / compatible MariaDB |
| Local development | Apache, XAMPP |
| Version control | Git, GitHub |

## Database Design

The database schema is provided in `airline_system.sql`. It defines five core tables without distributing real employee credentials.

| Table | Purpose |
| --- | --- |
| `users` | Employee identities, password hashes, roles and account status |
| `aircraft` | Aircraft registration, manufacturer, model, capacity and status |
| `flights` | Flight schedules, assigned aircraft and creator references |
| `maintenance` | Maintenance issues, priorities, assignments and resolution records |
| `notifications` | User notifications, messages, read status and timestamps |

The database relationships include:

```mermaid
erDiagram
    USERS ||--o{ FLIGHTS : creates
    AIRCRAFT ||--o{ FLIGHTS : assigned_to
    AIRCRAFT ||--o{ MAINTENANCE : requires
    USERS ||--o{ MAINTENANCE : reports
    USERS ||--o{ MAINTENANCE : assigned_to
    USERS ||--o{ NOTIFICATIONS : receives
```

The diagram shows the principal relationships; user references in flight and maintenance records may be nullable in the SQL schema.

## Project Structure

```text
airline-management-system/
├── admin/
│   ├── dashboard.php
│   └── users/
├── operations/
│   ├── index.php
│   ├── aircraft/
│   └── flights/
├── maintenance/
│   ├── index.php
│   ├── create.php
│   ├── edit.php
│   ├── details.php
│   └── delete.php
├── notifications/
│   ├── index.php
│   └── mark_read.php
├── includes/
│   ├── auth.php
│   ├── notifications.php
│   ├── header.php
│   ├── footer.php
│   ├── sidebar.php
│   └── navbar.php
├── assets/
│   ├── css/
│   └── js/
├── config/
│   └── db.example.php
├── airline_system.sql
├── index.php
├── login.php
├── logout.php
├── change_password.php
└── README.md
```

## Getting Started

### Prerequisites

- PHP 8.x with PDO MySQL enabled
- MySQL or compatible MariaDB
- Apache or XAMPP
- Git (optional if downloading the repository as a ZIP)
- Internet access for Bootstrap CDN assets

### 1. Download the project

Clone the repository:

```bash
git clone https://github.com/r0xfa03/airline-management-system.git
```

Alternatively, download the project as a ZIP file and extract it.

Place the project directory inside XAMPP's `htdocs` directory and start Apache and MySQL.

### 2. Import the database

Open:

```text
http://localhost/phpmyadmin
```

Select **Import** and import `airline_system.sql`.

The script creates the `airline_management_system` database and its core tables.

### 3. Create the Notifications table

If the database already exists, execute the following SQL statement in the database's SQL tab to create the notifications table:

```sql
CREATE TABLE IF NOT EXISTS notifications (
    notification_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    title VARCHAR(150) NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_notifications_user
        FOREIGN KEY (user_id)
        REFERENCES users(user_id)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    INDEX idx_notifications_user_read (user_id, is_read),
    INDEX idx_notifications_created_at (created_at)
) ENGINE=InnoDB;
```

Make sure the `users` table exists before creating the notifications table.

### 4. Configure the database connection

Create `config/db.php` locally if it is not included.

Configure it with your own database credentials:

```php
<?php
$host = 'localhost';
$dbname = 'airline_management_system';
$username = 'YOUR_DB_USERNAME';
$password = 'YOUR_DB_PASSWORD';

$conn = new PDO(
    "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
    $username,
    $password,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);
```

Do not commit real database credentials to a public repository.

### 5. Create the initial administrator

The SQL schema does not seed an administrator account.

For a fresh installation, generate a password hash locally using PHP's `password_hash($password, PASSWORD_DEFAULT)` and insert an administrator record through your local database administration interface.

Set `role` to `Admin`, `is_active` to `1`, and provide a unique username and email.

Store only the generated hash in `password_hash`.

Use a strong, unique password and do not publish the account credentials.

Once signed in, the administrator can create additional employee accounts through User Management.

### 6. Launch AIRVAULT

Open:

```text
http://localhost/airline-management-system/
```

Adjust the URL if your local project folder has a different name.

## Screenshots

Add sanitized screenshots to a `screenshots/` directory and uncomment the relevant image links below.

### Login

Secure sign-in interface for authorized airline personnel.

<!-- ![Login](screenshots/login.png) -->

### Administrator Dashboard

Central overview of airline operations and system information.

<!-- ![Admin Dashboard](screenshots/admin-dashboard.png) -->

### User Management

Employee accounts, roles, account status, and administrative actions.

<!-- ![User Management](screenshots/user-management.png) -->

### Aircraft and Flight Management

Operational aircraft records and flight scheduling interfaces.

<!-- ![Aircraft Management](screenshots/aircraft.png) -->
<!-- ![Flight Management](screenshots/flights.png) -->

### Maintenance Management

Maintenance issue reporting, assignments and progress tracking.

<!-- ![Maintenance Management](screenshots/maintenance.png) -->

### Notifications

Role-based notifications for relevant airline operations and maintenance updates.

<!-- ![Notifications](screenshots/notifications.png) -->

## Development Team

- **Rahaf Mohammad Mahmoud Al-Hanafi** — Administration, user management, authentication and session security
- **Hala Mohammed Khaled Salahat** — Aircraft and flight operations, notifications
- **Sujood Mohammed Kalil Al Hroub** — Maintenance management

## Future Improvements

- Centralized audit logging for administrative actions
- Login rate limiting and additional authentication controls
- Automated functional and security testing
- Enhanced reporting and operational analytics
- Production deployment with HTTPS and environment-based configuration

---

**AIRVAULT** · Airline Operations Management Platform
