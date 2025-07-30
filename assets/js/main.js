// Care+ Main JavaScript Module

// Global configuration
const CONFIG = {
    EMERGENCY_CHECK_INTERVAL: 30000, // 30 seconds
    NOTIFICATION_CHECK_INTERVAL: 60000, // 1 minute
    API_ENDPOINTS: {
        EMERGENCY: '/api/emergency_alert.php',
        NOTIFICATIONS: '/api/get_notifications.php',
        APPOINTMENTS: '/api/appointments.php',
        PATIENTS: '/api/get_patient.php'
    },
    THEMES: {
        LIGHT: 'light',
        DARK: 'dark'
    }
};

// Global state
const state = {
    currentUser: null,
    notifications: [],
    emergencyAlerts: [],
    theme: localStorage.getItem('careplus-theme') || CONFIG.THEMES.LIGHT,
    intervals: {
        emergency: null,
        notifications: null
    }
};

// Initialize the application
document.addEventListener('DOMContentLoaded', function() {
    initializeApp();
    setupEventListeners();
    startBackgroundTasks();
});

// Initialize application
function initializeApp() {
    // Initialize Bootstrap components
    initializeBootstrapComponents();
    
    // Apply saved theme
    applyTheme(state.theme);
    
    // Check user session
    checkUserSession();
    
    // Load initial data
    loadInitialData();
}

// Initialize Bootstrap components
function initializeBootstrapComponents() {
    // Tooltips
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(tooltipTriggerEl => new bootstrap.Tooltip(tooltipTriggerEl));

    // Popovers
    const popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
    popoverTriggerList.map(popoverTriggerEl => new bootstrap.Popover(popoverTriggerEl));

    // Toasts
    const toastElList = [].slice.call(document.querySelectorAll('.toast'));
    toastElList.map(toastEl => new bootstrap.Toast(toastEl));
}

// Setup Event Listeners
function setupEventListeners() {
    // Theme toggle
    const themeToggle = document.getElementById('themeToggle');
    if (themeToggle) {
        themeToggle.addEventListener('click', toggleTheme);
    }

    // Emergency alert form
    const emergencyForm = document.getElementById('emergencyForm');
    if (emergencyForm) {
        emergencyForm.addEventListener('submit', handleEmergencySubmit);
    }

    // Appointment form
    const appointmentForm = document.getElementById('appointmentForm');
    if (appointmentForm) {
        appointmentForm.addEventListener('submit', handleAppointmentSubmit);
    }

    // Patient selection in forms
    setupPatientSelectionHandlers();

    // Notification handlers
    setupNotificationHandlers();
}

// Start Background Tasks
function startBackgroundTasks() {
    // Start emergency alerts check
    if (state.intervals.emergency) {
        clearInterval(state.intervals.emergency);
    }
    checkEmergencyAlerts();
    state.intervals.emergency = setInterval(checkEmergencyAlerts, CONFIG.EMERGENCY_CHECK_INTERVAL);

    // Start notifications check
    if (state.intervals.notifications) {
        clearInterval(state.intervals.notifications);
    }
    checkNotifications();
    state.intervals.notifications = setInterval(checkNotifications, CONFIG.NOTIFICATION_CHECK_INTERVAL);
}

// Emergency Alert Handling
async function handleEmergencySubmit(event) {
    event.preventDefault();
    showSpinner();

    try {
        const formData = new FormData(event.target);
        const response = await fetch(CONFIG.API_ENDPOINTS.EMERGENCY, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                patientId: formData.get('patient_id'),
                alertType: formData.get('alert_type'),
                description: formData.get('description'),
                location: formData.get('location')
            })
        });

        const result = await response.json();

        if (!response.ok) {
            throw new Error(result.message || 'Failed to create emergency alert');
        }

        showNotification('Emergency alert sent successfully!', 'success');
        closeModal('emergencyModal');
        await loadEmergencyAlerts();
        playEmergencySound();

    } catch (error) {
        console.error('Emergency alert error:', error);
        showNotification(error.message, 'danger');
    } finally {
        hideSpinner();
    }
}

