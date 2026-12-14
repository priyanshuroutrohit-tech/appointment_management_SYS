USE medibook_db;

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
(23, 'Dr. Farah Khan', 'farah.khan@medibook.local', '$2y$10$80IZVfszbJp.NRF1TrmJruFg0FNyGfdeHUSJVmcSXEr8L24VWz5lq', 'doctor')
ON DUPLICATE KEY UPDATE
name = VALUES(name),
email = VALUES(email),
password = VALUES(password),
role = VALUES(role),
status = 'active';

INSERT INTO doctors (user_id, department_id, specialization, qualification, experience_years, consultation_fee, bio) VALUES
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
(23, 8, 'Internal Medicine Specialist', 'MBBS, MD Internal Medicine', 14, 750.00, 'Diagnoses and manages complex adult medical conditions.')
ON DUPLICATE KEY UPDATE
department_id = VALUES(department_id),
specialization = VALUES(specialization),
qualification = VALUES(qualification),
experience_years = VALUES(experience_years),
consultation_fee = VALUES(consultation_fee),
bio = VALUES(bio),
status = 'active';

INSERT IGNORE INTO doctor_schedules (doctor_id, day_of_week, start_time, end_time, slot_duration, break_start, break_end)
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
