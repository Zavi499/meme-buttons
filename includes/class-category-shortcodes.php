<?php
/**
 * Category Shortcodes Class
 * Handles shortcodes for category-based sound displays
 */

if (!defined('ABSPATH')) {
    exit;
}

class SoundButtons_CategoryShortcodes {
    
    public function __construct() {
        add_shortcode('category_sounds', array($this, 'category_sounds_shortcode'));
        add_shortcode('category_header', array($this, 'category_header_shortcode'));
        add_shortcode('subcategory_filter', array($this, 'subcategory_filter_shortcode'));
    }
    
    /**
     * Display sounds from a specific category
     */
    public function category_sounds_shortcode($atts) {
        $atts = shortcode_atts(array(
            'category' => '',
            'count' => 12,
            'layout' => 'grid', // grid, list, carousel
            'show_search' => true,
            'show_filters' => true
        ), $atts);
        
        if (empty($atts['category'])) {
            return '<p>Please specify a category.</p>';
        }
        
        // Get the term by name or slug
        $term = get_term_by('slug', $atts['category'], 'sound_category');
        if (!$term) {
            $term = get_term_by('name', $atts['category'], 'sound_category');
        }
        
        if (!$term) {
            return '<p>Category not found.</p>';
        }
        
        // Query sounds in this category
        $args = array(
            'post_type' => 'sound_button',
            'posts_per_page' => intval($atts['count']),
            'tax_query' => array(
                array(
                    'taxonomy' => 'sound_category',
                    'field'    => 'term_id',
                    'terms'    => $term->term_id,
                ),
            ),
            'post_status' => 'publish'
        );
        
        $sounds_query = new WP_Query($args);
        
        ob_start();
        
        if ($sounds_query->have_posts()) {
            echo '<div class="category-sounds-container">';
            
            if ($atts['show_filters']) {
                $this->render_category_filters($term->term_id);
            }
            
            echo '<div class="sounds-grid">';
            
            while ($sounds_query->have_posts()) {
                $sounds_query->the_post();
                $sound_file_url = get_post_meta(get_the_ID(), 'sound_file_url', true);
                $play_count = get_post_meta(get_the_ID(), 'play_count', true) ?: 0;
                $duration = get_post_meta(get_the_ID(), 'duration', true) ?: 0;
                
                // Get random color for the button
                $colors = array('#FF4757', '#2ECC71', '#3498DB', '#FFC107', '#00D9FF', '#9B59B6');
                $random_color = $colors[array_rand($colors)];
                
                echo '<div class="sound-button-card" data-sound-id="' . get_the_ID() . '">';
                echo '<div class="sound-button" style="background: ' . $random_color . ';">';
                echo '<div class="button-content">';
                echo '<div class="play-icon">▶</div>';
                echo '<div class="sound-title">' . wp_trim_words(get_the_title(), 3, '...') . '</div>';
                echo '</div>';
                echo '</div>';
                
                echo '<div class="sound-stats">';
                echo '<span class="play-count">▶ ' . number_format($play_count) . '</span>';
                echo '<span class="duration">' . gmdate('i:s', $duration) . '</span>';
                echo '</div>';
                
                echo '<div class="sound-actions">';
                echo '<button class="action-btn favorite-btn" title="Add to Favorites">❤</button>';
                echo '<button class="action-btn download-btn" title="Download">📥</button>';
                echo '<button class="action-btn share-btn" title="Share">🔗</button>';
                echo '</div>';
                
                echo '</div>';
            }
            
            echo '</div>'; // Close sounds-grid
            
            // Add load more button if there are more posts
            if ($sounds_query->max_num_pages > 1) {
                echo '<div class="load-more-container">';
                echo '<button class="load-more-btn" data-category="' . $term->term_id . '" data-page="1">Load More Sounds...</button>';
                echo '</div>';
            }
            
            echo '</div>'; // Close category-sounds-container
            
            wp_reset_postdata();
        } else {
            echo '<p>No sounds found in this category.</p>';
        }
        
        $output = ob_get_clean();
        
        // Add necessary CSS and JS
        $output .= $this->get_category_styles();
        $output .= $this->get_category_scripts();
        
        return $output;
    }
    