// Appointment Handling
async function handleAppointmentSubmit(event) {
    event.preventDefault();
    showSpinner();

    try {
        const formData = new FormData(event.target);
        const response = await fetch(CONFIG.API_ENDPOINTS.APPOINTMENTS, {
            method: 'POST',
            body: formData
        });

        const result = await response.json();

        if (!response.ok) {
            throw new Error(result.message || 'Failed to schedule appointment');
        }

        showNotification('Appointment scheduled successfully!', 'success');
        closeModal('appointmentModal');
        await loadAppointments();

    } catch (error) {
        console.error('Appointment scheduling error:', error);
        showNotification(error.message, 'danger');
    } finally {
        hideSpinner();
    }
}

// Patient Selection Handlers
function setupPatientSelectionHandlers() {
    const patientSelects = document.querySelectorAll('.patient-select');
    patientSelects.forEach(select => {
        select.addEventListener('change', loadPatientDetails);
    });
}

// Load Patient Details
async function loadPatientDetails(event) {
    const patientId = event.target.value;
    if (!patientId) return;

    showSpinner();

    try {
        const response = await fetch(`${CONFIG.API_ENDPOINTS.PATIENTS}?id=${patientId}`);
        const result = await response.json();

        if (!response.ok) {
            throw new Error(result.message || 'Failed to load patient details');
        }

        updatePatientDetailsUI(result.patient);

    } catch (error) {
        console.error('Patient details error:', error);
        showNotification(error.message, 'danger');
    } finally {
        hideSpinner();
    }
}

// UI Updates
function updatePatientDetailsUI(patient) {
    const containers = document.querySelectorAll('.patient-details');
    containers.forEach(container => {
        container.innerHTML = `
            <div class="row">
                <div class="col-md-6">
                    <p><strong>Name:</strong> ${escapeHtml(patient.name)}</p>
                    <p><strong>Age:</strong> ${patient.age}</p>
                    <p><strong>Gender:</strong> ${escapeHtml(patient.gender)}</p>
                </div>
                <div class="col-md-6">
                    <p><strong>Medical History:</strong> ${escapeHtml(patient.medical_history || 'None')}</p>
                    <p><strong>Current Medications:</strong> ${escapeHtml(patient.current_medications || 'None')}</p>
                    <p><strong>Allergies:</strong> ${escapeHtml(patient.allergies || 'None')}</p>
                </div>
            </div>
        `;
    });
}

// Emergency Alerts Check
async function checkEmergencyAlerts() {
    try {
        const response = await fetch(CONFIG.API_ENDPOINTS.EMERGENCY);
        const result = await response.json();

        if (!response.ok) {
            throw new Error(result.message || 'Failed to check emergency alerts');
        }

        if (result.alerts.length > state.emergencyAlerts.length) {
            // New alerts received
            const newAlerts = result.alerts.filter(alert => 
                !state.emergencyAlerts.some(existing => existing.id === alert.id)
            );
            
            if (newAlerts.length > 0) {
                playEmergencySound();
                showEmergencyNotifications(newAlerts);
            }
        }

        state.emergencyAlerts = result.alerts;
        updateEmergencyAlertsUI(result.alerts);

    } catch (error) {
        console.error('Emergency alerts check error:', error);
    }
}

// Update Emergency Alerts UI
function updateEmergencyAlertsUI(alerts) {
    const container = document.querySelector('.emergency-alerts');
    if (!container) return;

    if (alerts.length === 0) {
        container.innerHTML = '<div class="alert alert-info">No active emergency alerts</div>';
        return;
    }

    container.innerHTML = alerts.map(alert => `
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <h5 class="alert-heading">
                <i class="fas fa-exclamation-triangle me-2"></i>
                Emergency Alert: ${escapeHtml(alert.alert_type)}
            </h5>
            <p class="mb-0">
                <strong>Patient:</strong> ${escapeHtml(alert.patient_name)}<br>
                <strong>Description:</strong> ${escapeHtml(alert.description)}<br>
                <strong>Time:</strong> ${formatDateTime(alert.created_at)}
            </p>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    `).join('');
}

// Utility Functions
function showSpinner() {
    const spinner = document.createElement('div');
    spinner.className = 'spinner-overlay';
    spinner.innerHTML = `
        <div class="spinner-border text-primary" role="status">
            <span class="visually-hidden">Loading...</span>
        </div>
    `;
    document.body.appendChild(spinner);
}

function hideSpinner() {
    const spinner = document.querySelector('.spinner-overlay');
    if (spinner) {
        spinner.remove();
    }
}

