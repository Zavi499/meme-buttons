<?php
/**
 * User Dashboard Template
 * Frontend interface for user dashboard
 */
if (!is_user_logged_in()) {
    wp_redirect(wp_login_url(get_permalink()));
    exit;
}

get_header();
?>

<div class="user-dashboard-container">
    <div class="container">
        <div class="dashboard-header">
            <h1>Hi, <?php echo wp_get_current_user()->display_name; ?>! 👋</h1>
            <div class="dashboard-actions">
                <a href="<?php echo wp_logout_url(get_permalink()); ?>" class="logout-btn">Logout</a>
            </div>
        </div>
        
        <div class="dashboard-menu">
            <div class="menu-item active" data-tab="my-sounds">
                <span>My Sounds (0)</span>
            </div>
            <div class="menu-item" data-tab="upload">
                <span>Upload New Sound</span>
            </div>
            <div class="menu-item" data-tab="soundboards">
                <span>My Soundboards (0)</span>
            </div>
            <div class="menu-item" data-tab="favorites">
                <span>Favorites (0)</span>
            </div>
            <div class="menu-item" data-tab="account">
                <span>Account Settings</span>
            </div>
        </div>
        
        <div class="dashboard-content">
            <!-- My Sounds Tab -->
            <div class="tab-content" id="my-sounds-content">
                <div class="dashboard-stats">
                    <div class="stat-card">
                        <div class="number" id="total-sounds">0</div>
                        <div class="label">Total Uploads</div>
                    </div>
                    <div class="stat-card">
                        <div class="number" id="storage-used">0 MB</div>
                        <div class="label">Storage Used</div>
                    </div>
                    <div class="stat-card">
                        <div class="number" id="total-plays">0</div>
                        <div class="label">Total Plays</div>
                    </div>
                </div>
                
                <div class="sounds-list" id="sounds-list">
                    <!-- Sounds will be loaded via AJAX -->
                    <p>Loading your sounds...</p>
                </div>
            </div>
            
            <!-- Upload Tab -->
            <div class="tab-content" id="upload-content" style="display: none;">
                <div class="upload-container">
                    <h2>UPLOAD YOUR SOUND</h2>
                    
                    <div class="upload-area" id="upload-area">
                        <div class="upload-icon">📤</div>
                        <p class="upload-text">DRAG & DROP YOUR AUDIO FILE</p>
                        <p class="or-text">or</p>
                        <button class="browse-btn">Browse Files</button>
                        <input type="file" id="sound-file" accept=".mp3,.wav,.ogg,.m4a" style="display: none;">
                    </div>
                    
                    <div class="file-info" id="file-info">
                        <!-- File info will appear here -->
                    </div>
                    
                    <div class="progress-bar" id="progress-bar">
                        <div class="progress" id="progress"></div>
                    </div>
                    
                    <form id="user-sound-upload">
                        <div class="form-group">
                            <label for="sound-title">Sound Title</label>
                            <input type="text" id="sound-title" name="title" placeholder="Enter sound title">
                        </div>
                        
                        <div class="form-group">
                            <label for="sound-description">Description</label>
                            <textarea id="sound-description" name="description" placeholder="Describe your sound"></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label>Personal Category</label>
                            <select name="folder" id="sound-folder">
                                <option value="My Sounds">My Sounds</option>
                                <option value="Voice Recordings">Voice Recordings</option>
                                <option value="Custom Sounds">Custom Sounds</option>
                            </select>
                            <label>
                                <input type="checkbox" id="create-folder"> Create new folder: 
                                <input type="text" id="new-folder-name" placeholder="Folder name" disabled>
                            </label>
                        </div>
                        
                        <div class="form-group">
                            <label>Privacy</label>
                            <div class="privacy-options">
                                <label class="privacy-option">
                                    <input type="radio" name="is_public" value="0" checked> 
                                    <span>🔒 Private (only you can hear)</span>
                                </label>
                                <label class="privacy-option">
                                    <input type="radio" name="is_public" value="1" disabled> 
                                    <span>🌐 Public (share with community) 👑 (Premium feature)</span>
                                </label>
                            </div>
                        </div>
                        
                        <div class="upload-actions">
                            <button type="submit" class="continue-btn">Continue to Editor →</button>
                            <button type="button" class="save-btn" id="save-without-editing">Save Without Editing</button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Soundboards Tab -->
            <div class="tab-content" id="soundboards-content" style="display: none;">
                <h2>My Soundboards</h2>
                <p>Manage your custom soundboards here.</p>
            </div>
            
            <!-- Favorites Tab -->
            <div class="tab-content" id="favorites-content" style="display: none;">
                <h2>Favorites</h2>
                <p>Your favorite sounds will appear here.</p>
            </div>
            
            <!-- Account Tab -->
            <div class="tab-content" id="account-content" style="display: none;">
                <h2>Account Settings</h2>
                <p>Manage your account settings here.</p>
            </div>
        </div>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    // Tab switching
    $('.menu-item').on('click', function() {
        const tabId = $(this).data('tab');
        
        // Update active menu item
        $('.menu-item').removeClass('active');
        $(this).addClass('active');
        
        // Show selected tab content
        $('.tab-content').hide();
        $('#' + tabId + '-content').show();
        
        // Load content based on tab
        if (tabId === 'my-sounds') {
            loadUserSounds();
        }
    });
    
    // Upload area interactions
    $('#upload-area').on('dragover', function(e) {
        e.preventDefault();
        $(this).addClass('dragover');
    });
    
    $('#upload-area').on('dragleave', function(e) {
        e.preventDefault();
        $(this).removeClass('dragover');
    });
    
    $('#upload-area').on('drop', function(e) {
        e.preventDefault();
        $(this).removeClass('dragover');
        
        const files = e.originalEvent.dataTransfer.files;
        $('#sound-file')[0].files = files;
        handleFileSelect(files[0]);
    });
    
    $('#upload-area, .browse-btn').on('click', function() {
        $('#sound-file').click();
    });
    
    $('#sound-file').on('change', function() {
        if (this.files.length > 0) {
            handleFileSelect(this.files[0]);
        }
    });
    
    function handleFileSelect(file) {
        if (!file) return;
        
        // Validate file type
        const allowedTypes = ['audio/mp3', 'audio/mpeg', 'audio/wav', 'audio/ogg', 'audio/x-m4a'];
        if (!allowedTypes.includes(file.type)) {
            alert('Invalid file type. Only MP3, WAV, OGG, and M4A files are allowed.');
            return;
        }
        
        // Validate file size (10MB max)
        if (file.size > 10 * 1024 * 1024) {
            alert('File too large. Maximum size is 10MB.');
            return;
        }
        
        // Update UI with file info
        $('#file-info').html(`
            <p>Selected File: ${file.name} (${formatFileSize(file.size)})</p>
        `).show();
        
        // Set default title
        $('#sound-title').val(file.name.replace(/\.[^/.]+$/, ""));
    }
    
    function formatFileSize(bytes) {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    }
    
    // Create folder toggle
    $('#create-folder').on('change', function() {
        $('#new-folder-name').prop('disabled', !this.checked);
        if (this.checked) {
            $('#sound-folder').prop('disabled', true);
        } else {
            $('#sound-folder').prop('disabled', false);
        }
    });
    
    // Handle form submission
    $('#user-sound-upload').on('submit', function(e) {
        e.preventDefault();
        
        const fileInput = $('#sound-file')[0];
        if (!fileInput.files[0]) {
            alert('Please select a file to upload');
            return;
        }
        
        const formData = new FormData(this);
        formData.append('sound_file', fileInput.files[0]);
        formData.append('action', 'upload_user_sound');
        formData.append('nonce', '<?php echo wp_create_nonce("soundbuttons_user_nonce"); ?>');
        
        // Show progress bar
        $('#progress-bar').show();
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            xhr: function() {
                const xhr = new window.XMLHttpRequest();
                // Upload progress
                xhr.upload.addEventListener("progress", function(e) {
                    if (e.lengthComputable) {
                        const percentComplete = (e.loaded / e.total) * 100;
                        $('#progress').css('width', percentComplete + '%');
                    }
                }, false);
                return xhr;
            },
            success: function(response) {
                if (response.success) {
                    alert('File uploaded successfully!');
                    // Redirect to editor
                    window.location.href = '?edit_sound=' + response.data.file_id;
                } else {
                    alert('Error: ' + response.data);
                }
                $('#progress-bar').hide();
                $('#progress').css('width', '0%');
            },
            error: function() {
                alert('An error occurred during upload');
                $('#progress-bar').hide();
                $('#progress').css('width', '0%');
            }
        });
    });
    
    // Save without editing
    $('#save-without-editing').on('click', function() {
        $('#user-sound-upload').submit();
    });
    
    // Load user sounds
    function loadUserSounds() {
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'get_user_sounds',
                nonce: '<?php echo wp_create_nonce("soundbuttons_user_nonce"); ?>'
            },
            success: function(response) {
                if (response.success) {
                    let soundsHtml = '';
                    
                    if (response.data.length > 0) {
                        response.data.forEach(function(sound) {
                            const isPublic = sound.is_public == 1 ? 'Public' : 'Private';
                            const duration = sound.duration ? new Date(sound.duration * 1000).toISOString().substr(14, 5) : '0:00';
                            
                            soundsHtml += `
                                <div class="sound-item">
                                    <div class="sound-info">
                                        <h4>${sound.sound_title}</h4>
                                        <p>${isPublic} • ${sound.play_count} plays • ${formatFileSize(sound.file_size)}</p>
                                        <p>Uploaded: ${new Date(sound.created_at).toLocaleDateString()}</p>
                                    </div>
                                    <div class="sound-actions">
                                        <a href="?edit_sound=${sound.id}" class="btn btn-primary">Edit</a>
                                        <button class="btn btn-danger" onclick="deleteSound(${sound.id})">Delete</button>
                                    </div>
                                </div>
                            `;
                        });
                    } else {
                        soundsHtml = '<p>You haven\'t uploaded any sounds yet.</p>';
                    }
                    
                    $('#sounds-list').html(soundsHtml);
                }
            }
        });
    }
    
    // Initialize dashboard
    loadUserSounds();
});