    /**
     * Display category header with stats
     */
    public function category_header_shortcode($atts) {
        $atts = shortcode_atts(array(
            'category' => '',
            'show_stats' => true
        ), $atts);
        
        if (empty($atts['category'])) {
            return '<p>Please specify a category.</p>';
        }
        
        // Get the term by name or slug
        $term = get_term_by('slug', $atts['category'], 'sound_category');
        if (!$term) {
            $term = get_term_by('name', $atts['category'], 'sound_category');
        }
        
        if (!$term) {
            return '<p>Category not found.</p>';
        }
        
        ob_start();
        
        echo '<div class="category-header-container">';
        echo '<div class="category-header">';
        echo '<h1>' . esc_html($term->name) . '</h1>';
        echo '<p>' . esc_html($term->description ?: 'Collection of sound buttons') . '</p>';
        
        if ($atts['show_stats']) {
            // Count sounds in this category
            $sounds_count = wp_count_posts('sound_button');
            $published_count = $sounds_count->publish;
            
            // For a specific category, we need to query
            $args = array(
                'post_type' => 'sound_button',
                'tax_query' => array(
                    array(
                        'taxonomy' => 'sound_category',
                        'field'    => 'term_id',
                        'terms'    => $term->term_id,
                    ),
                ),
                'post_status' => 'publish',
                'posts_per_page' => -1
            );
            
            $sounds_query = new WP_Query($args);
            $category_count = $sounds_query->found_posts;
            
            echo '<div class="category-stats">';
            echo '<span class="stat-item"><strong>' . $category_count . '</strong> sounds</span>';
            echo '<span class="stat-item"><strong>100K+</strong> plays</span>';
            echo '</div>';
        }
        
        echo '<div class="category-actions">';
        echo '<button class="play-random-btn">🎵 Play Random</button>';
        echo '<button class="download-all-btn">📥 Download All</button>';
        echo '</div>';
        echo '</div>';
        echo '</div>';
        
        $output = ob_get_clean();
        $output .= $this->get_header_styles();
        
        return $output;
    }
    
    /**
     * Display subcategory filter
     */
    public function subcategory_filter_shortcode($atts) {
        $atts = shortcode_atts(array(
            'category' => ''
        ), $atts);
        
        if (empty($atts['category'])) {
            return '<p>Please specify a category.</p>';
        }
        
        // Get the term by name or slug
        $term = get_term_by('slug', $atts['category'], 'sound_category');
        if (!$term) {
            $term = get_term_by('name', $atts['category'], 'sound_category');
        }
        
        if (!$term) {
            return '<p>Category not found.</p>';
        }
        
        // Get subcategories for this term
        $subcategories = get_terms(array(
            'taxonomy' => 'sound_category',
            'parent' => $term->term_id,
            'hide_empty' => false,
        ));
        
        if (empty($subcategories)) {
            return '<p>No subcategories found.</p>';
        }
        
        ob_start();
        
        echo '<div class="subcategory-filter-container">';
        echo '<select class="subcategory-filter" data-category="' . $term->term_id . '">';
        echo '<option value="all">All Subcategories</option>';
        
        foreach ($subcategories as $subcategory) {
            echo '<option value="' . $subcategory->term_id . '">' . esc_html($subcategory->name) . '</option>';
        }
        
        echo '</select>';
        echo '</div>';
        
        $output = ob_get_clean();
        $output .= $this->get_filter_styles();
        
        return $output;
    }
    
    /**
     * Render category filters
     */
    private function render_category_filters($category_id) {
        echo '<div class="category-filters">';
        
        echo '<div class="search-box">';
        echo '<input type="text" class="category-search" placeholder="🔍 Search sounds...">';
        echo '</div>';
        
        echo '<div class="sort-controls">';
        echo '<select class="sort-by">';
        echo '<option value="popular">Most Popular</option>';
        echo '<option value="newest">Newest First</option>';
        echo '<option value="a-z">A-Z</option>';
        echo '<option value="z-a">Z-A</option>';
        echo '</select>';
        
        // Get subcategories
        $subcategories = get_terms(array(
            'taxonomy' => 'sound_category',
            'parent' => $category_id,
            'hide_empty' => false,
        ));
        
        if (!empty($subcategories)) {
            echo '<select class="subcategory-filter">';
            echo '<option value="all">All Subcategories</option>';
            foreach ($subcategories as $subcategory) {
                echo '<option value="' . $subcategory->term_id . '">' . esc_html($subcategory->name) . '</option>';
            }
            echo '</select>';
        }
        
        echo '</div>';
        echo '</div>';
    }
    