function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `alert alert-${type} alert-dismissible fade show position-fixed top-0 end-0 m-3`;
    notification.setAttribute('role', 'alert');
    notification.style.zIndex = '9999';
    notification.innerHTML = `
        ${escapeHtml(message)}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    `;
    document.body.appendChild(notification);

    setTimeout(() => {
        notification.remove();
    }, 5000);
}

function closeModal(modalId) {
    const modalElement = document.getElementById(modalId);
    if (modalElement) {
        const modalInstance = bootstrap.Modal.getInstance(modalElement);
        if (modalInstance) {
            modalInstance.hide();
        }
    }
}

function playEmergencySound() {
    const audio = new Audio('/assets/sounds/emergency.mp3');
    audio.play().catch(error => console.log('Error playing sound:', error));
}

function formatDateTime(date) {
    return new Date(date).toLocaleString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

function escapeHtml(unsafe) {
    if (typeof unsafe !== 'string') return '';
    return unsafe
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}

function applyTheme(theme) {
    document.body.setAttribute('data-theme', theme);
    localStorage.setItem('careplus-theme', theme);
    state.theme = theme;
}

function toggleTheme() {
    const newTheme = state.theme === CONFIG.THEMES.LIGHT ? CONFIG.THEMES.DARK : CONFIG.THEMES.LIGHT;
    applyTheme(newTheme);
}

// Export functions for use in other scripts
window.CarePlus = {
    handleEmergencySubmit,
    handleAppointmentSubmit,
    loadPatientDetails,
    checkEmergencyAlerts,
    showNotification,
    formatDateTime,
    toggleTheme
};
    if (savedTheme) {
        document.body.setAttribute('data-theme', savedTheme);
    }
}

// Setup event listeners
function setupEventListeners() {
    // Form validation
    setupFormValidation();
    
    // Emergency button
    setupEmergencyButton();
    
    // Real-time features
    setupRealTimeFeatures();
    
    // Search functionality
    setupSearchFunctionality();
    
    // Modal handlers
    setupModalHandlers();
}

// Form validation
function setupFormValidation() {
    const forms = document.querySelectorAll('.needs-validation');
    
    Array.from(forms).forEach(form => {
        form.addEventListener('submit', event => {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    });

    // Custom validators
    setupCustomValidators();
}

// Custom form validators
function setupCustomValidators() {
    // Phone number validation
    const phoneInputs = document.querySelectorAll('input[type="tel"]');
    phoneInputs.forEach(input => {
        input.addEventListener('input', function() {
            const phoneRegex = /^[0-9]{10}$/;
            if (!phoneRegex.test(this.value.replace(/\D/g, ''))) {
                this.setCustomValidity('Please enter a valid 10-digit phone number');
            } else {
                this.setCustomValidity('');
            }
        });
    });

    // Email validation
    const emailInputs = document.querySelectorAll('input[type="email"]');
    emailInputs.forEach(input => {
        input.addEventListener('input', function() {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(this.value)) {
                this.setCustomValidity('Please enter a valid email address');
            } else {
                this.setCustomValidity('');
            }
        });
    });

    // Password strength validation
    const passwordInputs = document.querySelectorAll('input[type="password"]');
    passwordInputs.forEach(input => {
        input.addEventListener('input', function() {
            const password = this.value;
            const strength = checkPasswordStrength(password);
            updatePasswordStrengthIndicator(this, strength);
        });
    });
}

// Check password strength
function checkPasswordStrength(password) {
    let strength = 0;
    
    if (password.length >= 8) strength++;
    if (/[a-z]/.test(password)) strength++;
    if (/[A-Z]/.test(password)) strength++;
    if (/[0-9]/.test(password)) strength++;
    if (/[^A-Za-z0-9]/.test(password)) strength++;
    
    return strength;
}

// Update password strength indicator
function updatePasswordStrengthIndicator(input, strength) {
    let indicator = input.parentNode.querySelector('.password-strength');
    if (!indicator) {
        indicator = document.createElement('div');
        indicator.className = 'password-strength mt-2';
        input.parentNode.appendChild(indicator);
    }
    
    const strengthLevels = ['Very Weak', 'Weak', 'Fair', 'Good', 'Strong'];
    const strengthColors = ['danger', 'warning', 'info', 'primary', 'success'];
    
    indicator.innerHTML = `
        <div class="progress" style="height: 6px;">
            <div class="progress-bar bg-${strengthColors[strength - 1] || 'danger'}" 
                 style="width: ${(strength / 5) * 100}%"></div>
        </div>
        <small class="text-${strengthColors[strength - 1] || 'danger'}">
            Password strength: ${strengthLevels[strength - 1] || 'Very Weak'}
        </small>
    `;
}

// Emergency button functionality
function setupEmergencyButton() {
    const emergencyBtn = document.querySelector('.emergency-btn');
    if (emergencyBtn) {
        emergencyBtn.addEventListener('click', function() {
            handleEmergencyAlert();
        });
    }
}

// Handle emergency alert
function handleEmergencyAlert() {
    Swal.fire({
        title: 'Emergency Alert!',
        text: 'Are you sure you want to trigger an emergency alert?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#e74c3c',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Yes, Send Alert!',
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (result.isConfirmed) {
            sendEmergencyAlert();
        }
    });
}

// Send emergency alert
function sendEmergencyAlert() {
    showLoadingSpinner();
    
    // Get current location if available
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(
            position => {
                const location = {
                    latitude: position.coords.latitude,
                    longitude: position.coords.longitude
                };
                processEmergencyAlert(location);
            },
            error => {
                processEmergencyAlert(null);
            }
        );
    } else {
        processEmergencyAlert(null);
    }
}

