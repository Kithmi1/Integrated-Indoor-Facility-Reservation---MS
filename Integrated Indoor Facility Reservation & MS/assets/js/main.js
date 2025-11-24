/**
 * Indoor Hub - Main JavaScript Functions
 * Integrated Indoor Facility Reservation & Management System
 */

document.addEventListener('DOMContentLoaded', function() {
    // Initialize all components
    initializeSidebar();
    initializeAlerts();
    initializeModals();
    initializeForms();
    initializeDataTables();
    initializeTooltips();
    initializeCalendar();
});

// Sidebar functionality
function initializeSidebar() {
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebar = document.querySelector('.sidebar');
    
    if (sidebarToggle && sidebar) {
        sidebarToggle.addEventListener('click', function() {
            sidebar.classList.toggle('show');
        });
    }
    
    // Close sidebar when clicking outside on mobile
    document.addEventListener('click', function(e) {
        if (window.innerWidth <= 768) {
            if (!sidebar.contains(e.target) && !sidebarToggle.contains(e.target)) {
                sidebar.classList.remove('show');
            }
        }
    });
}

// Auto-hide alerts
function initializeAlerts() {
    const alerts = document.querySelectorAll('.alert:not(.alert-permanent)');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            setTimeout(() => {
                alert.remove();
            }, 300);
        }, 5000);
    });
}

// Modal functionality
function initializeModals() {
    // Auto-focus first input in modals
    const modals = document.querySelectorAll('.modal');
    modals.forEach(modal => {
        modal.addEventListener('shown.bs.modal', function() {
            const firstInput = modal.querySelector('input:not([type="hidden"]), select, textarea');
            if (firstInput) {
                firstInput.focus();
            }
        });
    });
}

// Form validation and submission
function initializeForms() {
    const forms = document.querySelectorAll('form[data-validate="true"]');
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            if (!validateForm(form)) {
                e.preventDefault();
                e.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    });
}

// Form validation
function validateForm(form) {
    let isValid = true;
    const inputs = form.querySelectorAll('input[required], select[required], textarea[required]');
    
    inputs.forEach(input => {
        if (!input.value.trim()) {
            showFieldError(input, 'This field is required');
            isValid = false;
        } else {
            clearFieldError(input);
        }
        
        // Email validation
        if (input.type === 'email' && input.value) {
            if (!isValidEmail(input.value)) {
                showFieldError(input, 'Please enter a valid email address');
                isValid = false;
            }
        }
        
        // Phone validation
        if (input.name === 'phone' && input.value) {
            if (!isValidPhone(input.value)) {
                showFieldError(input, 'Please enter a valid phone number');
                isValid = false;
            }
        }
        
        // Password confirmation
        if (input.name === 'confirm_password') {
            const password = form.querySelector('input[name="password"]');
            if (password && input.value !== password.value) {
                showFieldError(input, 'Passwords do not match');
                isValid = false;
            }
        }
    });
    
    return isValid;
}

function showFieldError(input, message) {
    input.classList.add('is-invalid');
    let feedback = input.parentNode.querySelector('.invalid-feedback');
    if (!feedback) {
        feedback = document.createElement('div');
        feedback.className = 'invalid-feedback';
        input.parentNode.appendChild(feedback);
    }
    feedback.textContent = message;
}

function clearFieldError(input) {
    input.classList.remove('is-invalid');
    const feedback = input.parentNode.querySelector('.invalid-feedback');
    if (feedback) {
        feedback.remove();
    }
}

// Utility functions
function isValidEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
}

function isValidPhone(phone) {
    const re = /^[0-9]{10}$/;
    return re.test(phone.replace(/\s+/g, ''));
}

// DataTables initialization
function initializeDataTables() {
    if (typeof $.fn.DataTable !== 'undefined') {
        $('.data-table').DataTable({
            responsive: true,
            pageLength: 10,
            language: {
                search: "_INPUT_",
                searchPlaceholder: "Search records..."
            },
            dom: '<"row"<"col-sm-6"l><"col-sm-6"f>>' +
                 '<"row"<"col-sm-12"tr>>' +
                 '<"row"<"col-sm-5"i><"col-sm-7"p>>',
        });
    }
}

