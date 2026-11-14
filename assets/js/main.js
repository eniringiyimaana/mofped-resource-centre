// assets/js/main.js

// Global variables
let currentPage = 1;
let isLoading = false;

// DOM Ready
document.addEventListener('DOMContentLoaded', function() {
    initializeComponents();
    setupEventListeners();
    loadDynamicContent();
});

// Initialize all components
function initializeComponents() {
    initializeTooltips();
    initializeModals();
    initializeFormValidation();
    initializeSearchAutoComplete();
    initializeNotifications();
}

// Setup event listeners
function setupEventListeners() {
    // Mobile menu toggle
    const mobileMenuBtn = document.querySelector('.mobile-menu-btn');
    if (mobileMenuBtn) {
        mobileMenuBtn.addEventListener('click', toggleMobileMenu);
    }
    
    // Smooth scroll for anchor links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', smoothScroll);
    });
    
    // Infinite scroll for resources
    window.addEventListener('scroll', handleInfiniteScroll);
    
    // Back to top button
    const backToTopBtn = document.getElementById('back-to-top');
    if (backToTopBtn) {
        window.addEventListener('scroll', () => {
            if (window.pageYOffset > 300) {
                backToTopBtn.classList.add('show');
            } else {
                backToTopBtn.classList.remove('show');
            }
        });
        
        backToTopBtn.addEventListener('click', () => {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }
}

// Tooltips
function initializeTooltips() {
    const tooltips = document.querySelectorAll('[data-tooltip]');
    tooltips.forEach(element => {
        element.addEventListener('mouseenter', showTooltip);
        element.addEventListener('mouseleave', hideTooltip);
    });
}

function showTooltip(e) {
    const tooltipText = e.target.getAttribute('data-tooltip');
    const tooltip = document.createElement('div');
    tooltip.className = 'tooltip';
    tooltip.textContent = tooltipText;
    tooltip.style.position = 'absolute';
    tooltip.style.backgroundColor = '#333';
    tooltip.style.color = '#fff';
    tooltip.style.padding = '5px 10px';
    tooltip.style.borderRadius = '4px';
    tooltip.style.fontSize = '12px';
    tooltip.style.zIndex = '1000';
    
    const rect = e.target.getBoundingClientRect();
    tooltip.style.top = rect.top - 30 + 'px';
    tooltip.style.left = rect.left + (rect.width / 2) - (tooltip.offsetWidth / 2) + 'px';
    
    document.body.appendChild(tooltip);
    e.target._tooltip = tooltip;
}

function hideTooltip(e) {
    if (e.target._tooltip) {
        e.target._tooltip.remove();
        delete e.target._tooltip;
    }
}

// Modal functionality
function initializeModals() {
    const modals = document.querySelectorAll('.modal');
    const triggers = document.querySelectorAll('[data-modal]');
    
    triggers.forEach(trigger => {
        trigger.addEventListener('click', () => {
            const modalId = trigger.getAttribute('data-modal');
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.classList.add('active');
                document.body.style.overflow = 'hidden';
            }
        });
    });
    
    document.querySelectorAll('.modal-close').forEach(closeBtn => {
        closeBtn.addEventListener('click', closeModal);
    });
    
    modals.forEach(modal => {
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                closeModal.call(modal);
            }
        });
    });
}

function closeModal() {
    this.classList.remove('active');
    document.body.style.overflow = '';
}

// Form validation
function initializeFormValidation() {
    const forms = document.querySelectorAll('.needs-validation');
    
    forms.forEach(form => {
        form.addEventListener('submit', validateForm);
    });
}

function validateForm(e) {
    const form = e.target;
    let isValid = true;
    
    const requiredFields = form.querySelectorAll('[required]');
    requiredFields.forEach(field => {
        if (!field.value.trim()) {
            isValid = false;
            showFieldError(field, 'This field is required');
        } else {
            clearFieldError(field);
        }
        
        // Email validation
        if (field.type === 'email' && field.value) {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(field.value)) {
                isValid = false;
                showFieldError(field, 'Please enter a valid email address');
            }
        }
        
        // Password validation
        if (field.type === 'password' && field.value) {
            if (field.value.length < 8) {
                isValid = false;
                showFieldError(field, 'Password must be at least 8 characters');
            }
        }
    });
    
    if (!isValid) {
        e.preventDefault();
        showToast('Please fix the errors in the form', 'error');
    }
    
    return isValid;
}

function showFieldError(field, message) {
    field.classList.add('border-red-500');
    let errorDiv = field.nextElementSibling;
    if (!errorDiv || !errorDiv.classList.contains('error-message')) {
        errorDiv = document.createElement('div');
        errorDiv.className = 'error-message text-red-500 text-sm mt-1';
        field.parentNode.insertBefore(errorDiv, field.nextSibling);
    }
    errorDiv.textContent = message;
}