// Process emergency alert
function processEmergencyAlert(location) {
    const alertData = {
        patientId: currentUser?.patientId || null,
        triggeredBy: currentUser?.id || null,
        alertType: 'medical',
        description: 'Emergency alert triggered by user',
        location: location
    };
    
    fetch('api/emergency_alert.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(alertData)
    })
    .then(response => response.json())
    .then(data => {
        hideLoadingSpinner();
        if (data.success) {
            showNotification('Emergency alert sent successfully!', 'success');
            Swal.fire({
                title: 'Alert Sent!',
                text: 'Emergency services have been notified. Help is on the way.',
                icon: 'success',
                confirmButtonColor: '#27ae60'
            });
        } else {
            showNotification('Failed to send emergency alert', 'error');
        }
    })
    .catch(error => {
        hideLoadingSpinner();
        showNotification('Error sending emergency alert', 'error');
        console.error('Emergency alert error:', error);
    });
}

// Real-time features
function setupRealTimeFeatures() {
    // Check for new notifications every 30 seconds
    setInterval(checkNotifications, 30000);
    
    // Update dashboard data every 2 minutes
    if (document.querySelector('.dashboard-container')) {
        setInterval(updateDashboardData, 120000);
    }
    
    // Auto-save forms every 10 seconds
    setupAutoSave();
}

// Check for new notifications
function checkNotifications() {
    if (!currentUser) return;
    
    fetch('api/get_notifications.php')
        .then(response => response.json())
        .then(data => {
            if (data.success && data.notifications.length > 0) {
                updateNotificationBadge(data.notifications.length);
                notifications = data.notifications;
                
                // Show new notifications
                data.notifications.forEach(notification => {
                    if (!notification.is_read) {
                        showNotification(notification.message, notification.type);
                    }
                });
            }
        })
        .catch(error => console.error('Notification check error:', error));
}

// Update notification badge
function updateNotificationBadge(count) {
    const badge = document.querySelector('.notification-badge');
    if (badge) {
        badge.textContent = count;
        badge.style.display = count > 0 ? 'inline' : 'none';
    }
}

// Update dashboard data
function updateDashboardData() {
    fetch('api/get_dashboard_data.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                updateDashboardStats(data.stats);
                updateRecentActivity(data.recent_activity);
            }
        })
        .catch(error => console.error('Dashboard update error:', error));
}

// Update dashboard statistics
function updateDashboardStats(stats) {
    Object.keys(stats).forEach(key => {
        const element = document.querySelector(`[data-stat="${key}"]`);
        if (element) {
            animateValue(element, parseInt(element.textContent), stats[key], 1000);
        }
    });
}

// Animate value changes
function animateValue(element, start, end, duration) {
    const range = end - start;
    const startTime = performance.now();
    
    function updateValue(currentTime) {
        const elapsed = currentTime - startTime;
        const progress = Math.min(elapsed / duration, 1);
        const current = Math.round(start + (range * progress));
        
        element.textContent = current;
        
        if (progress < 1) {
            requestAnimationFrame(updateValue);
        }
    }
    
    requestAnimationFrame(updateValue);
}

