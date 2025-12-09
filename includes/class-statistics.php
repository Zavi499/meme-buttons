<?php
/**
 * Sound Buttons Statistics
 *
 * Handles statistics tracking and reporting
 */

class SoundButtons_Statistics {
    
    public function __construct() {
        add_action('wp', array($this, 'track_view'));
        add_action('admin_menu', array($this, 'add_statistics_page'));
    }
    
    /**
     * Track view when a sound button page is viewed
     */
    public function track_view() {
        if (is_singular('sound_button')) {
            global $post;
            
            if ($post && $post->post_type === 'sound_button') {
                // Update view count
                $current_count = get_post_meta($post->ID, 'view_count', true);
                $current_count = $current_count ? intval($current_count) : 0;
                update_post_meta($post->ID, 'view_count', $current_count + 1);
                
                // Log to stats table
                global $wpdb;
                $table_name = $wpdb->prefix . 'sound_stats';
                
                $wpdb->insert(
                    $table_name,
                    array(
                        'post_id' => $post->ID,
                        'stat_type' => 'view',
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
            }
        }
    }
    
    /**
     * Add statistics page to admin menu
     */
    public function add_statistics_page() {
        // This is handled in the main plugin file
    }
    
    /**
     * Get total statistics
     */
    public function get_total_stats() {
        global $wpdb;
        
        $stats = array(
            'total_sounds' => wp_count_posts('sound_button')->publish,
            'total_categories' => wp_count_terms('sound_category'),
            'total_tags' => wp_count_terms('sound_tags'),
            'total_plays' => $this->get_statistic_sum('play'),
            'total_views' => $this->get_statistic_sum('view'),
            'total_favorites' => $this->get_statistic_sum('favorite'),
            'total_downloads' => $this->get_statistic_sum('download')
        );
        
        return $stats;
    }
    
    /**
     * Get sum of a specific statistic
     */
    public function get_statistic_sum($stat_type) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'sound_stats';
        
        $result = $wpdb->get_var($wpdb->prepare(
            "SELECT SUM(stat_value) FROM $table_name WHERE stat_type = %s",
            $stat_type
        ));
        
        return $result ? intval($result) : 0;
    }
    
    /**
     * Get top sounds by a specific statistic
     */
    public function get_top_sounds($stat_type, $limit = 10) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'sound_stats';
        
        $results = $wpdb->get_results($wpdb->prepare("
            SELECT post_id, SUM(stat_value) as total
            FROM $table_name
            WHERE stat_type = %s
            GROUP BY post_id
            ORDER BY total DESC
            LIMIT %d
        ", $stat_type, $limit));
        
        $sounds = array();
        foreach ($results as $result) {
            $post = get_post($result->post_id);
            if ($post) {
                $sounds[] = array(
                    'id' => $result->post_id,
                    'title' => $post->post_title,
                    'count' => $result->total
                );
            }
        }
        
        return $sounds;
    }
    
    /**
     * Get trending sounds (based on recent activity)
     */
    public function get_trending_sounds($days = 7, $limit = 10) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'sound_stats';
        
        $date = date('Y-m-d H:i:s', strtotime("-$days days"));
        
        $results = $wpdb->get_results($wpdb->prepare("
            SELECT post_id, COUNT(*) as activity_count
            FROM $table_name
            WHERE timestamp >= %s
            GROUP BY post_id
            ORDER BY activity_count DESC
            LIMIT %d
        ", $date, $limit));
        
        $sounds = array();
        foreach ($results as $result) {
            $post = get_post($result->post_id);
            if ($post) {
                $sounds[] = array(
                    'id' => $result->post_id,
                    'title' => $post->post_title,
                    'activity_count' => $result->activity_count
                );
            }
        }
        
        return $sounds;
    }
    
    /**
     * Get statistics for a specific sound
     */
    public function get_sound_stats($post_id) {
        $stats = array(
            'play_count' => get_post_meta($post_id, 'play_count', true) ?: 0,
            'view_count' => get_post_meta($post_id, 'view_count', true) ?: 0,
            'favorite_count' => get_post_meta($post_id, 'favorite_count', true) ?: 0,
            'download_count' => get_post_meta($post_id, 'download_count', true) ?: 0,
        );
        
        return $stats;
    }
    
    /**
     * Get statistics for the admin dashboard
     */
    public function get_admin_stats() {
        $stats = $this->get_total_stats();
        
        $stats['top_played'] = $this->get_top_sounds('play', 5);
        $stats['top_favorited'] = $this->get_top_sounds('favorite', 5);
        $stats['top_viewed'] = $this->get_top_sounds('view', 5);
        $stats['trending'] = $this->get_trending_sounds(7, 5);
        
        return $stats;
    }
}