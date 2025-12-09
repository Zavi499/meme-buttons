<?php
/**
 * Category-based Sound Upload Template
 * Frontend interface for category-based sound uploads
 */
if (!is_user_logged_in()) {
    wp_redirect(wp_login_url(get_permalink()));
    exit;
}

get_header();
?>

<div class="category-upload-container">
    <div class="container">
        <h1>CATEGORY-BASED BULK UPLOAD</h1>
        
        <div class="category-selection">
            <h3>Select Category:</h3>
            <div class="category-checkboxes">
                <?php
                $categories = get_terms(array(
                    'taxonomy' => 'sound_category',
                    'hide_empty' => false,
                ));
                
                foreach ($categories as $category) {
                    echo '<div class="category-checkbox">';
                    echo '<label>';
                    echo '<input type="checkbox" name="selected_categories[]" value="' . $category->term_id . '"> ';
                    echo esc_html($category->name);
                    echo '</label>';
                    echo '</div>';
                }
                ?>
                
                <div class="category-checkbox">
                    <label>
                        <input type="checkbox" id="create-new-category" name="create_new_category"> 
                        Create New Category: <input type="text" name="new_category_name" id="new-category-input" placeholder="Enter category name" disabled>
                    </label>
                </div>
            </div>
        </div>
        
        <div class="upload-sections">
            <?php foreach ($categories as $category): ?>
            <div class="category-upload-section" id="category-<?php echo $category->term_id; ?>" style="display: none;">
                <h4><?php echo esc_html($category->name); ?></h4>
                
                <div class="upload-area" data-category="<?php echo $category->term_id; ?>">
                    <div class="upload-icon">📁</div>
                    <p class="upload-text">Drop files here or click to browse</p>
                    <p class="supported-formats">Supported: MP3, WAV, OGG (Max: 50MB per file)</p>
                    <input type="file" class="file-input" accept=".mp3,.wav,.ogg,.m4a" multiple style="display: none;">
                </div>
                
                <div class="file-list" id="file-list-<?php echo $category->term_id; ?>">
                    <h5>Files to upload (0):</h5>
                    <div class="file-items"></div>
                    <button class="show-all-btn">Show all files...</button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <div class="upload-options">
            <div class="form-group">
                <label>
                    <input type="checkbox" name="auto_assign_subcategories"> Auto-assign subcategories
                </label>
            </div>
            
            <div class="form-group">
                <label>
                    <input type="radio" name="page_type" value="individual" checked> Create one page per sound
                </label>
                <label>
                    <input type="radio" name="page_type" value="grouped"> Create grouped page (soundboard)
                </label>
            </div>
            
            <button class="upload-btn" id="upload-all-btn">Upload to Selected Categories</button>
        </div>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    // Enable new category input when checkbox is checked
    $('#create-new-category').on('change', function() {
        $('#new-category-input').prop('disabled', !this.checked);
    });
    
    // Show category upload sections when category is selected
    $('input[name="selected_categories[]"]').on('change', function() {
        const categoryId = $(this).val();
        const section = $('#category-' + categoryId);
        
        if (this.checked) {
            section.show();
        } else {
            section.hide();
        }
    });
    
    // Handle drag and drop for upload areas
    $('.upload-area').on('dragover', function(e) {
        e.preventDefault();
        $(this).addClass('dragover');
    });
    
    $('.upload-area').on('dragleave', function(e) {
        e.preventDefault();
        $(this).removeClass('dragover');
    });
    
    $('.upload-area').on('drop', function(e) {
        e.preventDefault();
        $(this).removeClass('dragover');
        
        const categoryId = $(this).data('category');
        const files = e.originalEvent.dataTransfer.files;
        
        handleFiles(files, categoryId);
    });
    
    // Handle click on upload area
    $('.upload-area').on('click', function() {
        const categoryId = $(this).data('category');
        const fileInput = $(this).find('.file-input');
        
        fileInput.data('category', categoryId);
        fileInput.trigger('click');
    });
    
    // Handle file selection
    $(document).on('change', '.file-input', function() {
        const categoryId = $(this).data('category');
        const files = this.files;
        
        handleFiles(files, categoryId);
    });
    
    function handleFiles(files, categoryId) {
        const fileList = $('#file-list-' + categoryId + ' .file-items');
        const showAllBtn = $('#file-list-' + categoryId + ' .show-all-btn');
        
        for (let i = 0; i < files.length; i++) {
            const file = files[i];
            
            // Validate file type
            const allowedTypes = ['audio/mp3', 'audio/mpeg', 'audio/wav', 'audio/ogg', 'audio/x-m4a'];
            if (!allowedTypes.includes(file.type)) {
                alert('Invalid file type: ' + file.name);
                continue;
            }
            
            // Validate file size (50MB max)
            if (file.size > 50 * 1024 * 1024) {
                alert('File too large (max 50MB): ' + file.name);
                continue;
            }
            
            const fileName = file.name;
            const category = $('#category-' + categoryId + ' h4').text();
            
            const fileItem = $(`
                <div class="file-item">
                    <span class="file-icon">🎵</span>
                    <span class="file-name">${fileName}</span>
                    <span class="file-category">${category}</span>
                    <span class="file-status">Ready</span>
                    <button class="remove-file-btn">×</button>
                </div>
            `);
            
            fileList.append(fileItem);
        }
        
        // Update file count
        updateFileCount(categoryId);
    }
    
    function updateFileCount(categoryId) {
        const count = $('#file-list-' + categoryId + ' .file-item').length;
        $('#file-list-' + categoryId + ' h5').text(`Files to upload (${count}):`);
    }
    
    // Handle remove file
    $(document).on('click', '.remove-file-btn', function() {
        $(this).closest('.file-item').remove();
        
        const categoryId = $(this).closest('.category-upload-section').attr('id').replace('category-', '');
        updateFileCount(categoryId);
    });
    
    // Handle upload all button
    $('#upload-all-btn').on('click', function() {
        const selectedCategories = $('input[name="selected_categories[]"]:checked').map(function() {
            return this.value;
        }).get();
        
        if (selectedCategories.length === 0) {
            alert('Please select at least one category');
            return;
        }
        
        // Collect all files from selected categories
        let hasFiles = false;
        selectedCategories.forEach(function(catId) {
            if ($('#file-list-' + catId + ' .file-item').length > 0) {
                hasFiles = true;
            }
        });
        
        if (!hasFiles) {
            alert('Please add files to at least one selected category');
            return;
        }
        
        // Perform upload
        performUpload(selectedCategories);
    });
    
    function performUpload(selectedCategories) {
        let totalFiles = 0;
        let uploadedFiles = 0;
        
        // Count total files to upload
        selectedCategories.forEach(function(catId) {
            totalFiles += $('#file-list-' + catId + ' .file-item').length;
        });
        
        if (totalFiles === 0) {
            alert('No files to upload');
            return;
        }
        
        // Process each category
        selectedCategories.forEach(function(catId) {
            const files = $('#file-list-' + catId + ' .file-item');
            
            files.each(function() {
                const fileName = $(this).find('.file-name').text();
                const fileItem = $(this);
                
                // Simulate upload progress
                fileItem.find('.file-status').text('Uploading...');
                
                // In a real implementation, you would use AJAX to upload the file
                setTimeout(function() {
                    fileItem.find('.file-status').text('✓ Uploaded');
                    uploadedFiles++;
                    
                    if (uploadedFiles === totalFiles) {
                        alert('All files uploaded successfully!');
                    }
                }, 1000);
            });
        });
    }
});
</script>