// Global function for deleting sounds
function deleteSound(soundId) {
    if (confirm('Are you sure you want to delete this sound?')) {
        jQuery.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'delete_user_sound',
                sound_id: soundId,
                nonce: '<?php echo wp_create_nonce("soundbuttons_user_nonce"); ?>'
            },
            success: function(response) {
                if (response.success) {
                    alert('Sound deleted successfully');
                    // Reload the sounds list
                    jQuery('#sounds-list').html('<p>Loading your sounds...</p>');
                    // Reload the sounds list after a short delay
                    setTimeout(function() {
                        loadUserSounds();
                    }, 500);
                } else {
                    alert('Error: ' + response.data);
                }
            }
        });
    }
}
</script>

<style>
.user-dashboard-container {
    background: white;
    padding: 20px 0;
    min-height: 100vh;
}

.dashboard-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
    padding: 0 20px;
}

.dashboard-header h1 {
    color: #2c3e50;
    margin: 0;
}

.logout-btn {
    background: #e74c3c;
    color: white;
    padding: 8px 16px;
    border-radius: 6px;
    text-decoration: none;
}

.dashboard-menu {
    display: flex;
    background: #f8f9fa;
    border-radius: 8px;
    padding: 5px;
    margin-bottom: 30px;
    overflow-x: auto;
}