// Bootstrap tooltips
function initializeTooltips() {
    if (typeof bootstrap !== 'undefined') {
        const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        tooltipTriggerList.map(function(tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
    }
}

// Calendar functionality
function initializeCalendar() {
    const calendarEl = document.getElementById('calendar');
    if (calendarEl) {
        // Calendar implementation would go here
        // For now, we'll use a simple date picker approach
        initializeDatePickers();
    }
}

function initializeDatePickers() {
    const dateInputs = document.querySelectorAll('input[type="date"]');
    dateInputs.forEach(input => {
        if (!input.value) {
            input.value = new Date().toISOString().split('T')[0];
        }
    });
}

// Booking functionality
function selectTimeSlot(slotId, element) {
    // Remove previous selections
    document.querySelectorAll('.time-slot.selected').forEach(slot => {
        slot.classList.remove('selected');
    });
    
    // Add selection to clicked slot
    element.classList.add('selected');
    
    // Update hidden input
    const slotInput = document.getElementById('selected_slot');
    if (slotInput) {
        slotInput.value = slotId;
    }
    
    // Enable booking button
    const bookButton = document.getElementById('bookSlotBtn');
    if (bookButton) {
        bookButton.disabled = false;
    }
}

function bookSlot() {
    const selectedSlot = document.getElementById('selected_slot').value;
    if (!selectedSlot) {
        showAlert('Please select a time slot', 'warning');
        return;
    }
    
    // Show booking modal
    const bookingModal = new bootstrap.Modal(document.getElementById('bookingModal'));
    bookingModal.show();
}

function confirmBooking() {
    const form = document.getElementById('bookingForm');
    const formData = new FormData(form);
    
    // Show loading state
    const submitBtn = form.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    submitBtn.innerHTML = '<span class="loading-spinner"></span> Processing...';
    submitBtn.disabled = true;
    
    fetch('process_booking.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showAlert('Booking confirmed successfully!', 'success');
            // Redirect to payment or booking details
            setTimeout(() => {
                window.location.href = data.redirect_url || 'my_bookings.php';
            }, 2000);
        } else {
            showAlert(data.message || 'Booking failed. Please try again.', 'danger');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showAlert('An error occurred. Please try again.', 'danger');
    })
    .finally(() => {
        submitBtn.innerHTML = originalText;
        submitBtn.disabled = false;
    });
}

// Search functionality
function searchCentres() {
    const form = document.getElementById('searchForm');
    const formData = new FormData(form);
    
    fetch('search_centres.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(html => {
        document.getElementById('searchResults').innerHTML = html;
    })
    .catch(error => {
        console.error('Error:', error);
        showAlert('Search failed. Please try again.', 'danger');
    });
}

// Real-time search with debouncing
function setupRealTimeSearch() {
    const searchInput = document.getElementById('searchInput');
    let searchTimeout;
    
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                searchCentres();
            }, 500);
        });
    }
}

// Load available slots for a centre
function loadAvailableSlots(centreId, date) {
    const slotsContainer = document.getElementById('availableSlots');
    if (!slotsContainer) return;
    
    slotsContainer.innerHTML = '<div class="text-center"><div class="loading-spinner"></div> Loading slots...</div>';
    
    fetch(`get_slots.php?centre_id=${centreId}&date=${date}`)
    .then(response => response.text())
    .then(html => {
        slotsContainer.innerHTML = html;
    })
    .catch(error => {
        console.error('Error:', error);
        slotsContainer.innerHTML = '<div class="alert alert-danger">Failed to load slots. Please try again.</div>';
    });
}

// Payment functionality
function processPayment(bookingId) {
    const paymentModal = new bootstrap.Modal(document.getElementById('paymentModal'));
    document.getElementById('paymentBookingId').value = bookingId;
    paymentModal.show();
}

function submitPayment() {
    const form = document.getElementById('paymentForm');
    const formData = new FormData(form);
    
    // Show loading state
    const submitBtn = form.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    submitBtn.innerHTML = '<span class="loading-spinner"></span> Processing Payment...';
    submitBtn.disabled = true;
    
    fetch('process_payment.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showAlert('Payment processed successfully!', 'success');
            setTimeout(() => {
                location.reload();
            }, 2000);
        } else {
            showAlert(data.message || 'Payment failed. Please try again.', 'danger');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showAlert('Payment processing failed. Please try again.', 'danger');
    })
    .finally(() => {
        submitBtn.innerHTML = originalText;
        submitBtn.disabled = false;
    });
}

