<?php
/**
 * Plugin Name: Sound Buttons Manager
 * Description: A comprehensive WordPress plugin for managing and displaying sound buttons with bulk upload functionality.
 * Version: 1.0.0
 * Author: Your Name
 * Text Domain: sound-buttons-manager
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('SOUND_BUTTONS_VERSION', '1.0.0');
define('SOUND_BUTTONS_PLUGIN_URL', plugin_dir_url(__FILE__));
define('SOUND_BUTTONS_PLUGIN_PATH', plugin_dir_path(__FILE__));

// Include required files
require_once SOUND_BUTTONS_PLUGIN_PATH . 'includes/class-post-type.php';
require_once SOUND_BUTTONS_PLUGIN_PATH . 'includes/class-taxonomy.php';
require_once SOUND_BUTTONS_PLUGIN_PATH . 'includes/class-bulk-upload.php';
require_once SOUND_BUTTONS_PLUGIN_PATH . 'includes/class-ajax-handlers.php';
require_once SOUND_BUTTONS_PLUGIN_PATH . 'includes/class-statistics.php';
require_once SOUND_BUTTONS_PLUGIN_PATH . 'includes/class-shortcodes.php';
require_once SOUND_BUTTONS_PLUGIN_PATH . 'includes/class-category-shortcodes.php';
require_once SOUND_BUTTONS_PLUGIN_PATH . 'includes/class-user-system.php';
require_once SOUND_BUTTONS_PLUGIN_PATH . 'includes/class-audio-editor.php';

/**
 * Main plugin class
 */
class SoundButtonsManager {
    
    public function __construct() {
        add_action('init', array($this, 'init'));
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_public_scripts'));
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
    }
    
    /**
     * Initialize the plugin
     */
    public function init() {
        // Initialize custom post type
        new SoundButtons_PostType();
        
        // Initialize taxonomies
        new SoundButtons_Taxonomy();
        
        // Initialize AJAX handlers
        new SoundButtons_AjaxHandlers();
        
        // Initialize statistics
        new SoundButtons_Statistics();
        
        // Initialize shortcodes
        new SoundButtons_Shortcodes();
        
        // Initialize bulk upload
        new SoundButtons_BulkUpload();
        
        // Initialize category shortcodes
        new SoundButtons_CategoryShortcodes();
        
        // Initialize user system
        new SoundButtons_UserSystem();
        
        // Initialize audio editor
        new SoundButtons_AudioEditor();
    }
    
    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_menu_page(
            'Sound Buttons',
            'Sound Buttons',
            'manage_options',
            'sound-buttons-manager',
            array($this, 'admin_dashboard'),
            'dashicons-controls-play',
            30
        );
        
        add_submenu_page(
            'sound-buttons-manager',
            'All Sounds',
            'All Sounds',
            'manage_options',
            'edit.php?post_type=sound_button'
        );
        
        add_submenu_page(
            'sound-buttons-manager',
            'Add New Sound',
            'Add New Sound',
            'manage_options',
            'post-new.php?post_type=sound_button'
        );
        
        add_submenu_page(
            'sound-buttons-manager',
            'Bulk Upload',
            'Bulk Upload',
            'manage_options',
            'sound-buttons-bulk-upload',
            array($this, 'bulk_upload_page')
        );
        
        add_submenu_page(
            'sound-buttons-manager',
            'Categories',
            'Categories',
            'manage_options',
            'edit-tags.php?taxonomy=sound_category&post_type=sound_button'
        );
        
        add_submenu_page(
            'sound-buttons-manager',
            'Settings',
            'Settings',
            'manage_options',
            'sound-buttons-settings',
            array($this, 'settings_page')
        );
        
