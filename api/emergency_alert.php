<?php
session_start();
include_once '../config/database.php';
include_once '../classes/Logger.php';

header('Content-Type: application/json');

// Initialize logger
$logger = Logger::getInstance();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    $logger->error('Unauthorized access attempt to emergency_alert.php');
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    // Validate required fields
    $required_fields = ['patientId', 'alertType', 'description'];
    foreach ($required_fields as $field) {
        if (!isset($input[$field]) || empty($input[$field])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => "Missing required field: $field"]);
            exit();
        }
    }
    
    $patient_id = $input['patientId'];
    $triggered_by = $input['triggeredBy'] ?? $user_id;
    $alert_type = $input['alertType'];
    $description = $input['description'];
    $location = $input['location'] ?? null;
    
    try {
        // Start transaction
        $conn->begin_transaction();

        // Insert emergency alert
        $stmt = $conn->prepare("
            INSERT INTO emergency_alerts 
            (patient_id, triggered_by, alert_type, description, location, status, created_at) 
            VALUES (?, ?, ?, ?, ?, 'active', NOW())
        ");
        $stmt->bind_param("iisss", $patient_id, $triggered_by, $alert_type, $description, $location);
        
        if (!$stmt->execute()) {
            throw new Exception("Failed to create emergency alert: " . $stmt->error);
        }
        
        $alert_id = $conn->insert_id;
        
        // Get patient details
        $stmt = $conn->prepare("
            SELECT p.*, u.full_name, u.phone, u.email 
            FROM patients p 
            JOIN users u ON p.user_id = u.id 
            WHERE p.id = ?
        ");
        $stmt->bind_param("i", $patient_id);
        $stmt->execute();
        $patient = $stmt->get_result()->fetch_assoc();
        
        // Get assigned healthcare providers
        $stmt = $conn->prepare("
            SELECT DISTINCT u.id, u.full_name, u.email, u.phone, u.role
            FROM users u
            LEFT JOIN appointments a ON (u.id = a.doctor_id OR u.id = a.nurse_id)
            WHERE a.patient_id = ? AND u.role IN ('doctor', 'nurse')
            AND a.status = 'active'
        ");
        $stmt->bind_param("i", $patient_id);
        $stmt->execute();
        $providers = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        
        // Create notifications for healthcare providers
        foreach ($providers as $provider) {
            $notification_msg = "EMERGENCY: Patient {$patient['full_name']} needs immediate attention. Type: $alert_type";
            
            $stmt = $conn->prepare("
                INSERT INTO notifications 
                (user_id, type, message, reference_id, created_at) 
                VALUES (?, 'emergency', ?, ?, NOW())
            ");
            $stmt->bind_param("isi", $provider['id'], $notification_msg, $alert_id);
            $stmt->execute();
            
            // Log notification creation
            $logger->info("Emergency notification created", [
                'provider_id' => $provider['id'],
                'alert_id' => $alert_id,
                'patient_id' => $patient_id
            ]);
            
            // Send email notification if configured
            if ($provider['email'] && defined('SMTP_ENABLED') && SMTP_ENABLED) {
                // TODO: Implement email sending
                /*
                sendEmail([
                    'to' => $provider['email'],
                    'subject' => 'EMERGENCY ALERT - Care+',
                    'message' => $notification_msg
                ]);
                */
            }
            
            // Send SMS if configured
            if ($provider['phone'] && defined('SMS_ENABLED') && SMS_ENABLED) {
                // TODO: Implement SMS sending
                /*
                sendSMS([
                    'to' => $provider['phone'],
                    'message' => $notification_msg
                ]);
                */
            }
        }
        
        // If ambulance is needed
        if ($alert_type === 'ambulance') {
            // TODO: Implement ambulance service integration
            $logger->info("Ambulance request initiated", [
                'alert_id' => $alert_id,
                'patient_id' => $patient_id,
                'location' => $location
            ]);
        }
        
        // Commit transaction
        $conn->commit();
        
        // Log successful alert creation
        $logger->info("Emergency alert created successfully", [
            'alert_id' => $alert_id,
            'patient_id' => $patient_id,
            'triggered_by' => $triggered_by
        ]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Emergency alert created successfully',
            'alert_id' => $alert_id,
            'notifications_sent' => count($providers)
        ]);
        
    } catch (Exception $e) {
        // Rollback transaction on error
        $conn->rollback();
        
        $logger->error("Failed to create emergency alert", [
            'error' => $e->getMessage(),
            'patient_id' => $patient_id ?? null,
            'triggered_by' => $triggered_by ?? null
        ]);
        
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Failed to create emergency alert: ' . $e->getMessage()
        ]);
    }
}

