<?php
require_once '../classes/Security.php';
require_once '../classes/Host.php';
require_once '../classes/Doctor.php';
require_once '../classes/Nurse.php';

// Initialize security
$security = Security::getInstance();
$security->startSecureSession();

// Check if user is logged in and is a host
if (!$security->isLoggedIn() || $_SESSION['role'] !== 'host') {
    header("Location: ../auth/login.php");
    exit();
}

// Get the patient ID from URL
$patientId = isset($_GET['patient_id']) ? (int)$_GET['patient_id'] : 0;

if (!$patientId) {
    header("Location: patients.php");
    exit();
}

// Initialize objects
$host = new Host(['id' => $_SESSION['user_id']]);
$doctor = new Doctor();
$nurse = new Nurse();

$error = null;
$success = null;

try {
    // Get patient details
    $patient = $host->getPatient($patientId);
    
    if (!$patient) {
        header("Location: patients.php");
        exit();
    }

    // Get available doctors and nurses
    $doctors = $doctor->getAvailableDoctors();
    $nurses = $nurse->getAvailableNurses();

    // Handle form submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $appointmentData = [
            'patient_id' => $patientId,
            'provider_id' => $_POST['provider_id'],
            'provider_type' => $_POST['provider_type'],
            'appointment_date' => $_POST['appointment_date'],
            'appointment_time' => $_POST['appointment_time'],
            'appointment_type' => $_POST['appointment_type'],
            'notes' => $_POST['notes'] ?? '',
            'status' => 'scheduled',
            'created_by' => $_SESSION['user_id']
        ];

        if ($host->scheduleAppointment($appointmentData)) {
            $success = "Appointment scheduled successfully!";
        } else {
            $error = "Failed to schedule appointment. Please try again.";
        }
    }
} catch (Exception $e) {
    $error = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Schedule Appointment - Care+</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Flatpickr CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="bg-light">
    <!-- Navigation -->
    <?php include '../includes/navigation.php'; ?>

    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <?php include '../includes/host-sidebar.php'; ?>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
                <!-- Header -->
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Schedule Appointment</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <button type="button" class="btn btn-outline-secondary" onclick="history.back()">
                            <i class="fas fa-arrow-left me-2"></i>Back
                        </button>
                    </div>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php echo htmlspecialchars($error); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php echo htmlspecialchars($success); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="row">
                    <div class="col-md-4 mb-4">
                        <!-- Patient Info Card -->
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-white py-3">
                                <h5 class="card-title mb-0">
                                    <i class="fas fa-user me-2"></i>
                                    Patient Information
                                </h5>
                            </div>
                            <div class="card-body">
                                <h6 class="mb-3"><?php echo htmlspecialchars($patient['name']); ?></h6>
                                <div class="small text-muted mb-2">
                                    <i class="fas fa-birthday-cake me-2"></i>
                                    <?php echo $patient['age']; ?> years old
                                </div>
                                <div class="small text-muted mb-2">
                                    <i class="fas fa-venus-mars me-2"></i>
                                    <?php echo ucfirst($patient['gender']); ?>
                                </div>
                                <?php if ($patient['blood_group']): ?>
                                    <div class="small text-muted mb-2">
                                        <i class="fas fa-tint me-2"></i>
                                        Blood Type: <?php echo $patient['blood_group']; ?>
                                    </div>
                                <?php endif; ?>
                                <?php if ($patient['emergency_contact']): ?>
                                    <div class="small text-muted mb-2">
                                        <i class="fas fa-phone me-2"></i>
                                        Emergency: <?php echo htmlspecialchars($patient['emergency_contact']); ?>
                                    </div>
                                <?php endif; ?>
                                <?php if ($patient['medical_history']): ?>
                                    <hr>
                                    <h6 class="mb-2">Medical History</h6>
                                    <p class="small text-muted">
                                        <?php echo nl2br(htmlspecialchars($patient['medical_history'])); ?>
                                    </p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-8">
                        <!-- Appointment Scheduling Form -->
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-white py-3">
                                <h5 class="card-title mb-0">
                                    <i class="fas fa-calendar-plus me-2"></i>
                                    Schedule New Appointment
                                </h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" id="appointmentForm" class="needs-validation" novalidate>
                                    <input type="hidden" name="csrf_token" value="<?php echo $security->getCSRFToken(); ?>">
                                    
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label">Provider Type*</label>
                                            <div class="btn-group w-100" role="group">
                                                <input type="radio" class="btn-check" name="provider_type" 
                                                       id="doctor" value="doctor" required 
                                                       onchange="updateProviderList()">
                                                <label class="btn btn-outline-primary" for="doctor">
                                                    <i class="fas fa-user-md me-2"></i>Doctor
                                                </label>
                                                
                                                <input type="radio" class="btn-check" name="provider_type" 
                                                       id="nurse" value="nurse" required
                                                       onchange="updateProviderList()">
                                                <label class="btn btn-outline-primary" for="nurse">
                                                    <i class="fas fa-user-nurse me-2"></i>Nurse
                                                </label>
                                            </div>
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
                                        
                                        <div class="col-12">
                                            <button type="submit" class="btn btn-primary">
                                                <i class="fas fa-calendar-check me-2"></i>
                                                Schedule Appointment
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Bootstrap Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Flatpickr -->
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    
    <!-- Custom JavaScript -->
    <script>
        // Initialize date picker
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

        // Initialize time picker
        flatpickr("#appointment_time", {
            enableTime: true,
            noCalendar: true,
            dateFormat: "H:i",
            minTime: "09:00",
            maxTime: "17:00",
            minuteIncrement: 30
        });

        // Update provider list based on selected type
        function updateProviderList() {
            const providerType = document.querySelector('input[name="provider_type"]:checked').value;
            const providerSelect = document.getElementById('provider_id');
            
            // Clear current options
            providerSelect.innerHTML = '<option value="">Select a provider</option>';
            providerSelect.disabled = true;
            
            // Add providers based on type
            const providers = providerType === 'doctor' ? <?php echo json_encode($doctors); ?> : <?php echo json_encode($nurses); ?>;
            
            providers.forEach(provider => {
                const option = document.createElement('option');
                option.value = provider.id;
                option.textContent = `${provider.name} - ${provider.specialization || provider.department}`;
                providerSelect.appendChild(option);
            });
            
            providerSelect.disabled = false;
        }

        // Form validation
        (function() {
            'use strict';
            window.addEventListener('load', function() {
                var forms = document.getElementsByClassName('needs-validation');
                Array.prototype.filter.call(forms, function(form) {
                    form.addEventListener('submit', function(event) {
                        if (form.checkValidity() === false) {
                            event.preventDefault();
                            event.stopPropagation();
                        }
                        form.classList.add('was-validated');
                    }, false);
                });
            }, false);
        })();
    </script>
</body>
</html>
