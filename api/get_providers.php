<?php
require_once '../classes/Security.php';
require_once '../classes/Doctor.php';
require_once '../classes/Nurse.php';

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

// Get provider type from request
$type = isset($_GET['type']) ? $_GET['type'] : '';

if (!in_array($type, ['doctor', 'nurse'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid provider type']);
    exit();
}

try {
    $providers = [];
    
    if ($type === 'doctor') {
        $doctor = new Doctor();
        $providers = $doctor->getAvailableDoctors();
    } else {
        $nurse = new Nurse();
        $providers = $nurse->getAvailableNurses();
    }
    
    echo json_encode([
        'success' => true,
        'providers' => $providers
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to fetch providers: ' . $e->getMessage()
    ]);
}
?>