.menu-item {
    padding: 12px 20px;
    cursor: pointer;
    border-radius: 6px;
    margin: 5px;
    white-space: nowrap;
    transition: background 0.3s;
}

.menu-item:hover {
    background: #e9ecef;
}

.menu-item.active {
    background: #3498db;
    color: white;
}

.dashboard-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.stat-card {
    background: #f8f9fa;
    border-radius: 8px;
    padding: 20px;
    text-align: center;
}

.stat-card .number {
    font-size: 32px;
    font-weight: bold;
    color: #3498db;
    margin-bottom: 5px;
}

.stat-card .label {
    color: #7f8c8d;
    font-size: 14px;
}

.sound-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 15px;
    border: 1px solid #e1e8ed;
    border-radius: 8px;
    margin-bottom: 10px;
    transition: box-shadow 0.3s;
}

.sound-item:hover {
    box-shadow: 0 5px 15px rgba(0,0,0,0.08);
}

.sound-info h4 {
    margin: 0 0 5px;
    color: #2c3e50;
}

.sound-info p {
    margin: 3px 0;
    color: #7f8c8d;
    font-size: 14px;
}

.sound-actions {
    display: flex;
    gap: 10px;
}

.btn {
    padding: 8px 16px;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    text-decoration: none;
    display: inline-block;
    text-align: center;
    font-size: 14px;
    transition: all 0.3s;
}

