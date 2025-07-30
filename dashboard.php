<?php
session_start();
include_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];
$user_name = $_SESSION['full_name'];

// Helper function for status badge colors
function getStatusBadgeColor($status) {
    $colors = [
        'active' => 'success',
        'inactive' => 'secondary',
        'scheduled' => 'info',
        'completed' => 'success',
        'cancelled' => 'danger',
        'rescheduled' => 'warning',
        'pending' => 'warning',
        'confirmed' => 'success'
    ];
    return $colors[$status] ?? 'secondary';
}

// Get user-specific dashboard data based on role
function getDashboardData($conn, $user_id, $role) {
    $data = array();
    
    switch ($role) {
        case 'admin':
            // Admin dashboard data
            $data['total_users'] = $conn->query("SELECT COUNT(*) as count FROM users WHERE status = 'active'")->fetch_assoc()['count'];
            $data['total_doctors'] = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'doctor' AND status = 'active'")->fetch_assoc()['count'];
            $data['total_nurses'] = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'nurse' AND status = 'active'")->fetch_assoc()['count'];
            $data['total_hosts'] = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'host' AND status = 'active'")->fetch_assoc()['count'];
            $data['total_patients'] = $conn->query("SELECT COUNT(*) as count FROM patients")->fetch_assoc()['count'];
            $data['total_appointments'] = $conn->query("SELECT COUNT(*) as count FROM appointments WHERE appointment_date >= CURDATE()")->fetch_assoc()['count'];
            $data['active_emergencies'] = $conn->query("SELECT COUNT(*) as count FROM emergency_alerts WHERE status = 'active'")->fetch_assoc()['count'];
            $data['monthly_revenue'] = $conn->query("SELECT COALESCE(SUM(amount), 0) as total FROM payments WHERE payment_status = 'completed' AND MONTH(payment_date) = MONTH(CURDATE())")->fetch_assoc()['total'];
            break;
            
        case 'doctor':
            // Doctor dashboard data
            $data['today_appointments'] = $conn->query("SELECT COUNT(*) as count FROM appointments WHERE doctor_id = $user_id AND appointment_date = CURDATE() AND status != 'cancelled'")->fetch_assoc()['count'];
            $data['pending_appointments'] = $conn->query("SELECT COUNT(*) as count FROM appointments WHERE doctor_id = $user_id AND appointment_date >= CURDATE() AND status = 'scheduled'")->fetch_assoc()['count'];
            $data['total_patients'] = $conn->query("SELECT COUNT(DISTINCT patient_id) as count FROM appointments WHERE doctor_id = $user_id")->fetch_assoc()['count'];
            $data['completed_appointments'] = $conn->query("SELECT COUNT(*) as count FROM appointments WHERE doctor_id = $user_id AND status = 'completed'")->fetch_assoc()['count'];
            break;
            
        case 'nurse':
            // Nurse dashboard data
            $data['today_visits'] = $conn->query("SELECT COUNT(*) as count FROM appointments WHERE nurse_id = $user_id AND appointment_date = CURDATE() AND status != 'cancelled'")->fetch_assoc()['count'];
            $data['pending_visits'] = $conn->query("SELECT COUNT(*) as count FROM appointments WHERE nurse_id = $user_id AND appointment_date >= CURDATE() AND status = 'scheduled'")->fetch_assoc()['count'];
            $data['total_patients'] = $conn->query("SELECT COUNT(DISTINCT patient_id) as count FROM appointments WHERE nurse_id = $user_id")->fetch_assoc()['count'];
            $data['completed_visits'] = $conn->query("SELECT COUNT(*) as count FROM appointments WHERE nurse_id = $user_id AND status = 'completed'")->fetch_assoc()['count'];
            break;
            
        case 'host':
            // Host dashboard data
            $data['total_patients'] = $conn->query("SELECT COUNT(*) as count FROM patients WHERE host_id = $user_id")->fetch_assoc()['count'];
            $data['upcoming_appointments'] = $conn->query("SELECT COUNT(*) as count FROM appointments a JOIN patients p ON a.patient_id = p.id WHERE p.host_id = $user_id AND a.appointment_date >= CURDATE() AND a.status = 'scheduled'")->fetch_assoc()['count'];
            $data['total_appointments'] = $conn->query("SELECT COUNT(*) as count FROM appointments a JOIN patients p ON a.patient_id = p.id WHERE p.host_id = $user_id")->fetch_assoc()['count'];
            $data['monthly_expenses'] = $conn->query("SELECT COALESCE(SUM(amount), 0) as total FROM payments WHERE host_id = $user_id AND payment_status = 'completed' AND MONTH(payment_date) = MONTH(CURDATE())")->fetch_assoc()['total'];
            break;
    }
    
    return $data;
}

