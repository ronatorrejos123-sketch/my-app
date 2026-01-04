<?php
// Admin Sidebar Component
$currentUser = Auth::getCurrentUser();

// Define navigation items based on user role
$navigation = [
    'dashboard' => [
        'title' => 'Dashboard',
        'url' => 'dashboard.php',
        'icon' => 'dashboard'
    ]
];

// Add navigation items based on permissions
if (hasPermission('manage_cars')) {
    $navigation['cars'] = [
        'title' => 'Cars',
        'url' => 'cars/index.php',
        'icon' => 'car'
    ];
}

if (hasPermission('manage_drivers')) {
    $navigation['drivers'] = [
        'title' => 'Drivers',
        'url' => 'drivers/index.php',
        'icon' => 'users'
    ];
}

if (hasPermission('manage_bookings')) {
    $navigation['bookings'] = [
        'title' => 'Bookings',
        'url' => 'bookings/index.php',
        'icon' => 'calendar'
    ];
}

if (hasPermission('manage_payments')) {
    $navigation['payments'] = [
        'title' => 'Payments',
        'url' => 'payments/index.php',
        'icon' => 'credit-card'
    ];
}

if (hasPermission('manage_invoices')) {
    $navigation['invoices'] = [
        'title' => 'Invoices',
        'url' => 'invoices/index.php',
        'icon' => 'file-text'
    ];
}

if (hasPermission('manage_maintenance')) {
    $navigation['maintenance'] = [
        'title' => 'Maintenance',
        'url' => 'maintenance/index.php',
        'icon' => 'settings'
    ];
}

if (hasPermission('view_reports')) {
    $navigation['reports'] = [
        'title' => 'Reports',
        'url' => 'reports/index.php',
        'icon' => 'bar-chart'
    ];
}

if (hasPermission('manage_users')) {
    $navigation['users'] = [
        'title' => 'Users',
        'url' => 'users/index.php',
        'icon' => 'user-check'
    ];
}

// Settings (accessible to all admin roles)
if (in_array($currentUser['role'], ['super_admin', 'admin'])) {
    $navigation['settings'] = [
        'title' => 'Settings',
        'url' => 'settings/index.php',
        'icon' => 'settings'
    ];
}

// Helper function to get icon SVG
function getIcon($type) {
    $icons = [
        'dashboard' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>',
        'car' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9L18.4 10"/><path d="M13 17H9"/><circle cx="17" cy="17" r="1"/><circle cx="9" cy="17" r="1"/><path d="M21 13-2.05 3.02A2 2 0 0 0 17 7H7"/><path d="M3 22v-2a4 4 0 0 1 4-4h10a4 4 0 0 1 4 4v2"/></svg>',
        'users' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>',
        'calendar' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>',
        'credit-card' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>',
        'file-text' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/><polyline points="14,2 14,8 20,8"/></svg>',
        'settings' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>',
        'bar-chart' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>',
        'user-check' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><path d="M20 8v6"/><path d="M23 11l-3 3-3-3"/></svg>'
    ];
    
    return $icons[$type] ?? '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/></svg>';
}

// Get current page to highlight active item
$currentPage = basename($_SERVER['PHP_SELF']);
?>

