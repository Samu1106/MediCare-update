<?php
require_once '../classes/Security.php';
require_once '../classes/Host.php';
require_once '../classes/Patient.php';

// Initialize security
$security = Security::getInstance();
$security->startSecureSession();

// Check if user is logged in and is a host
if (!$security->isLoggedIn() || $_SESSION['role'] !== 'host') {
    header("Location: ../auth/login.php");
    exit();
}

// Get host instance
$host = new Host(['id' => $_SESSION['user_id']]);

// Get all patients under this host
try {
    $patients = $host->getPatients();
    $appointments = $host->getAllAppointments();
    $emergencyAlerts = $host->getEmergencyAlerts('active');
} catch (Exception $e) {
    $error = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Host Dashboard - Care+</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary fixed-top">
        <div class="container-fluid">
            <a class="navbar-brand" href="#">
                <i class="fas fa-heartbeat me-2"></i>Care+
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user-circle me-1"></i><?php echo htmlspecialchars($_SESSION['full_name']); ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user me-2"></i>Profile</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="../auth/logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-3 col-lg-2 d-md-block bg-light sidebar">
                <div class="position-sticky pt-3">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link active" href="dashboard.php">
                                <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="patients.php">
                                <i class="fas fa-user-injured me-2"></i>Patients
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="appointments.php">
                                <i class="fas fa-calendar-alt me-2"></i>Appointments
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="health-records.php">
                                <i class="fas fa-notes-medical me-2"></i>Health Records
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="prescriptions.php">
                                <i class="fas fa-prescription me-2"></i>Prescriptions
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="payments.php">
                                <i class="fas fa-credit-card me-2"></i>Payments
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Main content area -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Dashboard</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <button type="button" class="btn btn-danger me-2" id="emergencyBtn">
                            <i class="fas fa-exclamation-triangle me-1"></i>Emergency Alert
                        </button>
                        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#appointmentModal">
                            <i class="fas fa-plus me-1"></i>New Appointment
                        </button>
                    </div>
                </div>

                <!-- Alert Messages -->
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php echo htmlspecialchars($error); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Emergency Alerts Section -->
                <?php if (!empty($emergencyAlerts)): ?>
                    <div class="alert alert-danger" role="alert">
                        <h4 class="alert-heading"><i class="fas fa-exclamation-circle me-2"></i>Active Emergency Alerts!</h4>
                        <?php foreach ($emergencyAlerts as $alert): ?>
                            <p class="mb-0">
                                Patient: <?php echo htmlspecialchars($alert['patient_name']); ?><br>
                                Type: <?php echo htmlspecialchars($alert['alert_type']); ?><br>
                                Description: <?php echo htmlspecialchars($alert['description']); ?><br>
                                Time: <?php echo date('Y-m-d H:i:s', strtotime($alert['created_at'])); ?>
                            </p>
                            <hr>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <!-- Stats Cards -->
                <div class="row">
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card border-left-primary h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                            Total Patients</div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                                            <?php echo count($patients); ?>
                                        </div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-users fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card border-left-success h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                            Upcoming Appointments</div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                                            <?php 
                                            $upcoming = array_filter($appointments, function($apt) {
                                                return $apt['status'] == 'scheduled';
                                            });
                                            echo count($upcoming);
                                            ?>
                                        </div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-calendar fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card border-left-warning h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                            Active Alerts</div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                                            <?php echo count($emergencyAlerts); ?>
                                        </div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-bell fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card border-left-info h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                            Today's Visits</div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                                            <?php 
                                            $today = array_filter($appointments, function($apt) {
                                                return $apt['appointment_date'] == date('Y-m-d');
                                            });
                                            echo count($today);
                                            ?>
                                        </div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-clipboard-list fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Appointments -->
                <div class="card mb-4">
                    <div class="card-header">
                        <i class="fas fa-calendar me-1"></i>
                        Recent Appointments
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>Patient</th>
                                        <th>Type</th>
                                        <th>Provider</th>
                                        <th>Date & Time</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $recentAppointments = array_slice($appointments, 0, 5);
                                    foreach ($recentAppointments as $apt): 
                                    ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($apt['patient_name']); ?></td>
                                        <td><?php echo htmlspecialchars($apt['type']); ?></td>
                                        <td><?php echo htmlspecialchars($apt['provider_name']); ?></td>
                                        <td>
                                            <?php 
                                            echo date('M d, Y', strtotime($apt['appointment_date'])) . ' at ' . 
                                                 date('h:i A', strtotime($apt['appointment_time'])); 
                                            ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php 
                                                echo match($apt['status']) {
                                                    'scheduled' => 'primary',
                                                    'completed' => 'success',
                                                    'cancelled' => 'danger',
                                                    default => 'secondary'
                                                };
                                            ?>">
                                                <?php echo ucfirst(htmlspecialchars($apt['status'])); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <button class="btn btn-primary" onclick="viewAppointment(<?php echo $apt['id']; ?>)">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <button class="btn btn-success book-appointment" 
                                                        data-patient-id="<?php echo $apt['patient_id']; ?>"
                                                        data-patient-name="<?php echo htmlspecialchars($apt['patient_name']); ?>">
                                                    <i class="fas fa-calendar-plus"></i>
                                                </button>
                                                <?php if ($apt['status'] == 'scheduled'): ?>
                                                <button class="btn btn-danger" onclick="cancelAppointment(<?php echo $apt['id']; ?>)">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- New Appointment Modal -->
    <div class="modal fade" id="appointmentModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Schedule New Appointment</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="appointmentForm" action="api/schedule-appointment.php" method="POST">
                        <div class="mb-3">
                            <label for="patient" class="form-label">Patient</label>
                            <select class="form-select" id="patient" name="patient_id" required>
                                <option value="">Select Patient</option>
                                <?php foreach ($patients as $patient): ?>
                                    <option value="<?php echo $patient['id']; ?>">
                                        <?php echo htmlspecialchars($patient['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="appointmentType" class="form-label">Appointment Type</label>
                            <select class="form-select" id="appointmentType" name="type" required>
                                <option value="">Select Type</option>
                                <option value="doctor">Doctor Visit</option>
                                <option value="nurse">Nurse Visit</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="provider" class="form-label">Provider</label>
                            <select class="form-select" id="provider" name="provider_id" required>
                                <option value="">Select Provider</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="appointmentDate" class="form-label">Date</label>
                            <input type="date" class="form-control" id="appointmentDate" name="appointment_date" required>
                        </div>
                        <div class="mb-3">
                            <label for="appointmentTime" class="form-label">Time</label>
                            <input type="time" class="form-control" id="appointmentTime" name="appointment_time" required>
                        </div>
                        <div class="mb-3">
                            <label for="symptoms" class="form-label">Symptoms/Notes</label>
                            <textarea class="form-control" id="symptoms" name="symptoms" rows="3"></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" form="appointmentForm" class="btn btn-primary">Schedule</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Emergency Alert Modal -->
    <div class="modal fade" id="emergencyModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">
                        <i class="fas fa-exclamation-triangle me-2"></i>Emergency Alert
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="emergencyForm" action="api/create-emergency.php" method="POST">
                        <div class="mb-3">
                            <label for="emergencyPatient" class="form-label">Patient</label>
                            <select class="form-select" id="emergencyPatient" name="patient_id" required>
                                <option value="">Select Patient</option>
                                <?php foreach ($patients as $patient): ?>
                                    <option value="<?php echo $patient['id']; ?>">
                                        <?php echo htmlspecialchars($patient['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="alertType" class="form-label">Emergency Type</label>
                            <select class="form-select" id="alertType" name="alert_type" required>
                                <option value="">Select Type</option>
                                <option value="medical">Medical Emergency</option>
                                <option value="ambulance">Need Ambulance</option>
                                <option value="critical">Critical Condition</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="3" required></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" form="emergencyForm" class="btn btn-danger">
                        <i class="fas fa-bell me-1"></i>Raise Alert
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JavaScript -->
    <script>
        // Handle Emergency Button Click
        document.getElementById('emergencyBtn').addEventListener('click', function() {
            var emergencyModal = new bootstrap.Modal(document.getElementById('emergencyModal'));
            emergencyModal.show();
        });

        // Handle Appointment Type Change
        document.getElementById('appointmentType').addEventListener('change', function() {
            const providerSelect = document.getElementById('provider');
            const type = this.value;
            
            // Clear current options
            providerSelect.innerHTML = '<option value="">Select Provider</option>';
            
            if (type) {
                // Fetch providers based on type
                fetch(`api/get-providers.php?type=${type}`)
                    .then(response => response.json())
                    .then(providers => {
                        providers.forEach(provider => {
                            const option = document.createElement('option');
                            option.value = provider.id;
                            option.textContent = provider.full_name;
                            providerSelect.appendChild(option);
                        });
                    })
                    .catch(error => console.error('Error:', error));
            }
        });

        // View Appointment Details
        function viewAppointment(id) {
            window.location.href = `appointment-details.php?id=${id}`;
        }

        // Cancel Appointment
        function cancelAppointment(id) {
            if (confirm('Are you sure you want to cancel this appointment?')) {
                fetch(`api/cancel-appointment.php?id=${id}`)
                    .then(response => response.json())
                    .then(result => {
                        if (result.success) {
                            location.reload();
                        } else {
                            alert(result.message || 'Failed to cancel appointment');
                        }
                    })
                    .catch(error => console.error('Error:', error));
            }
        }

        // Handle appointment booking
        document.querySelectorAll('.book-appointment').forEach(button => {
            button.addEventListener('click', function() {
                const patientId = this.dataset.patientId;
                const patientName = this.dataset.patientName;
                
                // Update modal title
                document.getElementById('appointmentModalLabel').textContent = `Schedule Appointment for ${patientName}`;
                
                // Set patient ID in form
                document.getElementById('patient_id').value = patientId;
                
                // Reset form
                document.getElementById('appointmentForm').reset();
                document.getElementById('provider_id').innerHTML = '<option value="">Select provider type first</option>';
                document.getElementById('provider_id').disabled = true;
                
                // Show modal
                new bootstrap.Modal(document.getElementById('appointmentModal')).show();
            });
        });

        // Update providers list when type is selected
        document.querySelectorAll('input[name="provider_type"]').forEach(radio => {
            radio.addEventListener('change', function() {
                const providerType = this.value;
                const providerSelect = document.getElementById('provider_id');
                
                // Clear and disable select
                providerSelect.innerHTML = '<option value="">Loading providers...</option>';
                providerSelect.disabled = true;
                
                // Fetch providers
                fetch(`../api/get_providers.php?type=${providerType}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            providerSelect.innerHTML = '<option value="">Select a provider</option>';
                            data.providers.forEach(provider => {
                                const option = document.createElement('option');
                                option.value = provider.id;
                                option.textContent = `${provider.name} - ${provider.specialization || provider.department}`;
                                providerSelect.appendChild(option);
                            });
                            providerSelect.disabled = false;
                        } else {
                            providerSelect.innerHTML = '<option value="">Failed to load providers</option>';
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        providerSelect.innerHTML = '<option value="">Failed to load providers</option>';
                    });
            });
        });

        // Handle appointment form submission
        document.getElementById('appointmentForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            if (this.checkValidity()) {
                const formData = new FormData(this);
                
                fetch('../api/schedule_appointment.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(result => {
                    if (result.success) {
                        bootstrap.Modal.getInstance(document.getElementById('appointmentModal')).hide();
                        showNotification('Appointment scheduled successfully!', 'success');
                        setTimeout(() => location.reload(), 1500);
                    } else {
                        showNotification(result.message || 'Failed to schedule appointment', 'danger');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showNotification('An error occurred. Please try again.', 'danger');
                });
            }
            
            this.classList.add('was-validated');
        });
    </script>

    <!-- Appointment Booking Modal -->
    <div class="modal fade" id="appointmentModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="appointmentModalLabel">Schedule Appointment</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="appointmentForm" class="needs-validation" novalidate>
                        <input type="hidden" name="csrf_token" value="<?php echo $security->getCSRFToken(); ?>">
                        <input type="hidden" name="patient_id" id="patient_id">
                        
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Provider Type*</label>
                                <div class="btn-group w-100" role="group">
                                    <input type="radio" class="btn-check" name="provider_type" 
                                           id="doctor" value="doctor" required>
                                    <label class="btn btn-outline-primary" for="doctor">
                                        <i class="fas fa-user-md me-2"></i>Doctor
                                    </label>
                                    
                                    <input type="radio" class="btn-check" name="provider_type" 
                                           id="nurse" value="nurse" required>
                                    <label class="btn btn-outline-primary" for="nurse">
                                        <i class="fas fa-user-nurse me-2"></i>Nurse
                                    </label>
                                </div>
                                <div class="invalid-feedback">Please select a provider type.</div>
                            </div>
                            
                            <div class="col-md-6">
                                <label for="provider_id" class="form-label">Select Provider*</label>
                                <select class="form-select" id="provider_id" name="provider_id" required disabled>
                                    <option value="">Select provider type first</option>
                                </select>
                                <div class="invalid-feedback">Please select a provider.</div>
                            </div>
                            
                            <div class="col-md-6">
                                <label for="appointment_date" class="form-label">Date*</label>
                                <input type="text" class="form-control" id="appointment_date" 
                                       name="appointment_date" required>
                                <div class="invalid-feedback">Please select a date.</div>
                            </div>
                            
                            <div class="col-md-6">
                                <label for="appointment_time" class="form-label">Time*</label>
                                <input type="text" class="form-control" id="appointment_time" 
                                       name="appointment_time" required>
                                <div class="invalid-feedback">Please select a time.</div>
                            </div>
                            
                            <div class="col-12">
                                <label for="appointment_type" class="form-label">Appointment Type*</label>
                                <select class="form-select" id="appointment_type" name="appointment_type" required>
                                    <option value="">Select type</option>
                                    <option value="routine_checkup">Routine Checkup</option>
                                    <option value="follow_up">Follow-up</option>
                                    <option value="medication_review">Medication Review</option>
                                    <option value="wound_care">Wound Care</option>
                                    <option value="vital_signs">Vital Signs Check</option>
                                    <option value="lab_work">Lab Work</option>
                                    <option value="therapy">Therapy Session</option>
                                    <option value="emergency">Emergency Visit</option>
                                </select>
                                <div class="invalid-feedback">Please select appointment type.</div>
                            </div>
                            
                            <div class="col-12">
                                <label for="notes" class="form-label">Notes</label>
                                <textarea class="form-control" id="notes" name="notes" rows="3"
                                          placeholder="Additional notes or special instructions..."></textarea>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" form="appointmentForm" class="btn btn-primary">
                        <i class="fas fa-calendar-check me-2"></i>Schedule Appointment
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Include Flatpickr -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    
    <script>
        // Initialize Flatpickr date and time pickers
        flatpickr("#appointment_date", {
            minDate: "today",
            maxDate: new Date().fp_incr(60), // Allow booking up to 60 days in advance
            disable: [
                function(date) {
                    // Disable Sundays
                    return date.getDay() === 0;
                }
            ],
            dateFormat: "Y-m-d"
        });

        flatpickr("#appointment_time", {
            enableTime: true,
            noCalendar: true,
            dateFormat: "H:i",
            minTime: "09:00",
            maxTime: "17:00",
            minuteIncrement: 30
        });
    </script>
</body>
</html>
