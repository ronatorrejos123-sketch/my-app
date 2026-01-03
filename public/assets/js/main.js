/**
 * StreamHub - Main JavaScript
 */

// Navbar scroll effect
window.addEventListener('scroll', function() {
    const header = document.querySelector('.header');
    if (window.scrollY > 50) {
        header.classList.add('scrolled');
    } else {
        header.classList.remove('scrolled');
    }
});

// Watchlist functionality
function addToWatchlist(contentId, contentType) {
    const endpoint = `/api/${contentType}/add-to-watchlist`;
    
    fetch(endpoint, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `${contentType}_id=${contentId}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification(data.message, 'success');
            updateWatchlistUI(contentId, true);
        } else {
            showNotification(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('An error occurred', 'error');
    });
}

function removeFromWatchlist(contentId, contentType) {
    const endpoint = `/api/${contentType}/remove-from-watchlist`;
    
    fetch(endpoint, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `${contentType}_id=${contentId}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification(data.message, 'success');
            updateWatchlistUI(contentId, false);
        } else {
            showNotification(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('An error occurred', 'error');
    });
}

function updateWatchlistUI(contentId, isInWatchlist) {
    const button = document.querySelector(`[data-content-id="${contentId}"]`);
    if (button) {
        if (isInWatchlist) {
            button.textContent = 'Remove from Watchlist';
            button.classList.add('in-watchlist');
        } else {
            button.textContent = 'Add to Watchlist';
            button.classList.remove('in-watchlist');
        }
    }
}

// Video player progress tracking
function initializeProgressTracking(contentId, contentType) {
    const video = document.querySelector('video');
    if (!video) return;

    let lastUpdate = 0;
    const UPDATE_INTERVAL = 10; // seconds

    video.addEventListener('timeupdate', function() {
        const currentTime = Math.floor(video.currentTime);
        const duration = Math.floor(video.duration);
        const progress = Math.floor((currentTime / duration) * 100);

        // Update every 10 seconds
        if (currentTime - lastUpdate >= UPDATE_INTERVAL) {
            lastUpdate = currentTime;
            updateProgress(contentId, contentType, currentTime, progress);
        }
    });

    // Update on page unload
    window.addEventListener('beforeunload', function() {
        const currentTime = Math.floor(video.currentTime);
        const duration = Math.floor(video.duration);
        const progress = Math.floor((currentTime / duration) * 100);
        updateProgress(contentId, contentType, currentTime, progress);
    });
}

function updateProgress(contentId, contentType, watchTime, progress) {
    const endpoint = `/api/${contentType}/update-progress`;
    
    fetch(endpoint, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `${contentType}_id=${contentId}&watch_time=${watchTime}&progress=${progress}`
    })
    .catch(error => console.error('Error updating progress:', error));
}

// Notification system
function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.textContent = message;
    notification.style.cssText = `
        position: fixed;
        top: 100px;
        right: 20px;
        padding: 1rem 1.5rem;
        background: ${type === 'success' ? '#46d369' : type === 'error' ? '#e50914' : '#333'};
        color: white;
        border-radius: 4px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.3);
        z-index: 10000;
        animation: slideIn 0.3s ease;
    `;

    document.body.appendChild(notification);

    setTimeout(() => {
        notification.style.animation = 'slideOut 0.3s ease';
        setTimeout(() => notification.remove(), 300);
    }, 3000);
}

// Search functionality
const searchInput = document.querySelector('.search-box input');
if (searchInput) {
    searchInput.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            const query = this.value.trim();
            if (query) {
                window.location.href = `/search?q=${encodeURIComponent(query)}`;
            }
        }
    });
}

// Initialize Plyr video player
function initializePlyr(selector, options = {}) {
    if (typeof Plyr !== 'undefined') {
        const defaultOptions = {
            controls: [
                'play-large',
                'play',
                'progress',
                'current-time',
                'mute',
                'volume',
                'captions',
                'settings',
                'pip',
                'airplay',
                'fullscreen'
            ],
            settings: ['captions', 'quality', 'speed'],
            keyboard: { focused: true, global: true },
            tooltips: { controls: true, seek: true },
        };

        const player = new Plyr(selector, { ...defaultOptions, ...options });
        return player;
    }
    return null;
}

// Initialize Shaka Player (for DASH/MPD)
function initializeShakaPlayer(videoElement, manifestUri) {
    if (typeof shaka !== 'undefined') {
        shaka.polyfill.installAll();

        if (shaka.Player.isBrowserSupported()) {
            const player = new shaka.Player(videoElement);

            player.addEventListener('error', function(event) {
                console.error('Shaka Player Error:', event.detail);
            });

            player.load(manifestUri).then(function() {
                console.log('Video loaded successfully!');
            }).catch(function(error) {
                console.error('Error loading video:', error);
            });

            return player;
        } else {
            console.error('Browser not supported by Shaka Player!');
            return null;
        }
    }
    return null;
}

// Lazy loading for images
document.addEventListener('DOMContentLoaded', function() {
    const lazyImages = document.querySelectorAll('img[data-src]');
    
    const imageObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const img = entry.target;
                img.src = img.dataset.src;
                img.removeAttribute('data-src');
                imageObserver.unobserve(img);
            }
        });
    });

    lazyImages.forEach(img => imageObserver.observe(img));
});

// Form validation helper
function validateForm(formId) {
    const form = document.getElementById(formId);
    if (!form) return false;

    const inputs = form.querySelectorAll('input[required], select[required], textarea[required]');
    let isValid = true;

    inputs.forEach(input => {
        if (!input.value.trim()) {
            input.classList.add('error');
            isValid = false;
        } else {
            input.classList.remove('error');
        }
    });

    return isValid;
}

// Confirm dialog
function confirmAction(message, callback) {
    if (confirm(message)) {
        callback();
    }
}

// Copy to clipboard
function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(() => {
        showNotification('Copied to clipboard!', 'success');
    }).catch(err => {
        console.error('Failed to copy:', err);
        showNotification('Failed to copy', 'error');
    });
}

// Animations
const style = document.createElement('style');
style.textContent = `
    @keyframes slideIn {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
    
    @keyframes slideOut {
        from {
            transform: translateX(0);
            opacity: 1;
        }
        to {
            transform: translateX(100%);
            opacity: 0;
        }
    }
`;
document.head.appendChild(style);

// Export functions for global use
window.StreamHub = {
    addToWatchlist,
    removeFromWatchlist,
    initializeProgressTracking,
    initializePlyr,
    initializeShakaPlayer,
    showNotification,
    validateForm,
    confirmAction,
    copyToClipboard
};