<nav class="sidebar" id="sidebar">
    <div class="sidebar-nav">
        <div class="sidebar-section">
            <h4 style="color: var(--gray-500); font-size: var(--text-xs); text-transform: uppercase; letter-spacing: 0.1em; margin-bottom: var(--spacing-md);">Navigation</h4>
            
            <?php foreach ($navigation as $key => $item): ?>
                <a href="<?= $item['url'] ?>" class="<?= strpos($currentPage, $key) === 0 ? 'active' : '' ?>">
                    <?= getIcon($item['icon']) ?>
                    <?= $item['title'] ?>
                </a>
            <?php endforeach; ?>
        </div>
        
        <?php if (hasPermission('view_reports')): ?>
        <div class="sidebar-section">
            <h4 style="color: var(--gray-500); font-size: var(--text-xs); text-transform: uppercase; letter-spacing: 0.1em; margin: var(--spacing-lg) 0 var(--spacing-md);">Quick Stats</h4>
            
            <div style="padding: var(--spacing-sm) var(--spacing-md);">
                <?php
                $carModel = new Car();
                $bookingModel = new Booking();
                $todayBookings = $bookingModel->getStatistics();
                $carStats = $carModel->getStatistics();
                ?>
                
                <div style="margin-bottom: var(--spacing-sm);">
                    <div style="font-size: var(--text-xs); color: var(--gray-600);">Available Cars</div>
                    <div style="font-size: var(--text-lg); font-weight: 600; color: var(--success-color);">
                        <?= $carStats['by_status']['available'] ?? 0 ?>
                    </div>
                </div>
                
                <div style="margin-bottom: var(--spacing-sm);">
                    <div style="font-size: var(--text-xs); color: var(--gray-600);">Active Bookings</div>
                    <div style="font-size: var(--text-lg); font-weight: 600; color: var(--primary-color);">
                        <?= $todayBookings['by_status']['in_progress'] ?? 0 ?>
                    </div>
                </div>
                
                <div>
                    <div style="font-size: var(--text-xs); color: var(--gray-600);">Today's Revenue</div>
                    <div style="font-size: var(--text-lg); font-weight: 600; color: var(--accent-color);">
                        ₱<?= number_format($todayBookings['revenue'] ?? 0) ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <div class="sidebar-section">
            <h4 style="color: var(--gray-500); font-size: var(--text-xs); text-transform: uppercase; letter-spacing: 0.1em; margin: var(--spacing-lg) 0 var(--spacing-md);">Support</h4>
            
            <a href="help.php">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"/>
                    <path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/>
                    <line x1="12" y1="17" x2="12.01" y2="17"/>
                </svg>
                Help & Documentation
            </a>
            
            <a href="profile.php">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                    <circle cx="12" cy="7" r="4"/>
                </svg>
                My Profile
            </a>
        </div>
    </div>
</nav>

<style>
    .sidebar {
        background: white;
        border-right: 1px solid var(--gray-200);
        width: var(--sidebar-width);
        height: calc(100vh - var(--header-height));
        position: fixed;
        left: 0;
        top: var(--header-height);
        overflow-y: auto;
        transform: translateX(-100%);
        transition: transform 0.3s ease;
        z-index: 50;
    }
    
    .sidebar.open {
        transform: translateX(0);
    }
    
    .sidebar-nav {
        padding: var(--spacing-lg);
    }
    
    .sidebar-section {
        margin-bottom: var(--spacing-xl);
    }
    
    .sidebar-section:last-child {
        margin-bottom: 0;
    }
    
    .sidebar-nav a {
        display: flex;
        align-items: center;
        padding: var(--spacing-sm) var(--spacing-md);
        color: var(--gray-700);
        border-radius: var(--radius-md);
        margin-bottom: var(--spacing-xs);
        transition: all 0.2s ease;
        text-decoration: none;
        font-weight: 500;
    }
    
    .sidebar-nav a:hover {
        background-color: var(--gray-100);
        color: var(--gray-900);
    }
    
    .sidebar-nav a.active {
        background-color: var(--primary-color);
        color: white;
    }
    
    .sidebar-nav svg {
        width: 20px;
        height: 20px;
        margin-right: var(--spacing-sm);
        flex-shrink: 0;
    }
    
    /* Mobile responsiveness */
    @media (max-width: 1023px) {
        .sidebar {
            box-shadow: var(--shadow-xl);
        }
    }
    
    /* Overlay for mobile */
    .sidebar-overlay {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0, 0, 0, 0.5);
        z-index: 40;
        display: none;
    }
    
    .sidebar-overlay.open {
        display: block;
    }
</style>

<script>
    function toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        const overlay = document.querySelector('.sidebar-overlay');
        
        sidebar.classList.toggle('open');
        
        if (overlay) {
            overlay.classList.toggle('open');
        }
        
        // Toggle body scroll
        if (sidebar.classList.contains('open')) {
            document.body.style.overflow = 'hidden';
        } else {
            document.body.style.overflow = '';
        }
    }
    
    // Close sidebar when clicking on overlay
    document.addEventListener('click', function(e) {
        const sidebar = document.getElementById('sidebar');
        const overlay = document.querySelector('.sidebar-overlay');
        const toggle = document.querySelector('.mobile-menu-toggle');
        
        if (sidebar.classList.contains('open') && 
            overlay && 
            e.target === overlay) {
            toggleSidebar();
        }
    });
    
    // Close sidebar when clicking on sidebar links (mobile)
    document.addEventListener('DOMContentLoaded', function() {
        const sidebar = document.getElementById('sidebar');
        const links = sidebar.querySelectorAll('a');
        
        links.forEach(link => {
            link.addEventListener('click', function() {
                if (window.innerWidth < 1024) {
                    setTimeout(() => {
                        toggleSidebar();
                    }, 100);
                }
            });
        });
    });
</script>

<!-- Sidebar overlay for mobile -->
<div class="sidebar-overlay" onclick="toggleSidebar()"></div>