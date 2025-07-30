-- Care+ (MediCare+) Database Schema
CREATE DATABASE IF NOT EXISTS careplus_db;
USE careplus_db;

-- Drop existing tables if they exist
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS emergency_alerts;
DROP TABLE IF EXISTS prescriptions;
DROP TABLE IF EXISTS health_records;
DROP TABLE IF EXISTS appointments;
DROP TABLE IF EXISTS patients;
DROP TABLE IF EXISTS nurses;
DROP TABLE IF EXISTS doctors;
DROP TABLE IF EXISTS hosts;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS system_logs;

-- Users table
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(20),
    full_name VARCHAR(100) NOT NULL,
    role ENUM('admin', 'doctor', 'nurse', 'host') NOT NULL,
    status ENUM('active', 'inactive', 'suspended') NOT NULL DEFAULT 'active',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME ON UPDATE CURRENT_TIMESTAMP,
    last_login DATETIME
) ENGINE=InnoDB;

-- Hosts table (Caretakers/Family members)
CREATE TABLE hosts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNIQUE NOT NULL,
    address TEXT,
    emergency_contact VARCHAR(100),
    emergency_phone VARCHAR(20),
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Doctors table
CREATE TABLE doctors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNIQUE NOT NULL,
    specialization VARCHAR(100) NOT NULL,
    license_number VARCHAR(50) UNIQUE NOT NULL,
    experience_years INT,
    availability JSON,
    consultation_fee DECIMAL(10,2),
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Nurses table
CREATE TABLE nurses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNIQUE NOT NULL,
    license_number VARCHAR(50) UNIQUE NOT NULL,
    specialization VARCHAR(100),
    experience_years INT,
    availability JSON,
    hourly_rate DECIMAL(10,2),
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Patients table
CREATE TABLE patients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    host_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    age INT NOT NULL,
    gender ENUM('male', 'female', 'other') NOT NULL,
    blood_group VARCHAR(5),
    medical_history TEXT,
    allergies TEXT,
    current_medications TEXT,
    emergency_contact VARCHAR(100),
    emergency_phone VARCHAR(20),
    status ENUM('active', 'inactive', 'deceased') NOT NULL DEFAULT 'active',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (host_id) REFERENCES hosts(id)
) ENGINE=InnoDB;

-- Appointments table
CREATE TABLE appointments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    doctor_id INT,
    nurse_id INT,
    type ENUM('doctor_visit', 'nurse_visit', 'checkup', 'emergency') NOT NULL,
    appointment_date DATE NOT NULL,
    appointment_time TIME NOT NULL,
    duration INT DEFAULT 30, -- in minutes
    status ENUM('scheduled', 'confirmed', 'completed', 'cancelled', 'no_show') NOT NULL DEFAULT 'scheduled',
    symptoms TEXT,
    notes TEXT,
    created_by INT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(id),
    FOREIGN KEY (doctor_id) REFERENCES doctors(id),
    FOREIGN KEY (nurse_id) REFERENCES nurses(id),
    FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB;

-- Health Records table
CREATE TABLE health_records (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    recorded_by INT NOT NULL,
    visit_date DATE NOT NULL,
    vital_signs JSON,
    symptoms TEXT,
    diagnosis TEXT,
    treatment_notes TEXT,
    status ENUM('normal', 'needs_attention', 'critical') DEFAULT 'normal',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(id),
    FOREIGN KEY (recorded_by) REFERENCES users(id)
) ENGINE=InnoDB;

-- Prescriptions table
CREATE TABLE prescriptions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    doctor_id INT NOT NULL,
    appointment_id INT,
    medications TEXT NOT NULL,
    dosage TEXT NOT NULL,
    duration VARCHAR(100),
    instructions TEXT,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(id),
    FOREIGN KEY (doctor_id) REFERENCES doctors(id),
    FOREIGN KEY (appointment_id) REFERENCES appointments(id)
) ENGINE=InnoDB;

-- Emergency Alerts table
CREATE TABLE emergency_alerts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    triggered_by INT NOT NULL,
    alert_type ENUM('medical', 'ambulance', 'fall', 'medication', 'other') NOT NULL,
    description TEXT,
    location TEXT,
    status ENUM('active', 'responded', 'resolved', 'false_alarm') NOT NULL DEFAULT 'active',
    resolved_by INT,
    resolved_at DATETIME,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(id),
    FOREIGN KEY (triggered_by) REFERENCES users(id),
    FOREIGN KEY (resolved_by) REFERENCES users(id)
) ENGINE=InnoDB;

