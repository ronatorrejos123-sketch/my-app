<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title><?= isset($pageTitle) ? e($pageTitle) . ' - StreamHub' : 'StreamHub - Stream Movies, TV Series & Live TV' ?></title>
    
    <!-- SEO Meta Tags -->
    <meta name="description" content="<?= isset($metaDescription) ? e($metaDescription) : 'Stream unlimited movies, TV series, and live TV channels. High-quality streaming platform with the latest content.' ?>">
    <meta name="keywords" content="streaming, movies, tv series, live tv, watch online">
    <meta name="author" content="StreamHub">
    
    <!-- Open Graph -->
    <meta property="og:title" content="<?= isset($pageTitle) ? e($pageTitle) : 'StreamHub' ?>">
    <meta property="og:description" content="<?= isset($metaDescription) ? e($metaDescription) : 'Stream unlimited entertainment' ?>">
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?= baseUrl($_SERVER['REQUEST_URI'] ?? '') ?>">
    <?php if (isset($ogImage)): ?>
    <meta property="og:image" content="<?= e($ogImage) ?>">
    <?php endif; ?>
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="<?= asset('images/favicon.ico') ?>">
    
    <!-- Stylesheets -->
    <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
    <link rel="stylesheet" href="https://cdn.plyr.io/3.7.8/plyr.css">
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    
    <?php if (isset($additionalCSS)): ?>
    <?= $additionalCSS ?>
    <?php endif; ?>
</head>
<body>
    <!-- Header & Navigation -->
    <header class="header">
        <nav class="navbar">
            <!-- Logo -->
            <a href="/" class="logo">StreamHub</a>
            
            <!-- Main Navigation -->
            <ul class="nav-menu">
                <li><a href="/">Home</a></li>
                <li><a href="/movies">Movies</a></li>
                <li><a href="/series">TV Series</a></li>
                <li><a href="/live-tv">Live TV</a></li>
                <li><a href="/search">Search</a></li>
            </ul>
            
            <!-- Right Side Navigation -->
            <div class="nav-right">
                <!-- Search Box -->
                <div class="search-box">
                    <input type="text" placeholder="Search movies, series..." id="globalSearch">
                    <span class="search-icon">🔍</span>
                </div>
                
                <!-- User Menu -->
                <?php if (isLoggedIn()): ?>
                    <?php $currentUser = getCurrentUser(); ?>
                    <div class="user-menu">
                        <div class="user-avatar" onclick="toggleUserDropdown()">
                            <?= strtoupper(substr($currentUser['username'], 0, 1)) ?>
                        </div>
                        <div class="user-dropdown" id="userDropdown" style="display: none;">
                            <a href="/profile">Profile</a>
                            <a href="/watchlist">My Watchlist</a>
                            <a href="/history">Watch History</a>
                            <?php if (hasRole('admin')): ?>
                            <a href="/admin">Admin Panel</a>
                            <?php endif; ?>
                            <a href="/logout">Logout</a>
                        </div>
                    </div>
                <?php else: ?>
                    <a href="/login" class="btn btn-secondary">Login</a>
                    <a href="/register" class="btn btn-primary">Sign Up</a>
                <?php endif; ?>
            </div>
        </nav>
    </header>
    
    <!-- Main Content -->
    <main class="main-content">
        <!-- Flash Messages -->
        <?php if ($successMsg = flash('success')): ?>
        <div class="alert alert-success">
            <?= e($successMsg) ?>
        </div>
        <?php endif; ?>
        
        <?php if ($errorMsg = flash('error')): ?>
        <div class="alert alert-error">
            <?= e($errorMsg) ?>
        </div>
        <?php endif; ?>
