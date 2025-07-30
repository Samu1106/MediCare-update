<?php
session_start();
require_once '../classes/Patient.php';

// Check if user is logged in and is a host
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'host') {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = '';
$error = '';
$patient = new Patient();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $age = intval($_POST['age']);
    $gender = $_POST['gender'];
    $blood_group = trim($_POST['blood_group']);
    $medical_history = trim($_POST['medical_history']);
    $emergency_contact = trim($_POST['emergency_contact']);
    $current_medications = trim($_POST['current_medications']);
    $allergies = trim($_POST['allergies']);
    
    if (empty($name) || empty($age) || empty($gender)) {
        $error = 'Please fill in all required fields.';
    } else {
        $patientData = [
            'host_id' => $user_id,
            'name' => $name,
            'age' => $age,
            'gender' => $gender,
            'blood_group' => $blood_group,
            'medical_history' => $medical_history,
            'emergency_contact' => $emergency_contact,
            'current_medications' => $current_medications,
            'allergies' => $allergies
        ];
        
        try {
            if ($patient->create($patientData)) {
                $message = 'Patient added successfully!';
                // Clear form data
                $name = $age = $gender = $blood_group = $medical_history = $emergency_contact = $current_medications = $allergies = '';
            } else {
                $error = 'Error adding patient. Please try again.';
            }
        } catch (Exception $e) {
            $error = 'Error: ' . $e->getMessage();
        }
    }
}