-- Notifications table
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    type ENUM('emergency', 'appointment', 'prescription', 'patient_update', 'task_assignment') NOT NULL,
    message TEXT NOT NULL,
    reference_id INT,
    read_at DATETIME,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

-- System Logs table
CREATE TABLE system_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    level ENUM('debug', 'info', 'warning', 'error', 'critical') NOT NULL,
    message TEXT NOT NULL,
    context JSON,
    user_id INT,
    ip_address VARCHAR(45),
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

-- Indexes
CREATE INDEX idx_patients_host ON patients(host_id);
CREATE INDEX idx_appointments_patient ON appointments(patient_id);
CREATE INDEX idx_appointments_doctor ON appointments(doctor_id);
CREATE INDEX idx_appointments_nurse ON appointments(nurse_id);
CREATE INDEX idx_appointments_date ON appointments(appointment_date);
CREATE INDEX idx_health_records_patient ON health_records(patient_id);
CREATE INDEX idx_prescriptions_patient ON prescriptions(patient_id);
CREATE INDEX idx_prescriptions_doctor ON prescriptions(doctor_id);
CREATE INDEX idx_emergency_alerts_patient ON emergency_alerts(patient_id);
CREATE INDEX idx_emergency_alerts_status ON emergency_alerts(status);
CREATE INDEX idx_notifications_user ON notifications(user_id);
CREATE INDEX idx_notifications_read ON notifications(read_at);
CREATE INDEX idx_system_logs_level ON system_logs(level);
CREATE INDEX idx_system_logs_created ON system_logs(created_at);

-- Triggers
DELIMITER //

-- Update user's last_login timestamp
CREATE TRIGGER update_last_login
AFTER INSERT ON system_logs
FOR EACH ROW
BEGIN
    IF NEW.message LIKE '%logged in%' THEN
        UPDATE users 
        SET last_login = NEW.created_at 
        WHERE id = NEW.user_id;
    END IF;
END//

-- Create notification for new emergency alert
CREATE TRIGGER emergency_alert_notification
AFTER INSERT ON emergency_alerts
FOR EACH ROW
BEGIN
    -- Get patient name
    DECLARE patient_name VARCHAR(100);
    SELECT name INTO patient_name FROM patients WHERE id = NEW.patient_id;
    
    -- Create notification for all doctors and nurses
    INSERT INTO notifications (user_id, type, message, reference_id, created_at)
    SELECT 
        u.id,
        'emergency',
        CONCAT('Emergency Alert: Patient ', patient_name, ' needs immediate attention'),
        NEW.id,
        NOW()
    FROM users u
    WHERE u.role IN ('doctor', 'nurse') AND u.status = 'active';
    
    -- Create notification for the patient's host
    INSERT INTO notifications (user_id, type, message, reference_id, created_at)
    SELECT 
        h.user_id,
        'emergency',
        CONCAT('Emergency Alert: Patient ', patient_name, ' needs immediate attention'),
        NEW.id,
        NOW()
    FROM patients p
    JOIN hosts h ON p.host_id = h.id
    WHERE p.id = NEW.patient_id;
END//

-- Create notification for new prescription
CREATE TRIGGER prescription_notification
AFTER INSERT ON prescriptions
FOR EACH ROW
BEGIN
    -- Get patient name and host user_id
    DECLARE patient_name VARCHAR(100);
    DECLARE host_user_id INT;
    
    SELECT p.name, h.user_id 
    INTO patient_name, host_user_id
    FROM patients p
    JOIN hosts h ON p.host_id = h.id
    WHERE p.id = NEW.patient_id;
    
    -- Create notification for host
    INSERT INTO notifications (user_id, type, message, reference_id, created_at)
    VALUES (
        host_user_id,
        'prescription',
        CONCAT('New prescription added for ', patient_name),
        NEW.id,
        NOW()
    );
END//

-- Create notification for new appointment
CREATE TRIGGER appointment_notification
AFTER INSERT ON appointments
FOR EACH ROW
BEGIN
    DECLARE patient_name VARCHAR(100);
    SELECT name INTO patient_name FROM patients WHERE id = NEW.patient_id;
    
    -- Notify doctor if it's a doctor appointment
    IF NEW.doctor_id IS NOT NULL THEN
        INSERT INTO notifications (user_id, type, message, reference_id, created_at)
        SELECT 
            u.id,
            'appointment',
            CONCAT('New appointment scheduled with patient ', patient_name),
            NEW.id,
            NOW()
        FROM doctors d
        JOIN users u ON d.user_id = u.id
        WHERE d.id = NEW.doctor_id;
    END IF;
    
    -- Notify nurse if it's a nurse appointment
    IF NEW.nurse_id IS NOT NULL THEN
        INSERT INTO notifications (user_id, type, message, reference_id, created_at)
        SELECT 
            u.id,
            'appointment',
            CONCAT('New appointment scheduled with patient ', patient_name),
            NEW.id,
            NOW()
        FROM nurses n
        JOIN users u ON n.user_id = u.id
        WHERE n.id = NEW.nurse_id;
    END IF;
    
    -- Notify host
    INSERT INTO notifications (user_id, type, message, reference_id, created_at)
    SELECT 
        h.user_id,
        'appointment',
        CONCAT('Appointment scheduled for ', patient_name),
        NEW.id,
        NOW()
    FROM patients p
    JOIN hosts h ON p.host_id = h.id
    WHERE p.id = NEW.patient_id;
