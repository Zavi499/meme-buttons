<?php
/**
 * Settings Page for Sound Buttons Manager
 */

// Check if user has proper permissions
if (!current_user_can('manage_options')) {
    wp_die('You do not have sufficient permissions to access this page.');
}

// Handle form submission
if (isset($_POST['save_settings'])) {
    // Verify nonce
    if (!wp_verify_nonce($_POST['sound_buttons_settings_nonce'], 'sound_buttons_settings_action')) {
        wp_die('Security check failed');
    }
    
    // Save settings
    update_option('sound_buttons_enable_thumbnails', isset($_POST['enable_thumbnails']) ? 1 : 0);
    update_option('sound_buttons_track_stats', isset($_POST['track_stats']) ? 1 : 0);
    update_option('sound_buttons_enable_favorites', isset($_POST['enable_favorites']) ? 1 : 0);
    update_option('sound_buttons_allow_downloads', isset($_POST['allow_downloads']) ? 1 : 0);
    update_option('sound_buttons_require_login_to_play', isset($_POST['require_login_to_play']) ? 1 : 0);
    
    update_option('sound_buttons_sounds_per_page', intval($_POST['sounds_per_page']));
    update_option('sound_buttons_grid_columns', intval($_POST['grid_columns']));
    update_option('sound_buttons_show_play_count', isset($_POST['show_play_count']) ? 1 : 0);
    update_option('sound_buttons_show_view_count', isset($_POST['show_view_count']) ? 1 : 0);
    update_option('sound_buttons_button_style', sanitize_text_field($_POST['button_style']));
    
    update_option('sound_buttons_cdn_url', esc_url_raw($_POST['cdn_url']));
    update_option('sound_buttons_cache_duration', intval($_POST['cache_duration']));
    update_option('sound_buttons_max_upload_size', intval($_POST['max_upload_size']));
    
    $message = 'Settings saved successfully!';
}
?>