// Auto-save functionality
function setupAutoSave() {
    const forms = document.querySelectorAll('.auto-save');
    
    forms.forEach(form => {
        const inputs = form.querySelectorAll('input, textarea, select');
        inputs.forEach(input => {
            input.addEventListener('input', debounce(() => {
                autoSaveForm(form);
            }, 2000));
        });
    });
}

// Auto-save form data
function autoSaveForm(form) {
    const formData = new FormData(form);
    const data = Object.fromEntries(formData.entries());
    
    localStorage.setItem(`autosave_${form.id}`, JSON.stringify(data));
    showNotification('Form auto-saved', 'info', 2000);
}

// Restore auto-saved data
function restoreAutoSavedData(form) {
    const savedData = localStorage.getItem(`autosave_${form.id}`);
    if (savedData) {
        const data = JSON.parse(savedData);
        Object.keys(data).forEach(key => {
            const input = form.querySelector(`[name="${key}"]`);
            if (input) {
                input.value = data[key];
            }
        });
        showNotification('Form data restored', 'info', 3000);
    }
}

// Search functionality
function setupSearchFunctionality() {
    const searchInputs = document.querySelectorAll('.search-input');
    
    searchInputs.forEach(input => {
        input.addEventListener('input', debounce((e) => {
            performSearch(e.target.value, e.target.dataset.searchType);
        }, 300));
    });
}

// Perform search
function performSearch(query, type) {
    if (query.length < 2) return;
    
    fetch('api/search.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            query: query,
            type: type
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            displaySearchResults(data.results, type);
        }
    })
    .catch(error => console.error('Search error:', error));
}

// Display search results
function displaySearchResults(results, type) {
    const container = document.querySelector(`#${type}-results`);
    if (!container) return;
    
    container.innerHTML = '';
    
    if (results.length === 0) {
        container.innerHTML = '<div class="text-muted">No results found</div>';
        return;
    }
    
    results.forEach(result => {
        const resultElement = createSearchResultElement(result, type);
        container.appendChild(resultElement);
    });
}

// Create search result element
function createSearchResultElement(result, type) {
    const div = document.createElement('div');
    div.className = 'search-result-item p-3 border-bottom hover-card';
    
    switch (type) {
        case 'patients':
            div.innerHTML = `
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="mb-1">${result.name}</h6>
                        <small class="text-muted">Age: ${result.age} | Blood Group: ${result.blood_group}</small>
                    </div>
                    <button class="btn btn-sm btn-primary" onclick="viewPatient(${result.id})">
                        View Details
                    </button>
                </div>
            `;
            break;
        case 'doctors':
            div.innerHTML = `
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="mb-1">${result.full_name}</h6>
                        <small class="text-muted">${result.specialization} | ${result.experience} years exp.</small>
                    </div>
                    <button class="btn btn-sm btn-primary" onclick="bookAppointment(${result.id})">
                        Book Appointment
                    </button>
                </div>
            `;
            break;
        case 'appointments':
            div.innerHTML = `
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="mb-1">${result.patient_name}</h6>
                        <small class="text-muted">${result.appointment_date} at ${result.appointment_time}</small>
                    </div>
                    <span class="badge badge-${getStatusColor(result.status)}">${result.status}</span>
                </div>
            `;
            break;
    }
    
    return div;
}

// Modal handlers
function setupModalHandlers() {
    // Handle modal opening
    document.addEventListener('show.bs.modal', function(e) {
        const modal = e.target;
        const trigger = e.relatedTarget;
        
        if (trigger && trigger.dataset.patientId) {
            loadPatientData(trigger.dataset.patientId, modal);
        }
        
        if (trigger && trigger.dataset.appointmentId) {
            loadAppointmentData(trigger.dataset.appointmentId, modal);
        }
    });
    
    // Handle modal closing
    document.addEventListener('hide.bs.modal', function(e) {
        const modal = e.target;
        const forms = modal.querySelectorAll('form');
        forms.forEach(form => form.reset());
    });
}

// Load patient data into modal
function loadPatientData(patientId, modal) {
    fetch(`api/get_patient.php?id=${patientId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                populateModalForm(modal, data.patient);
            }
        })
        .catch(error => console.error('Load patient error:', error));
}

// Load appointment data into modal
function loadAppointmentData(appointmentId, modal) {
    fetch(`api/get_appointment.php?id=${appointmentId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                populateModalForm(modal, data.appointment);
            }
        })
        .catch(error => console.error('Load appointment error:', error));
}

