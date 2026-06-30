// Main JavaScript file for CareerHub

// Dark Mode Toggle
function toggleDarkMode() {
  const isDarkMode = document.documentElement.classList.contains('dark-mode');
  
  if (isDarkMode) {
      document.documentElement.classList.remove('dark-mode');
      localStorage.setItem('theme', 'light');
      document.querySelector('.theme-toggle i').classList.replace('fa-sun', 'fa-moon');
  } else {
      document.documentElement.classList.add('dark-mode');
      localStorage.setItem('theme', 'dark');
      document.querySelector('.theme-toggle i').classList.replace('fa-moon', 'fa-sun');
  }
}

// Check for saved theme preference
document.addEventListener('DOMContentLoaded', function() {
  const savedTheme = localStorage.getItem('theme');
  const themeToggle = document.querySelector('.theme-toggle i');
  
  if (savedTheme === 'dark') {
      document.documentElement.classList.add('dark-mode');
      if (themeToggle) {
          themeToggle.classList.replace('fa-moon', 'fa-sun');
      }
  }
  
  // Initialize tooltips
  initTooltips();
  
  // Initialize modals
  initModals();
  
  // Initialize form validation
  initFormValidation();
});

// Tooltip functionality
function initTooltips() {
  const tooltips = document.querySelectorAll('[data-tooltip]');
  
  tooltips.forEach(tooltip => {
      tooltip.addEventListener('mouseenter', showTooltip);
      tooltip.addEventListener('mouseleave', hideTooltip);
  });
}

function showTooltip(e) {
  const tooltipText = this.getAttribute('data-tooltip');
  const tooltip = document.createElement('div');
  tooltip.className = 'tooltip';
  tooltip.textContent = tooltipText;
  document.body.appendChild(tooltip);
  
  const rect = this.getBoundingClientRect();
  tooltip.style.top = (rect.top - tooltip.offsetHeight - 10) + 'px';
  tooltip.style.left = (rect.left + (rect.width - tooltip.offsetWidth) / 2) + 'px';
}

function hideTooltip() {
  const tooltip = document.querySelector('.tooltip');
  if (tooltip) {
      tooltip.remove();
  }
}

// Modal functionality
function initModals() {
  const modalTriggers = document.querySelectorAll('[data-modal]');
  const modalClosers = document.querySelectorAll('.modal-close');
  
  modalTriggers.forEach(trigger => {
      trigger.addEventListener('click', openModal);
  });
  
  modalClosers.forEach(closer => {
      closer.addEventListener('click', closeModal);
  });
  
  // Close modal when clicking outside
  document.addEventListener('click', function(e) {
      if (e.target.classList.contains('modal')) {
          closeModal();
      }
  });
  
  // Close modal with Escape key
  document.addEventListener('keydown', function(e) {
      if (e.key === 'Escape') {
          closeModal();
      }
  });
}

function openModal(e) {
  e.preventDefault();
  const modalId = this.getAttribute('data-modal');
  const modal = document.getElementById(modalId);
  
  if (modal) {
      modal.classList.add('active');
      document.body.style.overflow = 'hidden';
  }
}

function closeModal() {
  const activeModal = document.querySelector('.modal.active');
  if (activeModal) {
      activeModal.classList.remove('active');
      document.body.style.overflow = '';
  }
}

// Form validation
function initFormValidation() {
  const forms = document.querySelectorAll('form[data-validate]');
  
  forms.forEach(form => {
      form.addEventListener('submit', validateForm);
      
      // Add real-time validation
      const inputs = form.querySelectorAll('input[required], select[required], textarea[required]');
      inputs.forEach(input => {
          input.addEventListener('blur', validateField);
          input.addEventListener('input', clearFieldError);
      });
  });
}

function validateForm(e) {
  const form = this;
  let isValid = true;
  const inputs = form.querySelectorAll('input[required], select[required], textarea[required]');
  
  inputs.forEach(input => {
      if (!validateField.call(input)) {
          isValid = false;
      }
  });
  
  if (!isValid) {
      e.preventDefault();
      // Scroll to first error
      const firstError = form.querySelector('.error');
      if (firstError) {
          firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
      }
  }
}

