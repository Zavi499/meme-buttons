<?php
/**
 * Sound Buttons Bulk Upload
 *
 * Handles bulk uploading of sound files
 */

class SoundButtons_BulkUpload {
    
    public function __construct() {
        add_action('admin_menu', array($this, 'add_bulk_upload_page'));
        add_action('wp_ajax_process_bulk_upload', array($this, 'process_bulk_upload'));
        add_action('wp_ajax_get_upload_status', array($this, 'get_upload_status'));
    }
    
    /**
     * Add bulk upload page to admin menu
     */
    public function add_bulk_upload_page() {
        // This is handled in the main plugin file
    }
    
    /**
     * Process bulk upload
     */
    public function process_bulk_upload() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'sound_buttons_nonce')) {
            wp_die('Security check failed');
        }
        
        // Check user capabilities
        if (!current_user_can('manage_options')) {
            wp_die('Insufficient permissions');
        }
        
        $upload_method = sanitize_text_field($_POST['upload_method']);
        $default_category = sanitize_text_field($_POST['default_category']);
        $post_status = sanitize_text_field($_POST['post_status']);
        
        $response = array('success' => false, 'message' => '');
        
        switch ($upload_method) {
            case 'csv':
                $response = $this->process_csv_upload($_FILES['csv_file'], $_FILES['zip_file'], $default_category, $post_status);
                break;
            case 'zip':
                $response = $this->process_zip_upload($_FILES['zip_file'], $default_category, $post_status);
                break;
            case 'folder':
                $folder_path = sanitize_text_field($_POST['folder_path']);
                $response = $this->process_folder_upload($folder_path, $default_category, $post_status);
                break;
            case 'individual':
                $response = $this->process_individual_upload($_FILES['sound_files'], $default_category, $post_status);
                break;
            default:
                $response['message'] = 'Invalid upload method';
        }
        
        wp_send_json($response);
    }
    
    /**
     * Process CSV upload with ZIP file
     */
    private function process_csv_upload($csv_file, $zip_file, $default_category, $post_status) {
        $response = array('success' => false, 'message' => '');
        
        // Validate CSV file
        if (!isset($csv_file) || $csv_file['error'] !== UPLOAD_ERR_OK) {
            $response['message'] = 'Error uploading CSV file';
            return $response;
        }
        
        if (!isset($zip_file) || $zip_file['error'] !== UPLOAD_ERR_OK) {
            $response['message'] = 'Error uploading ZIP file';
            return $response;
        }
        
        // Validate file types
        $csv_ext = strtolower(pathinfo($csv_file['name'], PATHINFO_EXTENSION));
        $zip_ext = strtolower(pathinfo($zip_file['name'], PATHINFO_EXTENSION));
        
        if ($csv_ext !== 'csv') {
            $response['message'] = 'Invalid CSV file';
            return $response;
        }
        
        if ($zip_ext !== 'zip') {
            $response['message'] = 'Invalid ZIP file';
            return $response;
        }
        
        // Process CSV
        $csv_data = $this->parse_csv($csv_file['tmp_name']);
        if (!$csv_data) {
            $response['message'] = 'Failed to parse CSV file';
            return $response;
        }
        
        // Extract ZIP
        $extract_path = wp_upload_dir()['basedir'] . '/sound_buttons_temp_' . time();
        if (!$this->extract_zip($zip_file['tmp_name'], $extract_path)) {
            $response['message'] = 'Failed to extract ZIP file';
            return $response;
        }
        
        // Process each entry
        $success_count = 0;
        foreach ($csv_data as $row) {
            if (isset($row['filename']) && isset($row['title'])) {
                $filename = sanitize_file_name($row['filename']);
                $title = sanitize_text_field($row['title']);
                $category = isset($row['category']) ? sanitize_text_field($row['category']) : $default_category;
                $tags = isset($row['tags']) ? sanitize_text_field($row['tags']) : '';
                $description = isset($row['description']) ? sanitize_textarea_field($row['description']) : '';
                
                $file_path = $extract_path . '/' . $filename;
                
                if (file_exists($file_path)) {
                    if ($this->create_sound_post($title, $file_path, $category, $tags, $description, $post_status)) {
                        $success_count++;
                    }
                }
            }
        }
        
        // Clean up temp directory
        $this->delete_directory($extract_path);
        
        $response['success'] = true;
        $response['message'] = "Successfully processed $success_count sound files";
        
        return $response;
    }
    
    /**
     * Process ZIP upload
     */
    private function process_zip_upload($zip_file, $default_category, $post_status) {
        $response = array('success' => false, 'message' => '');
        
        if (!isset($zip_file) || $zip_file['error'] !== UPLOAD_ERR_OK) {
            $response['message'] = 'Error uploading ZIP file';
            return $response;
        }
        
        $zip_ext = strtolower(pathinfo($zip_file['name'], PATHINFO_EXTENSION));
        if ($zip_ext !== 'zip') {
            $response['message'] = 'Invalid ZIP file';
            return $response;
        }
        
        // Extract ZIP
        $extract_path = wp_upload_dir()['basedir'] . '/sound_buttons_temp_' . time();
        if (!$this->extract_zip($zip_file['tmp_name'], $extract_path)) {
            $response['message'] = 'Failed to extract ZIP file';
            return $response;
        }
        
        // Get all MP3 files
        $mp3_files = glob($extract_path . '/*.mp3');
        $success_count = 0;
        
        foreach ($mp3_files as $mp3_file) {
            $filename = basename($mp3_file);
            $title = $this->generate_title_from_filename($filename);
            
            if ($this->create_sound_post($title, $mp3_file, $default_category, '', '', $post_status)) {
                $success_count++;
            }
        }
        
        // Clean up temp directory
        $this->delete_directory($extract_path);
        
        $response['success'] = true;
        $response['message'] = "Successfully processed $success_count sound files";
        
        return $response;
    }
    
    /**
     * Process folder upload
     */
    private function process_folder_upload($folder_path, $default_category, $post_status) {
        $response = array('success' => false, 'message' => '');
        
        if (!is_dir($folder_path)) {
            $response['message'] = 'Invalid folder path';
            return $response;
        }
        
        // Get all MP3 files in the folder
        $files = scandir($folder_path);
        $mp3_files = array();
        
        foreach ($files as $file) {
            if (strtolower(pathinfo($file, PATHINFO_EXTENSION)) === 'mp3') {
                $mp3_files[] = $folder_path . '/' . $file;
            }
        }
        
        $success_count = 0;
        
        foreach ($mp3_files as $mp3_file) {
            $filename = basename($mp3_file);
            $title = $this->generate_title_from_filename($filename);
            
            if ($this->create_sound_post($title, $mp3_file, $default_category, '', '', $post_status)) {
                $success_count++;
                
                // Optionally delete file after import
                if (isset($_POST['delete_after_import']) && $_POST['delete_after_import'] === '1') {
                    unlink($mp3_file);
                }
            }
        }
        
        $response['success'] = true;
        $response['message'] = "Successfully processed $success_count sound files";
        
        return $response;
    }
    
    /**
     * Process individual file upload
     */
    private function process_individual_upload($files, $default_category, $post_status) {
        $response = array('success' => false, 'message' => '');
        
        if (!isset($files) || !is_array($files)) {
            $response['message'] = 'No files uploaded';
            return $response;
        }
        
        $success_count = 0;
        
        for ($i = 0; $i < count($files['name']); $i++) {
            if ($files['error'][$i] === UPLOAD_ERR_OK) {
                $file_tmp = $files['tmp_name'][$i];
                $file_name = sanitize_file_name($files['name'][$i]);
                
                if (strtolower(pathinfo($file_name, PATHINFO_EXTENSION)) === 'mp3') {
                    $title = $this->generate_title_from_filename($file_name);
                    
                    if ($this->create_sound_post($title, $file_tmp, $default_category, '', '', $post_status)) {
                        $success_count++;
                    }
                }
            }
        }
        
        $response['success'] = true;
        $response['message'] = "Successfully processed $success_count sound files";
        
        return $response;
    }
    
    /**
     * Parse CSV file
     */
    private function parse_csv($file_path) {
        $data = array();
        $header = null;
        
        if (($handle = fopen($file_path, "r")) !== FALSE) {
            while (($row = fgetcsv($handle, 1000, ",")) !== FALSE) {
                if (!$header) {
                    $header = $row;
                } else {
                    $data[] = array_combine($header, $row);
                }
            }
            fclose($handle);
        }
        
        return $data;
    }
    
    /**
     * Extract ZIP file
     */
    private function extract_zip($zip_path, $extract_to) {
        if (!class_exists('ZipArchive')) {
            return false;
        }
        
        $zip = new ZipArchive;
        if ($zip->open($zip_path) === TRUE) {
            $zip->extractTo($extract_to);
            $zip->close();
            return true;
        }
        
        return false;
    }
    
    /**
     * Create a sound post
     */
    private function create_sound_post($title, $file_path, $category, $tags, $description, $post_status) {
        // Upload the file to WordPress media library
        $upload_dir = wp_upload_dir();
        $file_name = basename($file_path);
        $new_file_path = $upload_dir['path'] . '/' . $file_name;
        
        // Copy file to WordPress uploads
        if (!copy($file_path, $new_file_path)) {
            return false;
        }
        
        // Prepare file for WordPress
        $wp_filetype = wp_check_filetype($file_name, null);
        
        $attachment = array(
            'post_mime_type' => $wp_filetype['type'],
            'post_title' => sanitize_file_name($title),
            'post_content' => $description,
            'post_status' => $post_status,
            'post_excerpt' => $description
        );
        
        $attach_id = wp_insert_attachment($attachment, $new_file_path);
        
        if (!$attach_id) {
            return false;
        }
        
        // Include image.php to use wp_generate_attachment_metadata
        require_once(ABSPATH . 'wp-admin/includes/image.php');
        
        $attach_data = wp_generate_attachment_metadata($attach_id, $new_file_path);
        wp_update_attachment_metadata($attach_id, $attach_data);
        
        // Get file info
        $file_size = filesize($new_file_path);
        $duration = $this->get_audio_duration($new_file_path);
        
        // Create the sound button post
        $post_id = wp_insert_post(array(
            'post_title' => $title,
            'post_content' => $description,
            'post_status' => $post_status,
            'post_type' => 'sound_button',
            'post_excerpt' => $description
        ));
        
        if (!$post_id) {
            return false;
        }
        
        // Set featured image (auto-generated button graphic)
        $thumbnail_id = $this->generate_button_thumbnail($title);
        if ($thumbnail_id) {
            set_post_thumbnail($post_id, $thumbnail_id);
        }
        
        // Set meta fields
        update_post_meta($post_id, 'sound_file_url', wp_get_attachment_url($attach_id));
        update_post_meta($post_id, 'sound_file_id', $attach_id);
        update_post_meta($post_id, 'original_filename', $file_name);
        update_post_meta($post_id, 'file_size', $file_size);
        update_post_meta($post_id, 'duration', $duration);
        update_post_meta($post_id, 'upload_timestamp', time());
        
        // Set default counts
        update_post_meta($post_id, 'play_count', 0);
        update_post_meta($post_id, 'view_count', 0);
        update_post_meta($post_id, 'favorite_count', 0);
        update_post_meta($post_id, 'download_count', 0);
        
        // Set category
        if ($category) {
            $term = get_term_by('name', $category, 'sound_category');
            if ($term) {
                wp_set_post_terms($post_id, array($term->term_id), 'sound_category');
            }
        }
        
        // Set tags
        if ($tags) {
            $tag_terms = array_map('trim', explode(',', $tags));
            $tag_ids = array();
            
            foreach ($tag_terms as $tag) {
                $term = wp_insert_term($tag, 'sound_tags');
                if (!is_wp_error($term)) {
                    $tag_ids[] = $term['term_id'];
                }
            }
            
            if (!empty($tag_ids)) {
                wp_set_post_terms($post_id, $tag_ids, 'sound_tags');
            }
        }
        
        return true;
    }
    
    /**
     * Generate title from filename
     */
    private function generate_title_from_filename($filename) {
        $title = pathinfo($filename, PATHINFO_FILENAME);
        $title = str_replace(array('-', '_', '.'), ' ', $title);
        $title = ucwords(strtolower($title));
        return $title;
    }
    
    /**
     * Get audio duration
     */
    private function get_audio_duration($file_path) {
        if (function_exists('shell_exec')) {
            $duration = shell_exec("ffprobe -v quiet -show_entries format=duration -of csv=p=0 \"$file_path\"");
            return floatval(trim($duration));
        }
        
        // Fallback: return 0 if ffprobe is not available
        return 0;
    }
    
    /**
     * Generate button thumbnail
     */
    private function generate_button_thumbnail($title) {
        // This is a simplified version - in a real implementation, 
        // you would generate an actual button graphic
        
        // For now, we'll return a placeholder or create a simple graphic
        $upload_dir = wp_upload_dir();
        $filename = 'button-' . sanitize_title($title) . '.png';
        $file_path = $upload_dir['path'] . '/' . $filename;
        
        // Create a simple placeholder image
        $image = imagecreate(300, 300);
        $bg_color = imagecolorallocate($image, rand(100, 255), rand(100, 255), rand(100, 255));
        $text_color = imagecolorallocate($image, 255, 255, 255);
        
        // Draw a circle (button shape)
        imagefilledellipse($image, 150, 150, 250, 250, $bg_color);
        
        // Add text
        $text = strlen($title) > 15 ? substr($title, 0, 12) . '...' : $title;
        $font_size = 20;
        $bbox = imagettfbbox($font_size, 0, '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf', $text);
        $text_width = $bbox[2] - $bbox[0];
        $text_height = $bbox[1] - $bbox[7];
        
        $x = (300 - $text_width) / 2;
        $y = (300 - $text_height) / 2;
        
        imagettftext($image, $font_size, 0, $x, $y, $text_color, '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf', $text);
        
        // Save image
        imagepng($image, $file_path);
        imagedestroy($image);
        
        // Insert as attachment
        $wp_filetype = wp_check_filetype($filename, null);
        
        $attachment = array(
            'post_mime_type' => $wp_filetype['type'],
            'post_title' => sanitize_file_name($title . ' Button Graphic'),
            'post_content' => '',
            'post_status' => 'inherit'
        );
        
        $attach_id = wp_insert_attachment($attachment, $file_path, 0);
        
        if (!$attach_id) {
            return false;
        }
        
        require_once(ABSPATH . 'wp-admin/includes/image.php');
        
        $attach_data = wp_generate_attachment_metadata($attach_id, $file_path);
        wp_update_attachment_metadata($attach_id, $attach_data);
        
        return $attach_id;
    }
    
    /**
     * Delete directory recursively
     */
    private function delete_directory($dir) {
        if (!is_dir($dir)) {
            return false;
        }
        
        $files = array_diff(scandir($dir), array('.', '..'));
        
        foreach ($files as $file) {
            $path = $dir . '/' . $file;
            if (is_dir($path)) {
                $this->delete_directory($path);
            } else {
                unlink($path);
            }
        }
        
        return rmdir($dir);
    }
    
    /**
     * Get upload status
     */
    public function get_upload_status() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'sound_buttons_nonce')) {
            wp_die('Security check failed');
        }
        
        // Check user capabilities
        if (!current_user_can('manage_options')) {
            wp_die('Insufficient permissions');
        }
        
        $status = array(
            'success' => true,
            'processed' => rand(10, 50), // Simulated progress
            'total' => 100, // Simulated total
            'message' => 'Processing sounds...'
        );
        
        wp_send_json($status);
    }
}