// Populate modal form with data
function populateModalForm(modal, data) {
    Object.keys(data).forEach(key => {
        const input = modal.querySelector(`[name="${key}"]`);
        if (input) {
            input.value = data[key];
        }
    });
}

// Check user session
function checkUserSession() {
    fetch('api/check_session.php')
        .then(response => response.json())
        .then(data => {
            if (data.success && data.user) {
                currentUser = data.user;
                updateUserInterface();
            }
        })
        .catch(error => console.error('Session check error:', error));
}

// Update user interface based on user role
function updateUserInterface() {
    if (!currentUser) return;
    
    // Update user name in navbar
    const userNameElement = document.querySelector('.user-name');
    if (userNameElement) {
        userNameElement.textContent = currentUser.full_name;
    }
    
    // Show/hide elements based on role
    const roleElements = document.querySelectorAll('[data-role]');
    roleElements.forEach(element => {
        const allowedRoles = element.dataset.role.split(',');
        if (allowedRoles.includes(currentUser.role)) {
            element.style.display = '';
        } else {
            element.style.display = 'none';
        }
    });
    
    // Load role-specific dashboard
    loadRoleDashboard();
}

// Load dashboard based on user role
function loadRoleDashboard() {
    const dashboardContainer = document.querySelector('.dashboard-container');
    if (!dashboardContainer) return;
    
    fetch(`api/get_dashboard.php?role=${currentUser.role}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                renderDashboard(data.dashboard);
            }
        })
        .catch(error => console.error('Dashboard load error:', error));
}

// Render dashboard content
function renderDashboard(dashboardData) {
    const container = document.querySelector('.dashboard-container');
    if (!container) return;
    
    // Render statistics
    if (dashboardData.stats) {
        renderDashboardStats(dashboardData.stats);
    }
    
    // Render recent activity
    if (dashboardData.recent_activity) {
        renderRecentActivity(dashboardData.recent_activity);
    }
    
    // Render upcoming appointments
    if (dashboardData.upcoming_appointments) {
        renderUpcomingAppointments(dashboardData.upcoming_appointments);
    }
}

// Utility functions
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric'
    });
}

function formatTime(timeString) {
    const time = new Date(`2000-01-01 ${timeString}`);
    return time.toLocaleTimeString('en-US', {
        hour: 'numeric',
        minute: '2-digit',
        hour12: true
    });
}

function getStatusColor(status) {
    const statusColors = {
        'active': 'success',
        'inactive': 'secondary',
        'scheduled': 'info',
        'completed': 'success',
        'cancelled': 'danger',
        'rescheduled': 'warning',
        'pending': 'warning',
        'confirmed': 'success'
    };
    return statusColors[status] || 'secondary';
}

function showLoadingSpinner() {
    const spinner = document.createElement('div');
    spinner.id = 'loading-spinner';
    spinner.className = 'position-fixed top-50 start-50 translate-middle';
    spinner.style.zIndex = '9999';
    spinner.innerHTML = `
        <div class="spinner-border text-primary" role="status">
            <span class="visually-hidden">Loading...</span>
        </div>
    `;
    document.body.appendChild(spinner);
}

function hideLoadingSpinner() {
    const spinner = document.getElementById('loading-spinner');
    if (spinner) {
        spinner.remove();
    }
}

function showNotification(message, type = 'info', duration = 5000) {
    const notification = document.createElement('div');
    notification.className = `notification ${type}`;
    notification.innerHTML = `
        <div class="d-flex justify-content-between align-items-center">
            <span>${message}</span>
            <button type="button" class="btn-close" onclick="this.parentElement.parentElement.remove()"></button>
        </div>
    `;
    
    document.body.appendChild(notification);
    
    // Show notification
    setTimeout(() => {
        notification.classList.add('show');
    }, 100);
    
    // Auto-hide notification
    setTimeout(() => {
        notification.classList.remove('show');
        setTimeout(() => {
            if (notification.parentNode) {
                notification.remove();
            }
        }, 300);
    }, duration);
}

// Export functions for global use
window.CarePlus = {
    showNotification,
    showLoadingSpinner,
    hideLoadingSpinner,
    formatDate,
    formatTime,
    getStatusColor,
    debounce
};