.btn-primary {
    background: #3498db;
    color: white;
}

.btn-danger {
    background: #e74c3c;
    color: white;
}

.btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 3px 10px rgba(0,0,0,0.1);
}

.upload-container {
    background: white;
    border-radius: 12px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
    padding: 30px;
    margin: 20px 0;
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
    margin-bottom: 10px;
    font-size: 18px;
}

.or-text {
    color: #95a5a6;
    margin: 10px 0;
}

.browse-btn {
    background: #3498db;
    color: white;
    border: none;
    padding: 10px 20px;
    border-radius: 6px;
    cursor: pointer;
    font-size: 16px;
}

.file-info {
    margin: 20px 0;
    padding: 15px;
    background: #e8f4fd;
    border-radius: 8px;
}

.progress-bar {
    width: 100%;
    height: 8px;
    background: #e1e8ed;
    border-radius: 4px;
    overflow: hidden;
    margin: 15px 0;
    display: none;
}

.progress {
    height: 100%;
    background: #3498db;
    transition: width 0.3s;
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    color: #2c3e50;
    font-weight: 500;
}

.form-group input[type="text"],
.form-group textarea,
.form-group select {
    width: 100%;
    padding: 12px;
    border: 2px solid #e1e8ed;
    border-radius: 8px;
    font-size: 16px;
    transition: border-color 0.3s;
}

.form-group input[type="text"]:focus,
.form-group textarea:focus,
.form-group select:focus {
    border-color: #3498db;
    outline: none;
}

.privacy-options {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.privacy-option {
    display: flex;
    align-items: center;
    gap: 10px;
}

.upload-actions {
    display: flex;
    gap: 15px;
    margin-top: 20px;
    flex-wrap: wrap;
}

.continue-btn, .save-btn {
    padding: 12px 25px;
    border: none;
    border-radius: 8px;
    font-size: 16px;
    cursor: pointer;
    transition: background 0.3s;
}

.continue-btn {
    background: #3498db;
    color: white;
}

.save-btn {
    background: #2ecc71;
    color: white;
}

.continue-btn:hover, .save-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
}

/* Responsive Design */
@media (max-width: 768px) {
    .dashboard-header {
        flex-direction: column;
        gap: 15px;
        align-items: flex-start;
    }
    
    .dashboard-menu {
        flex-direction: column;
    }
    
    .menu-item {
        width: 100%;
    }
    
    .dashboard-stats {
        grid-template-columns: 1fr;
    }
    
    .sound-item {
        flex-direction: column;
        align-items: flex-start;
        gap: 15px;
    }
    
    .sound-actions {
        width: 100%;
        justify-content: flex-end;
    }
    
    .upload-actions {
        flex-direction: column;
    }
}
</style>

<?php
get_footer();
?>