$dashboard_data = getDashboardData($conn, $user_id, $user_role);

// Get recent activity based on role
function getRecentActivity($conn, $user_id, $role, $limit = 5) {
    $activities = array();
    
    switch ($role) {
        case 'admin':
            $query = "
                (SELECT 'user_registration' as type, full_name as title, created_at as date, role as subtitle FROM users ORDER BY created_at DESC LIMIT $limit)
                UNION ALL
                (SELECT 'emergency' as type, CONCAT('Emergency Alert: Patient ID ', patient_id) as title, created_at as date, alert_type as subtitle FROM emergency_alerts ORDER BY created_at DESC LIMIT $limit)
                ORDER BY date DESC LIMIT $limit
            ";
            break;
            
        case 'doctor':
            $query = "
                SELECT 'appointment' as type, 
                       CONCAT('Appointment with ', pt.name) as title,
                       a.appointment_date as date,
                       CONCAT(a.appointment_time, ' - ', a.status) as subtitle
                FROM appointments a 
                JOIN patients pt ON a.patient_id = pt.id 
                WHERE a.doctor_id = $user_id 
                ORDER BY a.appointment_date DESC, a.appointment_time DESC 
                LIMIT $limit
            ";
            break;
            
        case 'nurse':
            $query = "
                SELECT 'visit' as type, 
                       CONCAT('Visit to ', pt.name) as title,
                       a.appointment_date as date,
                       CONCAT(a.appointment_time, ' - ', a.status) as subtitle
                FROM appointments a 
                JOIN patients pt ON a.patient_id = pt.id 
                WHERE a.nurse_id = $user_id 
                ORDER BY a.appointment_date DESC, a.appointment_time DESC 
                LIMIT $limit
            ";
            break;
            
        case 'host':
            $query = "
                SELECT 'appointment' as type, 
                       CONCAT('Appointment for ', pt.name) as title,
                       a.appointment_date as date,
                       CONCAT(a.appointment_time, ' - ', a.type) as subtitle
                FROM appointments a 
                JOIN patients pt ON a.patient_id = pt.id 
                WHERE pt.host_id = $user_id 
                ORDER BY a.appointment_date DESC, a.appointment_time DESC 
                LIMIT $limit
            ";
            break;
    }
    
    $result = $conn->query($query);
    while ($row = $result->fetch_assoc()) {
        $activities[] = $row;
    }
    
    return $activities;
}

$recent_activities = getRecentActivity($conn, $user_id, $user_role);

