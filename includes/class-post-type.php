<?php
/**
 * Sound Buttons Post Type
 *
 * Registers the sound_button custom post type
 */

class SoundButtons_PostType {
    
    public function __construct() {
        add_action('init', array($this, 'register_post_type'));
        add_action('init', array($this, 'register_meta_fields'));
        add_action('save_post', array($this, 'save_meta_fields'));
        add_filter('manage_sound_button_posts_columns', array($this, 'add_custom_columns'));
        add_action('manage_sound_button_posts_custom_column', array($this, 'custom_column_data'));
    }
    
    /**
     * Register the custom post type
     */
    public function register_post_type() {
        $labels = array(
            'name'                  => 'Sound Buttons',
            'singular_name'         => 'Sound Button',
            'menu_name'             => 'Sound Buttons',
            'name_admin_bar'        => 'Sound Button',
            'archives'              => 'Sound Button Archives',
            'attributes'            => 'Sound Button Attributes',
            'parent_item_colon'     => 'Parent Sound Button:',
            'all_items'             => 'All Sound Buttons',
            'add_new_item'          => 'Add New Sound Button',
            'add_new'               => 'Add New',
            'new_item'              => 'New Sound Button',
            'edit_item'             => 'Edit Sound Button',
            'update_item'           => 'Update Sound Button',
            'view_item'             => 'View Sound Button',
            'view_items'            => 'View Sound Buttons',
            'search_items'          => 'Search Sound Button',
            'not_found'             => 'Not found',
            'not_found_in_trash'    => 'Not found in Trash',
            'featured_image'        => 'Featured Image',
            'set_featured_image'    => 'Set featured image',
            'remove_featured_image' => 'Remove featured image',
            'use_featured_image'    => 'Use as featured image',
            'insert_into_item'      => 'Insert into sound button',
            'uploaded_to_this_item' => 'Uploaded to this sound button',
            'items_list'            => 'Sound buttons list',
            'items_list_navigation' => 'Sound buttons list navigation',
            'filter_items_list'     => 'Filter sound buttons list',
        );
        
        $args = array(
            'label'                 => 'Sound Button',
            'description'           => 'Sound buttons for the website',
            'labels'                => $labels,
            'supports'              => array('title', 'thumbnail', 'custom-fields'),
            'taxonomies'            => array('sound_category', 'sound_tags'),
            'hierarchical'          => false,
            'public'                => true,
            'show_ui'               => true,
            'show_in_menu'          => false, // We'll add it to the menu separately
            'menu_position'         => 5,
            'menu_icon'             => 'dashicons-controls-play',
            'show_in_admin_bar'     => true,
            'show_in_nav_menus'     => true,
            'can_export'            => true,
            'has_archive'           => true,
            'exclude_from_search'   => false,
            'publicly_queryable'    => true,
            'rewrite'               => array('slug' => 'sound-button'),
            'capability_type'       => 'post',
            'show_in_rest'          => true,
        );
        
        register_post_type('sound_button', $args);
    }
    
    /**
     * Register custom meta fields for sound buttons
     */
    public function register_meta_fields() {
        // Sound file URL
        register_meta('post', 'sound_file_url', array(
            'show_in_rest' => true,
            'single' => true,
            'type' => 'string',
            'sanitize_callback' => 'esc_url_raw'
        ));
        
        // Sound file ID (media attachment ID)
        register_meta('post', 'sound_file_id', array(
            'show_in_rest' => true,
            'single' => true,
            'type' => 'integer',
            'sanitize_callback' => 'absint'
        ));
        
        // Play count
        register_meta('post', 'play_count', array(
            'show_in_rest' => true,
            'single' => true,
            'type' => 'integer',
            'sanitize_callback' => 'absint',
            'default' => 0
        ));
        
        // View count
        register_meta('post', 'view_count', array(
            'show_in_rest' => true,
            'single' => true,
            'type' => 'integer',
            'sanitize_callback' => 'absint',
            'default' => 0
        ));
        
        // Favorite count
        register_meta('post', 'favorite_count', array(
            'show_in_rest' => true,
            'single' => true,
            'type' => 'integer',
            'sanitize_callback' => 'absint',
            'default' => 0
        ));
        
        // Download count
        register_meta('post', 'download_count', array(
            'show_in_rest' => true,
            'single' => true,
            'type' => 'integer',
            'sanitize_callback' => 'absint',
            'default' => 0
        ));
        
        // Upload timestamp
        register_meta('post', 'upload_timestamp', array(
            'show_in_rest' => true,
            'single' => true,
            'type' => 'integer',
            'sanitize_callback' => 'absint'
        ));
        
        // Original filename
        register_meta('post', 'original_filename', array(
            'show_in_rest' => true,
            'single' => true,
            'type' => 'string',
            'sanitize_callback' => 'sanitize_text_field'
        ));
        
        // Duration in seconds
        register_meta('post', 'duration', array(
            'show_in_rest' => true,
            'single' => true,
            'type' => 'number',
            'sanitize_callback' => 'floatval'
        ));
        
        // File size in bytes
        register_meta('post', 'file_size', array(
            'show_in_rest' => true,
            'single' => true,
            'type' => 'integer',
            'sanitize_callback' => 'absint'
        ));
    }
    
    /**
     * Save meta fields
     */
    public function save_meta_fields($post_id) {
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }
        
        // Set default values if not already set
        if (!get_post_meta($post_id, 'play_count', true)) {
            update_post_meta($post_id, 'play_count', 0);
        }
        
        if (!get_post_meta($post_id, 'view_count', true)) {
            update_post_meta($post_id, 'view_count', 0);
        }
        
        if (!get_post_meta($post_id, 'favorite_count', true)) {
            update_post_meta($post_id, 'favorite_count', 0);
        }
        
        if (!get_post_meta($post_id, 'download_count', true)) {
            update_post_meta($post_id, 'download_count', 0);
        }
        
        if (!get_post_meta($post_id, 'upload_timestamp', true)) {
            update_post_meta($post_id, 'upload_timestamp', time());
        }
    }
    
    /**
     * Add custom columns to the sound button admin list
     */
    public function add_custom_columns($columns) {
        $new_columns = array();
        
        foreach ($columns as $key => $value) {
            $new_columns[$key] = $value;
            
            if ($key === 'title') {
                $new_columns['play_count'] = 'Plays';
                $new_columns['favorite_count'] = 'Favorites';
                $new_columns['download_count'] = 'Downloads';
                $new_columns['view_count'] = 'Views';
            }
        }
        
        unset($new_columns['date']);
        $new_columns['date'] = 'Date';
        
        return $new_columns;
    }
    
    /**
     * Display custom column data
     */
    public function custom_column_data($column) {
        global $post;
        
        switch ($column) {
            case 'play_count':
                echo get_post_meta($post->ID, 'play_count', true) ?: 0;
                break;
            case 'favorite_count':
                echo get_post_meta($post->ID, 'favorite_count', true) ?: 0;
                break;
            case 'download_count':
                echo get_post_meta($post->ID, 'download_count', true) ?: 0;
                break;
            case 'view_count':
                echo get_post_meta($post->ID, 'view_count', true) ?: 0;
                break;
        }
    }
}