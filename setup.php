<?php
/**
 * Care+ Database Setup Script
 * Run this script to initialize the database with all required tables and sample data
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database configuration
$db_host = 'localhost';
$db_user = 'root';
$db_pass = 'root';
$db_name = 'careplus_db';

echo "<h1>Care+ Database Setup</h1>";

try {
    // Create connection without selecting database
    $conn = new mysqli($db_host, $db_user, $db_pass);
    
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
    
    echo "<p>✓ Connected to MySQL server</p>";
    
    // Create database if it doesn't exist
    $sql = "CREATE DATABASE IF NOT EXISTS $db_name CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
    if ($conn->query($sql) === TRUE) {
        echo "<p>✓ Database '$db_name' created or already exists</p>";
    } else {
        throw new Exception("Error creating database: " . $conn->error);
    }
    
    // Select the database
    $conn->select_db($db_name);
    
    // Read and execute SQL schema
    $schema_file = __DIR__ . '/database/schema.sql';
    if (!file_exists($schema_file)) {
        throw new Exception("Schema file not found: $schema_file");
    }
    
    $sql_content = file_get_contents($schema_file);
    $sql_statements = explode(';', $sql_content);
    
    foreach ($sql_statements as $statement) {
        $statement = trim($statement);
        if (!empty($statement)) {
            if ($conn->query($statement) === TRUE) {
                // Only show table creation messages
                if (stripos($statement, 'CREATE TABLE') !== false) {
                    preg_match('/CREATE TABLE\s+(?:IF NOT EXISTS\s+)?`?(\w+)`?/i', $statement, $matches);
                    if (isset($matches[1])) {
                        echo "<p>✓ Table '{$matches[1]}' created</p>";
                    }
                }
            } else {
                // Skip "table already exists" errors
                if (strpos($conn->error, 'already exists') === false && !empty($conn->error)) {
                    echo "<p class='error'>⚠ Warning: " . $conn->error . "</p>";
                }
            }
        }
    }
    
    echo "<p>✓ Database schema executed successfully</p>";
    
    // Verify tables were created
    $tables = [
        'users', 'patients', 'appointments', 'health_records', 
        'prescriptions', 'emergency_alerts', 'visit_tracking', 
        'payments', 'notifications'
    ];
    
    foreach ($tables as $table) {
        $result = $conn->query("SHOW TABLES LIKE '$table'");
        if ($result && $result->num_rows > 0) {
            echo "<p>✓ Table '$table' verified</p>";
        } else {
            echo "<p class='error'>✗ Table '$table' not found</p>";
        }
    }
    
    // Check if sample data already exists
    $user_check = $conn->query("SELECT COUNT(*) as count FROM users");
    $user_count = $user_check->fetch_assoc()['count'];
    
    if ($user_count == 0) {
        // Add sample data
        echo "<h2>Adding Sample Data</h2>";
        
        // Sample users with hashed passwords (password: "password")
        $sample_users = [
            ['admin', 'admin@careplus.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator', '0712345678', 'admin', NULL, NULL, NULL],
            ['dr_smith', 'drsmith@careplus.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Dr. John Smith', '0711234567', 'doctor', 'General Physician', 10, 'MD12345'],
            ['dr_mary', 'drmary@careplus.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Dr. Mary Johnson', '0711234568', 'doctor', 'Cardiologist', 15, 'MD12346'],
            ['nurse_jane', 'nursejane@careplus.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Jane Wilson', '0711234569', 'nurse', NULL, 5, 'RN12345'],
            ['nurse_bob', 'nursebob@careplus.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Bob Johnson', '0711234571', 'nurse', NULL, 8, 'RN12346'],
            ['host_alice', 'alice@careplus.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Alice Anderson', '0711234570', 'host', NULL, NULL, NULL],
            ['host_charlie', 'charlie@careplus.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Charlie Brown', '0711234572', 'host', NULL, NULL, NULL]
        ];
        
        $stmt = $conn->prepare("INSERT INTO users (username, email, password, full_name, phone, role, specialization, experience, license_number) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        foreach ($sample_users as $user) {
            $stmt->bind_param("sssssssis", ...$user);
            if ($stmt->execute()) {
                echo "<p>✓ User '{$user[0]}' created</p>";
            }
        }
        
        // Add sample patients
        $sample_patients = [
            [6, 'Robert Williams', 75, 'male', 'O+', 'Diabetes, Hypertension', '0771234567', 'Metformin, Lisinopril', 'None'],
            [6, 'Margaret Davis', 68, 'female', 'A+', 'Arthritis', '0771234568', 'Ibuprofen', 'Penicillin'],
            [7, 'James Miller', 82, 'male', 'B+', 'Heart Disease, Diabetes', '0771234569', 'Aspirin, Insulin', 'Sulfa drugs'],
            [7, 'Patricia Wilson', 70, 'female', 'AB-', 'Osteoporosis', '0771234570', 'Calcium supplements', 'None']
        ];
        
        $stmt = $conn->prepare("INSERT INTO patients (host_id, name, age, gender, blood_group, medical_history, emergency_contact, current_medications, allergies) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        foreach ($sample_patients as $patient) {
            $stmt->bind_param("isissssss", ...$patient);
            if ($stmt->execute()) {
                echo "<p>✓ Patient '{$patient[1]}' created</p>";
            }
        }
        
        // Add sample appointments
        $tomorrow = date('Y-m-d', strtotime('+1 day'));
        $next_week = date('Y-m-d', strtotime('+7 days'));
        
        $sample_appointments = [
            [1, 2, NULL, $tomorrow, '10:00:00', 'doctor', 'Regular checkup', 'scheduled'],
            [2, NULL, 4, $tomorrow, '14:00:00', 'nurse', 'Blood pressure monitoring', 'scheduled'],
            [3, 3, NULL, $next_week, '11:00:00', 'doctor', 'Heart condition follow-up', 'scheduled'],
            [4, NULL, 5, $next_week, '15:30:00', 'nurse', 'Medication management', 'scheduled']
        ];
        
        $stmt = $conn->prepare("INSERT INTO appointments (patient_id, doctor_id, nurse_id, appointment_date, appointment_time, type, symptoms, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        
        foreach ($sample_appointments as $appointment) {
            $stmt->bind_param("iiisssss", ...$appointment);
            if ($stmt->execute()) {
                echo "<p>✓ Appointment created for patient ID {$appointment[0]}</p>";
            }
        }
        
        echo "<p>✓ Sample data added successfully</p>";
    } else {
        echo "<p>ℹ Sample data already exists (found $user_count users)</p>";
    }
    
    echo "<h2>Setup Complete!</h2>";
    echo "<div style='background: #d4edda; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
    echo "<h3>Demo Login Credentials:</h3>";
    echo "<ul>";
    echo "<li><strong>Admin:</strong> admin@careplus.com / password</li>";
    echo "<li><strong>Doctor:</strong> drsmith@careplus.com / password</li>";
    echo "<li><strong>Nurse:</strong> nursejane@careplus.com / password</li>";
    echo "<li><strong>Host:</strong> alice@careplus.com / password</li>";
    echo "</ul>";
    echo "</div>";
    
    echo "<p><a href='index.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Go to Care+ Homepage</a></p>";
    
} catch (Exception $e) {
    echo "<p class='error'>✗ Error: " . $e->getMessage() . "</p>";
} finally {
    if (isset($conn)) {
        $conn->close();
    }
}
?>

<style>
body {
    font-family: Arial, sans-serif;
    max-width: 800px;
    margin: 50px auto;
    padding: 20px;
    background-color: #f8f9fa;
}

h1, h2 {
    color: #2c3e50;
    border-bottom: 2px solid #3498db;
    padding-bottom: 10px;
}

p {
    margin: 10px 0;
    padding: 5px 0;
}

.error {
    color: #e74c3c;
    font-weight: bold;
}

ul {
    margin: 10px 0;
    padding-left: 30px;
}

li {
    margin: 5px 0;
}
</style>
