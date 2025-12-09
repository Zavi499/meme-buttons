<?php
/**
 * Bulk Upload Page for Sound Buttons Manager
 */

// Check if user has proper permissions
if (!current_user_can('manage_options')) {
    wp_die('You do not have sufficient permissions to access this page.');
}

// Get all sound categories for the dropdown
$categories = get_terms(array(
    'taxonomy' => 'sound_category',
    'hide_empty' => false,
));
?>

<div class="wrap">
    <h1>Sound Buttons Bulk Upload</h1>
    
    <div class="bulk-upload-container">
        <div class="upload-method-selector">
            <h2>Upload Method</h2>
            <div class="method-options">
                <label class="method-option active" data-method="csv">
                    <input type="radio" name="upload_method" value="csv" checked>
                    <span class="method-label">CSV + ZIP Files</span>
                </label>
                
                <label class="method-option" data-method="zip">
                    <input type="radio" name="upload_method" value="zip">
                    <span class="method-label">ZIP File Upload</span>
                </label>
                
                <label class="method-option" data-method="folder">
                    <input type="radio" name="upload_method" value="folder">
                    <span class="method-label">FTP Folder Import</span>
                </label>
                
                <label class="method-option" data-method="individual">
                    <input type="radio" name="upload_method" value="individual">
                    <span class="method-label">Individual Files</span>
                </label>
            </div>
        </div>
        
        <form id="bulk-upload-form" method="post" enctype="multipart/form-data">
            <input type="hidden" name="action" value="process_bulk_upload">
            <input type="hidden" name="nonce" value="<?php echo wp_create_nonce('sound_buttons_nonce'); ?>">
            
            <div class="upload-section active" id="csv-upload-section">
                <h3>Upload CSV and ZIP Files</h3>
                
                <div class="form-group">
                    <label for="csv_file">CSV File (with columns: filename, title, category, tags, description)</label>
                    <input type="file" id="csv_file" name="csv_file" accept=".csv">
                </div>
                
                <div class="form-group">
                    <label for="zip_file_csv">ZIP File (containing MP3 files)</label>
                    <input type="file" id="zip_file_csv" name="zip_file" accept=".zip">
                </div>
            </div>
            
            <div class="upload-section" id="zip-upload-section">
                <h3>Upload ZIP File</h3>
                
                <div class="form-group">
                    <label for="zip_file">ZIP File (containing MP3 files)</label>
                    <input type="file" id="zip_file" name="zip_file" accept=".zip">
                </div>
            </div>
            
            <div class="upload-section" id="folder-upload-section">
                <h3>FTP Folder Import</h3>
                
                <div class="form-group">
                    <label for="folder_path">Folder Path (on server)</label>
                    <input type="text" id="folder_path" name="folder_path" placeholder="/path/to/sound/files">
                </div>
                
                <div class="form-group">
                    <label>
                        <input type="checkbox" name="delete_after_import" value="1">
                        Delete files after import
                    </label>
                </div>
            </div>
            
            <div class="upload-section" id="individual-upload-section">
                <h3>Upload Individual Files</h3>
                
                <div class="form-group">
                    <label for="sound_files">MP3 Files</label>
                    <input type="file" id="sound_files" name="sound_files[]" multiple accept=".mp3">
                    <p class="description">Select multiple MP3 files to upload</p>
                </div>
            </div>
            
            <div class="upload-settings">
                <h3>Default Settings</h3>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="default_category">Category</label>
                        <select id="default_category" name="default_category">
                            <option value="">Select Category</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?php echo esc_attr($category->name); ?>">
                                    <?php echo esc_html($category->name); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="post_status">Status</label>
                        <select id="post_status" name="post_status">
                            <option value="publish">Publish</option>
                            <option value="draft">Draft</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>
                        <input type="checkbox" name="generate_thumbnails" value="1" checked>
                        Generate thumbnails
                    </label>
                </div>
                
                <div class="form-group">
                    <label>
                        <input type="checkbox" name="auto_assign_tags" value="1" checked>
                        Auto-assign tags
                    </label>
                </div>
            </div>
            
            <div class="upload-controls">
                <button type="submit" id="start-upload" class="button button-primary">Start Upload</button>
                <button type="button" id="pause-upload" class="button">Pause</button>
                <button type="button" id="cancel-upload" class="button">Cancel</button>
            </div>
        </form>
        
        <div class="upload-progress">
            <h3>Processing Queue</h3>
            <div id="progress-container">
                <div id="progress-bar" class="progress-bar">
                    <div id="progress-fill" class="progress-fill"></div>
                </div>
                <div id="progress-text">Ready to upload</div>
            </div>
            <div id="upload-queue"></div>
        </div>
    </div>
