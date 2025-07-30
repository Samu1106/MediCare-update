<?php
require_once '../classes/Security.php';
require_once '../classes/Host.php';

header('Content-Type: application/json');

// Initialize security
$security = Security::getInstance();
$security->startSecureSession();

// Check if user is logged in and is a host
if (!$security->isLoggedIn() || $_SESSION['role'] !== 'host') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

// Check CSRF token
if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
    exit();
}

// Validate required fields
$requiredFields = [
    'patient_id',
    'provider_type',
    'provider_id',
    'appointment_date',
    'appointment_time',
    'appointment_type'
];

foreach ($requiredFields as $field) {
    if (!isset($_POST[$field]) || empty($_POST[$field])) {
        http_response_code(400);
        echo json_encode([
            'success' => false, 
            'message' => 'Missing required field: ' . $field
        ]);
        exit();
    }
}

try {
    $host = new Host(['id' => $_SESSION['user_id']]);
    
    // Prepare appointment data
    $appointmentData = [
        'patient_id' => (int)$_POST['patient_id'],
        'provider_type' => $_POST['provider_type'],
        'provider_id' => (int)$_POST['provider_id'],
        'appointment_date' => $_POST['appointment_date'],
        'appointment_time' => $_POST['appointment_time'],
        'appointment_type' => $_POST['appointment_type'],
        'notes' => $_POST['notes'] ?? '',
        'status' => 'scheduled',
        'created_by' => $_SESSION['user_id']
    ];

    // Schedule appointment
    $appointmentId = $host->scheduleAppointment($appointmentData);

    if ($appointmentId) {
        echo json_encode([
            'success' => true,
            'message' => 'Appointment scheduled successfully',
            'data' => ['appointment_id' => $appointmentId]
        ]);
    } else {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Failed to schedule appointment'
        ]);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>
