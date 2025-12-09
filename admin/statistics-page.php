<?php
/**
 * Statistics Page for Sound Buttons Manager
 */

// Check if user has proper permissions
if (!current_user_can('manage_options')) {
    wp_die('You do not have sufficient permissions to access this page.');
}

// Get statistics
$stats = new SoundButtons_Statistics();
$admin_stats = $stats->get_admin_stats();
?>

<div class="wrap">
    <h1>Sound Buttons Statistics</h1>
    
    <div class="stats-overview">
        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total Sounds</h3>
                <p class="stat-number"><?php echo number_format($admin_stats['total_sounds']); ?></p>
            </div>
            
            <div class="stat-card">
                <h3>Total Categories</h3>
                <p class="stat-number"><?php echo number_format($admin_stats['total_categories']); ?></p>
            </div>
            
            <div class="stat-card">
                <h3>Total Plays</h3>
                <p class="stat-number"><?php echo number_format($admin_stats['total_plays']); ?></p>
            </div>
            
            <div class="stat-card">
                <h3>Total Views</h3>
                <p class="stat-number"><?php echo number_format($admin_stats['total_views']); ?></p>
            </div>
            
            <div class="stat-card">
                <h3>Total Favorites</h3>
                <p class="stat-number"><?php echo number_format($admin_stats['total_favorites']); ?></p>
            </div>
            
            <div class="stat-card">
                <h3>Total Downloads</h3>
                <p class="stat-number"><?php echo number_format($admin_stats['total_downloads']); ?></p>
            </div>
        </div>
    </div>
    
    <div class="stats-details">
        <div class="stats-section">
            <h2>Top Played Sounds</h2>
            <?php if (!empty($admin_stats['top_played'])): ?>
                <ul class="stats-list">
                    <?php foreach ($admin_stats['top_played'] as $sound): ?>
                        <li>
                            <span class="sound-title"><?php echo esc_html($sound['title']); ?></span>
                            <span class="sound-count"><?php echo number_format($sound['count']); ?> plays</span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p>No data available</p>
            <?php endif; ?>
        </div>
        
        <div class="stats-section">
            <h2>Top Favorited Sounds</h2>
            <?php if (!empty($admin_stats['top_favorited'])): ?>
                <ul class="stats-list">
                    <?php foreach ($admin_stats['top_favorited'] as $sound): ?>
                        <li>
                            <span class="sound-title"><?php echo esc_html($sound['title']); ?></span>
                            <span class="sound-count"><?php echo number_format($sound['count']); ?> favorites</span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p>No data available</p>
            <?php endif; ?>
        </div>
        
        <div class="stats-section">
            <h2>Trending Sounds (Last 7 Days)</h2>
            <?php if (!empty($admin_stats['trending'])): ?>
                <ul class="stats-list">
                    <?php foreach ($admin_stats['trending'] as $sound): ?>
                        <li>
                            <span class="sound-title"><?php echo esc_html($sound['title']); ?></span>
                            <span class="sound-count"><?php echo number_format($sound['activity_count']); ?> activities</span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p>No data available</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin: 20px 0;
}

.stat-card {
    background: #fff;
    border: 1px solid #ddd;
    border-radius: 8px;
    padding: 20px;
    text-align: center;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.stat-card h3 {
    margin: 0 0 10px 0;
    color: #666;
    font-size: 16px;
}

.stat-number {
    font-size: 32px;
    font-weight: bold;
    color: #0073aa;
    margin: 0;
}

.stats-section {
    background: #fff;
    border: 1px solid #ddd;
    border-radius: 8px;
    padding: 20px;
    margin: 20px 0;
}

.stats-section h2 {
    margin-top: 0;
    color: #333;
}

.stats-list {
    list-style: none;
    padding: 0;
}

.stats-list li {
    display: flex;
    justify-content: space-between;
    padding: 10px 0;
    border-bottom: 1px solid #eee;
}

.stats-list li:last-child {
    border-bottom: none;
}

.sound-title {
    font-weight: 500;
}

.sound-count {
    color: #666;
    font-weight: 500;
}
</style>