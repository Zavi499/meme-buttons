<?php
/**
 * Template for displaying sound button archives
 */

get_header(); ?>

<div class="sound-buttons-archive">
    <div class="archive-header">
        <h1>
            <?php
            if (is_post_type_archive('sound_button')) {
                echo 'All Sound Buttons';
            } elseif (is_tax('sound_category')) {
                echo single_term_title();
            } elseif (is_tax('sound_tags')) {
                echo single_term_title();
            } else {
                post_type_archive_title();
            }
            ?>
        </h1>
        
        <?php if (get_the_archive_description()) : ?>
            <div class="archive-description">
                <?php echo get_the_archive_description(); ?>
            </div>
        <?php endif; ?>
    </div>
    
    <div class="sound-buttons-grid">
        <?php if (have_posts()) : ?>
            <?php while (have_posts()) : the_post(); ?>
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
            <?php endwhile; ?>
        <?php else : ?>
            <p>No sound buttons found.</p>
        <?php endif; ?>
    </div>
    
    <?php
    // Pagination
    echo paginate_links(array(
        'prev_text' => '« Previous',
        'next_text' => 'Next »',
        'type' => 'list',
        'current' => max(1, get_query_var('paged')),
        'total' => $wp_query->max_num_pages
    ));
    ?>
</div>

<?php get_footer(); ?>