        add_submenu_page(
            'sound-buttons-manager',
            'Statistics',
            'Statistics',
            'manage_options',
            'sound-buttons-statistics',
            array($this, 'statistics_page')
        );
    }
    
    /**
     * Enqueue admin scripts
     */
    public function enqueue_admin_scripts($hook) {
        if (strpos($hook, 'sound-buttons') !== false) {
            wp_enqueue_style('sound-buttons-admin-css', SOUND_BUTTONS_PLUGIN_URL . 'admin/css/admin-styles.css', array(), SOUND_BUTTONS_VERSION);
            wp_enqueue_script('sound-buttons-admin-js', SOUND_BUTTONS_PLUGIN_URL . 'admin/js/bulk-upload.js', array('jquery'), SOUND_BUTTONS_VERSION, true);
            wp_localize_script('sound-buttons-admin-js', 'soundButtonsAjax', array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('sound_buttons_nonce')
            ));
        }
    }
    
    /**
     * Enqueue public scripts
     */
    public function enqueue_public_scripts() {
        wp_enqueue_style('sound-buttons-public-css', SOUND_BUTTONS_PLUGIN_URL . 'public/css/sound-buttons.css', array(), SOUND_BUTTONS_VERSION);
        wp_enqueue_script('sound-buttons-public-js', SOUND_BUTTONS_PLUGIN_URL . 'public/js/audio-player.js', array('jquery'), SOUND_BUTTONS_VERSION, true);
        wp_localize_script('sound-buttons-public-js', 'soundButtonsAjax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('sound_buttons_nonce')
        ));
    }
    
    /**
     * Admin dashboard
     */
    public function admin_dashboard() {
        echo '<div class="wrap">';
        echo '<h1>Sound Buttons Manager</h1>';
        echo '<p>Welcome to the Sound Buttons Manager. Use the menu on the left to manage your sound buttons.</p>';
        echo '</div>';
    }
    
    /**
     * Bulk upload page
     */
    public function bulk_upload_page() {
        include_once SOUND_BUTTONS_PLUGIN_PATH . 'admin/bulk-upload-page.php';
    }
    
    /**
     * Settings page
     */
    public function settings_page() {
        include_once SOUND_BUTTONS_PLUGIN_PATH . 'admin/settings-page.php';
    }
    
    /**
     * Statistics page
     */
    public function statistics_page() {
        include_once SOUND_BUTTONS_PLUGIN_PATH . 'admin/statistics-page.php';
    }
    
    /**
     * Plugin activation
     */
    public function activate() {
        global $wpdb;
        
        // Create sound stats table
        $table_name = $wpdb->prefix . 'sound_stats';
        $charset_collate = $wpdb->get_charset_collate();
        
        $sql = "CREATE TABLE $table_name (
            id BIGINT PRIMARY KEY AUTO_INCREMENT,
            post_id BIGINT,
            stat_type VARCHAR(50),
            stat_value INT DEFAULT 0,
            user_id BIGINT,
            ip_address VARCHAR(45),
            timestamp DATETIME
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
        
        // Create user soundboards table
        $table_name = $wpdb->prefix . 'user_soundboards';
        $sql = "CREATE TABLE $table_name (
            id BIGINT PRIMARY KEY AUTO_INCREMENT,
            user_id BIGINT,
            sound_id BIGINT,
            board_name VARCHAR(255),
            position INT,
            created_at DATETIME
        ) $charset_collate;";
        
        dbDelta($sql);
        
        // Create user sounds table (for the user system)
        $table_name = $wpdb->prefix . 'user_sounds';
        $sql = "CREATE TABLE $table_name (
            id BIGINT PRIMARY KEY AUTO_INCREMENT,
            user_id BIGINT NOT NULL,
            sound_title VARCHAR(255),
            file_url VARCHAR(500),
            file_path VARCHAR(500),
            original_filename VARCHAR(255),
            edited_filename VARCHAR(255),
            duration FLOAT,
            file_size INT,
            is_public BOOLEAN DEFAULT 0,
            is_edited BOOLEAN DEFAULT 0,
            category VARCHAR(100),
            personal_folder VARCHAR(100),
            play_count INT DEFAULT 0,
            created_at DATETIME,
            updated_at DATETIME,
            INDEX idx_user_id (user_id),
            INDEX idx_is_public (is_public)
        ) $charset_collate;";
        
        dbDelta($sql);
        
        // Create sound edit history table
        $table_name = $wpdb->prefix . 'sound_edit_history';
        $sql = "CREATE TABLE $table_name (
            id BIGINT PRIMARY KEY AUTO_INCREMENT,
            sound_id BIGINT,
            user_id BIGINT,
            original_file VARCHAR(500),
            edited_file VARCHAR(500),
            edit_type VARCHAR(50),
            edit_data TEXT,
            created_at DATETIME,
            INDEX idx_sound_id (sound_id)
        ) $charset_collate;";
        
        dbDelta($sql);
        
        // Flush rewrite rules
        flush_rewrite_rules();
    }
    
    /**
     * Plugin deactivation
     */
    public function deactivate() {
        flush_rewrite_rules();
    }
}

// Initialize the plugin
new SoundButtonsManager();