function clearFieldError(field) {
    field.classList.remove('border-red-500');
    const errorDiv = field.nextElementSibling;
    if (errorDiv && errorDiv.classList.contains('error-message')) {
        errorDiv.remove();
    }
}

// Search auto-complete
function initializeSearchAutoComplete() {
    const searchInput = document.querySelector('input[name="q"]');
    if (!searchInput) return;
    
    let debounceTimer;
    searchInput.addEventListener('input', function() {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => {
            const query = this.value;
            if (query.length >= 3) {
                fetchSearchSuggestions(query);
            }
        }, 300);
    });
}

async function fetchSearchSuggestions(query) {
    try {
        const response = await fetch(`api/search-suggestions.php?q=${encodeURIComponent(query)}`);
        const suggestions = await response.json();
        displaySuggestions(suggestions);
    } catch (error) {
        console.error('Error fetching suggestions:', error);
    }
}

function displaySuggestions(suggestions) {
    let suggestionsContainer = document.querySelector('.suggestions-container');
    if (!suggestionsContainer) {
        suggestionsContainer = document.createElement('div');
        suggestionsContainer.className = 'suggestions-container absolute bg-white shadow-lg rounded-lg mt-1 w-full z-50';
        const searchInput = document.querySelector('input[name="q"]');
        searchInput.parentNode.appendChild(suggestionsContainer);
    }
    
    if (suggestions.length === 0) {
        suggestionsContainer.style.display = 'none';
        return;
    }
    
    suggestionsContainer.innerHTML = suggestions.map(suggestion => `
        <div class="suggestion-item px-4 py-2 hover:bg-gray-100 cursor-pointer" data-suggestion="${suggestion}">
            ${suggestion}
        </div>
    `).join('');
    
    suggestionsContainer.style.display = 'block';
    
    document.querySelectorAll('.suggestion-item').forEach(item => {
        item.addEventListener('click', () => {
            const searchInput = document.querySelector('input[name="q"]');
            searchInput.value = item.getAttribute('data-suggestion');
            suggestionsContainer.style.display = 'none';
            searchInput.closest('form').submit();
        });
    });
}

// Notifications
let notificationPermission = false;

function initializeNotifications() {
    if ('Notification' in window) {
        Notification.requestPermission().then(permission => {
            notificationPermission = permission === 'granted';
        });
    }
}

function showNotification(title, body, icon = null) {
    if (notificationPermission) {
        new Notification(title, {
            body: body,
            icon: icon || '/assets/images/logo.png'
        });
    }
}

