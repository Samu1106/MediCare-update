<?php
session_start();
require_once '../classes/Patient.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['id'])) {
    $patient_id = intval($_GET['id']);
    $patient = new Patient();
    
    try {
        // Get patient details and validate access based on user role
        // First check access rights
        if (!$patient->canAccess($_SESSION['user_id'], $_SESSION['role'], $patient_id)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Access denied']);
            exit();
        }
        
        // Get patient details
        $patientDetails = $patient->getDetails($patient_id);
        if (!$patientDetails) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Patient not found']);
            exit();
        }
        
        // Get related records
        $healthRecords = $patient->getHealthRecords($patient_id);
        $prescriptions = $patient->getPrescriptions($patient_id);
        
        // Return combined data
        echo json_encode([
            'success' => true,
            'patient' => $patientDetails,
            'healthRecords' => $healthRecords,
            'prescriptions' => $prescriptions
        ]);
        
        if ($patientDetails) {
            // Get recent health records
            $healthRecords = $patient->getHealthRecords($patient_id);
            
            // Get recent prescriptions
            $prescriptions = $patient->getPrescriptions($patient_id);
            
            // Return all data
            echo json_encode([
                'success' => true,
                'patient' => $patientDetails,
                'healthRecords' => $healthRecords,
                'prescriptions' => $prescriptions
            ]);
            $appt_stmt = $conn->prepare($appt_query);
            $appt_stmt->bind_param("i", $patient_id);
            $appt_stmt->execute();
            $appt_result = $appt_stmt->get_result();
            
            $appointments = [];
            while ($appointment = $appt_result->fetch_assoc()) {
                $appointments[] = $appointment;
            }
            
            // Get recent prescriptions
            $rx_query = "
                SELECT p.*, u.full_name as doctor_name
                FROM prescriptions p
                JOIN users u ON p.doctor_id = u.id
                WHERE p.patient_id = ?
                ORDER BY p.created_at DESC
                LIMIT 5
            ";
            $rx_stmt = $conn->prepare($rx_query);
            $rx_stmt->bind_param("i", $patient_id);
            $rx_stmt->execute();
            $rx_result = $rx_stmt->get_result();
            
            $prescriptions = [];
            while ($prescription = $rx_result->fetch_assoc()) {
                $prescriptions[] = $prescription;
            }
            
            echo json_encode([
                'success' => true,
                'patient' => $patient,
                'health_records' => $health_records,
                'appointments' => $appointments,
                'prescriptions' => $prescriptions
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Patient not found or access denied'
            ]);
        }
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error fetching patient data: ' . $e->getMessage()
        ]);
    }
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}
?>
