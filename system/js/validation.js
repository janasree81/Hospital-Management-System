// Hospital Management System - Form Validation JavaScript

// Modal Functions
function openModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.add('show');
        modal.style.display = 'block';
    }
}

function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.remove('show');
        modal.style.display = 'none';
    }
}

// Close modal when clicking outside of it
window.onclick = function(event) {
    if (event.target.classList.contains('modal')) {
        event.target.classList.remove('show');
        event.target.style.display = 'none';
    }
}

// Form Validation Functions
function validateLoginForm() {
    const email = document.querySelector('input[name="email"]');
    const password = document.querySelector('input[name="password"]');
    
    if (!email || !email.value.trim()) {
        alert('Please enter your email');
        return false;
    }
    
    if (!password || !password.value.trim()) {
        alert('Please enter your password');
        return false;
    }
    
    if (!isValidEmail(email.value)) {
        alert('Please enter a valid email address');
        return false;
    }
    
    return true;
}

function validateSignupForm() {
    const name = document.querySelector('input[name="name"]');
    const email = document.querySelector('input[name="email"]');
    const password = document.querySelector('input[name="password"]');
    const phone = document.querySelector('input[name="phone"]');
    const nic = document.querySelector('input[name="nic"]');
    const dob = document.querySelector('input[name="dob"]');
    const address = document.querySelector('input[name="address"]');
    
    if (!name || !name.value.trim()) {
        alert('Please enter your full name');
        return false;
    }
    
    if (!email || !email.value.trim() || !isValidEmail(email.value)) {
        alert('Please enter a valid email address');
        return false;
    }
    
    if (!password || password.value.trim().length < 3) {
        alert('Password must be at least 3 characters');
        return false;
    }
    
    if (!phone || !phone.value.trim()) {
        alert('Please enter your phone number');
        return false;
    }
    
    if (!nic || !nic.value.trim()) {
        alert('Please enter your NIC/ID number');
        return false;
    }
    
    if (!dob || !dob.value) {
        alert('Please enter your date of birth');
        return false;
    }
    
    if (!address || !address.value.trim()) {
        alert('Please enter your address');
        return false;
    }
    
    return true;
}

function validateDoctorForm() {
    const name = document.querySelector('input[name="doc_name"]');
    const email = document.querySelector('input[name="doc_email"]');
    const password = document.querySelector('input[name="doc_password"]');
    const phone = document.querySelector('input[name="doc_phone"]');
    const nic = document.querySelector('input[name="doc_nic"]');
    const specialty = document.querySelector('select[name="doc_specialty"]');
    
    if (!name || !name.value.trim()) {
        alert('Please enter doctor name');
        return false;
    }
    
    if (!email || !email.value.trim() || !isValidEmail(email.value)) {
        alert('Please enter a valid email address');
        return false;
    }
    
    if (!password || password.value.trim().length < 3) {
        alert('Password must be at least 3 characters');
        return false;
    }
    
    if (!phone || !phone.value.trim()) {
        alert('Please enter doctor phone number');
        return false;
    }
    
    if (!nic || !nic.value.trim()) {
        alert('Please enter doctor NIC');
        return false;
    }
    
    if (!specialty || !specialty.value) {
        alert('Please select a specialty');
        return false;
    }
    
    return true;
}

function validatePatientForm() {
    const name = document.querySelector('input[name="p_name"]');
    const email = document.querySelector('input[name="p_email"]');
    const password = document.querySelector('input[name="p_password"]');
    const phone = document.querySelector('input[name="p_phone"]');
    const nic = document.querySelector('input[name="p_nic"]');
    const dob = document.querySelector('input[name="p_dob"]');
    const address = document.querySelector('input[name="p_address"]');
    
    if (!name || !name.value.trim()) {
        alert('Please enter patient name');
        return false;
    }
    
    if (!email || !email.value.trim() || !isValidEmail(email.value)) {
        alert('Please enter a valid email address');
        return false;
    }
    
    if (!password || password.value.trim().length < 3) {
        alert('Password must be at least 3 characters');
        return false;
    }
    
    if (!phone || !phone.value.trim()) {
        alert('Please enter patient phone number');
        return false;
    }
    
    if (!nic || !nic.value.trim()) {
        alert('Please enter patient NIC');
        return false;
    }
    
    if (!dob || !dob.value) {
        alert('Please enter date of birth');
        return false;
    }
    
    if (!address || !address.value.trim()) {
        alert('Please enter address');
        return false;
    }
    
    return true;
}