// Get upcoming appointments
function getUpcomingAppointments($conn, $user_id, $role, $limit = 5) {
    $appointments = array();
    
    switch ($role) {
        case 'admin':
            $query = "
                SELECT a.*, pt.name as patient_name, u1.full_name as doctor_name, u2.full_name as nurse_name
                FROM appointments a
                JOIN patients pt ON a.patient_id = pt.id
                LEFT JOIN users u1 ON a.doctor_id = u1.id
                LEFT JOIN users u2 ON a.nurse_id = u2.id
                WHERE a.appointment_date >= CURDATE() AND a.status = 'scheduled'
                ORDER BY a.appointment_date, a.appointment_time
                LIMIT $limit
            ";
            break;
            
        case 'doctor':
            $query = "
                SELECT a.*, pt.name as patient_name, pt.age, pt.blood_group
                FROM appointments a
                JOIN patients pt ON a.patient_id = pt.id
                WHERE a.doctor_id = $user_id AND a.appointment_date >= CURDATE() AND a.status = 'scheduled'
                ORDER BY a.appointment_date, a.appointment_time
                LIMIT $limit
            ";
            break;
            
        case 'nurse':
            $query = "
                SELECT a.*, pt.name as patient_name, pt.age, pt.blood_group, u.full_name as host_name
                FROM appointments a
                JOIN patients pt ON a.patient_id = pt.id
                JOIN users u ON pt.host_id = u.id
                WHERE a.nurse_id = $user_id AND a.appointment_date >= CURDATE() AND a.status = 'scheduled'
                ORDER BY a.appointment_date, a.appointment_time
                LIMIT $limit
            ";
            break;
            
        case 'host':
            $query = "
                SELECT a.*, pt.name as patient_name, u1.full_name as doctor_name, u2.full_name as nurse_name
                FROM appointments a
                JOIN patients pt ON a.patient_id = pt.id
                LEFT JOIN users u1 ON a.doctor_id = u1.id
                LEFT JOIN users u2 ON a.nurse_id = u2.id
                WHERE pt.host_id = $user_id AND a.appointment_date >= CURDATE() AND a.status = 'scheduled'
                ORDER BY a.appointment_date, a.appointment_time
                LIMIT $limit
            ";
            break;
    }
    
    $result = $conn->query($query);
    while ($row = $result->fetch_assoc()) {
        $appointments[] = $row;
    }
    
    return $appointments;
}

