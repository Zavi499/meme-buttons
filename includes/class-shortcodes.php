<?php
/**
 * Sound Buttons Shortcodes
 *
 * Handles all shortcode functionality for the plugin
 */

class SoundButtons_Shortcodes {
    
    public function __construct() {
        add_shortcode('sound_buttons', array($this, 'sound_buttons_shortcode'));
        add_shortcode('trending_sounds', array($this, 'trending_sounds_shortcode'));
        add_shortcode('new_sounds', array($this, 'new_sounds_shortcode'));
        add_shortcode('random_sound', array($this, 'random_sound_shortcode'));
        add_shortcode('sound_player', array($this, 'sound_player_shortcode'));
    }
    
    /**
     * Sound buttons grid shortcode
     */
    public function sound_buttons_shortcode($atts) {
        $atts = shortcode_atts(array(
            'count' => 12,
            'category' => '',
            'tag' => '',
            'orderby' => 'date',
            'order' => 'DESC'
        ), $atts);
        
        $args = array(
            'post_type' => 'sound_button',
            'posts_per_page' => intval($atts['count']),
            'post_status' => 'publish',
            'orderby' => $atts['orderby'],
            'order' => $atts['order']
        );
        
        if (!empty($atts['category'])) {
            $args['tax_query'] = array(
                array(
                    'taxonomy' => 'sound_category',
                    'field'    => 'slug',
                    'terms'    => $atts['category'],
                ),
            );
        } elseif (!empty($atts['tag'])) {
            $args['tax_query'] = array(
                array(
                    'taxonomy' => 'sound_tags',
                    'field'    => 'slug',
                    'terms'    => $atts['tag'],
                ),
            );
        }
        
        $sounds = get_posts($args);
        
        if (empty($sounds)) {
            return '<p>No sound buttons found.</p>';
        }
        
        ob_start();
        ?>
        <div class="sound-buttons-grid">
            <?php foreach ($sounds as $sound): ?>
                <div class="sound-button-item">
                    <div class="sound-button" data-sound-id="<?php echo $sound->ID; ?>">
                        <?php if (has_post_thumbnail($sound->ID)): ?>
                            <div class="sound-button-thumbnail">
                                <?php echo get_the_post_thumbnail($sound->ID, 'medium'); ?>
                            </div>
                        <?php else: ?>
                            <div class="sound-button-placeholder">
                                <span class="sound-icon">🔊</span>
                            </div>
                        <?php endif; ?>
                        
                        <div class="sound-button-info">
                            <h3 class="sound-title"><?php echo esc_html($sound->post_title); ?></h3>
                            <div class="sound-stats">
                                <span class="play-count">▶ <?php echo get_post_meta($sound->ID, 'play_count', true) ?: 0; ?></span>
                                <span class="favorite-count">❤ <?php echo get_post_meta($sound->ID, 'favorite_count', true) ?: 0; ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Trending sounds shortcode
     */
    public function trending_sounds_shortcode($atts) {
        $atts = shortcode_atts(array(
            'count' => 10,
            'days' => 7
        ), $atts);
        
        $stats = new SoundButtons_Statistics();
        $trending_sounds = $stats->get_trending_sounds(intval($atts['days']), intval($atts['count']));
        
        if (empty($trending_sounds)) {
            return '<p>No trending sounds found.</p>';
        }
        
        ob_start();
        ?>
        <div class="trending-sounds">
            <h3>Trending Sounds</h3>
            <ul>
                <?php foreach ($trending_sounds as $sound): ?>
                    <li>
                        <a href="<?php echo get_permalink($sound['id']); ?>">
                            <?php echo esc_html($sound['title']); ?>
                        </a>
                        <span class="activity-count">(<?php echo $sound['activity_count']; ?> activities)</span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * New sounds shortcode
     */
    public function new_sounds_shortcode($atts) {
        $atts = shortcode_atts(array(
            'count' => 10
        ), $atts);
        
        $args = array(
            'post_type' => 'sound_button',
            'posts_per_page' => intval($atts['count']),
            'post_status' => 'publish',
            'orderby' => 'date',
            'order' => 'DESC'
        );
        
        $sounds = get_posts($args);
        
        if (empty($sounds)) {
            return '<p>No new sounds found.</p>';
        }
        
        ob_start();
        ?>
        <div class="new-sounds">
            <h3>New Sounds</h3>
            <ul>
                <?php foreach ($sounds as $sound): ?>
                    <li>
                        <a href="<?php echo get_permalink($sound->ID); ?>">
                            <?php echo esc_html($sound->post_title); ?>
                        </a>
                        <span class="date"><?php echo get_the_date('', $sound->ID); ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Random sound shortcode
     */
    public function random_sound_shortcode($atts) {
        $atts = shortcode_atts(array(
            'category' => ''
        ), $atts);
        
        $args = array(
            'post_type' => 'sound_button',
            'posts_per_page' => 1,
            'post_status' => 'publish',
            'orderby' => 'rand'
        );
        
        if (!empty($atts['category'])) {
            $args['tax_query'] = array(
                array(
                    'taxonomy' => 'sound_category',
                    'field'    => 'slug',
                    'terms'    => $atts['category'],
                ),
            );
        }
        
        $sounds = get_posts($args);
        
        if (empty($sounds)) {
            return '<p>No random sound found.</p>';
        }
        
        $sound = $sounds[0];
        
        ob_start();
        ?>
        <div class="random-sound">
            <h3>Random Sound</h3>
            <div class="sound-button" data-sound-id="<?php echo $sound->ID; ?>">
                <?php if (has_post_thumbnail($sound->ID)): ?>
                    <div class="sound-button-thumbnail">
                        <?php echo get_the_post_thumbnail($sound->ID, 'medium'); ?>
                    </div>
                <?php else: ?>
                    <div class="sound-button-placeholder">
                        <span class="sound-icon">🔊</span>
                    </div>
                <?php endif; ?>
                
                <div class="sound-button-info">
                    <h4 class="sound-title"><?php echo esc_html($sound->post_title); ?></h4>
                    <button class="play-sound-btn">Play Sound</button>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Sound player shortcode
     */
    public function sound_player_shortcode($atts) {
        $atts = shortcode_atts(array(
            'id' => ''
        ), $atts);
        
        if (empty($atts['id'])) {
            return '<p>Sound ID is required for the sound player.</p>';
        }
        
        $post_id = intval($atts['id']);
        $sound_post = get_post($post_id);
        
        if (!$sound_post || $sound_post->post_type !== 'sound_button') {
            return '<p>Invalid sound ID.</p>';
        }
        
        $sound_url = get_post_meta($post_id, 'sound_file_url', true);
        
        if (empty($sound_url)) {
            return '<p>Sound file not found.</p>';
        }
        
        ob_start();
        ?>
        <div class="sound-player" data-sound-id="<?php echo $post_id; ?>">
            <audio id="sound-player-<?php echo $post_id; ?>" src="<?php echo esc_url($sound_url); ?>"></audio>
            <div class="player-controls">
                <button class="play-btn" data-sound-id="<?php echo $post_id; ?>">▶ Play</button>
                <button class="pause-btn" data-sound-id="<?php echo $post_id; ?>">⏸ Pause</button>
                <button class="stop-btn" data-sound-id="<?php echo $post_id; ?>">⏹ Stop</button>
            </div>
            <div class="player-info">
                <h4><?php echo esc_html($sound_post->post_title); ?></h4>
                <div class="sound-stats">
                    <span class="play-count">▶ <?php echo get_post_meta($post_id, 'play_count', true) ?: 0; ?> plays</span>
                    <span class="favorite-count">❤ <?php echo get_post_meta($post_id, 'favorite_count', true) ?: 0; ?> favorites</span>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}