<style>
.category-upload-container {
    background: white;
    border-radius: 12px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
    padding: 30px;
    margin: 20px auto;
    max-width: 1200px;
}

.category-selection {
    margin-bottom: 30px;
    padding: 20px;
    background: #f8f9fa;
    border-radius: 8px;
}

.category-checkboxes {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
    gap: 15px;
    margin-top: 15px;
}

.category-checkbox {
    display: flex;
    align-items: center;
    gap: 10px;
}

.category-checkbox input[type="text"] {
    margin-left: 10px;
    padding: 5px 10px;
    border: 1px solid #ddd;
    border-radius: 4px;
}

.upload-sections {
    margin-bottom: 30px;
}

.category-upload-section {
    margin-bottom: 30px;
    padding: 20px;
    border: 1px solid #e1e8ed;
    border-radius: 8px;
}

.upload-area {
    border: 2px dashed #e1e8ed;
    border-radius: 8px;
    padding: 40px 20px;
    text-align: center;
    margin: 20px 0;
    transition: border-color 0.3s;
    cursor: pointer;
}

.upload-area:hover, .upload-area.dragover {
    border-color: #3498db;
    background-color: #f8f9fa;
}

.upload-icon {
    font-size: 48px;
    color: #bdc3c7;
    margin-bottom: 15px;
}

.upload-text {
    color: #7f8c8d;
    margin-bottom: 15px;
    font-size: 18px;
}

.supported-formats {
    color: #95a5a6;
    font-size: 14px;
}

.file-list {
    margin-top: 20px;
}

.file-items {
    max-height: 300px;
    overflow-y: auto;
    margin-bottom: 10px;
}

.file-item {
    display: flex;
    align-items: center;
    padding: 10px;
    border: 1px solid #e1e8ed;
    border-radius: 6px;
    margin-bottom: 5px;
    background: #f8f9fa;
}

.file-icon {
    margin-right: 10px;
    font-size: 18px;
}

.file-name {
    flex: 1;
    font-weight: 500;
}

.file-category {
    background: #3498db;
    color: white;
    padding: 3px 8px;
    border-radius: 4px;
    font-size: 12px;
    margin: 0 10px;
}

.file-status {
    background: #2ecc71;
    color: white;
    padding: 3px 8px;
    border-radius: 4px;
    font-size: 12px;
    margin-right: 10px;
}

.remove-file-btn {
    background: #e74c3c;
    color: white;
    border: none;
    border-radius: 50%;
    width: 25px;
    height: 25px;
    cursor: pointer;
    font-size: 16px;
}

.show-all-btn {
    background: #95a5a6;
    color: white;
    border: none;
    padding: 8px 15px;
    border-radius: 6px;
    cursor: pointer;
}

.upload-options {
    padding: 20px;
    background: #f8f9fa;
    border-radius: 8px;
}

.form-group {
    margin-bottom: 15px;
}

.form-group label {
    display: flex;
    align-items: center;
    gap: 10px;
    font-weight: 500;
    color: #2c3e50;
}

.upload-btn {
    background: #3498db;
    color: white;
    border: none;
    padding: 12px 25px;
    border-radius: 8px;
    font-size: 16px;
    cursor: pointer;
    transition: background 0.3s;
}

.upload-btn:hover {
    background: #2980b9;
}
</style>

<?php
get_footer();
?>