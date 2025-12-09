<?php
/**
 * User System Class
 * Handles user registration, login, and dashboard functionality
 */

if (!defined('ABSPATH')) {
    exit;
}

class SoundButtons_UserSystem {
    
    public function __construct() {
        add_action('init', array($this, 'init'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('wp_ajax_register_user', array($this, 'register_user'));
        add_action('wp_ajax_nopriv_register_user', array($this, 'register_user'));
        add_action('wp_ajax_login_user', array($this, 'login_user'));
        add_action('wp_ajax_nopriv_login_user', array($this, 'login_user'));
        add_action('wp_ajax_logout_user', array($this, 'logout_user'));
        add_action('wp_ajax_get_user_dashboard', array($this, 'get_user_dashboard'));
        add_action('wp_ajax_upload_user_sound', array($this, 'upload_user_sound'));
        add_action('wp_ajax_get_user_sounds', array($this, 'get_user_sounds'));
        add_action('wp_ajax_delete_user_sound', array($this, 'delete_user_sound'));
        add_action('wp_ajax_update_user_sound', array($this, 'update_user_sound'));
    }
    
    public function init() {
        // Create custom database tables
        $this->create_user_tables();
        
        // Add rewrite rules for user pages
        add_action('init', array($this, 'add_rewrite_rules'));
        add_filter('query_vars', array($this, 'add_query_vars'));
        add_action('template_redirect', array($this, 'handle_user_pages'));
    }
    
    /**
     * Create custom database tables for user system
     */
    private function create_user_tables() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'user_sounds';
        $charset_collate = $wpdb->get_charset_collate();
        
        $sql = "CREATE TABLE IF NOT EXISTS $table_name (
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
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
        
        // Create edit history table
        $edit_table = $wpdb->prefix . 'sound_edit_history';
        $sql2 = "CREATE TABLE IF NOT EXISTS $edit_table (
            id BIGINT PRIMARY KEY AUTO_INCREMENT,
            sound_id BIGINT,
            user_id BIGINT,
            original_file VARCHAR(500),
            edited_file VARCHAR(500),
            edit_type VARCHAR(50), -- 'trim', 'cut', 'effect'
            edit_data TEXT, -- JSON: {start: 0, end: 5, effects: [...]}
            created_at DATETIME,
            INDEX idx_sound_id (sound_id)
        ) $charset_collate;";
        
        dbDelta($sql2);
    }
    
    /**
     * Add rewrite rules for user pages
     */
    public function add_rewrite_rules() {
        add_rewrite_rule(
            '^user/([^/]+)/?$',
            'index.php?soundbuttons_user=$matches[1]',
            'top'
        );
        
        add_rewrite_rule(
            '^user/([^/]+)/dashboard/?$',
            'index.php?soundbuttons_user=$matches[1]&user_page=dashboard',
            'top'
        );
        
        add_rewrite_rule(
            '^user/([^/]+)/sounds/?$',
            'index.php?soundbuttons_user=$matches[1]&user_page=sounds',
            'top'
        );
        
        add_rewrite_rule(
            '^user/([^/]+)/upload/?$',
            'index.php?soundbuttons_user=$matches[1]&user_page=upload',
            'top'
        );
    }
    
    /**
     * Add query vars
     */
    public function add_query_vars($vars) {
        $vars[] = 'soundbuttons_user';
        $vars[] = 'user_page';
        return $vars;
    }
    
    /**
     * Handle user page requests
     */
    public function handle_user_pages() {
        $user = get_query_var('soundbuttons_user');
        $page = get_query_var('user_page');
        
        if ($user) {
            if ($user === 'register' || $user === 'login') {
                $this->render_auth_page($user);
                exit;
            }
        }
    }
    
