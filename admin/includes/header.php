<?php
// Admin Header Component
$currentUser = Auth::getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? 'Car Rental System' ?></title>
    <link rel="stylesheet" href="../assets/css/main.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <header class="header">
        <div class="header-content">
            <div style="display: flex; align-items: center; gap: var(--spacing-lg);">
                <button class="mobile-menu-toggle" onclick="toggleSidebar()">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M3 12h18M3 6h18M3 18h18"/>
                    </svg>
                </button>
                <a href="dashboard.php" class="logo">
                    Car Rental System
                </a>
            </div>
            
            <div style="display: flex; align-items: center; gap: var(--spacing-lg);">
                <!-- Notifications -->
                <div class="notification-dropdown">
                    <button class="btn btn-sm btn-outline" onclick="toggleNotifications()">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
                            <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
                        </svg>
                        <span class="notification-badge" id="notificationCount">0</span>
                    </button>
                    <div class="notification-menu" id="notificationMenu" style="display: none;">
                        <div class="notification-header">
                            <h4>Notifications</h4>
                            <button onclick="markAllAsRead()" class="btn btn-sm btn-outline">Mark all read</button>
                        </div>
                        <div class="notification-list" id="notificationList">
                            <div class="notification-item">
                                <p>No new notifications</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- User Menu -->
                <div class="user-dropdown">
                    <button class="user-button" onclick="toggleUserMenu()">
                        <div class="user-avatar">
                            <?= strtoupper(substr($currentUser['first_name'], 0, 1) . substr($currentUser['last_name'], 0, 1)) ?>
                        </div>
                        <div class="user-info">
                            <div class="user-name"><?= htmlspecialchars($currentUser['first_name'] . ' ' . $currentUser['last_name']) ?></div>
                            <div class="user-role"><?= ucfirst(str_replace('_', ' ', $currentUser['role'])) ?></div>
                        </div>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="m6 9 6 6 6-6"/>
                        </svg>
                    </button>
                    <div class="user-menu" id="userMenu" style="display: none;">
                        <a href="profile.php">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                                <circle cx="12" cy="7" r="4"/>
                            </svg>
                            Profile
                        </a>
                        <a href="settings.php">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="12" r="3"/>
                                <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/>
                            </svg>
                            Settings
                        </a>
                        <hr>
                        <a href="logout.php">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                                <polyline points="16,17 21,12 16,7"/>
                                <line x1="21" y1="12" x2="9" y2="12"/>
                            </svg>
                            Logout
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <style>
        .notification-dropdown,
        .user-dropdown {
            position: relative;
        }
        
        .notification-badge {
            position: absolute;
            top: -8px;
            right: -8px;
            background: var(--danger-color);
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: 600;
        }
        
        .notification-menu,
        .user-menu {
            position: absolute;
            top: 100%;
            right: 0;
            background: white;
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-md);
            box-shadow: var(--shadow-lg);
            min-width: 250px;
            z-index: 1000;
            margin-top: var(--spacing-sm);
        }
        
        .notification-header {
            padding: var(--spacing-md) var(--spacing-lg);
            border-bottom: 1px solid var(--gray-200);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .notification-list {
            max-height: 300px;
            overflow-y: auto;
        }
        
        .notification-item {
            padding: var(--spacing-md) var(--spacing-lg);
            border-bottom: 1px solid var(--gray-100);
            cursor: pointer;
        }
        
        .notification-item:hover {
            background-color: var(--gray-50);
        }
        
        .notification-item:last-child {
            border-bottom: none;
        }
        
        .user-button {
            display: flex;
            align-items: center;
            gap: var(--spacing-sm);
            background: none;
            border: none;
            padding: var(--spacing-sm);
            cursor: pointer;
            border-radius: var(--radius-md);
            transition: background-color 0.2s ease;
        }
        
        .user-button:hover {
            background-color: var(--gray-100);
        }
        
        .user-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: var(--primary-color);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: var(--text-sm);
        }
        
        .user-info {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
        }
        
        .user-name {
            font-weight: 500;
            color: var(--gray-900);
        }
        
        .user-role {
            font-size: var(--text-xs);
            color: var(--gray-600);
            text-transform: capitalize;
        }
        
        .user-menu a {
            display: flex;
            align-items: center;
            gap: var(--spacing-sm);
            padding: var(--spacing-md) var(--spacing-lg);
            color: var(--gray-700);
            text-decoration: none;
            transition: background-color 0.2s ease;
        }
        
        .user-menu a:hover {
            background-color: var(--gray-50);
        }
        
        .user-menu hr {
            margin: var(--spacing-xs) 0;
            border: none;
            border-top: 1px solid var(--gray-200);
        }
    </style>

    <script>
        function toggleSidebar() {
            document.querySelector('.sidebar').classList.toggle('open');
            document.querySelector('.main').classList.toggle('sidebar-open');
        }
        
        function toggleNotifications() {
            const menu = document.getElementById('notificationMenu');
            const userMenu = document.getElementById('userMenu');
            if (userMenu.style.display === 'block') {
                userMenu.style.display = 'none';
            }
            menu.style.display = menu.style.display === 'none' ? 'block' : 'none';
        }
        
        function toggleUserMenu() {
            const menu = document.getElementById('userMenu');
            const notificationsMenu = document.getElementById('notificationMenu');
            if (notificationsMenu.style.display === 'block') {
                notificationsMenu.style.display = 'none';
            }
            menu.style.display = menu.style.display === 'none' ? 'block' : 'none';
        }
        
        function markAllAsRead() {
            // AJAX call to mark notifications as read
            fetch('api/notifications.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ action: 'mark_all_read' })
            }).then(() => {
                document.getElementById('notificationCount').textContent = '0';
                loadNotifications();
            });
        }
        
        function loadNotifications() {
            // AJAX call to load notifications
            fetch('api/notifications.php?action=get')
                .then(response => response.json())
                .then(data => {
                    const list = document.getElementById('notificationList');
                    const count = document.getElementById('notificationCount');
                    
                    if (data.length === 0) {
                        list.innerHTML = '<div class="notification-item"><p>No new notifications</p></div>';
                        count.textContent = '0';
                    } else {
                        list.innerHTML = data.map(notification => `
                            <div class="notification-item" onclick="markAsRead(${notification.id})">
                                <strong>${notification.title}</strong>
                                <p>${notification.message}</p>
                                <small>${notification.created_at}</small>
                            </div>
                        `).join('');
                        count.textContent = data.length;
                    }
                });
        }
        
        function markAsRead(id) {
            fetch('api/notifications.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ action: 'mark_as_read', id })
            }).then(() => {
                loadNotifications();
            });
        }
        
        // Close dropdowns when clicking outside
        document.addEventListener('click', function(e) {
            const notificationDropdown = document.querySelector('.notification-dropdown');
            const userDropdown = document.querySelector('.user-dropdown');
            
            if (!notificationDropdown.contains(e.target)) {
                document.getElementById('notificationMenu').style.display = 'none';
            }
            
            if (!userDropdown.contains(e.target)) {
                document.getElementById('userMenu').style.display = 'none';
            }
        });
        
        // Load notifications on page load
        document.addEventListener('DOMContentLoaded', function() {
            loadNotifications();
        });
    </script>
