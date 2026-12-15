CREATE DATABASE IF NOT EXISTS university
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE university;

CREATE TABLE IF NOT EXISTS student (
    student_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    age TINYINT UNSIGNED NOT NULL,
    gender VARCHAR(30) NOT NULL,
    department VARCHAR(120) NOT NULL,
    email VARCHAR(254) NOT NULL,
    phone VARCHAR(30) NOT NULL,
    city VARCHAR(100) NOT NULL,
    admission_date DATE NOT NULL,
    PRIMARY KEY (student_id),
    UNIQUE KEY uq_student_email (email)
);

INSERT INTO student
    (first_name, last_name, age, gender, department, email, phone, city, admission_date)
VALUES
    ('Atul', 'Kamble', 21, 'Male', 'Computer Science', 'atul@example.com', '9000000001', 'Pune', '2024-07-15'),
    ('Ravi', 'Sharma', 22, 'Male', 'Information Technology', 'ravi@example.com', '9000000002', 'Mumbai', '2023-07-15'),
    ('Sneha', 'Patil', 21, 'Female', 'Computer Science', 'sneha@example.com', '9000000003', 'Nashik', '2024-07-15');