$upcoming_appointments = getUpcomingAppointments($conn, $user_id, $user_role);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | Care+ System</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-heartbeat me-2"></i>
                Care+
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="dashboard.php">
                            <i class="fas fa-tachometer-alt me-1"></i>Dashboard
                        </a>
                    </li>
                    
                    <?php if ($user_role == 'admin'): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="adminDropdown" role="button" data-bs-toggle="dropdown">
                                <i class="fas fa-cog me-1"></i>Management
                            </a>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="admin/users.php">Users</a></li>
                                <li><a class="dropdown-item" href="admin/patients.php">Patients</a></li>
                                <li><a class="dropdown-item" href="admin/appointments.php">Appointments</a></li>
                                <li><a class="dropdown-item" href="admin/payments.php">Payments</a></li>
                                <li><a class="dropdown-item" href="admin/reports.php">Reports</a></li>
                            </ul>
                        </li>
                    <?php endif; ?>
                    
                    <?php if ($user_role == 'host'): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="host/patients.php">
                                <i class="fas fa-users me-1"></i>My Patients
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="host/appointments.php">
                                <i class="fas fa-calendar me-1"></i>Appointments
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="host/payments.php">
                                <i class="fas fa-credit-card me-1"></i>Payments
                            </a>
                        </li>
                    <?php endif; ?>
                    
                    <?php if ($user_role == 'doctor'): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="doctor/appointments.php">
                                <i class="fas fa-calendar-check me-1"></i>Appointments
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="doctor/patients.php">
                                <i class="fas fa-user-injured me-1"></i>Patients
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="doctor/prescriptions.php">
                                <i class="fas fa-prescription-bottle-alt me-1"></i>Prescriptions
                            </a>
                        </li>
                    <?php endif; ?>
                    
                    <?php if ($user_role == 'nurse'): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="nurse/visits.php">
                                <i class="fas fa-route me-1"></i>Visits
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="nurse/patients.php">
                                <i class="fas fa-user-injured me-1"></i>Patients
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="nurse/health_records.php">
                                <i class="fas fa-heartbeat me-1"></i>Health Records
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
                
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="notificationDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-bell me-1"></i>
                            <span class="badge bg-danger notification-badge" style="display: none;">0</span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end" style="min-width: 300px;">
                            <li><h6 class="dropdown-header">Notifications</h6></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><div class="text-center p-3 text-muted">No new notifications</div></li>
                        </ul>
                    </li>
                    
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user-circle me-1"></i>
                            <?php echo htmlspecialchars($user_name); ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user me-2"></i>Profile</a></li>
                            <li><a class="dropdown-item" href="settings.php"><i class="fas fa-cog me-2"></i>Settings</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="auth/logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Dashboard Header -->
    <div class="dashboard-header">
        <div class="container-fluid">
            <div class="row">
                <div class="col-12">
                    <h1 class="h3 mb-0">
                        <i class="fas fa-tachometer-alt me-2"></i>
                        Dashboard
                    </h1>
                    <p class="mb-0 opacity-75">Welcome back, <?php echo htmlspecialchars($user_name); ?>!</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Dashboard Content -->
    <div class="container-fluid dashboard-container">
        <!-- Statistics Cards -->
        <div class="row">
            <?php if ($user_role == 'admin'): ?>
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="dashboard-card">
                        <div class="dashboard-stat">
                            <span class="dashboard-stat-number text-primary" data-stat="total_users">
                                <?php echo $dashboard_data['total_users']; ?>
                            </span>
                            <span class="dashboard-stat-label">Total Users</span>
                        </div>
                        <div class="mt-2">
                            <i class="fas fa-users fa-2x text-primary opacity-50"></i>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="dashboard-card">
                        <div class="dashboard-stat">
                            <span class="dashboard-stat-number text-success" data-stat="total_patients">
                                <?php echo $dashboard_data['total_patients']; ?>
                            </span>
                            <span class="dashboard-stat-label">Total Patients</span>
                        </div>
                        <div class="mt-2">
                            <i class="fas fa-user-injured fa-2x text-success opacity-50"></i>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="dashboard-card">
                        <div class="dashboard-stat">
                            <span class="dashboard-stat-number text-warning" data-stat="total_appointments">
                                <?php echo $dashboard_data['total_appointments']; ?>
                            </span>
                            <span class="dashboard-stat-label">Upcoming Appointments</span>
                        </div>
                        <div class="mt-2">
                            <i class="fas fa-calendar-alt fa-2x text-warning opacity-50"></i>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="dashboard-card">
                        <div class="dashboard-stat">
                            <span class="dashboard-stat-number text-danger" data-stat="active_emergencies">
                                <?php echo $dashboard_data['active_emergencies']; ?>
                            </span>
                            <span class="dashboard-stat-label">Active Emergencies</span>
                        </div>
                        <div class="mt-2">
                            <i class="fas fa-exclamation-triangle fa-2x text-danger opacity-50"></i>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
            
            <?php if ($user_role == 'doctor'): ?>
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="dashboard-card">
                        <div class="dashboard-stat">
                            <span class="dashboard-stat-number text-primary" data-stat="today_appointments">
                                <?php echo $dashboard_data['today_appointments']; ?>
                            </span>
                            <span class="dashboard-stat-label">Today's Appointments</span>
                        </div>
                        <div class="mt-2">
                            <i class="fas fa-calendar-day fa-2x text-primary opacity-50"></i>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="dashboard-card">
                        <div class="dashboard-stat">
                            <span class="dashboard-stat-number text-warning" data-stat="pending_appointments">
                                <?php echo $dashboard_data['pending_appointments']; ?>
                            </span>
                            <span class="dashboard-stat-label">Pending Appointments</span>
                        </div>
                        <div class="mt-2">
                            <i class="fas fa-clock fa-2x text-warning opacity-50"></i>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="dashboard-card">
                        <div class="dashboard-stat">
                            <span class="dashboard-stat-number text-success" data-stat="total_patients">
                                <?php echo $dashboard_data['total_patients']; ?>
                            </span>
                            <span class="dashboard-stat-label">Total Patients</span>
                        </div>
                        <div class="mt-2">
                            <i class="fas fa-users fa-2x text-success opacity-50"></i>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="dashboard-card">
                        <div class="dashboard-stat">
                            <span class="dashboard-stat-number text-info" data-stat="completed_appointments">
                                <?php echo $dashboard_data['completed_appointments']; ?>
                            </span>
                            <span class="dashboard-stat-label">Completed Appointments</span>
                        </div>
                        <div class="mt-2">
                            <i class="fas fa-check-circle fa-2x text-info opacity-50"></i>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
            
            <?php if ($user_role == 'nurse'): ?>
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="dashboard-card">
                        <div class="dashboard-stat">
                            <span class="dashboard-stat-number text-primary" data-stat="today_visits">
                                <?php echo $dashboard_data['today_visits']; ?>
                            </span>
                            <span class="dashboard-stat-label">Today's Visits</span>
                        </div>
                        <div class="mt-2">
                            <i class="fas fa-route fa-2x text-primary opacity-50"></i>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="dashboard-card">
                        <div class="dashboard-stat">
                            <span class="dashboard-stat-number text-warning" data-stat="pending_visits">
                                <?php echo $dashboard_data['pending_visits']; ?>
                            </span>
                            <span class="dashboard-stat-label">Pending Visits</span>
                        </div>
                        <div class="mt-2">
                            <i class="fas fa-clock fa-2x text-warning opacity-50"></i>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="dashboard-card">
                        <div class="dashboard-stat">
                            <span class="dashboard-stat-number text-success" data-stat="total_patients">
                                <?php echo $dashboard_data['total_patients']; ?>
                            </span>
                            <span class="dashboard-stat-label">Total Patients</span>
                        </div>
                        <div class="mt-2">
                            <i class="fas fa-users fa-2x text-success opacity-50"></i>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="dashboard-card">
                        <div class="dashboard-stat">
                            <span class="dashboard-stat-number text-info" data-stat="completed_visits">
                                <?php echo $dashboard_data['completed_visits']; ?>
                            </span>
                            <span class="dashboard-stat-label">Completed Visits</span>
                        </div>
                        <div class="mt-2">
                            <i class="fas fa-check-circle fa-2x text-info opacity-50"></i>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
            
            <?php if ($user_role == 'host'): ?>
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="dashboard-card">
                        <div class="dashboard-stat">
                            <span class="dashboard-stat-number text-primary" data-stat="total_patients">
                                <?php echo $dashboard_data['total_patients']; ?>
                            </span>
                            <span class="dashboard-stat-label">My Patients</span>
                        </div>
                        <div class="mt-2">
                            <i class="fas fa-user-injured fa-2x text-primary opacity-50"></i>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="dashboard-card">
                        <div class="dashboard-stat">
                            <span class="dashboard-stat-number text-warning" data-stat="upcoming_appointments">
                                <?php echo $dashboard_data['upcoming_appointments']; ?>
                            </span>
                            <span class="dashboard-stat-label">Upcoming Appointments</span>
                        </div>
                        <div class="mt-2">
                            <i class="fas fa-calendar-alt fa-2x text-warning opacity-50"></i>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="dashboard-card">
                        <div class="dashboard-stat">
                            <span class="dashboard-stat-number text-success" data-stat="total_appointments">
                                <?php echo $dashboard_data['total_appointments']; ?>
                            </span>
                            <span class="dashboard-stat-label">Total Appointments</span>
                        </div>
                        <div class="mt-2">
                            <i class="fas fa-list fa-2x text-success opacity-50"></i>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="dashboard-card">
                        <div class="dashboard-stat">
                            <span class="dashboard-stat-number text-info" data-stat="monthly_expenses">
                                $<?php echo number_format($dashboard_data['monthly_expenses'], 2); ?>
                            </span>
                            <span class="dashboard-stat-label">Monthly Expenses</span>
                        </div>
                        <div class="mt-2">
                            <i class="fas fa-dollar-sign fa-2x text-info opacity-50"></i>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Main Content Row -->
        <div class="row">
            <!-- Upcoming Appointments -->
            <div class="col-lg-8 mb-4">
                <div class="dashboard-card">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-calendar-alt me-2"></i>
                            Upcoming Appointments
                        </h5>
                        <?php if ($user_role == 'host'): ?>
                            <a href="host/book_appointment.php" class="btn btn-primary btn-sm">
                                <i class="fas fa-plus me-1"></i>Book New
                            </a>
                        <?php endif; ?>
                    </div>
                    
                    <?php if (empty($upcoming_appointments)): ?>
                        <div class="text-center py-4 text-muted">
                            <i class="fas fa-calendar-times fa-3x mb-3"></i>
                            <p>No upcoming appointments</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Patient</th>
                                        <th>Date & Time</th>
                                        <th>Type</th>
                                        <?php if ($user_role == 'admin' || $user_role == 'host'): ?>
                                            <th>Provider</th>
                                        <?php endif; ?>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($upcoming_appointments as $appointment): ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo htmlspecialchars($appointment['patient_name']); ?></strong>
                                                <?php if (isset($appointment['age'])): ?>
                                                    <br><small class="text-muted">Age: <?php echo $appointment['age']; ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <strong><?php echo date('M d, Y', strtotime($appointment['appointment_date'])); ?></strong>
                                                <br><small><?php echo date('h:i A', strtotime($appointment['appointment_time'])); ?></small>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?php echo $appointment['type'] == 'doctor' ? 'primary' : 'success'; ?>">
                                                    <?php echo ucfirst($appointment['type']); ?>
                                                </span>
                                            </td>
                                            <?php if ($user_role == 'admin' || $user_role == 'host'): ?>
                                                <td>
                                                    <?php 
                                                    if ($appointment['type'] == 'doctor' && $appointment['doctor_name']) {
                                                        echo htmlspecialchars($appointment['doctor_name']);
                                                    } elseif ($appointment['type'] == 'nurse' && $appointment['nurse_name']) {
                                                        echo htmlspecialchars($appointment['nurse_name']);
                                                    } else {
                                                        echo '<span class="text-muted">Not assigned</span>';
                                                    }
                                                    ?>
                                                </td>
                                            <?php endif; ?>
                                            <td>
                                                <span class="badge bg-<?php echo getStatusBadgeColor($appointment['status']); ?>">
                                                    <?php echo ucfirst($appointment['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <button class="btn btn-outline-primary" title="View Details"
                                                            data-bs-toggle="modal" data-bs-target="#appointmentModal"
                                                            data-appointment-id="<?php echo $appointment['id']; ?>">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                    <?php if ($user_role == 'host'): ?>
                                                        <button class="btn btn-outline-secondary" title="Reschedule">
                                                            <i class="fas fa-edit"></i>
                                                        </button>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Recent Activity -->
            <div class="col-lg-4 mb-4">
                <div class="dashboard-card">
                    <h5 class="card-title mb-4">
                        <i class="fas fa-clock me-2"></i>
                        Recent Activity
                    </h5>
                    
                    <?php if (empty($recent_activities)): ?>
                        <div class="text-center py-4 text-muted">
                            <i class="fas fa-history fa-3x mb-3"></i>
                            <p>No recent activity</p>
                        </div>
                    <?php else: ?>
                        <div class="timeline">
                            <?php foreach ($recent_activities as $activity): ?>
                                <div class="timeline-item">
                                    <div class="timeline-content">
                                        <h6 class="mb-1"><?php echo htmlspecialchars($activity['title']); ?></h6>
                                        <p class="text-muted mb-1"><?php echo htmlspecialchars($activity['subtitle'] ?? ''); ?></p>
                                        <small class="text-muted">
                                            <?php echo date('M d, Y', strtotime($activity['date'])); ?>
                                        </small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="row">
            <div class="col-12">
                <div class="dashboard-card">
                    <h5 class="card-title mb-4">
                        <i class="fas fa-bolt me-2"></i>
                        Quick Actions
                    </h5>
                    
                    <div class="row">
                        <?php if ($user_role == 'host'): ?>
                            <div class="col-md-3 mb-3">
                                <a href="host/add_patient.php" class="btn btn-outline-primary d-block">
                                    <i class="fas fa-user-plus fa-2x mb-2"></i>
                                    <br>Add New Patient
                                </a>
                            </div>
                            <div class="col-md-3 mb-3">
                                <a href="host/book_appointment.php" class="btn btn-outline-success d-block">
                                    <i class="fas fa-calendar-plus fa-2x mb-2"></i>
                                    <br>Book Appointment
                                </a>
                            </div>
                            <div class="col-md-3 mb-3">
                                <a href="host/payments.php" class="btn btn-outline-info d-block">
                                    <i class="fas fa-credit-card fa-2x mb-2"></i>
                                    <br>View Payments
                                </a>
                            </div>
                            <div class="col-md-3 mb-3">
                                <button class="btn btn-outline-danger d-block emergency-trigger">
                                    <i class="fas fa-exclamation-triangle fa-2x mb-2"></i>
                                    <br>Emergency Alert
                                </button>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($user_role == 'doctor'): ?>
                            <div class="col-md-4 mb-3">
                                <a href="doctor/appointments.php" class="btn btn-outline-primary d-block">
                                    <i class="fas fa-calendar-check fa-2x mb-2"></i>
                                    <br>View Appointments
                                </a>
                            </div>
                            <div class="col-md-4 mb-3">
                                <a href="doctor/patients.php" class="btn btn-outline-success d-block">
                                    <i class="fas fa-user-injured fa-2x mb-2"></i>
                                    <br>Patient Records
                                </a>
                            </div>
                            <div class="col-md-4 mb-3">
                                <a href="doctor/prescriptions.php" class="btn btn-outline-info d-block">
                                    <i class="fas fa-prescription-bottle-alt fa-2x mb-2"></i>
                                    <br>Prescriptions
                                </a>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($user_role == 'nurse'): ?>
                            <div class="col-md-4 mb-3">
                                <a href="nurse/visits.php" class="btn btn-outline-primary d-block">
                                    <i class="fas fa-route fa-2x mb-2"></i>
                                    <br>Today's Visits
                                </a>
                            </div>
                            <div class="col-md-4 mb-3">
                                <a href="nurse/patients.php" class="btn btn-outline-success d-block">
                                    <i class="fas fa-user-injured fa-2x mb-2"></i>
                                    <br>Patient Care
                                </a>
                            </div>
                            <div class="col-md-4 mb-3">
                                <a href="nurse/health_records.php" class="btn btn-outline-info d-block">
                                    <i class="fas fa-heartbeat fa-2x mb-2"></i>
                                    <br>Health Records
                                </a>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($user_role == 'admin'): ?>
                            <div class="col-md-3 mb-3">
                                <a href="admin/users.php" class="btn btn-outline-primary d-block">
                                    <i class="fas fa-users fa-2x mb-2"></i>
                                    <br>Manage Users
                                </a>
                            </div>
                            <div class="col-md-3 mb-3">
                                <a href="admin/appointments.php" class="btn btn-outline-success d-block">
                                    <i class="fas fa-calendar fa-2x mb-2"></i>
                                    <br>All Appointments
                                </a>
                            </div>
                            <div class="col-md-3 mb-3">
                                <a href="admin/reports.php" class="btn btn-outline-info d-block">
                                    <i class="fas fa-chart-bar fa-2x mb-2"></i>
                                    <br>Reports
                                </a>
                            </div>
                            <div class="col-md-3 mb-3">
                                <a href="admin/emergency_alerts.php" class="btn btn-outline-danger d-block">
                                    <i class="fas fa-exclamation-triangle fa-2x mb-2"></i>
                                    <br>Emergency Alerts
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Emergency Button -->
    <button class="emergency-btn" title="Emergency Alert" data-bs-toggle="tooltip">
        <i class="fas fa-exclamation-triangle"></i>
    </button>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <!-- Custom JavaScript -->
    <script src="assets/js/main.js"></script>
    
    <script>
        // Update page title with user role
        document.title = `<?php echo ucfirst($user_role); ?> Dashboard | Care+ System`;
        
        // Real-time updates every 30 seconds
        setInterval(function() {
            fetch('api/get_dashboard_data.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Update statistics
                        Object.keys(data.stats).forEach(key => {
                            const element = document.querySelector(`[data-stat="${key}"]`);
                            if (element) {
                                element.textContent = data.stats[key];
                            }
                        });
                        
                        // Update notification badge
                        if (data.notifications && data.notifications.length > 0) {
                            document.querySelector('.notification-badge').style.display = 'inline';
                            document.querySelector('.notification-badge').textContent = data.notifications.length;
                        }
                    }
                })
                .catch(error => console.error('Dashboard update error:', error));
        }, 30000);
        
        // Emergency button click handler
        document.querySelector('.emergency-trigger')?.addEventListener('click', function() {
            handleEmergencyAlert();
        });
        
        // Initialize tooltips
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
    </script>
</body>
</html>
