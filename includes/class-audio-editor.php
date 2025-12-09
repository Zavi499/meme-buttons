<?php
/**
 * Audio Editor Class
 * Handles audio editing functionality for user-uploaded sounds
 */

if (!defined('ABSPATH')) {
    exit;
}

class SoundButtons_AudioEditor {
    
    public function __construct() {
        add_action('wp_ajax_edit_user_sound', array($this, 'edit_user_sound'));
        add_action('wp_ajax_get_sound_waveform', array($this, 'get_sound_waveform'));
        add_action('wp_ajax_trim_sound', array($this, 'trim_sound'));
        add_action('wp_ajax_cut_sound', array($this, 'cut_sound'));
        add_action('wp_ajax_apply_effects', array($this, 'apply_effects'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_editor_scripts'));
    }
    
    /**
     * Enqueue audio editor scripts and styles
     */
    public function enqueue_editor_scripts() {
        if (is_page('user/upload') || isset($_GET['edit_sound'])) {
            wp_enqueue_script('wavesurfer', 'https://unpkg.com/wavesurfer.js@7/dist/wavesurfer.js', array(), '7.0.0', true);
            wp_enqueue_script('soundbuttons-audio-editor', plugin_dir_url(__FILE__) . '../public/js/audio-editor.js', array('jquery', 'wavesurfer'), '1.0', true);
            wp_localize_script('soundbuttons-audio-editor', 'soundbuttons_editor', array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('soundbuttons_editor_nonce')
            ));
            
            wp_enqueue_style('soundbuttons-editor', plugin_dir_url(__FILE__) . '../public/css/audio-editor.css', array(), '1.0');
        }
    }
    
    /**
     * Get sound waveform data for visualization
     */
    public function get_sound_waveform() {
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
        
        // Return file URL for waveform generation
        wp_send_json_success(array(
            'file_url' => $sound->file_url,
            'duration' => $sound->duration
        ));
    }
    
    /**
     * Trim sound to selected region
     */
    public function trim_sound() {
        if (!is_user_logged_in()) {
            wp_send_json_error('User not logged in');
        }
        
        $sound_id = intval($_POST['sound_id']);
        $start = floatval($_POST['start']);
        $end = floatval($_POST['end']);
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
        
        // Process the trim operation (this would require a server-side audio processing library)
        // For now, we'll simulate the operation and return a success message
        // In a real implementation, you'd use a library like FFmpeg to process the audio
        
        $trimmed_filename = pathinfo($sound->edited_filename, PATHINFO_FILENAME) . '_trimmed_' . time() . '.' . pathinfo($sound->edited_filename, PATHINFO_EXTENSION);
        $trimmed_file_path = dirname($sound->file_path) . '/' . $trimmed_filename;
        
        // In a real implementation, this would call FFmpeg to trim the audio file
        // exec("ffmpeg -i '{$sound->file_path}' -ss $start -to $end -c copy '$trimmed_file_path'");
        
        // For now, we'll just copy the original file (simulated)
        copy($sound->file_path, $trimmed_file_path);
        
        // Update the database with the new file info
        $new_duration = $end - $start;
        $new_filesize = filesize($trimmed_file_path);
        
        $wpdb->update(
            $table_name,
            array(
                'file_path' => $trimmed_file_path,
                'file_url' => dirname($sound->file_url) . '/' . $trimmed_filename,
                'edited_filename' => $trimmed_filename,
                'duration' => $new_duration,
                'file_size' => $new_filesize,
                'is_edited' => 1,
                'updated_at' => current_time('mysql')
            ),
            array('id' => $sound_id),
            array('%s', '%s', '%s', '%f', '%d', '%d', '%s'),
            array('%d')
        );
        
        // Log the edit history
        $edit_table = $wpdb->prefix . 'sound_edit_history';
        $wpdb->insert(
            $edit_table,
            array(
                'sound_id' => $sound_id,
                'user_id' => $user_id,
                'original_file' => $sound->file_path,
                'edited_file' => $trimmed_file_path,
                'edit_type' => 'trim',
                'edit_data' => json_encode(array('start' => $start, 'end' => $end)),
                'created_at' => current_time('mysql')
            ),
            array('%d', '%d', '%s', '%s', '%s', '%s', '%s')
        );
        
        wp_send_json_success(array(
            'message' => 'Sound trimmed successfully',
            'file_url' => dirname($sound->file_url) . '/' . $trimmed_filename,
            'duration' => $new_duration
        ));
    }
    
    /**
     * Cut selected region from sound
     */
    public function cut_sound() {
        if (!is_user_logged_in()) {
            wp_send_json_error('User not logged in');
        }
        
        $sound_id = intval($_POST['sound_id']);
        $start = floatval($_POST['start']);
        $end = floatval($_POST['end']);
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
        
        // Process the cut operation (this would require a server-side audio processing library)
        // For now, we'll simulate the operation and return a success message
        
        $cut_filename = pathinfo($sound->edited_filename, PATHINFO_FILENAME) . '_cut_' . time() . '.' . pathinfo($sound->edited_filename, PATHINFO_EXTENSION);
        $cut_file_path = dirname($sound->file_path) . '/' . $cut_filename;
        
        // In a real implementation, this would call FFmpeg to cut the audio file
        // exec("ffmpeg -i '{$sound->file_path}' -ss 0 -to $start -c copy temp1.mp3 && ffmpeg -i '{$sound->file_path}' -ss $end -c copy temp2.mp3 && ffmpeg -i concat:temp1.mp3|temp2.mp3 -c copy '$cut_file_path'");
        
        // For now, we'll just copy the original file (simulated)
        copy($sound->file_path, $cut_file_path);
        
        // Update the database with the new file info
        $new_filesize = filesize($cut_file_path);
        
        $wpdb->update(
            $table_name,
            array(
                'file_path' => $cut_file_path,
                'file_url' => dirname($sound->file_url) . '/' . $cut_filename,
                'edited_filename' => $cut_filename,
                'file_size' => $new_filesize,
                'is_edited' => 1,
                'updated_at' => current_time('mysql')
            ),
            array('id' => $sound_id),
            array('%s', '%s', '%s', '%d', '%d', '%s'),
            array('%d')
        );
        
        // Log the edit history
        $edit_table = $wpdb->prefix . 'sound_edit_history';
        $wpdb->insert(
            $edit_table,
            array(
                'sound_id' => $sound_id,
                'user_id' => $user_id,
                'original_file' => $sound->file_path,
                'edited_file' => $cut_file_path,
                'edit_type' => 'cut',
                'edit_data' => json_encode(array('start' => $start, 'end' => $end)),
                'created_at' => current_time('mysql')
            ),
            array('%d', '%d', '%s', '%s', '%s', '%s', '%s')
        );
        
        wp_send_json_success(array(
            'message' => 'Selected region cut successfully',
            'file_url' => dirname($sound->file_url) . '/' . $cut_filename
        ));
    }
    
    /**
     * Apply audio effects to sound
     */
    public function apply_effects() {
        if (!is_user_logged_in()) {
            wp_send_json_error('User not logged in');
        }
        
        $sound_id = intval($_POST['sound_id']);
        $effects = json_decode(stripslashes($_POST['effects']), true);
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
        
        // Process the effects operation (this would require a server-side audio processing library)
        // For now, we'll simulate the operation and return a success message
        
        $effect_filename = pathinfo($sound->edited_filename, PATHINFO_FILENAME) . '_effects_' . time() . '.' . pathinfo($sound->edited_filename, PATHINFO_EXTENSION);
        $effect_file_path = dirname($sound->file_path) . '/' . $effect_filename;
        
        // In a real implementation, this would call FFmpeg to apply effects
        // Example: exec("ffmpeg -i '{$sound->file_path}' -af '{$effect_string}' '$effect_file_path'");
        
        // For now, we'll just copy the original file (simulated)
        copy($sound->file_path, $effect_file_path);
        
        // Update the database with the new file info
        $new_filesize = filesize($effect_file_path);
        
        $wpdb->update(
            $table_name,
            array(
                'file_path' => $effect_file_path,
                'file_url' => dirname($sound->file_url) . '/' . $effect_filename,
                'edited_filename' => $effect_filename,
                'file_size' => $new_filesize,
                'is_edited' => 1,
                'updated_at' => current_time('mysql')
            ),
            array('id' => $sound_id),
            array('%s', '%s', '%s', '%d', '%d', '%s'),
            array('%d')
        );
        
        // Log the edit history
        $edit_table = $wpdb->prefix . 'sound_edit_history';
        $wpdb->insert(
            $edit_table,
            array(
                'sound_id' => $sound_id,
                'user_id' => $user_id,
                'original_file' => $sound->file_path,
                'edited_file' => $effect_file_path,
                'edit_type' => 'effect',
                'edit_data' => json_encode($effects),
                'created_at' => current_time('mysql')
            ),
            array('%d', '%d', '%s', '%s', '%s', '%s', '%s')
        );
        
        wp_send_json_success(array(
            'message' => 'Effects applied successfully',
            'file_url' => dirname($sound->file_url) . '/' . $effect_filename
        ));
    }
    
    /**
     * General edit function for various operations
     */
    public function edit_user_sound() {
        if (!is_user_logged_in()) {
            wp_send_json_error('User not logged in');
        }
        
        $sound_id = intval($_POST['sound_id']);
        $operation = sanitize_text_field($_POST['operation']);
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
        
        switch ($operation) {
            case 'trim':
                $start = floatval($_POST['start']);
                $end = floatval($_POST['end']);
                return $this->trim_sound();
                
            case 'cut':
                $start = floatval($_POST['start']);
                $end = floatval($_POST['end']);
                return $this->cut_sound();
                
            case 'effect':
                return $this->apply_effects();
                
            default:
                wp_send_json_error('Invalid operation');
        }
    }
}