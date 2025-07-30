$(document).ready(function() {
    // Initialize tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl)
    });

    // Initialize datepickers when appointment modal opens
    $('#appointmentModal').on('shown.bs.modal', function () {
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
    });

    // Update provider list based on selected type
    $('input[name="provider_type"]').on('change', function() {
        const providerType = $(this).val();
        const providerSelect = $('#provider_id');
        
        // Clear current options
        providerSelect.html('<option value="">Select a provider</option>').prop('disabled', true);
        
        // Fetch available providers based on type
        $.get('../api/get_providers.php', { type: providerType }, function(response) {
            if (response.success) {
                response.providers.forEach(provider => {
                    providerSelect.append(`<option value="${provider.id}">
                        ${provider.name} - ${provider.specialization || provider.department}
                    </option>`);
                });
                providerSelect.prop('disabled', false);
            } else {
                showNotification(response.message, 'danger');
            }
        });
    });

    // Handle appointment form submission
    $('#appointmentForm').on('submit', function(e) {
        e.preventDefault();

        if (this.checkValidity()) {
            const formData = $(this).serializeArray();
            
            $.ajax({
                url: '../api/schedule_appointment.php',
                method: 'POST',
                data: formData,
                success: function(response) {
                    if (response.success) {
                        showNotification('Appointment scheduled successfully!', 'success');
                        $('#appointmentModal').modal('hide');
                        setTimeout(() => location.reload(), 1500);
                    } else {
                        showNotification(response.message, 'danger');
                    }
                },
                error: function() {
                    showNotification('An error occurred. Please try again.', 'danger');
                }
            });
        } else {
            this.classList.add('was-validated');
        }
    });

    // Show appointment form when book button is clicked
    $('.book-appointment').on('click', function() {
        const patientId = $(this).data('patient-id');
        const patientName = $(this).data('patient-name');
        
        // Update modal title with patient name
        $('#appointmentModalLabel').text(`Schedule Appointment for ${patientName}`);
        
        // Set patient ID in the form
        $('#patient_id').val(patientId);
        
        // Reset form
        $('#appointmentForm').trigger('reset').removeClass('was-validated');
        $('#provider_id').html('<option value="">Select provider type first</option>').prop('disabled', true);
        
        // Show modal
        $('#appointmentModal').modal('show');
    });
});