// Feedback functionality
function submitFeedback(centreId, trainerId = null, bookingId = null) {
    const modal = new bootstrap.Modal(document.getElementById('feedbackModal'));
    
    // Set form values
    document.getElementById('feedbackCentreId').value = centreId;
    document.getElementById('feedbackTrainerId').value = trainerId || '';
    document.getElementById('feedbackBookingId').value = bookingId || '';
    
    modal.show();
}

function saveFeedback() {
    const form = document.getElementById('feedbackForm');
    const formData = new FormData(form);
    
    fetch('submit_feedback.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showAlert('Feedback submitted successfully!', 'success');
            bootstrap.Modal.getInstance(document.getElementById('feedbackModal')).hide();
            form.reset();
        } else {
            showAlert(data.message || 'Failed to submit feedback.', 'danger');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showAlert('An error occurred. Please try again.', 'danger');
    });
}

// Rating stars functionality
function setRating(rating) {
    document.getElementById('feedbackRating').value = rating;
    
    // Update star display
    const stars = document.querySelectorAll('.rating-star');
    stars.forEach((star, index) => {
        if (index < rating) {
            star.classList.add('active');
        } else {
            star.classList.remove('active');
        }
    });
}

// Notification functionality
function markAsRead(notificationId) {
    fetch('mark_notification_read.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ notification_id: notificationId })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const notification = document.querySelector(`[data-notification-id="${notificationId}"]`);
            if (notification) {
                notification.classList.remove('unread');
            }
            updateNotificationCount();
        }
    })
    .catch(error => {
        console.error('Error:', error);
    });
}

function updateNotificationCount() {
    fetch('get_notification_count.php')
    .then(response => response.json())
    .then(data => {
        const badge = document.querySelector('.notification-badge');
        if (badge) {
            if (data.count > 0) {
                badge.textContent = data.count;
                badge.style.display = 'flex';
            } else {
                badge.style.display = 'none';
            }
        }
    })
    .catch(error => {
        console.error('Error:', error);
    });
}

// Utility functions
function showAlert(message, type = 'info') {
    const alertContainer = document.getElementById('alertContainer') || document.body;
    const alertId = 'alert-' + Date.now();
    
    const alertHtml = `
        <div class="alert alert-${type} alert-dismissible fade show" id="${alertId}" role="alert">
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    `;
    
    alertContainer.insertAdjacentHTML('afterbegin', alertHtml);
    
    // Auto-remove after 5 seconds
    setTimeout(() => {
        const alert = document.getElementById(alertId);
        if (alert) {
            alert.remove();
        }
    }, 5000);
}

function formatCurrency(amount) {
    return 'LKR ' + parseFloat(amount).toFixed(2).replace(/\d(?=(\d{3})+\.)/g, '$&,');
}

function formatDate(date) {
    return new Date(date).toLocaleDateString('en-GB');
}

function formatTime(time) {
    return new Date('2000-01-01 ' + time).toLocaleTimeString('en-GB', {
        hour: '2-digit',
        minute: '2-digit'
    });
}

// Print functionality
function printReport() {
    window.print();
}

// Export functionality
function exportToCSV(tableId, filename = 'export.csv') {
    const table = document.getElementById(tableId);
    if (!table) return;
    
    let csv = [];
    const rows = table.querySelectorAll('tr');
    
    rows.forEach(row => {
        const cells = row.querySelectorAll('th, td');
        const rowData = Array.from(cells).map(cell => {
            return '"' + cell.textContent.replace(/"/g, '""') + '"';
        });
        csv.push(rowData.join(','));
    });
    
    downloadCSV(csv.join('\n'), filename);
}

function downloadCSV(csv, filename) {
    const csvFile = new Blob([csv], { type: 'text/csv' });
    const downloadLink = document.createElement('a');
    downloadLink.download = filename;
    downloadLink.href = window.URL.createObjectURL(csvFile);
    downloadLink.style.display = 'none';
    document.body.appendChild(downloadLink);
    downloadLink.click();
    document.body.removeChild(downloadLink);
}

// Initialize real-time features
function initializeRealTimeFeatures() {
    // Update notification count every 30 seconds
    setInterval(updateNotificationCount, 30000);
    
    // Auto-refresh bookings every 60 seconds
    if (document.getElementById('bookingsTable')) {
        setInterval(() => {
            location.reload();
        }, 60000);
    }
}

// Call initialization functions
document.addEventListener('DOMContentLoaded', function() {
    setupRealTimeSearch();
    initializeRealTimeFeatures();
});