    /**
     * Get CSS styles for category elements
     */
    private function get_category_styles() {
        return '
        <style>
        .category-sounds-container {
            margin: 20px 0;
        }
        
        .category-filters {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 15px;
            padding: 0 10px;
        }
        
        .search-box input {
            padding: 12px 15px;
            border: 2px solid #e1e8ed;
            border-radius: 8px;
            font-size: 16px;
            width: 300px;
        }
        
        .sort-controls {
            display: flex;
            gap: 15px;
        }
        
        .sort-controls select {
            padding: 10px 15px;
            border: 2px solid #e1e8ed;
            border-radius: 8px;
            background: white;
            font-size: 14px;
        }
        
        .sounds-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }
        
        .sound-button-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            overflow: hidden;
            transition: transform 0.3s, box-shadow 0.3s;
            cursor: pointer;
        }
        
        .sound-button-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.12);
        }
        
        .sound-button {
            height: 150px;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            transition: all 0.3s;
        }
        
        .sound-button.playing {
            transform: scale(0.95);
            box-shadow: inset 0 0 20px rgba(0,0,0,0.2);
        }
        
        .button-content {
            text-align: center;
            color: white;
        }
        
        .play-icon {
            font-size: 24px;
            margin-bottom: 10px;
        }
        
        .sound-title {
            font-weight: bold;
            font-size: 16px;
        }
        
        .sound-stats {
            padding: 12px;
            border-top: 1px solid #e1e8ed;
            display: flex;
            justify-content: space-between;
            font-size: 14px;
            color: #7f8c8d;
        }
        
        .sound-actions {
            padding: 10px 12px;
            border-top: 1px solid #e1e8ed;
            display: flex;
            justify-content: space-around;
        }
        
        .action-btn {
            background: none;
            border: none;
            font-size: 18px;
            cursor: pointer;
            padding: 5px;
            border-radius: 50%;
            transition: background 0.3s;
        }
        
        .action-btn:hover {
            background: #f8f9fa;
        }
        
        .action-btn.favorited {
            color: #e74c3c;
        }
        
        .load-more-container {
            text-align: center;
            margin: 40px 0;
        }
        
        .load-more-btn {
            background: #95a5a6;
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 8px;
            font-size: 16px;
            cursor: pointer;
            transition: background 0.3s;
        }
        
        .load-more-btn:hover {
            background: #7f8c8d;
        }
        
        /* Responsive Design */
        @media (max-width: 768px) {
            .category-filters {
                flex-direction: column;
                align-items: stretch;
            }
            
            .search-box input {
                width: 100%;
            }
            
            .sort-controls {
                width: 100%;
                justify-content: space-between;
            }
            
            .sort-controls select {
                flex: 1;
            }
            
            .sounds-grid {
                grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
                gap: 15px;
            }
            
            .sound-button {
                height: 120px;
            }
            
            .sound-title {
                font-size: 14px;
            }
        }
        </style>';
    }
    
    /**
     * Get CSS styles for header
     */
    private function get_header_styles() {
        return '
        <style>
        .category-header-container {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            padding: 40px 20px;
            border-radius: 12px;
            margin-bottom: 30px;
            text-align: center;
        }
        
        .category-header h1 {
            color: #2c3e50;
            font-size: 2.5rem;
            margin: 0 0 10px;
        }
        
        .category-header p {
            color: #7f8c8d;
            font-size: 1.1rem;
            margin: 0;
        }
        
        .category-stats {
            margin: 20px 0;
            display: flex;
            justify-content: center;
            gap: 30px;
        }
        
        .stat-item {
            font-size: 1.2rem;
            color: #2c3e50;
        }
        
        .category-actions {
            margin-top: 20px;
        }
        
        .play-random-btn, .download-all-btn {
            background: #3498db;
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 8px;
            margin: 0 10px;
            cursor: pointer;
            font-size: 16px;
            transition: background 0.3s;
        }
        
        .play-random-btn:hover, .download-all-btn:hover {
            background: #2980b9;
        }
        
        @media (max-width: 768px) {
            .category-header h1 {
                font-size: 2rem;
            }
            
            .category-stats {
                flex-direction: column;
                gap: 10px;
            }
            
            .category-actions {
                display: flex;
                flex-direction: column;
                gap: 10px;
            }
        }
        </style>';
    }
    
    /**
     * Get CSS styles for filters
     */
    private function get_filter_styles() {
        return '
        <style>
        .subcategory-filter-container {
            margin: 20px 0;
            text-align: center;
        }
        
        .subcategory-filter {
            padding: 10px 15px;
            border: 2px solid #e1e8ed;
            border-radius: 8px;
            background: white;
            font-size: 14px;
        }
        </style>';
    }
    
    /**
     * Get JavaScript for category functionality
     */
    private function get_category_scripts() {
        return '
        <script>
        jQuery(document).ready(function($) {
            // Play sound when button is clicked
            $(document).on("click", ".sound-button", function() {
                const soundId = $(this).closest(".sound-button-card").data("sound-id");
                const button = $(this);
                
                // Change button appearance to indicate playing
                button.addClass("playing");
                
                // Make AJAX call to increment play count
                $.ajax({
                    url: ajaxurl,
                    type: "POST",
                    data: {
                        action: "increment_play_count",
                        sound_id: soundId,
                        nonce: "' . wp_create_nonce("soundbuttons_nonce") . '"
                    },
                    success: function(response) {
                        // Update play count display
                        const statsDiv = button.siblings(".sound-stats");
                        const playCountSpan = statsDiv.find(".play-count");
                        const currentCount = parseInt(playCountSpan.text().replace("▶ ", "").replace(/,/g, ""));
                        playCountSpan.text("▶ " + (currentCount + 1).toLocaleString());
                    }
                });
                
                // Remove playing class after a delay
                setTimeout(function() {
                    button.removeClass("playing");
                }, 1000);
            });
            
            // Handle favorite button
            $(document).on("click", ".favorite-btn", function(e) {
                e.stopPropagation();
                const soundId = $(this).closest(".sound-button-card").data("sound-id");
                const button = $(this);
                
                $.ajax({
                    url: ajaxurl,
                    type: "POST",
                    data: {
                        action: "toggle_favorite",
                        sound_id: soundId,
                        nonce: "' . wp_create_nonce("soundbuttons_nonce") . '"
                    },
                    success: function(response) {
                        if (response.success) {
                            button.toggleClass("favorited");
                            if (button.hasClass("favorited")) {
                                button.text("❤️");
                            } else {
                                button.text("❤");
                            }
                        }
                    }
                });
            });
            
            // Handle download button
            $(document).on("click", ".download-btn", function(e) {
                e.stopPropagation();
                const soundId = $(this).closest(".sound-button-card").data("sound-id");
                
                $.ajax({
                    url: ajaxurl,
                    type: "POST",
                    data: {
                        action: "track_download",
                        sound_id: soundId,
                        nonce: "' . wp_create_nonce("soundbuttons_nonce") . '"
                    },
                    success: function(response) {
                        // In a real implementation, this would trigger the actual download
                        alert("Download started!");
                    }
                });
            });
            
            // Handle search
            $(document).on("input", ".category-search", function() {
                const searchTerm = $(this).val().toLowerCase();
                
                $(".sound-button-card").each(function() {
                    const title = $(this).find(".sound-title").text().toLowerCase();
                    if (title.includes(searchTerm)) {
                        $(this).show();
                    } else {
                        $(this).hide();
                    }
                });
            });
            
            // Handle sort by
            $(document).on("change", ".sort-by", function() {
                // In a real implementation, this would re-sort the sounds
                const sortBy = $(this).val();
                console.log("Sorting by: " + sortBy);
            });
            
            // Handle subcategory filter
            $(document).on("change", ".subcategory-filter", function() {
                // In a real implementation, this would filter by subcategory
                const subcategoryId = $(this).val();
                console.log("Filtering by subcategory: " + subcategoryId);
            });
            
            // Load more functionality
            let page = 1;
            $(document).on("click", ".load-more-btn", function() {
                page++;
                const categoryId = $(this).data("category");
                
                $.ajax({
                    url: ajaxurl,
                    type: "POST",
                    data: {
                        action: "load_more_category_sounds",
                        category_id: categoryId,
                        page: page,
                        nonce: "' . wp_create_nonce("soundbuttons_nonce") . '"
                    },
                    success: function(response) {
                        if (response.success) {
                            $(".sounds-grid").append(response.data.html);
                            
                            // If no more sounds, hide the load more button
                            if (!response.data.has_more) {
                                $(".load-more-btn").hide();
                            }
                        }
                    }
                });
            });
        });
        </script>';
    }
}