// Toast notifications
function showToast(message, type = 'info') {
    const toast = document.createElement('div');
    toast.className = `toast ${type} fade-in`;
    
    const icon = getToastIcon(type);
    toast.innerHTML = `
        <div class="flex items-center space-x-3">
            <i class="${icon} text-xl"></i>
            <div>
                <p class="font-medium">${getToastTitle(type)}</p>
                <p class="text-sm text-gray-600">${message}</p>
            </div>
        </div>
    `;
    
    document.body.appendChild(toast);
    
    setTimeout(() => {
        toast.style.opacity = '0';
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

function getToastIcon(type) {
    switch(type) {
        case 'success': return 'ri-checkbox-circle-line text-green-500';
        case 'error': return 'ri-error-warning-line text-red-500';
        case 'warning': return 'ri-alert-line text-yellow-500';
        default: return 'ri-information-line text-blue-500';
    }
}

function getToastTitle(type) {
    switch(type) {
        case 'success': return 'Success';
        case 'error': return 'Error';
        case 'warning': return 'Warning';
        default: return 'Information';
    }
}

// Bookmark functionality
async function toggleBookmark(resourceId) {
    if (!isLoggedIn()) {
        showToast('Please login to bookmark resources', 'warning');
        window.location.href = '/login.php';
        return;
    }
    
    try {
        const response = await fetch('/api/bookmark.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ resource_id: resourceId })
        });
        
        const data = await response.json();
        
        if (data.success) {
            showToast(data.message, 'success');
            updateBookmarkIcon(resourceId, data.is_bookmarked);
        } else {
            showToast(data.message, 'error');
        }
    } catch (error) {
        console.error('Error toggling bookmark:', error);
        showToast('An error occurred', 'error');
    }
}

function updateBookmarkIcon(resourceId, isBookmarked) {
    const icon = document.querySelector(`.bookmark-icon[data-resource="${resourceId}"]`);
    if (icon) {
        if (isBookmarked) {
            icon.classList.remove('ri-bookmark-line');
            icon.classList.add('ri-bookmark-fill', 'text-yellow-500');
        } else {
            icon.classList.remove('ri-bookmark-fill', 'text-yellow-500');
            icon.classList.add('ri-bookmark-line');
        }
    }
}

// Download tracking
async function trackDownload(resourceId) {
    try {
        await fetch('/api/track-download.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ resource_id: resourceId })
        });
    } catch (error) {
        console.error('Error tracking download:', error);
    }
}

// Infinite scroll
function handleInfiniteScroll() {
    if (isLoading) return;
    
    const scrollPosition = window.innerHeight + window.scrollY;
    const pageHeight = document.body.offsetHeight;
    
    if (scrollPosition >= pageHeight - 500) {
        loadMoreContent();
    }
}

async function loadMoreContent() {
    isLoading = true;
    currentPage++;
    
    const container = document.querySelector('.resources-container');
    if (!container) return;
    
    const loadingIndicator = document.createElement('div');
    loadingIndicator.className = 'loading-indicator text-center py-4';
    loadingIndicator.innerHTML = '<div class="spinner mx-auto"></div>';
    container.appendChild(loadingIndicator);
    
    try {
        const response = await fetch(`/api/load-more.php?page=${currentPage}`);
        const content = await response.text();
        
        loadingIndicator.remove();
        
        if (content.trim()) {
            container.insertAdjacentHTML('beforeend', content);
        } else {
            // No more content
            window.removeEventListener('scroll', handleInfiniteScroll);
        }
    } catch (error) {
        console.error('Error loading more content:', error);
        loadingIndicator.remove();
        showToast('Error loading more content', 'error');
    }
    
    isLoading = false;
}

// Mobile menu
function toggleMobileMenu() {
    const mobileMenu = document.querySelector('.mobile-menu');
    if (mobileMenu) {
        mobileMenu.classList.toggle('hidden');
    }
}

// Smooth scroll
function smoothScroll(e) {
    e.preventDefault();
    const targetId = this.getAttribute('href');
    const targetElement = document.querySelector(targetId);
    
    if (targetElement) {
        targetElement.scrollIntoView({
            behavior: 'smooth',
            block: 'start'
        });
    }
}

// Helper function to check if user is logged in
function isLoggedIn() {
    return document.body.hasAttribute('data-logged-in');
}

// Load dynamic content
function loadDynamicContent() {
    // Load announcements
    loadAnnouncements();
    
    // Load statistics
    loadStatistics();
    
    // Load recent activities if on dashboard
    if (document.querySelector('.activities-container')) {
        loadRecentActivities();
    }
}

async function loadAnnouncements() {
    const container = document.querySelector('.announcements-container');
    if (!container) return;
    
    try {
        const response = await fetch('/api/announcements.php');
        const announcements = await response.json();
        
        container.innerHTML = announcements.map(announcement => `
            <div class="announcement-item border-b py-3">
                <div class="flex items-start space-x-3">
                    <i class="ri-megaphone-line text-blue-500 mt-1"></i>
                    <div>
                        <h4 class="font-medium">${escapeHtml(announcement.title)}</h4>
                        <p class="text-sm text-gray-600">${escapeHtml(announcement.content)}</p>
                        <span class="text-xs text-gray-500">${formatDate(announcement.created_at)}</span>
                    </div>
                </div>
            </div>
        `).join('');
    } catch (error) {
        console.error('Error loading announcements:', error);
    }
}

async function loadStatistics() {
    const statsContainer = document.querySelector('.stats-container');
    if (!statsContainer) return;
    
    try {
        const response = await fetch('/api/statistics.php');
        const stats = await response.json();
        
        // Update statistics display
        Object.keys(stats).forEach(key => {
            const element = document.querySelector(`.stat-${key}`);
            if (element) {
                element.textContent = formatNumber(stats[key]);
            }
        });
    } catch (error) {
        console.error('Error loading statistics:', error);
    }
}

// Utility functions
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function formatDate(dateString) {
    const date = new Date(dateString);
    const now = new Date();
    const diffTime = Math.abs(now - date);
    const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
    
    if (diffDays === 0) {
        return 'Today';
    } else if (diffDays === 1) {
        return 'Yesterday';
    } else if (diffDays < 7) {
        return `${diffDays} days ago`;
    } else {
        return date.toLocaleDateString();
    }
}

function formatNumber(num) {
    if (num >= 1000000) {
        return (num / 1000000).toFixed(1) + 'M';
    } else if (num >= 1000) {
        return (num / 1000).toFixed(1) + 'K';
    }
    return num.toString();
}

// Export functions for global use
window.toggleBookmark = toggleBookmark;
window.trackDownload = trackDownload;
window.showToast = showToast;