END//

DELIMITER ;
    medical_history TEXT,
    emergency_contact VARCHAR(20),
    current_medications TEXT,
    allergies TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (host_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Appointments table
CREATE TABLE appointments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    doctor_id INT DEFAULT NULL,
    nurse_id INT DEFAULT NULL,
    appointment_date DATE NOT NULL,
    appointment_time TIME NOT NULL,
    type ENUM('doctor', 'nurse', 'emergency') NOT NULL,
    symptoms TEXT,
    status ENUM('scheduled', 'completed', 'cancelled', 'rescheduled') DEFAULT 'scheduled',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (nurse_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Health records table
CREATE TABLE health_records (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    recorded_by INT NOT NULL,
    visit_date DATE NOT NULL,
    vital_signs JSON, -- Store BP, temperature, pulse, etc.
    symptoms TEXT,
    diagnosis TEXT,
    treatment_notes TEXT,
    status ENUM('normal', 'critical', 'under_observation') DEFAULT 'normal',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    FOREIGN KEY (recorded_by) REFERENCES users(id) ON DELETE CASCADE
);

-- Prescriptions table
CREATE TABLE prescriptions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    doctor_id INT NOT NULL,
    appointment_id INT,
    medications TEXT NOT NULL,
    dosage TEXT NOT NULL,
    duration VARCHAR(50),
    instructions TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE SET NULL
);

-- Emergency alerts table
CREATE TABLE emergency_alerts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    triggered_by INT NOT NULL,
    alert_type ENUM('medical', 'ambulance', 'critical') NOT NULL,
    description TEXT NOT NULL,
    status ENUM('active', 'resolved', 'cancelled') DEFAULT 'active',
    response_time TIMESTAMP NULL,
    resolved_by INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    FOREIGN KEY (triggered_by) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (resolved_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Visit tracking table
CREATE TABLE visit_tracking (
    id INT AUTO_INCREMENT PRIMARY KEY,
    appointment_id INT NOT NULL,
    staff_id INT NOT NULL,
    check_in_time TIMESTAMP NULL,
    patient_checked_time TIMESTAMP NULL,
    check_out_time TIMESTAMP NULL,
    visit_notes TEXT,
    status ENUM('not_started', 'checked_in', 'with_patient', 'completed') DEFAULT 'not_started',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE CASCADE,
    FOREIGN KEY (staff_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Payments table
CREATE TABLE payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    host_id INT NOT NULL,
    appointment_id INT DEFAULT NULL,
    amount DECIMAL(10,2) NOT NULL,
    payment_type ENUM('consultation', 'emergency', 'monthly_package') NOT NULL,
    payment_method ENUM('card', 'bank_transfer', 'cash') NOT NULL,
    payment_status ENUM('pending', 'completed', 'failed', 'refunded') DEFAULT 'pending',
    transaction_id VARCHAR(100),
    payment_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (host_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE SET NULL
);

-- Notifications table
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('appointment', 'emergency', 'payment', 'general') NOT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Insert default admin user
INSERT INTO users (username, email, password, full_name, phone, role) 
VALUES ('admin', 'admin@careplus.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator', '0712345678', 'admin');

-- Insert sample data for testing
INSERT INTO users (username, email, password, full_name, phone, role, specialization, experience, license_number) VALUES
('dr_smith', 'drsmith@careplus.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Dr. John Smith', '0711234567', 'doctor', 'General Physician', 10, 'MD12345'),
('dr_mary', 'drmary@careplus.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Dr. Mary Johnson', '0711234568', 'doctor', 'Cardiologist', 15, 'MD12346'),
('nurse_jane', 'nursejane@careplus.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Jane Wilson', '0711234569', 'nurse', NULL, 5, 'RN12345'),
('host_bob', 'hostbob@careplus.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Bob Anderson', '0711234570', 'host', NULL, NULL, NULL);
