<nav id="sidebarMenu" class="col-md-3 col-lg-2 d-md-block bg-white sidebar collapse">
    <div class="position-sticky pt-3">
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : ''; ?>" 
                   href="dashboard.php">
                    <i class="fas fa-tachometer-alt me-2"></i>
                    Dashboard
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'patients.php' ? 'active' : ''; ?>" 
                   href="patients.php">
                    <i class="fas fa-users me-2"></i>
                    Patients
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'appointments.php' ? 'active' : ''; ?>" 
                   href="appointments.php">
                    <i class="fas fa-calendar-alt me-2"></i>
                    Appointments
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'health-records.php' ? 'active' : ''; ?>" 
                   href="health-records.php">
                    <i class="fas fa-heartbeat me-2"></i>
                    Health Records
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'medications.php' ? 'active' : ''; ?>" 
                   href="medications.php">
                    <i class="fas fa-pills me-2"></i>
                    Medications
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'alerts.php' ? 'active' : ''; ?>" 
                   href="alerts.php">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    Emergency Alerts
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'reports.php' ? 'active' : ''; ?>" 
                   href="reports.php">
                    <i class="fas fa-chart-bar me-2"></i>
                    Reports
                </a>
            </li>
        </ul>

        <h6 class="sidebar-heading d-flex justify-content-between align-items-center px-3 mt-4 mb-1 text-muted">
            <span>Quick Actions</span>
        </h6>
        
        <ul class="nav flex-column mb-2">
            <li class="nav-item">
                <a class="nav-link" href="add-patient.php">
                    <i class="fas fa-user-plus me-2"></i>
                    Add New Patient
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="#" onclick="showEmergencyModal(); return false;">
                    <i class="fas fa-ambulance me-2"></i>
                    Emergency Alert
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="schedule-appointment.php">
                    <i class="fas fa-calendar-plus me-2"></i>
                    Schedule Appointment
                </a>
            </li>
        </ul>

        <h6 class="sidebar-heading d-flex justify-content-between align-items-center px-3 mt-4 mb-1 text-muted">
            <span>Support</span>
        </h6>
        
        <ul class="nav flex-column mb-2">
            <li class="nav-item">
                <a class="nav-link" href="help.php">
                    <i class="fas fa-question-circle me-2"></i>
                    Help Center
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="contact-support.php">
                    <i class="fas fa-headset me-2"></i>
                    Contact Support
                </a>
            </li>
        </ul>
    </div>
</nav>