function validateField() {
  const field = this;
  const value = field.value.trim();
  const fieldName = field.name;
  let isValid = true;
  let errorMessage = '';
  
  // Clear previous error
  clearFieldError.call(field);
  
  // Required validation
  if (field.hasAttribute('required') && !value) {
      isValid = false;
      errorMessage = field.getAttribute('data-required-message') || 'This field is required';
  }
  
  // Email validation
  if (isValid && field.type === 'email' && value) {
      const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
      if (!emailPattern.test(value)) {
          isValid = false;
          errorMessage = field.getAttribute('data-email-message') || 'Please enter a valid email address';
      }
  }
  
  // Password strength validation
  if (isValid && field.type === 'password' && value) {
      if (value.length < 8) {
          isValid = false;
          errorMessage = field.getAttribute('data-password-message') || 'Password must be at least 8 characters long';
      }
  }
  
  // Custom validation based on data attributes
  if (isValid && field.hasAttribute('data-pattern')) {
      const pattern = new RegExp(field.getAttribute('data-pattern'));
      if (!pattern.test(value)) {
          isValid = false;
          errorMessage = field.getAttribute('data-pattern-message') || 'Invalid format';
      }
  }
  
  if (!isValid) {
      showFieldError(field, errorMessage);
  }
  
  return isValid;
}

function showFieldError(field, message) {
  field.classList.add('error');
  
  let errorElement = field.nextElementSibling;
  if (!errorElement || !errorElement.classList.contains('error-message')) {
      errorElement = document.createElement('div');
      errorElement.className = 'error-message';
      field.parentNode.insertBefore(errorElement, field.nextSibling);
  }
  
  errorElement.textContent = message;
}

function clearFieldError() {
  this.classList.remove('error');
  const errorElement = this.nextElementSibling;
  if (errorElement && errorElement.classList.contains('error-message')) {
      errorElement.remove();
  }
}

// AJAX helper functions
function makeRequest(url, options = {}) {
  const {
      method = 'GET',
      data = null,
      headers = {},
      onSuccess = () => {},
      onError = () => {}
  } = options;
  
  const xhr = new XMLHttpRequest();
  xhr.open(method, url);
  
  // Set CSRF token if available
  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
  if (csrfToken) {
      xhr.setRequestHeader('X-CSRF-Token', csrfToken);
  }
  
  // Set custom headers
  Object.entries(headers).forEach(([key, value]) => {
      xhr.setRequestHeader(key, value);
  });
  
  xhr.onload = function() {
      if (xhr.status >= 200 && xhr.status < 300) {
          try {
              const response = JSON.parse(xhr.responseText);
              onSuccess(response);
          } catch (e) {
              onSuccess(xhr.responseText);
          }
      } else {
          onError(xhr.status, xhr.statusText);
      }
  };
  
  xhr.onerror = function() {
      onError(0, 'Network error');
  };
  
  if (data && method !== 'GET') {
      if (data instanceof FormData) {
          xhr.send(data);
      } else {
          xhr.setRequestHeader('Content-Type', 'application/json');
          xhr.send(JSON.stringify(data));
      }
  } else {
      xhr.send();
  }
  
  return xhr;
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

function throttle(func, limit) {
  let inThrottle;
  return function() {
      const args = arguments;
      const context = this;
      if (!inThrottle) {
          func.apply(context, args);
          inThrottle = true;
          setTimeout(() => inThrottle = false, limit);
      }
  };
}

// Notification system
function showNotification(message, type = 'info', duration = 5000) {
  const notification = document.createElement('div');
  notification.className = `notification notification-${type}`;
  notification.innerHTML = `
      <div class="notification-content">
          <i class="fas fa-${getNotificationIcon(type)}"></i>
          <span>${message}</span>
      </div>
      <button class="notification-close" onclick="this.parentElement.remove()">
          <i class="fas fa-times"></i>
      </button>
  `;
  
  document.body.appendChild(notification);
  
  // Add show class after a delay for animation
  setTimeout(() => {
      notification.classList.add('show');
  }, 10);
  
  // Auto remove after duration
  if (duration > 0) {
      setTimeout(() => {
          if (notification.parentElement) {
              notification.remove();
          }
      }, duration);
  }
}

function getNotificationIcon(type) {
  const icons = {
      success: 'check-circle',
      error: 'exclamation-circle',
      warning: 'exclamation-triangle',
      info: 'info-circle'
  };
  return icons[type] || 'info-circle';
}

// Export functions for use in other modules
window.CareerHub = {
  toggleDarkMode,
  showNotification,
  makeRequest,
  debounce,
  throttle
};