    /**
     * Render authentication pages
     */
    private function render_auth_page($page_type) {
        ?>
        <!DOCTYPE html>
        <html>
        <head>
            <title><?php echo ucfirst($page_type); ?> - Sound Buttons</title>
            <style>
                body {
                    font-family: 'Inter', sans-serif;
                    background-color: #f8f9fa;
                    margin: 0;
                    padding: 0;
                    display: flex;
                    justify-content: center;
                    align-items: center;
                    min-height: 100vh;
                }
                .auth-container {
                    background: white;
                    border-radius: 12px;
                    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
                    padding: 40px;
                    width: 100%;
                    max-width: 450px;
                }
                .auth-header {
                    text-align: center;
                    margin-bottom: 30px;
                }
                .auth-header h1 {
                    color: #2c3e50;
                    margin: 0;
                    font-size: 28px;
                }
                .auth-form .form-group {
                    margin-bottom: 20px;
                }
                .auth-form input[type="text"],
                .auth-form input[type="email"],
                .auth-form input[type="password"] {
                    width: 100%;
                    padding: 14px;
                    border: 2px solid #e1e8ed;
                    border-radius: 8px;
                    font-size: 16px;
                    transition: border-color 0.3s;
                }
                .auth-form input[type="text"]:focus,
                .auth-form input[type="email"]:focus,
                .auth-form input[type="password"]:focus {
                    border-color: #3498db;
                    outline: none;
                }
                .auth-form button {
                    width: 100%;
                    padding: 14px;
                    background: #3498db;
                    color: white;
                    border: none;
                    border-radius: 8px;
                    font-size: 16px;
                    cursor: pointer;
                    transition: background 0.3s;
                }
                .auth-form button:hover {
                    background: #2980b9;
                }
                .auth-links {
                    text-align: center;
                    margin-top: 20px;
                }
                .auth-links a {
                    color: #3498db;
                    text-decoration: none;
                }
                .auth-links a:hover {
                    text-decoration: underline;
                }
                .social-login {
                    margin-top: 20px;
                    text-align: center;
                }
                .social-btn {
                    display: inline-block;
                    margin: 0 5px;
                    padding: 10px 15px;
                    border-radius: 6px;
                    color: white;
                    text-decoration: none;
                    font-size: 14px;
                }
                .social-btn.google { background: #dd4b39; }
                .social-btn.facebook { background: #3b5998; }
                .social-btn.twitter { background: #1da1f2; }
            </style>
        </head>
        <body>
            <div class="auth-container">
                <div class="auth-header">
                    <h1>
                        <?php 
                        if ($page_type === 'register') {
                            echo 'CREATE YOUR SOUND BUTTONS ACCOUNT';
                        } else {
                            echo 'LOG IN TO YOUR ACCOUNT';
                        }
                        ?>
                    </h1>
                </div>
                
                <form class="auth-form" id="auth-form">
                    <?php if ($page_type === 'register'): ?>
                        <div class="form-group">
                            <input type="text" name="username" placeholder="Username" required>
                        </div>
                        <div class="form-group">
                            <input type="email" name="email" placeholder="Email" required>
                        </div>
                        <div class="form-group">
                            <input type="password" name="password" placeholder="Password" required>
                        </div>
                        <div class="form-group">
                            <input type="password" name="confirm_password" placeholder="Confirm Password" required>
                        </div>
                        <div class="form-group">
                            <label>
                                <input type="checkbox" name="terms" required> I agree to Terms & Conditions
                            </label>
                        </div>
                        <button type="submit">Create Account</button>
                    <?php else: ?>
                        <div class="form-group">
                            <input type="text" name="login_identifier" placeholder="Email or Username" required>
                        </div>
                        <div class="form-group">
                            <input type="password" name="login_password" placeholder="Password" required>
                        </div>
                        <div class="form-group">
                            <label>
                                <input type="checkbox" name="remember_me"> Remember me
                            </label>
                            <a href="#" style="float: right;">Forgot Password?</a>
                        </div>
                        <button type="submit">Log In</button>
                    <?php endif; ?>
                </form>
                
                <div class="auth-links">
                    <?php if ($page_type === 'register'): ?>
                        Already have an account? <a href="<?php echo home_url('/user/login'); ?>">Log In</a>
                    <?php else: ?>
                        Don't have an account? <a href="<?php echo home_url('/user/register'); ?>">Sign Up</a>
                    <?php endif; ?>
                </div>
                
                <?php if ($page_type === 'register'): ?>
                <div class="social-login">
                    <p>Or sign up with:</p>
                    <a href="#" class="social-btn google">Google</a>
                    <a href="#" class="social-btn facebook">Facebook</a>
                    <a href="#" class="social-btn twitter">Twitter</a>
                </div>
                <?php endif; ?>
            </div>
            
            <script>
                document.getElementById('auth-form').addEventListener('submit', function(e) {
                    e.preventDefault();
                    
                    const formData = new FormData(this);
                    const action = '<?php echo $page_type === 'register' ? 'register_user' : 'login_user'; ?>';
                    
                    fetch(ajaxurl, {
                        method: 'POST',
                        body: new FormData(this),
                        headers: {
                            'X-WP-Nonce': '<?php echo wp_create_nonce('wp_rest'); ?>'
                        }
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            alert('Success! Redirecting...');
                            window.location.href = '<?php echo home_url('/user/dashboard'); ?>';
                        } else {
                            alert('Error: ' + data.data);
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('An error occurred. Please try again.');
                    });
                });
            </script>
        </body>
        </html>
        <?php
    }
    
    /**
     * Register a new user
     */
    public function register_user() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'soundbuttons_register_nonce')) {
            wp_die('Security check failed');
        }
        
        $username = sanitize_user($_POST['username']);
        $email = sanitize_email($_POST['email']);
        $password = $_POST['password'];
        $confirm_password = $_POST['confirm_password'];
        
        // Validate input
        if ($password !== $confirm_password) {
            wp_send_json_error('Passwords do not match');
        }
        
        if (username_exists($username)) {
            wp_send_json_error('Username already exists');
        }
        
        if (email_exists($email)) {
            wp_send_json_error('Email already exists');
        }
        
        // Create user
        $user_id = wp_create_user($username, $password, $email);
        
        if (is_wp_error($user_id)) {
            wp_send_json_error($user_id->get_error_message());
        }
        
        // Update user role to subscriber
        $user = new WP_User($user_id);
        $user->set_role('subscriber');
        
        // Log the user in
        $user = wp_signon(array(
            'user_login' => $username,
            'user_password' => $password,
            'remember' => true
        ));
        
        if (is_wp_error($user)) {
            wp_send_json_error('Registration successful but login failed');
        }
        
        wp_send_json_success('Registration successful');
    }
    
