<?php
session_start();
include_once '../config/database.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $query = $input['query'] ?? '';
    $type = $input['type'] ?? '';
    
    if (strlen($query) < 2) {
        echo json_encode(['success' => true, 'results' => []]);
        exit();
    }
    
    try {
        $results = [];
        $search_query = '%' . $query . '%';
        
        switch ($type) {
            case 'patients':
                if ($user_role === 'admin') {
                    $stmt = $conn->prepare("
                        SELECT p.*, u.full_name as host_name 
                        FROM patients p 
                        JOIN users u ON p.host_id = u.id 
                        WHERE p.name LIKE ? OR p.blood_group LIKE ? 
                        ORDER BY p.name 
                        LIMIT 10
                    ");
                    $stmt->bind_param("ss", $search_query, $search_query);
                } elseif ($user_role === 'host') {
                    $stmt = $conn->prepare("
                        SELECT * FROM patients 
                        WHERE host_id = ? AND (name LIKE ? OR blood_group LIKE ?) 
                        ORDER BY name 
                        LIMIT 10
                    ");
                    $stmt->bind_param("iss", $user_id, $search_query, $search_query);
                } else {
                    $stmt = $conn->prepare("
                        SELECT DISTINCT p.* 
                        FROM patients p 
                        JOIN appointments a ON p.id = a.patient_id 
                        WHERE (a.doctor_id = ? OR a.nurse_id = ?) 
                        AND (p.name LIKE ? OR p.blood_group LIKE ?) 
                        ORDER BY p.name 
                        LIMIT 10
                    ");
                    $stmt->bind_param("iiss", $user_id, $user_id, $search_query, $search_query);
                }
                break;
                
            case 'doctors':
                $stmt = $conn->prepare("
                    SELECT id, full_name, specialization, experience, phone 
                    FROM users 
                    WHERE role = 'doctor' AND status = 'active' 
                    AND (full_name LIKE ? OR specialization LIKE ?) 
                    ORDER BY full_name 
                    LIMIT 10
                ");
                $stmt->bind_param("ss", $search_query, $search_query);
                break;
                
            case 'nurses':
                $stmt = $conn->prepare("
                    SELECT id, full_name, experience, phone 
                    FROM users 
                    WHERE role = 'nurse' AND status = 'active' 
                    AND full_name LIKE ? 
                    ORDER BY full_name 
                    LIMIT 10
                ");
                $stmt->bind_param("s", $search_query);
                break;
                
            case 'appointments':
                if ($user_role === 'admin') {
                    $stmt = $conn->prepare("
                        SELECT a.*, p.name as patient_name, u1.full_name as doctor_name, u2.full_name as nurse_name
                        FROM appointments a
                        JOIN patients p ON a.patient_id = p.id
                        LEFT JOIN users u1 ON a.doctor_id = u1.id
                        LEFT JOIN users u2 ON a.nurse_id = u2.id
                        WHERE p.name LIKE ? OR u1.full_name LIKE ? OR u2.full_name LIKE ?
                        ORDER BY a.appointment_date DESC
                        LIMIT 10
                    ");
                    $stmt->bind_param("sss", $search_query, $search_query, $search_query);
                } elseif ($user_role === 'host') {
                    $stmt = $conn->prepare("
                        SELECT a.*, p.name as patient_name, u1.full_name as doctor_name, u2.full_name as nurse_name
                        FROM appointments a
                        JOIN patients p ON a.patient_id = p.id
                        LEFT JOIN users u1 ON a.doctor_id = u1.id
                        LEFT JOIN users u2 ON a.nurse_id = u2.id
                        WHERE p.host_id = ? AND (p.name LIKE ? OR u1.full_name LIKE ? OR u2.full_name LIKE ?)
                        ORDER BY a.appointment_date DESC
                        LIMIT 10
                    ");
                    $stmt->bind_param("isss", $user_id, $search_query, $search_query, $search_query);
                } else {
                    $stmt = $conn->prepare("
                        SELECT a.*, p.name as patient_name
                        FROM appointments a
                        JOIN patients p ON a.patient_id = p.id
                        WHERE (a.doctor_id = ? OR a.nurse_id = ?) AND p.name LIKE ?
                        ORDER BY a.appointment_date DESC
                        LIMIT 10
                    ");
                    $stmt->bind_param("iis", $user_id, $user_id, $search_query);
                }
                break;
                
            default:
                echo json_encode(['success' => false, 'message' => 'Invalid search type']);
                exit();
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $results[] = $row;
        }
        
        echo json_encode([
            'success' => true,
            'results' => $results,
            'query' => $query,
            'type' => $type
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Search error: ' . $e->getMessage()
        ]);
    }
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}
?>