<div class="wrap">
    <h1>Sound Buttons Manager Settings</h1>
    
    <?php if (isset($message)): ?>
        <div class="notice notice-success is-dismissible">
            <p><?php echo $message; ?></p>
        </div>
    <?php endif; ?>
    
    <form method="post" action="">
        <?php wp_nonce_field('sound_buttons_settings_action', 'sound_buttons_settings_nonce'); ?>
        
        <h2>General Settings</h2>
        <table class="form-table">
            <tr>
                <th scope="row">Enable Auto-Thumbnails</th>
                <td>
                    <input type="checkbox" id="enable_thumbnails" name="enable_thumbnails" value="1" 
                        <?php checked(get_option('sound_buttons_enable_thumbnails', 1), 1); ?>>
                    <label for="enable_thumbnails">Generate automatic thumbnails for sound buttons</label>
                </td>
            </tr>
            <tr>
                <th scope="row">Track Statistics</th>
                <td>
                    <input type="checkbox" id="track_stats" name="track_stats" value="1" 
                        <?php checked(get_option('sound_buttons_track_stats', 1), 1); ?>>
                    <label for="track_stats">Track plays, views, favorites, and downloads</label>
                </td>
            </tr>
            <tr>
                <th scope="row">Enable User Favorites</th>
                <td>
                    <input type="checkbox" id="enable_favorites" name="enable_favorites" value="1" 
                        <?php checked(get_option('sound_buttons_enable_favorites', 1), 1); ?>>
                    <label for="enable_favorites">Allow users to favorite sounds</label>
                </td>
            </tr>
            <tr>
                <th scope="row">Allow Downloads</th>
                <td>
                    <input type="checkbox" id="allow_downloads" name="allow_downloads" value="1" 
                        <?php checked(get_option('sound_buttons_allow_downloads', 1), 1); ?>>
                    <label for="allow_downloads">Allow users to download sound files</label>
                </td>
            </tr>
            <tr>
                <th scope="row">Require Login to Play</th>
                <td>
                    <input type="checkbox" id="require_login_to_play" name="require_login_to_play" value="1" 
                        <?php checked(get_option('sound_buttons_require_login_to_play', 0), 1); ?>>
                    <label for="require_login_to_play">Users must be logged in to play sounds</label>
                </td>
            </tr>
        </table>
        
        <h2>Display Settings</h2>
        <table class="form-table">
            <tr>
                <th scope="row">Sounds Per Page</th>
                <td>
                    <input type="number" id="sounds_per_page" name="sounds_per_page" value="<?php echo esc_attr(get_option('sound_buttons_sounds_per_page', 12)); ?>" min="1" max="100">
                    <label for="sounds_per_page">Number of sounds to display per page</label>
                </td>
            </tr>
            <tr>
                <th scope="row">Grid Columns</th>
                <td>
                    <input type="number" id="grid_columns" name="grid_columns" value="<?php echo esc_attr(get_option('sound_buttons_grid_columns', 4)); ?>" min="1" max="6">
                    <label for="grid_columns">Number of columns in the sound grid</label>
                </td>
            </tr>
            <tr>
                <th scope="row">Show Play Count</th>
                <td>
                    <input type="checkbox" id="show_play_count" name="show_play_count" value="1" 
                        <?php checked(get_option('sound_buttons_show_play_count', 1), 1); ?>>
                    <label for="show_play_count">Display play count on sound buttons</label>
                </td>
            </tr>
            <tr>
                <th scope="row">Show View Count</th>
                <td>
                    <input type="checkbox" id="show_view_count" name="show_view_count" value="1" 
                        <?php checked(get_option('sound_buttons_show_view_count', 1), 1); ?>>
                    <label for="show_view_count">Display view count on sound buttons</label>
                </td>
            </tr>
            <tr>
                <th scope="row">Button Style</th>
                <td>
                    <select id="button_style" name="button_style">
                        <option value="3d" <?php selected(get_option('sound_buttons_button_style', '3d'), '3d'); ?>>3D Buttons</option>
                        <option value="flat" <?php selected(get_option('sound_buttons_button_style', '3d'), 'flat'); ?>>Flat Buttons</option>
                        <option value="rounded" <?php selected(get_option('sound_buttons_button_style', '3d'), 'rounded'); ?>>Rounded Buttons</option>
                    </select>
                    <label for="button_style">Style for sound buttons</label>
                </td>
            </tr>
        </table>
        
        <h2>Advanced Settings</h2>
        <table class="form-table">
            <tr>
                <th scope="row">CDN URL</th>
                <td>
                    <input type="url" id="cdn_url" name="cdn_url" value="<?php echo esc_attr(get_option('sound_buttons_cdn_url', '')); ?>" placeholder="https://your-cdn.com">
                    <label for="cdn_url">URL to use for serving sound files from CDN</label>
                </td>
            </tr>
            <tr>
                <th scope="row">Cache Duration</th>
                <td>
                    <input type="number" id="cache_duration" name="cache_duration" value="<?php echo esc_attr(get_option('sound_buttons_cache_duration', 24)); ?>" min="1" max="168">
                    <label for="cache_duration">Cache duration in hours (1-168)</label>
                </td>
            </tr>
            <tr>
                <th scope="row">Max Upload Size</th>
                <td>
                    <input type="number" id="max_upload_size" name="max_upload_size" value="<?php echo esc_attr(get_option('sound_buttons_max_upload_size', 50)); ?>" min="1" max="1000">
                    <label for="max_upload_size">Maximum upload size in MB</label>
                </td>
            </tr>
        </table>
        
        <?php submit_button('Save Settings', 'primary', 'save_settings'); ?>
    </form>
</div>

<style>
.form-table th {
    width: 200px;
}

.form-table td {
    padding: 15px 10px;
}

.form-table input[type="checkbox"] {
    margin-right: 10px;
}

.form-table select {
    width: 200px;
    padding: 5px;
}
</style>