</div>

<style>
.bulk-upload-container {
    max-width: 1000px;
    margin: 20px 0;
}

.method-options {
    display: flex;
    gap: 15px;
    margin: 20px 0;
}

.method-option {
    display: flex;
    align-items: center;
    padding: 15px;
    border: 2px solid #ddd;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.3s ease;
    flex: 1;
    text-align: center;
}

.method-option:hover {
    border-color: #0073aa;
    background-color: #f9f9f9;
}

.method-option.active {
    border-color: #0073aa;
    background-color: #e5f5fa;
}

.method-option input[type="radio"] {
    margin-right: 10px;
}

.upload-section {
    display: none;
    padding: 20px;
    border: 1px solid #ddd;
    border-radius: 8px;
    margin: 20px 0;
    background-color: #f9f9f9;
}

.upload-section.active {
    display: block;
}

.form-row {
    display: flex;
    gap: 20px;
}

.form-group {
    margin-bottom: 15px;
}

.form-group label {
    display: block;
    margin-bottom: 5px;
    font-weight: bold;
}

.form-group input,
.form-group select {
    width: 100%;
    max-width: 400px;
    padding: 8px 12px;
    border: 1px solid #ddd;
    border-radius: 4px;
}

.upload-settings {
    background-color: #fff;
    padding: 20px;
    border: 1px solid #ddd;
    border-radius: 8px;
    margin: 20px 0;
}

.upload-controls {
    text-align: center;
    margin: 30px 0;
}

.upload-controls .button {
    margin: 0 10px;
    padding: 10px 20px;
    font-size: 16px;
}

.progress-bar {
    width: 100%;
    height: 20px;
    background-color: #f0f0f0;
    border-radius: 10px;
    overflow: hidden;
    margin: 10px 0;
}

.progress-fill {
    height: 100%;
    background-color: #0073aa;
    width: 0%;
    transition: width 0.3s ease;
}

#upload-queue {
    margin-top: 20px;
}

.queue-item {
    padding: 10px;
    border-bottom: 1px solid #eee;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.queue-item.status-processing {
    background-color: #e6f7ff;
}

.queue-item.status-complete {
    background-color: #f6ffed;
}

.queue-item.status-error {
    background-color: #fff2f0;
}

.description {
    color: #666;
    font-style: italic;
    margin-top: 5px;
}
</style>

<script>
jQuery(document).ready(function($) {
    // Method selection
    $('.method-option').on('click', function() {
        // Update radio selection
        $(this).find('input[type="radio"]').prop('checked', true);
        
        // Update active class
        $('.method-option').removeClass('active');
        $(this).addClass('active');
        
        // Show corresponding section
        $('.upload-section').removeClass('active');
        var method = $(this).data('method');
        $('#' + method + '-upload-section').addClass('active');
    });
    
    // Form submission
    $('#bulk-upload-form').on('submit', function(e) {
        e.preventDefault();
        
        var formData = new FormData(this);
        var method = $('input[name="upload_method"]:checked').val();
        
        // Add upload method to form data
        formData.append('upload_method', method);
        
        // Show processing message
        $('#progress-text').text('Processing...');
        
        // Submit the form via AJAX
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    $('#progress-text').text(response.message);
                    $('#progress-fill').css('width', '100%');
                    
                    // Show success message
                    alert(response.message);
                } else {
                    $('#progress-text').text('Error: ' + response.message);
                    
                    // Show error message
                    alert('Error: ' + response.message);
                }
            },
            error: function() {
                $('#progress-text').text('An error occurred during upload');
                alert('An error occurred during upload');
            }
        });
    });
    
    // Update progress bar (simulated)
    function updateProgress(percent, text) {
        $('#progress-fill').css('width', percent + '%');
        $('#progress-text').text(text);
    }
    
    // Simulate progress for demo purposes
    $('#start-upload').on('click', function() {
        var progress = 0;
        var interval = setInterval(function() {
            progress += 10;
            updateProgress(progress, 'Processing... ' + progress + '%');
            
            if (progress >= 100) {
                clearInterval(interval);
                updateProgress(100, 'Upload completed!');
            }
        }, 500);
    });
});
</script>