<?php
session_start();
include_once '../config/database.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'user' => null]);
    exit();
}

$user_id = $_SESSION['user_id'];

try {
    // Get user information
    $stmt = $conn->prepare("SELECT id, username, email, full_name, role, phone FROM users WHERE id = ? AND status = 'active'");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        
        // Update last activity
        $update_stmt = $conn->prepare("UPDATE users SET updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        $update_stmt->bind_param("i", $user_id);
        $update_stmt->execute();
        
        echo json_encode([
            'success' => true,
            'user' => $user
        ]);
    } else {
        // User not found or inactive
        session_destroy();
        echo json_encode(['success' => false, 'user' => null]);
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'user' => null,
        'error' => $e->getMessage()
    ]);
}
?>
