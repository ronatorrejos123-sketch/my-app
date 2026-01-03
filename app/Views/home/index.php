<?php
$pageTitle = 'Home';
?>

<!-- Featured Hero Section -->
<?php if (!empty($featured_movies)): ?>
<?php $hero = $featured_movies[0]; ?>
<section class="hero" style="background-image: url('<?= e($hero['backdrop_url'] ?? $hero['poster_url']) ?>');">
    <div class="hero-content">
        <h1 class="hero-title"><?= e($hero['title']) ?></h1>
        
        <div class="hero-meta">
            <?php if ($hero['release_date']): ?>
            <span><?= date('Y', strtotime($hero['release_date'])) ?></span>
            <?php endif; ?>
            
            <?php if ($hero['runtime']): ?>
            <span><?= formatRuntime($hero['runtime']) ?></span>
            <?php endif; ?>
            
            <?php if ($hero['rating']): ?>
            <span>⭐ <?= number_format($hero['rating'], 1) ?></span>
            <?php endif; ?>
        </div>
        
        <?php if ($hero['description']): ?>
        <p class="hero-description"><?= e(truncate($hero['description'], 200)) ?></p>
        <?php endif; ?>
        
        <div class="hero-buttons">
            <a href="/watch/movie/<?= e($hero['slug']) ?>" class="btn btn-primary">▶ Play Now</a>
            <a href="/movie/<?= e($hero['slug']) ?>" class="btn btn-secondary">ℹ More Info</a>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Featured Movies -->
<?php if (!empty($featured_movies)): ?>
<section class="section">
    <div class="section-header">
        <h2 class="section-title">Featured Movies</h2>
        <a href="/movies" class="view-all">View All →</a>
    </div>
    
    <div class="content-grid">
        <?php foreach ($featured_movies as $movie): ?>
        <a href="/movie/<?= e($movie['slug']) ?>" class="content-card">
            <img src="<?= e($movie['poster_url']) ?>" alt="<?= e($movie['title']) ?>" loading="lazy">
            <div class="card-overlay">
                <h3 class="card-title"><?= e($movie['title']) ?></h3>
                <div class="card-meta">
                    <?= date('Y', strtotime($movie['release_date'])) ?>
                    <?php if ($movie['rating']): ?>
                    <span class="card-rating">⭐ <?= number_format($movie['rating'], 1) ?></span>
                    <?php endif; ?>
                </div>
            </div>
        </a>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<!-- Recent Movies -->
<?php if (!empty($recent_movies)): ?>
<section class="section">
    <div class="section-header">
        <h2 class="section-title">Recently Added Movies</h2>
        <a href="/movies?sort=created_at" class="view-all">View All →</a>
    </div>
    
    <div class="content-grid">
        <?php foreach ($recent_movies as $movie): ?>
        <a href="/movie/<?= e($movie['slug']) ?>" class="content-card">
            <img src="<?= e($movie['poster_url']) ?>" alt="<?= e($movie['title']) ?>" loading="lazy">
            <div class="card-overlay">
                <h3 class="card-title"><?= e($movie['title']) ?></h3>
                <div class="card-meta">
                    <?= date('Y', strtotime($movie['release_date'])) ?>
                </div>
            </div>
        </a>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<!-- Popular Movies -->
<?php if (!empty($popular_movies)): ?>
<section class="section">
    <div class="section-header">
        <h2 class="section-title">Popular Movies</h2>
        <a href="/movies?sort=views" class="view-all">View All →</a>
    </div>
    
    <div class="content-grid">
        <?php foreach ($popular_movies as $movie): ?>
        <a href="/movie/<?= e($movie['slug']) ?>" class="content-card">
            <img src="<?= e($movie['poster_url']) ?>" alt="<?= e($movie['title']) ?>" loading="lazy">
            <div class="card-overlay">
                <h3 class="card-title"><?= e($movie['title']) ?></h3>
                <div class="card-meta">
                    👁️ <?= number_format($movie['views']) ?> views
                </div>
            </div>
        </a>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<!-- Featured TV Series -->
<?php if (!empty($featured_series)): ?>
<section class="section">
    <div class="section-header">
        <h2 class="section-title">Featured TV Series</h2>
        <a href="/series" class="view-all">View All →</a>
    </div>
    
    <div class="content-grid">
        <?php foreach ($featured_series as $series): ?>
        <a href="/series/<?= e($series['slug']) ?>" class="content-card">
            <img src="<?= e($series['poster_url']) ?>" alt="<?= e($series['title']) ?>" loading="lazy">
            <div class="card-overlay">
                <h3 class="card-title"><?= e($series['title']) ?></h3>
                <div class="card-meta">
                    <?= $series['number_of_seasons'] ?> Seasons
                    <?php if ($series['rating']): ?>
                    <span class="card-rating">⭐ <?= number_format($series['rating'], 1) ?></span>
                    <?php endif; ?>
                </div>
            </div>
        </a>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<!-- Recent TV Series -->
<?php if (!empty($recent_series)): ?>
<section class="section">
    <div class="section-header">
        <h2 class="section-title">Recently Added TV Series</h2>
        <a href="/series?sort=created_at" class="view-all">View All →</a>
    </div>
    
    <div class="content-grid">
        <?php foreach ($recent_series as $series): ?>
        <a href="/series/<?= e($series['slug']) ?>" class="content-card">
            <img src="<?= e($series['poster_url']) ?>" alt="<?= e($series['title']) ?>" loading="lazy">
            <div class="card-overlay">
                <h3 class="card-title"><?= e($series['title']) ?></h3>
                <div class="card-meta">
                    <?= $series['number_of_seasons'] ?> Seasons
                </div>
            </div>
        </a>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<!-- Live TV Channels -->
<?php if (!empty($featured_channels)): ?>
<section class="section">
    <div class="section-header">
        <h2 class="section-title">Live TV Channels</h2>
        <a href="/live-tv" class="view-all">View All →</a>
    </div>
    
    <div class="content-grid">
        <?php foreach ($featured_channels as $channel): ?>
        <a href="/live-tv/<?= e($channel['slug']) ?>" class="content-card">
            <img src="<?= e($channel['logo_url']) ?>" alt="<?= e($channel['name']) ?>" loading="lazy">
            <div class="card-overlay">
                <h3 class="card-title"><?= e($channel['name']) ?></h3>
                <div class="card-meta">
                    <?= e($channel['category']) ?>
                    <?php if ($channel['viewers'] > 0): ?>
                    <br>👁️ <?= number_format($channel['viewers']) ?> watching
                    <?php endif; ?>
                </div>
            </div>
        </a>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<!-- Browse by Genre -->
<?php if (!empty($genres)): ?>
<section class="section">
    <div class="section-header">
        <h2 class="section-title">Browse by Genre</h2>
    </div>
    
    <div class="genre-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 1rem;">
        <?php foreach ($genres as $genre): ?>
        <a href="/genre/<?= e($genre['slug']) ?>" class="genre-card" style="padding: 2rem 1rem; background: var(--secondary-color); border-radius: 8px; text-align: center; transition: all 0.3s ease;">
            <h3><?= e($genre['name']) ?></h3>
        </a>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<style>
    .genre-card:hover {
        background: var(--primary-color) !important;
        transform: translateY(-5px);
    }
</style>