function validateScheduleForm() {
    const date = document.querySelector('input[name="date"]');
    const time = document.querySelector('input[name="time"]');
    const slots = document.querySelector('input[name="slots"]');
    const title = document.querySelector('input[name="title"]');
    
    if (!title || !title.value.trim()) {
        alert('Please enter schedule title');
        return false;
    }
    
    if (!date || !date.value) {
        alert('Please select schedule date');
        return false;
    }
    
    if (!time || !time.value) {
        alert('Please select schedule time');
        return false;
    }
    
    if (!slots || !slots.value || slots.value <= 0) {
        alert('Please enter valid number of slots');
        return false;
    }
    
    return true;
}

// Email validation helper
function isValidEmail(email) {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailRegex.test(email);
}

// Phone validation helper
function isValidPhone(phone) {
    const phoneRegex = /^[0-9]{10}$/;
    return phoneRegex.test(phone.replace(/[^0-9]/g, ''));
}

// Appointment booking function
function bookAppointment(scheduleId) {
    if (!scheduleId) {
        alert('Please select a valid schedule');
        return false;
    }
    
    const form = document.querySelector('form[name="bookForm"]');
    if (form) {
        const scheduleInput = form.querySelector('input[name="schedule_id"]');
        if (scheduleInput) {
            scheduleInput.value = scheduleId;
            openModal('bookAppointmentModal');
        }
    }
    
    return true;
}

// Confirm deletion
function confirmDelete(itemName) {
    return confirm('Are you sure you want to delete this ' + itemName + '?');
}

// Format date for display
function formatDate(dateString) {
    const options = { year: 'numeric', month: 'long', day: 'numeric' };
    return new Date(dateString).toLocaleDateString(undefined, options);
}

// Format time for display
function formatTime(timeString) {
    const [hours, minutes] = timeString.split(':');
    const hour = parseInt(hours);
    const ampm = hour >= 12 ? 'PM' : 'AM';
    const displayHour = hour % 12 || 12;
    return displayHour + ':' + minutes + ' ' + ampm;
}

// Initialize event listeners
document.addEventListener('DOMContentLoaded', function() {
    // Add form validation to all forms
    const forms = document.querySelectorAll('form');
    
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            // Enable form submission by default (validation happens server-side)
            // You can add client-side validation by uncommenting below
            /*
            const formName = form.getAttribute('name');
            if (formName === 'loginForm' && !validateLoginForm()) {
                e.preventDefault();
            }
            */
        });
    });
    
    // Close modal when close button clicked
    const modalCloseButtons = document.querySelectorAll('.modal-close');
    modalCloseButtons.forEach(button => {
        button.addEventListener('click', function() {
            const modal = this.closest('.modal');
            if (modal) {
                modal.classList.remove('show');
                modal.style.display = 'none';
            }
        });
    });
});

// Utility: Show/hide loading indicator
function showLoader() {
    const loader = document.querySelector('.loader');
    if (loader) {
        loader.style.display = 'block';
    }
}

function hideLoader() {
    const loader = document.querySelector('.loader');
    if (loader) {
        loader.style.display = 'none';
    }
}

// Utility: Show alert message
function showAlert(message, type = 'info') {
    const alertDiv = document.createElement('div');
    alertDiv.className = 'alert alert-' + type;
    alertDiv.textContent = message;
    alertDiv.style.position = 'fixed';
    alertDiv.style.top = '20px';
    alertDiv.style.right = '20px';
    alertDiv.style.zIndex = '9999';
    document.body.appendChild(alertDiv);
    
    // Auto-remove after 5 seconds
    setTimeout(() => {
        alertDiv.remove();
    }, 5000);
}

// Export functions for testing
if (typeof module !== 'undefined' && module.exports) {
    module.exports = {
        openModal,
        closeModal,
        validateLoginForm,
        isValidEmail,
        bookAppointment
    };
}
