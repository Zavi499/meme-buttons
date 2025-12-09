<?php
/**
 * Sound Buttons AJAX Handlers
 *
 * Handles AJAX requests for the plugin
 */

class SoundButtons_AjaxHandlers {
    
    public function __construct() {
        add_action('wp_ajax_sound_buttons_play', array($this, 'handle_play'));
        add_action('wp_ajax_nopriv_sound_buttons_play', array($this, 'handle_play'));
        
        add_action('wp_ajax_sound_buttons_favorite', array($this, 'handle_favorite'));
        add_action('wp_ajax_nopriv_sound_buttons_favorite', array($this, 'handle_favorite'));
        
        add_action('wp_ajax_sound_buttons_download', array($this, 'handle_download'));
        add_action('wp_ajax_nopriv_sound_buttons_download', array($this, 'handle_download'));
        
        add_action('wp_ajax_sound_buttons_add_to_board', array($this, 'handle_add_to_board'));
        add_action('wp_ajax_nopriv_sound_buttons_add_to_board', array($this, 'handle_add_to_board'));
        
        // Category sounds handlers
        add_action('wp_ajax_load_more_category_sounds', array($this, 'load_more_category_sounds'));
        add_action('wp_ajax_nopriv_load_more_category_sounds', array($this, 'load_more_category_sounds'));
        add_action('wp_ajax_increment_play_count', array($this, 'increment_play_count'));
        add_action('wp_ajax_nopriv_increment_play_count', array($this, 'increment_play_count'));
        add_action('wp_ajax_toggle_favorite', array($this, 'toggle_favorite'));
        add_action('wp_ajax_nopriv_toggle_favorite', array($this, 'toggle_favorite'));
        add_action('wp_ajax_track_download', array($this, 'track_download'));
        add_action('wp_ajax_nopriv_track_download', array($this, 'track_download'));
    }
    
