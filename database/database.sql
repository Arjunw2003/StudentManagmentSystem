-- Table Created:  roles, permission , users, role_permissions	, user_permissions	, courses, students	Student Records, activity_logs, refresh_tokens

Admin Login
email = admin@gmail.com;
password = Admin@123;

-- 1 table  Roles


CREATE TABLE roles (

    id INT AUTO_INCREMENT PRIMARY KEY,

    role_name VARCHAR(50) NOT NULL UNIQUE,

    description VARCHAR(255),

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP

) ENGINE=InnoDB;


INSERT INTO roles (role_name, description)
VALUES
('Admin', 'Full system access'),
('Staff', 'Manage students based on permissions'),
('Viewer', 'Read only student access');



--2 Permission Table


CREATE TABLE permissions (

    id INT AUTO_INCREMENT PRIMARY KEY,

    permission_name VARCHAR(100) NOT NULL UNIQUE,

    description VARCHAR(255),

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP

) ENGINE=InnoDB;



INSERT INTO permissions
(permission_name, description)
VALUES

('student.create', 'Create new student'),

('student.view', 'View student records'),

('student.update', 'Update student details'),

('student.delete', 'Delete student records'),

('user.create', 'Create staff users'),

('user.view', 'View staff users'),

('user.update', 'Update staff users'),

('user.delete', 'Delete staff users'),

('role.manage', 'Manage user roles'),

('permission.manage', 'Assign and revoke permissions'),

('report.view', 'View system reports');


-- 3 User Table

CREATE TABLE users (

    id INT AUTO_INCREMENT PRIMARY KEY,

    role_id INT NOT NULL,

    name VARCHAR(100) NOT NULL,

    email VARCHAR(150) NOT NULL UNIQUE,

    password VARCHAR(255) NOT NULL,

    status ENUM('Active', 'Inactive')
    DEFAULT 'Active',

    created_at TIMESTAMP
    DEFAULT CURRENT_TIMESTAMP,

    updated_at TIMESTAMP
    DEFAULT CURRENT_TIMESTAMP
    ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_users_roles
    FOREIGN KEY (role_id)
    REFERENCES roles(id)

    ON UPDATE CASCADE
    ON DELETE RESTRICT

) ENGINE=InnoDB;



-- 4 Role Permission

CREATE TABLE role_permissions (

    role_id INT NOT NULL,

    permission_id INT NOT NULL,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (role_id, permission_id),

    CONSTRAINT fk_rp_role
    FOREIGN KEY (role_id)
    REFERENCES roles(id)
    ON DELETE CASCADE
    ON UPDATE CASCADE,

    CONSTRAINT fk_rp_permission
    FOREIGN KEY (permission_id)
    REFERENCES permissions(id)
    ON DELETE CASCADE
    ON UPDATE CASCADE

) ENGINE=InnoDB;


-- 5 User_permission


CREATE TABLE user_permissions (

    id INT AUTO_INCREMENT PRIMARY KEY,

    user_id INT NOT NULL,

    permission_id INT NOT NULL,

    effect ENUM('allow', 'deny') NOT NULL,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ON UPDATE CURRENT_TIMESTAMP,

    UNIQUE KEY unique_user_permission (
        user_id,
        permission_id
    ),

    CONSTRAINT fk_up_user
    FOREIGN KEY (user_id)
    REFERENCES users(id)
    ON DELETE CASCADE
    ON UPDATE CASCADE,

    CONSTRAINT fk_up_permission
    FOREIGN KEY (permission_id)
    REFERENCES permissions(id)
    ON DELETE CASCADE
    ON UPDATE CASCADE

) ENGINE=InnoDB;


-- 6 Course Table


CREATE TABLE courses (

    id INT AUTO_INCREMENT PRIMARY KEY,

    course_name VARCHAR(100) NOT NULL UNIQUE,

    course_code VARCHAR(30) NOT NULL UNIQUE,

    description TEXT,

    status ENUM('Active', 'Inactive')
    DEFAULT 'Active',

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ON UPDATE CURRENT_TIMESTAMP

) ENGINE=InnoDB;


--7 Student Table

CREATE TABLE students (
    id INT AUTO_INCREMENT PRIMARY KEY,

    course_id INT NOT NULL,
    created_by INT NULL,

    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,

    email VARCHAR(150) NOT NULL UNIQUE,
    phone VARCHAR(20),

    gender ENUM('Male', 'Female', 'Other'),

    dob DATE,
    address TEXT,

    photo VARCHAR(255),

    status ENUM('Active', 'Inactive') DEFAULT 'Active',

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_students_course
    FOREIGN KEY (course_id)
    REFERENCES courses(id)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

    CONSTRAINT fk_students_user
    FOREIGN KEY (created_by)
    REFERENCES users(id)
    ON UPDATE CASCADE
    ON DELETE SET NULL

) ENGINE=InnoDB;


--8 Activity Logs Table

CREATE TABLE activity_logs (

    id INT AUTO_INCREMENT PRIMARY KEY,

    user_id INT NULL,

    action VARCHAR(100) NOT NULL,

    description TEXT,

    ip_address VARCHAR(45),

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_activity_user
    FOREIGN KEY (user_id)
    REFERENCES users(id)
    ON UPDATE CASCADE
    ON DELETE SET NULL

) ENGINE=InnoDB;

INSERT INTO activity_logs
(user_id, action, description, ip_address)
VALUES
(1, 'STUDENT_CREATE', 'Admin created a new student', '127.0.0.1');


-- 9 Refressh token

CREATE TABLE refresh_tokens (

    id INT AUTO_INCREMENT PRIMARY KEY,

    user_id INT NOT NULL,

    token_hash CHAR(64) NOT NULL UNIQUE,

    expires_at DATETIME NOT NULL,

    revoked_at DATETIME NULL,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_refresh_user
    FOREIGN KEY (user_id)
    REFERENCES users(id)
    ON UPDATE CASCADE
    ON DELETE CASCADE

) ENGINE=InnoDB;