// Get host's patients
$patients = $patient->getPatientsByHost($user_id);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Patients | Care+ System</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="../index.php">
                <i class="fas fa-heartbeat me-2"></i>
                Care+
            </a>
            
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="../dashboard.php">
                    <i class="fas fa-tachometer-alt me-1"></i>Dashboard
                </a>
                <a class="nav-link" href="../auth/logout.php">
                    <i class="fas fa-sign-out-alt me-1"></i>Logout
                </a>
            </div>
        </div>
    </nav>

    <!-- Page Header -->
    <div class="dashboard-header">
        <div class="container-fluid">
            <div class="row">
                <div class="col-12">
                    <h1 class="h3 mb-0">
                        <i class="fas fa-users me-2"></i>
                        My Patients
                    </h1>
                    <p class="mb-0 opacity-75">Manage your elderly care patients</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container-fluid">
        <?php if ($message): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i>
                <?php echo htmlspecialchars($message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i>
                <?php echo htmlspecialchars($error); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row">
            <!-- Add Patient Form -->
            <div class="col-lg-4 mb-4">
                <div class="dashboard-card">
                    <h5 class="card-title mb-4">
                        <i class="fas fa-user-plus me-2"></i>
                        Add New Patient
                    </h5>
                    
                    <form method="POST" class="needs-validation" novalidate>
                        <div class="mb-3">
                            <label for="name" class="form-label">Full Name *</label>
                            <input type="text" class="form-control" id="name" name="name" 
                                   value="<?php echo htmlspecialchars($name ?? ''); ?>" required>
                            <div class="invalid-feedback">Please provide the patient's name.</div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="age" class="form-label">Age *</label>
                                <input type="number" class="form-control" id="age" name="age" 
                                       value="<?php echo htmlspecialchars($age ?? ''); ?>" min="1" max="150" required>
                                <div class="invalid-feedback">Please provide valid age.</div>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="gender" class="form-label">Gender *</label>
                                <select class="form-select" id="gender" name="gender" required>
                                    <option value="">Select Gender</option>
                                    <option value="male" <?php echo (($gender ?? '') === 'male') ? 'selected' : ''; ?>>Male</option>
                                    <option value="female" <?php echo (($gender ?? '') === 'female') ? 'selected' : ''; ?>>Female</option>
                                    <option value="other" <?php echo (($gender ?? '') === 'other') ? 'selected' : ''; ?>>Other</option>
                                </select>
                                <div class="invalid-feedback">Please select gender.</div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="blood_group" class="form-label">Blood Group</label>
                            <select class="form-select" id="blood_group" name="blood_group">
                                <option value="">Select Blood Group</option>
                                <option value="A+" <?php echo (($blood_group ?? '') === 'A+') ? 'selected' : ''; ?>>A+</option>
                                <option value="A-" <?php echo (($blood_group ?? '') === 'A-') ? 'selected' : ''; ?>>A-</option>
                                <option value="B+" <?php echo (($blood_group ?? '') === 'B+') ? 'selected' : ''; ?>>B+</option>
                                <option value="B-" <?php echo (($blood_group ?? '') === 'B-') ? 'selected' : ''; ?>>B-</option>
                                <option value="AB+" <?php echo (($blood_group ?? '') === 'AB+') ? 'selected' : ''; ?>>AB+</option>
                                <option value="AB-" <?php echo (($blood_group ?? '') === 'AB-') ? 'selected' : ''; ?>>AB-</option>
                                <option value="O+" <?php echo (($blood_group ?? '') === 'O+') ? 'selected' : ''; ?>>O+</option>
                                <option value="O-" <?php echo (($blood_group ?? '') === 'O-') ? 'selected' : ''; ?>>O-</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="emergency_contact" class="form-label">Emergency Contact</label>
                            <input type="tel" class="form-control" id="emergency_contact" name="emergency_contact" 
                                   value="<?php echo htmlspecialchars($emergency_contact ?? ''); ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label for="medical_history" class="form-label">Medical History</label>
                            <textarea class="form-control" id="medical_history" name="medical_history" rows="3"><?php echo htmlspecialchars($medical_history ?? ''); ?></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label for="current_medications" class="form-label">Current Medications</label>
                            <textarea class="form-control" id="current_medications" name="current_medications" rows="2"><?php echo htmlspecialchars($current_medications ?? ''); ?></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label for="allergies" class="form-label">Allergies</label>
                            <textarea class="form-control" id="allergies" name="allergies" rows="2"><?php echo htmlspecialchars($allergies ?? ''); ?></textarea>
                        </div>
                        
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-user-plus me-2"></i>
                                Add Patient
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Patients List -->
            <div class="col-lg-8 mb-4">
                <div class="dashboard-card">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-list me-2"></i>
                            Patients List (<?php echo count($patients); ?>)
                        </h5>
                        
                        <div class="input-group" style="max-width: 300px;">
                            <input type="text" class="form-control search-input" placeholder="Search patients..." 
                                   data-search-type="patients">
                            <span class="input-group-text">
                                <i class="fas fa-search"></i>
                            </span>
                        </div>
                    </div>
                    
                    <?php if (empty($patients)): ?>
                        <div class="text-center py-5 text-muted">
                            <i class="fas fa-user-plus fa-3x mb-3"></i>
                            <h5>No Patients Added Yet</h5>
                            <p>Add your first patient using the form on the left.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Patient Info</th>
                                        <th>Contact</th>
                                        <th>Medical Info</th>
                                        <th>Added</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($patients as $patient): ?>
                                        <tr>
                                            <td>
                                                <div>
                                                    <strong><?php echo htmlspecialchars($patient['name']); ?></strong>
                                                    <br>
                                                    <small class="text-muted">
                                                        <?php echo $patient['age']; ?> years, 
                                                        <?php echo ucfirst($patient['gender']); ?>
                                                        <?php if ($patient['blood_group']): ?>
                                                            | <?php echo $patient['blood_group']; ?>
                                                        <?php endif; ?>
                                                    </small>
                                                </div>
                                            </td>
                                            <td>
                                                <?php if ($patient['emergency_contact']): ?>
                                                    <i class="fas fa-phone me-1"></i>
                                                    <?php echo htmlspecialchars($patient['emergency_contact']); ?>
                                                <?php else: ?>
                                                    <span class="text-muted">Not provided</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($patient['medical_history']): ?>
                                                    <span class="badge bg-info" title="<?php echo htmlspecialchars($patient['medical_history']); ?>">
                                                        Medical History
                                                    </span>
                                                <?php endif; ?>
                                                <?php if ($patient['allergies']): ?>
                                                    <span class="badge bg-warning" title="<?php echo htmlspecialchars($patient['allergies']); ?>">
                                                        Allergies
                                                    </span>
                                                <?php endif; ?>
                                                <?php if ($patient['current_medications']): ?>
                                                    <span class="badge bg-secondary" title="<?php echo htmlspecialchars($patient['current_medications']); ?>">
                                                        Medications
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <small class="text-muted">
                                                    <?php echo date('M d, Y', strtotime($patient['created_at'])); ?>
                                                </small>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <button class="btn btn-outline-primary" title="View Details"
                                                            data-bs-toggle="modal" data-bs-target="#patientModal"
                                                            data-patient-id="<?php echo $patient['id']; ?>">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                    <a href="book_appointment.php?patient_id=<?php echo $patient['id']; ?>" 
                                                       class="btn btn-outline-success" title="Book Appointment">
                                                        <i class="fas fa-calendar-plus"></i>
                                                    </a>
                                                    <button class="btn btn-outline-info" title="Health Records"
                                                            onclick="viewHealthRecords(<?php echo $patient['id']; ?>)">
                                                        <i class="fas fa-heartbeat"></i>
                                                    </button>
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
        </div>
    </div>

    <!-- Patient Details Modal -->
    <div class="modal fade" id="patientModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Patient Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div id="patientDetails">
                        <div class="text-center">
                            <div class="spinner-border" role="status">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" onclick="editPatient()">Edit Patient</button>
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
    <script src="../assets/js/main.js"></script>
    
    <script>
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
        
        // Load patient details in modal
        document.getElementById('patientModal').addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            const patientId = button.getAttribute('data-patient-id');
            
            fetch(`../api/get_patient.php?id=${patientId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const patient = data.patient;
                        document.getElementById('patientDetails').innerHTML = `
                            <div class="row">
                                <div class="col-md-6">
                                    <h6>Personal Information</h6>
                                    <p><strong>Name:</strong> ${patient.name}</p>
                                    <p><strong>Age:</strong> ${patient.age} years</p>
                                    <p><strong>Gender:</strong> ${patient.gender}</p>
                                    <p><strong>Blood Group:</strong> ${patient.blood_group || 'Not specified'}</p>
                                    <p><strong>Emergency Contact:</strong> ${patient.emergency_contact || 'Not specified'}</p>
                                </div>
                                <div class="col-md-6">
                                    <h6>Medical Information</h6>
                                    <p><strong>Medical History:</strong><br>${patient.medical_history || 'None specified'}</p>
                                    <p><strong>Current Medications:</strong><br>${patient.current_medications || 'None specified'}</p>
                                    <p><strong>Allergies:</strong><br>${patient.allergies || 'None specified'}</p>
                                </div>
                            </div>
                        `;
                    } else {
                        document.getElementById('patientDetails').innerHTML = '<div class="alert alert-danger">Error loading patient details</div>';
                    }
                })
                .catch(error => {
                    document.getElementById('patientDetails').innerHTML = '<div class="alert alert-danger">Error loading patient details</div>';
                });
        });
        
        // View health records
        function viewHealthRecords(patientId) {
            // This would open another modal or redirect to health records page
            window.location.href = `health_records.php?patient_id=${patientId}`;
        }
        
        // Edit patient
        function editPatient() {
            // This would switch modal to edit mode or redirect to edit page
            alert('Edit functionality would be implemented here');
        }
        
        // Initialize tooltips
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
    </script>
</body>
</html>
