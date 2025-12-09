<?php
/**
 * Category Archive Template
 * Displays sounds organized by category
 */
get_header();
?>

<div class="category-archive-container">
    <div class="container">
        <?php
        $term = get_queried_object();
        $term_id = $term->term_id;
        $term_name = $term->name;
        $term_description = $term->description;
        ?>
        
        <!-- Category Hero Section -->
        <section class="category-hero">
            <div class="category-header">
                <h1><?php echo esc_html($term_name); ?></h1>
                <p><?php echo esc_html($term_description ?: 'Collection of sound buttons'); ?></p>
            </div>
            
            <div class="category-actions">
                <button class="play-random-btn">🎵 Play Random</button>
                <button class="download-all-btn">📥 Download All</button>
            </div>
        </section>
        
        <!-- Filter & Sort Bar -->
        <section class="filter-sort-bar">
            <div class="search-box">
                <input type="text" id="category-search" placeholder="🔍 Search sounds...">
            </div>
            
            <div class="sort-controls">
                <select id="sort-by">
                    <option value="popular">Most Popular ▼</option>
                    <option value="newest">Newest First</option>
                    <option value="a-z">A-Z</option>
                    <option value="z-a">Z-A</option>
                </select>
                
                <select id="subcategory-filter">
                    <option value="all">All Subcategories ▼</option>
                    <?php
                    // Get subcategories for this term
                    $subcategories = get_terms(array(
                        'taxonomy' => 'sound_category',
                        'parent' => $term_id,
                        'hide_empty' => false,
                    ));
                    
                    foreach ($subcategories as $subcategory) {
                        echo '<option value="' . $subcategory->term_id . '">' . esc_html($subcategory->name) . '</option>';
                    }
                    ?>
                </select>
            </div>
        </section>
        
        <!-- Sound Buttons Grid -->
        <section class="sounds-grid">
            <?php
            // Get sounds for this category
            $args = array(
                'post_type' => 'sound_button',
                'posts_per_page' => 12,
                'tax_query' => array(
                    array(
                        'taxonomy' => 'sound_category',
                        'field'    => 'term_id',
                        'terms'    => $term_id,
                    ),
                ),
                'post_status' => 'publish'
            );
            
            $sounds_query = new WP_Query($args);
            
            if ($sounds_query->have_posts()) :
                while ($sounds_query->have_posts()) : $sounds_query->the_post();
                    $sound_file_url = get_post_meta(get_the_ID(), 'sound_file_url', true);
                    $play_count = get_post_meta(get_the_ID(), 'play_count', true) ?: 0;
                    $duration = get_post_meta(get_the_ID(), 'duration', true) ?: 0;
                    $file_size = get_post_meta(get_the_ID(), 'file_size', true) ?: 0;
                    
                    // Get random color for the button
                    $colors = array('#FF4757', '#2ECC71', '#3498DB', '#FFC107', '#00D9FF', '#9B59B6');
                    $random_color = $colors[array_rand($colors)];
                    ?>
                    
                    <div class="sound-button-card" data-sound-id="<?php echo get_the_ID(); ?>">
                        <div class="sound-button" style="background: <?php echo $random_color; ?>;">
                            <div class="button-content">
                                <div class="play-icon">▶</div>
                                <div class="sound-title"><?php echo wp_trim_words(get_the_title(), 3, '...'); ?></div>
                            </div>
                        </div>
                        
                        <div class="sound-stats">
                            <span class="play-count">▶ <?php echo number_format($play_count); ?></span>
                            <span class="duration"><?php echo gmdate('i:s', $duration); ?></span>
                        </div>
                        
                        <div class="sound-actions">
                            <button class="action-btn favorite-btn" title="Add to Favorites">❤</button>
                            <button class="action-btn download-btn" title="Download">📥</button>
                            <button class="action-btn share-btn" title="Share">🔗</button>
                        </div>
                    </div>
                    
                <?php endwhile; ?>
                
                <div class="load-more-container">
                    <button id="load-more-sounds" class="load-more-btn">Load More Sounds...</button>
                </div>
                
            <?php else: ?>
                <p>No sounds found in this category.</p>
            <?php endif; ?>
            
            <?php wp_reset_postdata(); ?>
        </section>
        
        <!-- Related Categories -->
        <section class="related-categories">
            <h3>Related Categories</h3>
            <div class="related-categories-grid">
                <?php
                // Get related/sibling categories
                $related_categories = get_terms(array(
                    'taxonomy' => 'sound_category',
                    'exclude' => array($term_id),
                    'number' => 6,
                    'hide_empty' => false,
                ));
                
                foreach ($related_categories as $category) {
                    echo '<a href="' . get_term_link($category) . '" class="related-category-card">';
                    echo '<div class="category-icon">🎵</div>';
                    echo '<div class="category-name">' . esc_html($category->name) . '</div>';
                    echo '</a>';
                }
                ?>
            </div>
        </section>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    // Play sound when button is clicked
    $('.sound-button').on('click', function() {
        const soundId = $(this).closest('.sound-button-card').data('sound-id');
        const button = $(this);
        
        // Change button appearance to indicate playing
        button.addClass('playing');
        
        // Make AJAX call to increment play count
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'increment_play_count',
                sound_id: soundId,
                nonce: '<?php echo wp_create_nonce("soundbuttons_nonce"); ?>'
            },
            success: function(response) {
                // Update play count display
                const statsDiv = button.siblings('.sound-stats');
                const playCountSpan = statsDiv.find('.play-count');
                const currentCount = parseInt(playCountSpan.text().replace('▶ ', '').replace(/,/g, ''));
                playCountSpan.text('▶ ' + (currentCount + 1).toLocaleString());
            }
        });
        
        // Remove playing class after a delay
        setTimeout(function() {
            button.removeClass('playing');
        }, 1000);
    });
    
    // Handle favorite button
    $('.favorite-btn').on('click', function(e) {
        e.stopPropagation();
        const soundId = $(this).closest('.sound-button-card').data('sound-id');
        const button = $(this);
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'toggle_favorite',
                sound_id: soundId,
                nonce: '<?php echo wp_create_nonce("soundbuttons_nonce"); ?>'
            },
            success: function(response) {
                if (response.success) {
                    button.toggleClass('favorited');
                    if (button.hasClass('favorited')) {
                        button.text('❤️');
                    } else {
                        button.text('❤');
                    }
                }
            }
        });
    });
    
    // Handle download button
    $('.download-btn').on('click', function(e) {
        e.stopPropagation();
        const soundId = $(this).closest('.sound-button-card').data('sound-id');
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'track_download',
                sound_id: soundId,
                nonce: '<?php echo wp_create_nonce("soundbuttons_nonce"); ?>'
            },
            success: function(response) {
                // In a real implementation, this would trigger the actual download
                alert('Download started!');
            }
        });
    });
    
    // Handle search
    $('#category-search').on('input', function() {
        const searchTerm = $(this).val().toLowerCase();
        
        $('.sound-button-card').each(function() {
            const title = $(this).find('.sound-title').text().toLowerCase();
            if (title.includes(searchTerm)) {
                $(this).show();
            } else {
                $(this).hide();
            }
        });
    });
    
    // Handle sort by
    $('#sort-by').on('change', function() {
        // In a real implementation, this would re-sort the sounds
        const sortBy = $(this).val();
        console.log('Sorting by: ' + sortBy);
    });
    
    // Handle subcategory filter
    $('#subcategory-filter').on('change', function() {
        // In a real implementation, this would filter by subcategory
        const subcategoryId = $(this).val();
        console.log('Filtering by subcategory: ' + subcategoryId);
    });
    
    // Load more functionality
    let page = 1;
    $('#load-more-sounds').on('click', function() {
        page++;
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'load_more_category_sounds',
                category_id: <?php echo $term_id; ?>,
                page: page,
                nonce: '<?php echo wp_create_nonce("soundbuttons_nonce"); ?>'
            },
            success: function(response) {
                if (response.success) {
                    $('.sounds-grid').append(response.data.html);
                    
                    // If no more sounds, hide the load more button
                    if (!response.data.has_more) {
                        $('#load-more-sounds').hide();
                    }
                }
            }
        });
    });
});
</script>

<style>
.category-archive-container {
    background: white;
    padding: 20px 0;
    min-height: 100vh;
}

.category-hero {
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

.filter-sort-bar {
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

.related-categories {
    margin-top: 40px;
}

.related-categories h3 {
    color: #2c3e50;
    margin-bottom: 20px;
    font-size: 1.5rem;
}

.related-categories-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
    gap: 20px;
}

.related-category-card {
    display: flex;
    flex-direction: column;
    align-items: center;
    padding: 20px;
    background: #f8f9fa;
    border-radius: 8px;
    text-decoration: none;
    transition: transform 0.3s, box-shadow 0.3s;
}

.related-category-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
}

.category-icon {
    font-size: 36px;
    margin-bottom: 10px;
}

.category-name {
    color: #2c3e50;
    font-weight: 500;
    text-align: center;
}

/* Responsive Design */
@media (max-width: 768px) {
    .category-header h1 {
        font-size: 2rem;
    }
    
    .filter-sort-bar {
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
</style>

<?php
get_footer();
?>