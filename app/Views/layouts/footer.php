    </main>
    
    <!-- Footer -->
    <footer class="footer">
        <div class="footer-content">
            <!-- About Section -->
            <div class="footer-section">
                <h3>StreamHub</h3>
                <p>Your ultimate destination for streaming movies, TV series, and live TV channels. Enjoy unlimited entertainment in high quality.</p>
            </div>
            
            <!-- Quick Links -->
            <div class="footer-section">
                <h3>Quick Links</h3>
                <ul>
                    <li><a href="/movies">Movies</a></li>
                    <li><a href="/series">TV Series</a></li>
                    <li><a href="/live-tv">Live TV</a></li>
                    <li><a href="/search">Search</a></li>
                </ul>
            </div>
            
            <!-- Categories -->
            <div class="footer-section">
                <h3>Categories</h3>
                <ul>
                    <li><a href="/genre/action">Action</a></li>
                    <li><a href="/genre/comedy">Comedy</a></li>
                    <li><a href="/genre/drama">Drama</a></li>
                    <li><a href="/genre/horror">Horror</a></li>
                </ul>
            </div>
            
            <!-- Legal -->
            <div class="footer-section">
                <h3>Legal</h3>
                <ul>
                    <li><a href="/terms">Terms of Service</a></li>
                    <li><a href="/privacy">Privacy Policy</a></li>
                    <li><a href="/dmca">DMCA</a></li>
                    <li><a href="/contact">Contact Us</a></li>
                </ul>
            </div>
        </div>
        
        <div class="footer-bottom">
            <p>&copy; <?= date('Y') ?> StreamHub. All rights reserved. Built with ❤️ by StreamHub Team.</p>
            <p>This is a streaming platform. All content rights belong to their respective owners.</p>
        </div>
    </footer>
    
    <!-- Scripts -->
    <script src="https://cdn.plyr.io/3.7.8/plyr.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/shaka-player/4.3.5/shaka-player.compiled.js"></script>
    <script src="<?= asset('js/main.js') ?>"></script>
    
    <?php if (isset($additionalJS)): ?>
    <?= $additionalJS ?>
    <?php endif; ?>
    
    <script>
        // Toggle user dropdown
        function toggleUserDropdown() {
            const dropdown = document.getElementById('userDropdown');
            dropdown.style.display = dropdown.style.display === 'none' ? 'block' : 'none';
        }
        
        // Close dropdown when clicking outside
        document.addEventListener('click', function(event) {
            const userMenu = document.querySelector('.user-menu');
            const dropdown = document.getElementById('userDropdown');
            
            if (dropdown && !userMenu.contains(event.target)) {
                dropdown.style.display = 'none';
            }
        });
        
        // Handle flash messages auto-hide
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 300);
            });
        }, 5000);
    </script>
    
    <style>
        /* Alert Styles */
        .alert {
            position: fixed;
            top: 80px;
            right: 20px;
            padding: 1rem 1.5rem;
            border-radius: 4px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.3);
            z-index: 10000;
            transition: opacity 0.3s ease;
            max-width: 400px;
        }
        
        .alert-success {
            background: #46d369;
            color: white;
        }
        
        .alert-error {
            background: #e50914;
            color: white;
        }
        
        /* User Dropdown */
        .user-dropdown {
            position: absolute;
            top: 50px;
            right: 0;
            background: var(--secondary-color);
            border: 1px solid var(--border-color);
            border-radius: 4px;
            min-width: 180px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.3);
            z-index: 1000;
        }
        
        .user-dropdown a {
            display: block;
            padding: 0.8rem 1rem;
            color: var(--text-primary);
            border-bottom: 1px solid var(--border-color);
            transition: background 0.3s ease;
        }
        
        .user-dropdown a:last-child {
            border-bottom: none;
        }
        
        .user-dropdown a:hover {
            background: var(--primary-color);
        }
    </style>
</body>
</html>
