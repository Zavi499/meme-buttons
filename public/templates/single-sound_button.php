<?php
/**
 * Template for displaying individual sound button pages
 */

get_header(); ?>

<div class="sound-button-page">
    <?php
    // Breadcrumb navigation
    $categories = get_the_terms(get_the_ID(), 'sound_category');
    ?>
    <div class="breadcrumb">
        <a href="<?php echo home_url('/'); ?>">Home</a> 
        <?php if ($categories): ?>
            <?php foreach ($categories as $category): ?>
                > <a href="<?php echo get_term_link($category); ?>"><?php echo $category->name; ?></a>
            <?php endforeach; ?>
        <?php endif; ?>
        > <?php the_title(); ?>
    </div>
    
    <div class="sound-content">
        <div class="sound-thumbnail-large">
            <?php if (has_post_thumbnail()): ?>
                <?php the_post_thumbnail('large'); ?>
            <?php else: ?>
                <div class="sound-button-placeholder">
                    <span class="sound-icon">🔊</span>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="sound-actions">
            <h1 class="sound-title-large"><?php the_title(); ?></h1>
            
            <div class="sound-stats-large">
                <?php $stats = new SoundButtons_Statistics(); ?>
                <?php $sound_stats = $stats->get_sound_stats(get_the_ID()); ?>
                
                <div class="sound-stat-item">
                    <div class="sound-stat-value"><?php echo number_format($sound_stats['play_count']); ?></div>
                    <div class="sound-stat-label">Plays</div>
                </div>
                
                <div class="sound-stat-item">
                    <div class="sound-stat-value"><?php echo number_format($sound_stats['view_count']); ?></div>
                    <div class="sound-stat-label">Views</div>
                </div>
                
                <div class="sound-stat-item">
                    <div class="sound-stat-value"><?php echo number_format($sound_stats['favorite_count']); ?></div>
                    <div class="sound-stat-label">Favorites</div>
                </div>
                
                <div class="sound-stat-item">
                    <div class="sound-stat-value"><?php echo number_format($sound_stats['download_count']); ?></div>
                    <div class="sound-stat-label">Downloads</div>
                </div>
            </div>
            
            <div class="action-buttons-grid">
                <button class="action-button btn-favorite" data-sound-id="<?php the_ID(); ?>">
                    ❤ Add to Board
                </button>
                
                <button class="action-button btn-ringtone" data-sound-id="<?php the_ID(); ?>">
                    🔔 Ringtone
                </button>
                
                <button class="action-button btn-download" data-sound-id="<?php the_ID(); ?>">
                    📥 Download MP3
                </button>
                
                <button class="action-button btn-notification" data-sound-id="<?php the_ID(); ?>">
                    🔔 Notification Sound
                </button>
            </div>
            
            <div class="sound-description">
                <?php the_content(); ?>
            </div>
            
            <div class="social-sharing">
                <h3>Social Sharing</h3>
                <div class="social-sharing-buttons">
                    <a href="https://www.facebook.com/sharer/sharer.php?u=<?php the_permalink(); ?>" target="_blank" class="social-btn fb-btn">f</a>
                    <a href="https://twitter.com/intent/tweet?url=<?php the_permalink(); ?>&text=<?php the_title(); ?>" target="_blank" class="social-btn twitter-btn">t</a>
                    <a href="https://api.whatsapp.com/send?text=<?php the_title(); ?>: <?php the_permalink(); ?>" target="_blank" class="social-btn whatsapp-btn">w</a>
                    <button class="social-btn copy-btn" onclick="copyToClipboard('<?php the_permalink(); ?>')">🔗</button>
                </div>
            </div>
        </div>
    </div>
    
    <div class="you-might-also-like">
        <h3>You Might Also Like</h3>
        <div class="sound-buttons-grid">
            <?php
            // Get related sounds based on category
            $categories = get_the_terms(get_the_ID(), 'sound_category');
            $category_ids = array();
            
            if ($categories) {
                foreach ($categories as $category) {
                    $category_ids[] = $category->term_id;
                }
            }
            
            $related_sounds = new WP_Query(array(
                'post_type' => 'sound_button',
                'posts_per_page' => 4,
                'post__not_in' => array(get_the_ID()),
                'tax_query' => array(
                    array(
                        'taxonomy' => 'sound_category',
                        'field'    => 'term_id',
                        'terms'    => $category_ids,
                    ),
                ),
            ));
            
            if ($related_sounds->have_posts()) {
                while ($related_sounds->have_posts()) {
                    $related_sounds->the_post();
                    ?>
                    <div class="sound-button-item">
                        <div class="sound-button" data-sound-id="<?php the_ID(); ?>">
                            <?php if (has_post_thumbnail()): ?>
                                <div class="sound-button-thumbnail">
                                    <?php the_post_thumbnail('medium'); ?>
                                </div>
                            <?php else: ?>
                                <div class="sound-button-placeholder">
                                    <span class="sound-icon">🔊</span>
                                </div>
                            <?php endif; ?>
                            
                            <div class="sound-button-info">
                                <h3 class="sound-title"><?php the_title(); ?></h3>
                                <div class="sound-stats">
                                    <span class="play-count">▶ <?php echo get_post_meta(get_the_ID(), 'play_count', true) ?: 0; ?></span>
                                    <span class="favorite-count">❤ <?php echo get_post_meta(get_the_ID(), 'favorite_count', true) ?: 0; ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php
                }
                wp_reset_postdata();
            } else {
                // If no related sounds in category, get random sounds
                $random_sounds = new WP_Query(array(
                    'post_type' => 'sound_button',
                    'posts_per_page' => 4,
                    'post__not_in' => array(get_the_ID()),
                    'orderby' => 'rand'
                ));
                
                if ($random_sounds->have_posts()) {
                    while ($random_sounds->have_posts()) {
                        $random_sounds->the_post();
                        ?>
                        <div class="sound-button-item">
                            <div class="sound-button" data-sound-id="<?php the_ID(); ?>">
                                <?php if (has_post_thumbnail()): ?>
                                    <div class="sound-button-thumbnail">
                                        <?php the_post_thumbnail('medium'); ?>
                                    </div>
                                <?php else: ?>
                                    <div class="sound-button-placeholder">
                                        <span class="sound-icon">🔊</span>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="sound-button-info">
                                    <h3 class="sound-title"><?php the_title(); ?></h3>
                                    <div class="sound-stats">
                                        <span class="play-count">▶ <?php echo get_post_meta(get_the_ID(), 'play_count', true) ?: 0; ?></span>
                                        <span class="favorite-count">❤ <?php echo get_post_meta(get_the_ID(), 'favorite_count', true) ?: 0; ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php
                    }
                    wp_reset_postdata();
                }
            }
            ?>
        </div>
    </div>
</div>

<script>
function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(function() {
        alert('Link copied to clipboard!');
    }, function(err) {
        // Fallback for older browsers
        const textArea = document.createElement('textarea');
        textArea.value = text;
        document.body.appendChild(textArea);
        textArea.select();
        document.execCommand('copy');
        document.body.removeChild(textArea);
        alert('Link copied to clipboard!');
    });
}
</script>

<?php get_footer(); ?>