    /**
     * Login user
     */
    public function login_user() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'soundbuttons_login_nonce')) {
            wp_die('Security check failed');
        }
        
        $login_identifier = sanitize_text_field($_POST['login_identifier']);
        $password = $_POST['password'];
        $remember = isset($_POST['remember_me']);
        
        // Determine if login is by username or email
        if (is_email($login_identifier)) {
            $user = get_user_by('email', $login_identifier);
        } else {
            $user = get_user_by('login', $login_identifier);
        }
        
        if (!$user) {
            wp_send_json_error('Invalid username or password');
        }
        
        if (!wp_check_password($password, $user->data->user_pass, $user->ID)) {
            wp_send_json_error('Invalid username or password');
        }
        
        // Log the user in
        $creds = array(
            'user_login' => $user->user_login,
            'user_password' => $password,
            'remember' => $remember
        );
        
        $user_signon = wp_signon($creds, false);
        
        if (is_wp_error($user_signon)) {
            wp_send_json_error('Login failed');
        }
        
        wp_send_json_success('Login successful');
    }
    
    /**
     * Logout user
     */
    public function logout_user() {
        wp_logout();
        wp_send_json_success('Logged out successfully');
    }
    
    /**
     * Get user dashboard data
     */
    public function get_user_dashboard() {
        if (!is_user_logged_in()) {
            wp_send_json_error('User not logged in');
        }
        
        $user_id = get_current_user_id();
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'user_sounds';
        
        // Get user stats
        $total_sounds = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $table_name WHERE user_id = %d",
            $user_id
        ));
        
        $total_plays = $wpdb->get_var($wpdb->prepare(
            "SELECT SUM(play_count) FROM $table_name WHERE user_id = %d",
            $user_id
        ));
        
        // Get user sounds
        $sounds = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $table_name WHERE user_id = %d ORDER BY created_at DESC LIMIT 10",
            $user_id
        ));
        
        wp_send_json_success(array(
            'total_sounds' => intval($total_sounds),
            'total_plays' => intval($total_plays),
            'sounds' => $sounds
        ));
    }
    
    /**
     * Upload user sound
     */
    public function upload_user_sound() {
        if (!is_user_logged_in()) {
            wp_send_json_error('User not logged in');
        }
        
        if (!isset($_FILES['sound_file'])) {
            wp_send_json_error('No file uploaded');
        }
        
        $user_id = get_current_user_id();
        $upload_dir = wp_upload_dir();
        $user_sound_dir = $upload_dir['basedir'] . '/user-sounds/user-' . $user_id;
        
        // Create user directory if it doesn't exist
        if (!file_exists($user_sound_dir)) {
            wp_mkdir_p($user_sound_dir);
        }
        
        $file = $_FILES['sound_file'];
        $file_name = sanitize_file_name($file['name']);
        $file_extension = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        
        // Validate file type
        $allowed_types = array('mp3', 'wav', 'ogg', 'm4a');
        if (!in_array($file_extension, $allowed_types)) {
            wp_send_json_error('Invalid file type. Only MP3, WAV, OGG, and M4A files are allowed.');
        }
        
        // Check file size (max 10MB)
        if ($file['size'] > 10 * 1024 * 1024) {
            wp_send_json_error('File too large. Maximum size is 10MB.');
        }
        
        $new_file_name = wp_unique_filename($user_sound_dir, $file_name);
        $file_path = $user_sound_dir . '/' . $new_file_name;
        
        if (move_uploaded_file($file['tmp_name'], $file_path)) {
            // Get file info
            $file_size = filesize($file_path);
            
            // Try to get duration using getID3 library
            if (class_exists('getID3')) {
                $getID3 = new getID3;
                $file_info = $getID3->analyze($file_path);
                $duration = isset($file_info['playtime_seconds']) ? $file_info['playtime_seconds'] : 0;
            } else {
                $duration = 0;
            }
            
            // Save to database
            global $wpdb;
            $table_name = $wpdb->prefix . 'user_sounds';
            
            $result = $wpdb->insert(
                $table_name,
                array(
                    'user_id' => $user_id,
                    'sound_title' => sanitize_text_field($_POST['title']),
                    'file_url' => $upload_dir['baseurl'] . '/user-sounds/user-' . $user_id . '/' . $new_file_name,
                    'file_path' => $file_path,
                    'original_filename' => $file_name,
                    'edited_filename' => $new_file_name,
                    'duration' => $duration,
                    'file_size' => $file_size,
                    'is_public' => isset($_POST['is_public']) ? 1 : 0,
                    'personal_folder' => sanitize_text_field($_POST['folder']),
                    'created_at' => current_time('mysql'),
                    'updated_at' => current_time('mysql')
                ),
                array(
                    '%d', '%s', '%s', '%s', '%s', '%s', '%f', '%d', '%d', '%s', '%s', '%s', '%s'
                )
            );
            
            if ($result) {
                wp_send_json_success(array(
                    'message' => 'File uploaded successfully',
                    'file_url' => $upload_dir['baseurl'] . '/user-sounds/user-' . $user_id . '/' . $new_file_name,
                    'file_id' => $wpdb->insert_id
                ));
            } else {
                wp_send_json_error('Error saving to database');
            }
        } else {
            wp_send_json_error('Error uploading file');
        }
    }
    
    /**
     * Get user sounds
     */
    public function get_user_sounds() {
        if (!is_user_logged_in()) {
            wp_send_json_error('User not logged in');
        }
        
        $user_id = get_current_user_id();
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'user_sounds';
        
        $sounds = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $table_name WHERE user_id = %d ORDER BY created_at DESC",
            $user_id
        ));
        
        wp_send_json_success($sounds);
    }
    
    /**
     * Delete user sound
     */
    public function delete_user_sound() {
        if (!is_user_logged_in()) {
            wp_send_json_error('User not logged in');
        }
        
        $sound_id = intval($_POST['sound_id']);
        $user_id = get_current_user_id();
        
        global $wpdb;
        $table_name = $wpdb->prefix . 'user_sounds';
        
        // Verify ownership
        $sound = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_name WHERE id = %d AND user_id = %d",
            $sound_id,
            $user_id
        ));
        
        if (!$sound) {
            wp_send_json_error('Sound not found or not owned by user');
        }
        
        // Delete file
        if (file_exists($sound->file_path)) {
            unlink($sound->file_path);
        }
        
        // Delete from database
        $result = $wpdb->delete(
            $table_name,
            array('id' => $sound_id),
            array('%d')
        );
        
        if ($result) {
            wp_send_json_success('Sound deleted successfully');
        } else {
            wp_send_json_error('Error deleting sound');
        }
    }
    
    /**
     * Update user sound
     */
    public function update_user_sound() {
        if (!is_user_logged_in()) {
            wp_send_json_error('User not logged in');
        }
        
        $sound_id = intval($_POST['sound_id']);
        $user_id = get_current_user_id();
        
        global $wpdb;
        $table_name = $wpdb->prefix . 'user_sounds';
        
        // Verify ownership
        $sound = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_name WHERE id = %d AND user_id = %d",
            $sound_id,
            $user_id
        ));
        
        if (!$sound) {
            wp_send_json_error('Sound not found or not owned by user');
        }
        
        $result = $wpdb->update(
            $table_name,
            array(
                'sound_title' => sanitize_text_field($_POST['title']),
                'is_public' => isset($_POST['is_public']) ? 1 : 0,
                'personal_folder' => sanitize_text_field($_POST['folder']),
                'updated_at' => current_time('mysql')
            ),
            array('id' => $sound_id),
            array('%s', '%d', '%s', '%s'),
            array('%d')
        );
        
        if ($result !== false) {
            wp_send_json_success('Sound updated successfully');
        } else {
            wp_send_json_error('Error updating sound');
        }
    }
    
    /**
     * Enqueue scripts and styles
     */
    public function enqueue_scripts() {
        wp_enqueue_script('soundbuttons-user', plugin_dir_url(__FILE__) . '../public/js/user-system.js', array('jquery'), '1.0', true);
        wp_localize_script('soundbuttons-user', 'soundbuttons_user', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('soundbuttons_user_nonce')
        ));
    }
}