// GET request to fetch active alerts
else if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $query = "
            SELECT ea.*, 
                   p.name as patient_name,
                   u.full_name as triggered_by_name
            FROM emergency_alerts ea
            JOIN patients p ON ea.patient_id = p.id
            JOIN users u ON ea.triggered_by = u.id
            WHERE ea.status = 'active'
        ";
        
        // If user is a host, only show their patients' alerts
        if ($user_role === 'host') {
            $query .= " AND p.host_id = ?";
        }
        
        $query .= " ORDER BY ea.created_at DESC";
        
        $stmt = $conn->prepare($query);
        
        if ($user_role === 'host') {
            $stmt->bind_param("i", $user_id);
        }
        
        $stmt->execute();
        $alerts = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        
        echo json_encode([
            'success' => true,
            'alerts' => $alerts
        ]);
        
    } catch (Exception $e) {
        $logger->error("Failed to fetch emergency alerts", [
            'error' => $e->getMessage(),
            'user_id' => $user_id,
            'role' => $user_role
        ]);
        
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Failed to fetch emergency alerts: ' . $e->getMessage()
        ]);
    }
}

// Invalid request method
else {
    $logger->warning("Invalid request method for emergency_alert.php", [
        'method' => $_SERVER['REQUEST_METHOD'],
        'user_id' => $user_id,
        'role' => $user_role
    ]);
    
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed'
    ]);
}
        
        if ($stmt->execute()) {
            $alert_id = $conn->insert_id;
            
            // Get relevant contacts based on user role and patient
            $contacts = [];
            
            if ($patient_id) {
                // Get patient's host and assigned healthcare providers
                $contact_query = "
                    SELECT DISTINCT u.id, u.full_name, u.email, u.phone, u.role
                    FROM users u
                    LEFT JOIN patients p ON u.id = p.host_id
                    LEFT JOIN appointments a ON (u.id = a.doctor_id OR u.id = a.nurse_id)
                    WHERE (p.id = ? OR a.patient_id = ?) AND u.status = 'active'
                ";
                $contact_stmt = $conn->prepare($contact_query);
                $contact_stmt->bind_param("ii", $patient_id, $patient_id);
            } else {
                // General emergency - notify all active staff
                $contact_query = "SELECT id, full_name, email, phone, role FROM users WHERE role IN ('doctor', 'nurse', 'admin') AND status = 'active'";
                $contact_stmt = $conn->prepare($contact_query);
            }
            
            $contact_stmt->execute();
            $contact_result = $contact_stmt->get_result();
            
            while ($contact = $contact_result->fetch_assoc()) {
                $contacts[] = $contact;
                
                // Insert notification for each contact
                $notif_stmt = $conn->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, ?)");
                $title = "Emergency Alert!";
                $message = "Emergency alert triggered: " . $description;
                $type = "emergency";
                $notif_stmt->bind_param("isss", $contact['id'], $title, $message, $type);
                $notif_stmt->execute();
            }
            
            // Here you would typically integrate with SMS/Email services
            // For demo purposes, we'll just log the contacts
            
            echo json_encode([
                'success' => true,
                'message' => 'Emergency alert sent successfully',
                'alert_id' => $alert_id,
                'contacts_notified' => count($contacts)
            ]);
        } else {
            throw new Exception('Failed to create emergency alert');
        }
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error creating emergency alert: ' . $e->getMessage()
        ]);
    }
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}
?>