    /**
     * Handle play request
     */
    public function handle_play() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'sound_buttons_nonce')) {
            wp_die('Security check failed');
        }
        
        $post_id = intval($_POST['post_id']);
        
        if (!$post_id) {
            wp_send_json_error('Invalid post ID');
        }
        
        // Update play count
        $current_count = get_post_meta($post_id, 'play_count', true);
        $current_count = $current_count ? intval($current_count) : 0;
        update_post_meta($post_id, 'play_count', $current_count + 1);
        
        // Log to stats table
        global $wpdb;
        $table_name = $wpdb->prefix . 'sound_stats';
        
        $wpdb->insert(
            $table_name,
            array(
                'post_id' => $post_id,
                'stat_type' => 'play',
                'stat_value' => 1,
                'user_id' => get_current_user_id(),
                'ip_address' => $_SERVER['REMOTE_ADDR'],
                'timestamp' => current_time('mysql')
            ),
            array(
                '%d',
                '%s',
                '%d',
                '%d',
                '%s',
                '%s'
            )
        );
        
        wp_send_json_success(array(
            'message' => 'Play count updated',
            'new_count' => $current_count + 1
        ));
    }
    
    /**
     * Handle favorite request
     */
    public function handle_favorite() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'sound_buttons_nonce')) {
            wp_die('Security check failed');
        }
        
        $post_id = intval($_POST['post_id']);
        $user_id = get_current_user_id();
        
        if (!$post_id) {
            wp_send_json_error('Invalid post ID');
        }
        
        // Check if user is logged in for favorite functionality
        if (!$user_id) {
            wp_send_json_error('User must be logged in to favorite sounds');
        }
        
        // Toggle favorite status
        $favorites = get_user_meta($user_id, 'sound_button_favorites', true);
        $favorites = $favorites ? $favorites : array();
        
        $is_favorite = false;
        $index = array_search($post_id, $favorites);
        
        if ($index === false) {
            // Add to favorites
            $favorites[] = $post_id;
            $is_favorite = true;
        } else {
            // Remove from favorites
            unset($favorites[$index]);
            $favorites = array_values($favorites); // Re-index array
            $is_favorite = false;
        }
        
        update_user_meta($user_id, 'sound_button_favorites', $favorites);
        
        // Update favorite count
        $current_count = get_post_meta($post_id, 'favorite_count', true);
        $current_count = $current_count ? intval($current_count) : 0;
        
        if ($is_favorite) {
            $new_count = $current_count + 1;
        } else {
            $new_count = max(0, $current_count - 1);
        }
        
        update_post_meta($post_id, 'favorite_count', $new_count);
        
        // Log to stats table
        global $wpdb;
        $table_name = $wpdb->prefix . 'sound_stats';
        
        $wpdb->insert(
            $table_name,
            array(
                'post_id' => $post_id,
                'stat_type' => 'favorite',
                'stat_value' => $is_favorite ? 1 : -1,
                'user_id' => $user_id,
                'ip_address' => $_SERVER['REMOTE_ADDR'],
                'timestamp' => current_time('mysql')
            ),
            array(
                '%d',
                '%s',
                '%d',
                '%d',
                '%s',
                '%s'
            )
        );
        
        wp_send_json_success(array(
            'message' => 'Favorite status updated',
            'is_favorite' => $is_favorite,
            'new_count' => $new_count
        ));
    }
    
    /**
     * Handle download request
     */
    public function handle_download() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'sound_buttons_nonce')) {
            wp_die('Security check failed');
        }
        
        $post_id = intval($_POST['post_id']);
        
        if (!$post_id) {
            wp_send_json_error('Invalid post ID');
        }
        
        // Update download count
        $current_count = get_post_meta($post_id, 'download_count', true);
        $current_count = $current_count ? intval($current_count) : 0;
        update_post_meta($post_id, 'download_count', $current_count + 1);
        
        // Log to stats table
        global $wpdb;
        $table_name = $wpdb->prefix . 'sound_stats';
        
        $wpdb->insert(
            $table_name,
            array(
                'post_id' => $post_id,
                'stat_type' => 'download',
                'stat_value' => 1,
                'user_id' => get_current_user_id(),
                'ip_address' => $_SERVER['REMOTE_ADDR'],
                'timestamp' => current_time('mysql')
            ),
            array(
                '%d',
                '%s',
                '%d',
                '%d',
                '%s',
                '%s'
            )
        );
        
        // Get the sound file URL
        $sound_url = get_post_meta($post_id, 'sound_file_url', true);
        
        wp_send_json_success(array(
            'message' => 'Download count updated',
            'new_count' => $current_count + 1,
            'download_url' => $sound_url
        ));
    }
    
    /**
     * Handle add to board request
     */
    public function handle_add_to_board() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'sound_buttons_nonce')) {
            wp_die('Security check failed');
        }
        
        $post_id = intval($_POST['post_id']);
        $board_name = sanitize_text_field($_POST['board_name']);
        $user_id = get_current_user_id();
        
        if (!$post_id || !$user_id) {
            wp_send_json_error('Invalid post ID or user not logged in');
        }
        
        // Add to user soundboard
        global $wpdb;
        $table_name = $wpdb->prefix . 'user_soundboards';
        
        // Check if already added to this board
        $existing = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM $table_name WHERE user_id = %d AND sound_id = %d AND board_name = %s",
            $user_id,
            $post_id,
            $board_name
        ));
        
        if ($existing) {
            wp_send_json_error('Sound already added to this board');
        }
        
        // Get the next position
        $max_position = $wpdb->get_var($wpdb->prepare(
            "SELECT MAX(position) FROM $table_name WHERE user_id = %d AND board_name = %s",
            $user_id,
            $board_name
        ));
        
        $position = $max_position ? intval($max_position) + 1 : 1;
        
        $result = $wpdb->insert(
            $table_name,
            array(
                'user_id' => $user_id,
                'sound_id' => $post_id,
                'board_name' => $board_name,
                'position' => $position,
                'created_at' => current_time('mysql')
            ),
            array(
                '%d',
                '%d',
                '%s',
                '%d',
                '%s'
            )
        );
        
        if ($result) {
            wp_send_json_success(array(
                'message' => 'Sound added to board successfully'
            ));
        } else {
            wp_send_json_error('Failed to add sound to board');
        }
    }
    
    /**
     * Load more category sounds for AJAX
     */
    public function load_more_category_sounds() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'soundbuttons_nonce')) {
            wp_die('Security check failed');
        }
        
        $category_id = intval($_POST['category_id']);
        $page = intval($_POST['page']) > 0 ? intval($_POST['page']) : 1;
        $posts_per_page = 12; // Same as default
        
        // Query sounds in this category
        $args = array(
            'post_type' => 'sound_button',
            'posts_per_page' => $posts_per_page,
            'paged' => $page,
            'tax_query' => array(
                array(
                    'taxonomy' => 'sound_category',
                    'field'    => 'term_id',
                    'terms'    => $category_id,
                ),
            ),
            'post_status' => 'publish'
        );
        
        $sounds_query = new WP_Query($args);
        
        $html = '';
        $has_more = false;
        
        if ($sounds_query->have_posts()) {
            while ($sounds_query->have_posts()) {
                $sounds_query->the_post();
                $sound_file_url = get_post_meta(get_the_ID(), 'sound_file_url', true);
                $play_count = get_post_meta(get_the_ID(), 'play_count', true) ?: 0;
                $duration = get_post_meta(get_the_ID(), 'duration', true) ?: 0;
                
                // Get random color for the button
                $colors = array('#FF4757', '#2ECC71', '#3498DB', '#FFC107', '#00D9FF', '#9B59B6');
                $random_color = $colors[array_rand($colors)];
                
                $html .= '<div class="sound-button-card" data-sound-id="' . get_the_ID() . '">';
                $html .= '<div class="sound-button" style="background: ' . $random_color . ';">';
                $html .= '<div class="button-content">';
                $html .= '<div class="play-icon">▶</div>';
                $html .= '<div class="sound-title">' . wp_trim_words(get_the_title(), 3, '...') . '</div>';
                $html .= '</div>';
                $html .= '</div>';
                
                $html .= '<div class="sound-stats">';
                $html .= '<span class="play-count">▶ ' . number_format($play_count) . '</span>';
                $html .= '<span class="duration">' . gmdate('i:s', $duration) . '</span>';
                $html .= '</div>';
                
                $html .= '<div class="sound-actions">';
                $html .= '<button class="action-btn favorite-btn" title="Add to Favorites">❤</button>';
                $html .= '<button class="action-btn download-btn" title="Download">📥</button>';
                $html .= '<button class="action-btn share-btn" title="Share">🔗</button>';
                $html .= '</div>';
                
                $html .= '</div>';
            }
            
            $has_more = $sounds_query->max_num_pages > $page;
            wp_reset_postdata();
        }
        
        wp_send_json_success(array(
            'html' => $html,
            'has_more' => $has_more
        ));
    }
    
    /**
     * Increment play count (for category sounds shortcode)
     */
    public function increment_play_count() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'soundbuttons_nonce')) {
            wp_die('Security check failed');
        }
        
        $sound_id = intval($_POST['sound_id']);
        
        if (!$sound_id) {
            wp_send_json_error('Invalid sound ID');
        }
        
        // Update play count
        $current_count = get_post_meta($sound_id, 'play_count', true);
        $current_count = $current_count ? intval($current_count) : 0;
        update_post_meta($sound_id, 'play_count', $current_count + 1);
        
        // Log to stats table
        global $wpdb;
        $table_name = $wpdb->prefix . 'sound_stats';
        
        $wpdb->insert(
            $table_name,
            array(
                'post_id' => $sound_id,
                'stat_type' => 'play',
                'stat_value' => 1,
                'user_id' => get_current_user_id(),
                'ip_address' => $_SERVER['REMOTE_ADDR'],
                'timestamp' => current_time('mysql')
            ),
            array(
                '%d',
                '%s',
                '%d',
                '%d',
                '%s',
                '%s'
            )
        );
        
        wp_send_json_success(array(
            'message' => 'Play count updated',
            'new_count' => $current_count + 1
        ));
    }
    
    /**
     * Toggle favorite (for category sounds shortcode)
     */
    public function toggle_favorite() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'soundbuttons_nonce')) {
            wp_die('Security check failed');
        }
        
        $sound_id = intval($_POST['sound_id']);
        $user_id = get_current_user_id();
        
        if (!$sound_id) {
            wp_send_json_error('Invalid sound ID');
        }
        
        // Check if user is logged in for favorite functionality
        if (!$user_id) {
            wp_send_json_error('User must be logged in to favorite sounds');
        }
        
        // Toggle favorite status
        $favorites = get_user_meta($user_id, 'sound_button_favorites', true);
        $favorites = $favorites ? $favorites : array();
        
        $is_favorite = false;
        $index = array_search($sound_id, $favorites);
        
        if ($index === false) {
            // Add to favorites
            $favorites[] = $sound_id;
            $is_favorite = true;
        } else {
            // Remove from favorites
            unset($favorites[$index]);
            $favorites = array_values($favorites); // Re-index array
            $is_favorite = false;
        }
        
        update_user_meta($user_id, 'sound_button_favorites', $favorites);
        
        // Update favorite count
        $current_count = get_post_meta($sound_id, 'favorite_count', true);
        $current_count = $current_count ? intval($current_count) : 0;
        
        if ($is_favorite) {
            $new_count = $current_count + 1;
        } else {
            $new_count = max(0, $current_count - 1);
        }
        
        update_post_meta($sound_id, 'favorite_count', $new_count);
        
        // Log to stats table
        global $wpdb;
        $table_name = $wpdb->prefix . 'sound_stats';
        
        $wpdb->insert(
            $table_name,
            array(
                'post_id' => $sound_id,
                'stat_type' => 'favorite',
                'stat_value' => $is_favorite ? 1 : -1,
                'user_id' => $user_id,
                'ip_address' => $_SERVER['REMOTE_ADDR'],
                'timestamp' => current_time('mysql')
            ),
            array(
                '%d',
                '%s',
                '%d',
                '%d',
                '%s',
                '%s'
            )
        );
        
        wp_send_json_success(array(
            'message' => 'Favorite status updated',
            'is_favorite' => $is_favorite,
            'new_count' => $new_count
        ));
    }
    
    /**
     * Track download (for category sounds shortcode)
     */
    public function track_download() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'soundbuttons_nonce')) {
            wp_die('Security check failed');
        }
        
        $sound_id = intval($_POST['sound_id']);
        
        if (!$sound_id) {
            wp_send_json_error('Invalid sound ID');
        }
        
        // Update download count
        $current_count = get_post_meta($sound_id, 'download_count', true);
        $current_count = $current_count ? intval($current_count) : 0;
        update_post_meta($sound_id, 'download_count', $current_count + 1);
        
        // Log to stats table
        global $wpdb;
        $table_name = $wpdb->prefix . 'sound_stats';
        
        $wpdb->insert(
            $table_name,
            array(
                'post_id' => $sound_id,
                'stat_type' => 'download',
                'stat_value' => 1,
                'user_id' => get_current_user_id(),
                'ip_address' => $_SERVER['REMOTE_ADDR'],
                'timestamp' => current_time('mysql')
            ),
            array(
                '%d',
                '%s',
                '%d',
                '%d',
                '%s',
                '%s'
            )
        );
        
        wp_send_json_success(array(
            'message' => 'Download count updated',
            'new_count' => $current_count + 1
        ));
    }
}