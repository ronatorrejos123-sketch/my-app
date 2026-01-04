<div class="sidebar">
    <div style="padding: 1.5rem; font-size: 1.25rem; font-weight: bold; border-bottom: 1px solid #334155;">
        CarRental Pro
    </div>
    <nav style="padding: 1rem;">
        <a href="/admin/dashboard.php" class="nav-item <?php echo $active === 'dashboard' ? 'active' : ''; ?>">Dashboard</a>
        <a href="/admin/cars/" class="nav-item <?php echo $active === 'cars' ? 'active' : ''; ?>">Manage Cars</a>
        <a href="/admin/drivers/" class="nav-item <?php echo $active === 'drivers' ? 'active' : ''; ?>">Manage Drivers</a>
        <a href="/admin/bookings/" class="nav-item <?php echo $active === 'bookings' ? 'active' : ''; ?>">Bookings</a>
        <a href="/admin/reports/" class="nav-item <?php echo $active === 'reports' ? 'active' : ''; ?>">Reports</a>
        <hr style="border: 0; border-top: 1px solid #334155; margin: 1rem 0;">
        <a href="/logout.php" class="nav-item">Logout</a>
    </nav>
</div>

<style>
    .nav-item {
        display: block;
        padding: 0.75rem 1rem;
        color: #94a3b8;
        text-decoration: none;
        border-radius: 0.5rem;
        margin-bottom: 0.25rem;
        transition: 0.2s;
    }
    .nav-item:hover { background: #334155; color: white; }
    .nav-item.active { background: #2563eb; color: white; }
</style>
