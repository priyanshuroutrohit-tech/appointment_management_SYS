CREATE DATABASE IF NOT EXISTS medibook_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE medibook_db;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS reviews;
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS appointments;
DROP TABLE IF EXISTS doctor_leaves;
DROP TABLE IF EXISTS doctor_schedules;
DROP TABLE IF EXISTS doctors;
DROP TABLE IF EXISTS patients;
DROP TABLE IF EXISTS departments;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','doctor','patient') NOT NULL,
    phone VARCHAR(20) DEFAULT NULL,
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB;

CREATE TABLE departments (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL UNIQUE,
    specialization VARCHAR(120) NOT NULL,
    description TEXT,
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB;

CREATE TABLE patients (
    user_id INT UNSIGNED NOT NULL,
    date_of_birth DATE DEFAULT NULL,
    gender ENUM('male','female','other') DEFAULT NULL,
    address TEXT,
    blood_group VARCHAR(5) DEFAULT NULL,
    emergency_contact VARCHAR(20) DEFAULT NULL,
    PRIMARY KEY (user_id),
    CONSTRAINT fk_patients_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE doctors (
    user_id INT UNSIGNED NOT NULL,
    department_id INT UNSIGNED NOT NULL,
    specialization VARCHAR(120) NOT NULL,
    qualification VARCHAR(150) DEFAULT NULL,
    experience_years SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    consultation_fee DECIMAL(10,2) NOT NULL DEFAULT 0,
    bio TEXT,
    profile_image VARCHAR(255) DEFAULT NULL,
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    PRIMARY KEY (user_id),
    CONSTRAINT fk_doctors_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_doctors_department FOREIGN KEY (department_id) REFERENCES departments(id)
) ENGINE=InnoDB;

CREATE TABLE doctor_schedules (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    doctor_id INT UNSIGNED NOT NULL,
    day_of_week ENUM('Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday') NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    slot_duration SMALLINT UNSIGNED NOT NULL DEFAULT 30,
    break_start TIME DEFAULT NULL,
    break_end TIME DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY unique_doctor_day (doctor_id, day_of_week),
    CONSTRAINT fk_schedule_doctor FOREIGN KEY (doctor_id) REFERENCES doctors(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE doctor_leaves (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    doctor_id INT UNSIGNED NOT NULL,
    leave_date DATE NOT NULL,
    reason VARCHAR(255) DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY unique_doctor_leave (doctor_id, leave_date),
    CONSTRAINT fk_leave_doctor FOREIGN KEY (doctor_id) REFERENCES doctors(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE appointments (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    patient_id INT UNSIGNED NOT NULL,
    doctor_id INT UNSIGNED NOT NULL,
    appointment_date DATE NOT NULL,
    appointment_time TIME NOT NULL,
    reason TEXT NOT NULL,
    status ENUM('pending','approved','rejected','cancelled','completed') NOT NULL DEFAULT 'pending',
    doctor_notes TEXT,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY unique_booking (doctor_id, appointment_date, appointment_time),
    CONSTRAINT fk_appointments_patient FOREIGN KEY (patient_id) REFERENCES patients(user_id),
    CONSTRAINT fk_appointments_doctor FOREIGN KEY (doctor_id) REFERENCES doctors(user_id)
) ENGINE=InnoDB;

CREATE TABLE notifications (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    appointment_id INT UNSIGNED DEFAULT NULL,
    channel ENUM('email','sms') NOT NULL,
    type VARCHAR(50) NOT NULL,
    message VARCHAR(500) NOT NULL,
    delivery_key VARCHAR(190) NOT NULL,
    status ENUM('pending','sent','failed','dry_run') NOT NULL DEFAULT 'pending',
    error_message TEXT,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    sent_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY unique_delivery_key (delivery_key),
    CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_notifications_appointment FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE reviews (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    patient_id INT UNSIGNED NOT NULL,
    doctor_id INT UNSIGNED NOT NULL,
    appointment_id INT UNSIGNED NOT NULL,
    rating TINYINT UNSIGNED NOT NULL,
    comment TEXT,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY unique_appointment_review (appointment_id),
    CONSTRAINT fk_reviews_patient FOREIGN KEY (patient_id) REFERENCES patients(user_id),
    CONSTRAINT fk_reviews_doctor FOREIGN KEY (doctor_id) REFERENCES doctors(user_id),
    CONSTRAINT fk_reviews_appointment FOREIGN KEY (appointment_id) REFERENCES appointments(id)
) ENGINE=InnoDB;

INSERT INTO departments (name, specialization, description) VALUES
('Cardiology', 'Heart Specialist', 'Heart and cardiovascular care'),
('Neurology', 'Brain Specialist', 'Brain and nervous system care'),
('Orthopedics', 'Bone Specialist', 'Bone, joint and mobility care'),
('Dermatology', 'Skin Specialist', 'Skin, hair and nail care'),
('Pediatrics', 'Child Specialist', 'Healthcare for infants and children'),
('Gynecology', 'Women''s Health', 'Women''s reproductive healthcare'),
('Dentistry', 'Dental Specialist', 'Dental and oral healthcare'),
('General Medicine', 'General Physician', 'Primary and general healthcare');

INSERT INTO users (name, email, password, role) VALUES
('System Admin', 'admin@medibook.local', '$2y$10$UcEl8p7wTDGyM6ghyjHGU./0PChJUdR5inw8S0GYITzWKU8ycopOC', 'admin'),
('Dr. Rahul Sharma', 'doctor@medibook.local', '$2y$10$80IZVfszbJp.NRF1TrmJruFg0FNyGfdeHUSJVmcSXEr8L24VWz5lq', 'doctor'),
('Patient Demo', 'patient@medibook.local', '$2y$10$.hrDpxcKu2C4UWa303zgHOY4.0RjiCNAxgQ2qAbFb6QK4ogIgNXRy', 'patient');

INSERT INTO users (id, name, email, password, role) VALUES
(4, 'Dr. Aisha Kapoor', 'aisha.kapoor@medibook.local', '$2y$10$80IZVfszbJp.NRF1TrmJruFg0FNyGfdeHUSJVmcSXEr8L24VWz5lq', 'doctor'),
(5, 'Dr. Vikram Mehta', 'vikram.mehta@medibook.local', '$2y$10$80IZVfszbJp.NRF1TrmJruFg0FNyGfdeHUSJVmcSXEr8L24VWz5lq', 'doctor'),
(6, 'Dr. Neha Rao', 'neha.rao@medibook.local', '$2y$10$80IZVfszbJp.NRF1TrmJruFg0FNyGfdeHUSJVmcSXEr8L24VWz5lq', 'doctor'),
(7, 'Dr. Arjun Nair', 'arjun.nair@medibook.local', '$2y$10$80IZVfszbJp.NRF1TrmJruFg0FNyGfdeHUSJVmcSXEr8L24VWz5lq', 'doctor'),
(8, 'Dr. Priya Menon', 'priya.menon@medibook.local', '$2y$10$80IZVfszbJp.NRF1TrmJruFg0FNyGfdeHUSJVmcSXEr8L24VWz5lq', 'doctor'),
(9, 'Dr. Sanjay Iyer', 'sanjay.iyer@medibook.local', '$2y$10$80IZVfszbJp.NRF1TrmJruFg0FNyGfdeHUSJVmcSXEr8L24VWz5lq', 'doctor'),
(10, 'Dr. Amit Verma', 'amit.verma@medibook.local', '$2y$10$80IZVfszbJp.NRF1TrmJruFg0FNyGfdeHUSJVmcSXEr8L24VWz5lq', 'doctor'),
(11, 'Dr. Kavya Singh', 'kavya.singh@medibook.local', '$2y$10$80IZVfszbJp.NRF1TrmJruFg0FNyGfdeHUSJVmcSXEr8L24VWz5lq', 'doctor'),
(12, 'Dr. Rohan Patel', 'rohan.patel@medibook.local', '$2y$10$80IZVfszbJp.NRF1TrmJruFg0FNyGfdeHUSJVmcSXEr8L24VWz5lq', 'doctor'),
(13, 'Dr. Sneha Gupta', 'sneha.gupta@medibook.local', '$2y$10$80IZVfszbJp.NRF1TrmJruFg0FNyGfdeHUSJVmcSXEr8L24VWz5lq', 'doctor'),
(14, 'Dr. Karan Bhatia', 'karan.bhatia@medibook.local', '$2y$10$80IZVfszbJp.NRF1TrmJruFg0FNyGfdeHUSJVmcSXEr8L24VWz5lq', 'doctor'),
(15, 'Dr. Ananya Das', 'ananya.das@medibook.local', '$2y$10$80IZVfszbJp.NRF1TrmJruFg0FNyGfdeHUSJVmcSXEr8L24VWz5lq', 'doctor'),
(16, 'Dr. Manoj Kumar', 'manoj.kumar@medibook.local', '$2y$10$80IZVfszbJp.NRF1TrmJruFg0FNyGfdeHUSJVmcSXEr8L24VWz5lq', 'doctor'),
(17, 'Dr. Ritu Jain', 'ritu.jain@medibook.local', '$2y$10$80IZVfszbJp.NRF1TrmJruFg0FNyGfdeHUSJVmcSXEr8L24VWz5lq', 'doctor'),
(18, 'Dr. Meera Shah', 'meera.shah@medibook.local', '$2y$10$80IZVfszbJp.NRF1TrmJruFg0FNyGfdeHUSJVmcSXEr8L24VWz5lq', 'doctor'),
(19, 'Dr. Pooja Reddy', 'pooja.reddy@medibook.local', '$2y$10$80IZVfszbJp.NRF1TrmJruFg0FNyGfdeHUSJVmcSXEr8L24VWz5lq', 'doctor'),
(20, 'Dr. Nitin Joshi', 'nitin.joshi@medibook.local', '$2y$10$80IZVfszbJp.NRF1TrmJruFg0FNyGfdeHUSJVmcSXEr8L24VWz5lq', 'doctor'),
(21, 'Dr. Tara Bose', 'tara.bose@medibook.local', '$2y$10$80IZVfszbJp.NRF1TrmJruFg0FNyGfdeHUSJVmcSXEr8L24VWz5lq', 'doctor'),
(22, 'Dr. Suresh Pillai', 'suresh.pillai@medibook.local', '$2y$10$80IZVfszbJp.NRF1TrmJruFg0FNyGfdeHUSJVmcSXEr8L24VWz5lq', 'doctor'),
(23, 'Dr. Farah Khan', 'farah.khan@medibook.local', '$2y$10$80IZVfszbJp.NRF1TrmJruFg0FNyGfdeHUSJVmcSXEr8L24VWz5lq', 'doctor');

INSERT INTO doctors (user_id, department_id, specialization, qualification, experience_years, consultation_fee, bio) VALUES
(2, 1, 'Cardiologist', 'MBBS, MD Cardiology', 12, 800.00, 'Experienced cardiologist providing preventive and advanced heart care.'),
(4, 1, 'Interventional Cardiologist', 'MBBS, DM Cardiology', 14, 950.00, 'Specializes in coronary procedures and complex heart interventions.'),
(5, 1, 'Electrophysiologist', 'MBBS, DM Cardiac Electrophysiology', 11, 900.00, 'Provides diagnosis and treatment for heart rhythm disorders.'),
(6, 1, 'Preventive Cardiologist', 'MBBS, MD Cardiology', 9, 750.00, 'Focuses on heart disease prevention, lifestyle and risk assessment.'),
(7, 2, 'Neurologist', 'MBBS, DM Neurology', 13, 850.00, 'Diagnoses and manages disorders of the brain and nervous system.'),
(8, 2, 'Epilepsy Specialist', 'MBBS, DM Neurology', 10, 800.00, 'Specializes in seizure disorders and long-term epilepsy care.'),
(9, 2, 'Stroke Specialist', 'MBBS, DM Neurology', 15, 1000.00, 'Provides acute and rehabilitation-focused stroke care.'),
(10, 3, 'Orthopedic Surgeon', 'MBBS, MS Orthopedics', 12, 850.00, 'Treats fractures, injuries and orthopedic surgical conditions.'),
(11, 3, 'Sports Medicine Specialist', 'MBBS, MS Orthopedics', 8, 700.00, 'Specializes in sports injuries, rehabilitation and performance care.'),
(12, 3, 'Joint Replacement Specialist', 'MBBS, DNB Orthopedics', 16, 1100.00, 'Provides hip and knee replacement and advanced joint care.'),
(13, 4, 'Dermatologist', 'MBBS, MD Dermatology', 10, 650.00, 'Provides medical care for skin, hair and nail conditions.'),
(14, 4, 'Cosmetic Dermatologist', 'MBBS, MD Dermatology', 9, 800.00, 'Specializes in skin rejuvenation and cosmetic dermatology.'),
(15, 5, 'Pediatrician', 'MBBS, MD Pediatrics', 11, 650.00, 'Provides comprehensive healthcare for infants, children and adolescents.'),
(16, 5, 'Neonatologist', 'MBBS, DM Neonatology', 14, 950.00, 'Specializes in the care of newborns and premature infants.'),
(17, 5, 'Pediatric Neurologist', 'MBBS, DM Pediatric Neurology', 12, 900.00, 'Treats neurological disorders affecting children.'),
(18, 6, 'Gynecologist', 'MBBS, MS Obstetrics and Gynecology', 13, 750.00, 'Provides preventive, diagnostic and treatment care for women.'),
(19, 6, 'Obstetrician', 'MBBS, MD Obstetrics and Gynecology', 15, 900.00, 'Specializes in pregnancy care, delivery and maternal health.'),
(20, 7, 'Dentist', 'BDS, MDS Conservative Dentistry', 8, 500.00, 'Provides routine dental care, fillings and restorative treatment.'),
(21, 7, 'Orthodontist', 'BDS, MDS Orthodontics', 11, 700.00, 'Specializes in braces, aligners and teeth alignment.'),
(22, 8, 'General Physician', 'MBBS, MD General Medicine', 12, 500.00, 'Provides primary care and management of common health conditions.'),
(23, 8, 'Internal Medicine Specialist', 'MBBS, MD Internal Medicine', 14, 750.00, 'Diagnoses and manages complex adult medical conditions.');

INSERT INTO patients (user_id, gender, address) VALUES
(3, 'other', 'Demo patient address');

INSERT INTO doctor_schedules (doctor_id, day_of_week, start_time, end_time, slot_duration, break_start, break_end) VALUES
(2, 'Monday', '09:00:00', '17:00:00', 30, '13:00:00', '14:00:00'),
(2, 'Tuesday', '09:00:00', '17:00:00', 30, '13:00:00', '14:00:00'),
(2, 'Wednesday', '09:00:00', '17:00:00', 30, '13:00:00', '14:00:00'),
(2, 'Thursday', '09:00:00', '17:00:00', 30, '13:00:00', '14:00:00'),
(2, 'Friday', '09:00:00', '17:00:00', 30, '13:00:00', '14:00:00'),
(2, 'Saturday', '09:00:00', '17:00:00', 30, '13:00:00', '14:00:00');

INSERT INTO doctor_schedules (doctor_id, day_of_week, start_time, end_time, slot_duration, break_start, break_end)
SELECT users.id, days.day_of_week, '09:00:00', '17:00:00', 30, '13:00:00', '14:00:00'
FROM users
JOIN (
    SELECT 'Monday' AS day_of_week
    UNION ALL SELECT 'Tuesday'
    UNION ALL SELECT 'Wednesday'
    UNION ALL SELECT 'Thursday'
    UNION ALL SELECT 'Friday'
    UNION ALL SELECT 'Saturday'
) AS days
WHERE users.role = 'doctor' AND users.id BETWEEN 4 AND 23;
