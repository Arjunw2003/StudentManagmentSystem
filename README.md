# Student Management System

A web-based Student Management System developed using Core PHP and MySQL. It provides secure student record management with authentication and Role-Based Access Control (RBAC).

## Technologies Used

- PHP (Core PHP)
- MySQL
- HTML, CSS, Bootstrap
- JavaScript
- MySQLi
- Firebase JWT
- Composer

## Features

- User Login and Logout
- Admin, Staff and Viewer Roles
- Role-Based Access Control (RBAC)
- Permission Management
- Student Management (CRUD)
- User Management (CRUD)
- Student Search and Filtering
- Student Photo Upload
- Access Control and Dashboard

## Security Features

- **Password Hashing:** `password_hash()` and `password_verify()`.
- **JWT Authentication:** Secure token-based authentication.
- **HTTP-Only Cookies:** Protects authentication tokens from JavaScript access.
- **RBAC:** Restricts access according to user roles.
- **Permission Validation:** Checks role-based and user-specific permissions.
- **CSRF Protection:** Protects forms against unauthorized submissions.
- **Prepared Statements:** Helps prevent SQL Injection.
- **Input Validation:** Validates user input.
- **File Upload Validation:** Checks file type and size.
- **Token Revocation:** Revokes tokens during logout.
- **Environment Variables:** Stores sensitive configuration in `.env`.

## Project Structure

```text
StudentManagementSystem/
│
├── admin/
│   ├── dashboard.php
│   ├── students/
│   │   ├── index.php
│   │   ├── create.php
│   │   ├── view.php
│   │   ├── edit.php
│   │   └── delete.php
│   ├── users/
│   └── permissions/
│
├── staff/
│   └── dashboard.php
│
├── viewer/
│   └── dashboard.php
│
├── auth/
│   ├── login.php
│   └── logout.php
│
├── config/
│   ├── database.php
│   └── jwt_config.php
│
├── core/
│   ├── Auth.php
│   └── CSRF.php
│
├── functions/
│   ├── auth_functions.php
│   ├── permission_functions.php
│   └── validation.php
│
├── includes/
│   └── sidebar.php
│
├── assets/
│   ├── css/
│   └── js/
│
├── database/
│   └── database.sql
│
├── errors/
│   └── 403.php
│
├── uploads/
│   └── student_photos/
│
├── .env.example
├── .gitignore
├── composer.json
├── composer.lock
└── README.md
```

## User Roles

- **Admin:** Full system access and permission management.
- **Staff:** Access to assigned student management features.
- **Viewer:** Read-only access according to assigned permissions.

## Installation & Setup

1. Clone the repository:

```bash
git clone https://github.com/your-username/StudentManagementSystem.git
```

2. Move the project into the XAMPP `htdocs` folder.

3. Create a MySQL database:

```text
student_management_system
```

4. Import `database/database.sql` using phpMyAdmin.

5. Install Composer dependencies:

```bash
composer install
```

6. Create a `.env` file using `.env.example` and configure database credentials and JWT secret.

7. Start Apache and MySQL from XAMPP.

## Run Project

```text
http://localhost/InternshipTask/StudentManagementSystem/
```

## Learning Outcomes

- Core PHP and MySQL Development
- Authentication and Authorization
- Role-Based Access Control (RBAC)
- CRUD Operations
- Database Connectivity
- Secure Form Handling
- Git and GitHub
