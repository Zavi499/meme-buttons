/**
 * Audio Editor JavaScript
 * Handles the frontend audio editing interface
 */

jQuery(document).ready(function($) {
    // Initialize the audio editor
    if ($('#audio-editor-container').length > 0) {
        initAudioEditor();
    }
    
    function initAudioEditor() {
        const container = document.getElementById('audio-editor-container');
        const audioUrl = container.getAttribute('data-audio-url');
        const soundId = container.getAttribute('data-sound-id');
        
        // Initialize WaveSurfer
        const wavesurfer = WaveSurfer.create({
            container: '#waveform',
            waveColor: '#3498db',
            progressColor: '#2980b9',
            cursorColor: '#e74c3c',
            height: 100,
            responsive: true,
            normalize: true,
            barWidth: 2,
            barGap: 1
        });
        
        // Load the audio file
        wavesurfer.load(audioUrl);
        
        // Variables for selection
        let isSelecting = false;
        let selection = { start: 0, end: 0 };
        
        // Handle waveform interaction for selection
        wavesurfer.on('click', function(e) {
            if (e.target !== e.currentTarget) return;
            
            const clickX = e.offsetX || (e.clientX - e.target.getBoundingClientRect().left);
            const width = e.target.clientWidth;
            const duration = wavesurfer.getDuration();
            const clickTime = (clickX / width) * duration;
            
            if (!isSelecting) {
                // Start selection
                selection.start = clickTime;
                isSelecting = true;
                $('#selection-start').text(formatTime(clickTime));
                $('#selection-end').text('--:--');
                $('#selection-display').show();
            } else {
                // End selection
                selection.end = clickTime;
                if (selection.end < selection.start) {
                    // Swap if end is before start
                    [selection.start, selection.end] = [selection.end, selection.start];
                }
                
                $('#selection-start').text(formatTime(selection.start));
                $('#selection-end').text(formatTime(selection.end));
                
                // Update selection visually
                wavesurfer.enableDragSelection({
                    color: 'rgba(231, 76, 60, 0.3)'
                });
                
                isSelecting = false;
            }
        });
        
        // Initialize controls
        initControls(wavesurfer, soundId);
        
        // Bind editor actions
        $('#trim-btn').on('click', function() {
            if (selection.start < selection.end) {
                trimSound(soundId, selection.start, selection.end, wavesurfer);
            } else {
                alert('Please select a region to trim');
            }
        });
        
        $('#cut-btn').on('click', function() {
            if (selection.start < selection.end) {
                cutSound(soundId, selection.start, selection.end, wavesurfer);
            } else {
                alert('Please select a region to cut');
            }
        });
        
        $('#effect-btn').on('click', function() {
            applyEffects(soundId, wavesurfer);
        });
        
        // Format time for display
        function formatTime(seconds) {
            const mins = Math.floor(seconds / 60);
            const secs = Math.floor(seconds % 60);
            return mins.toString().padStart(2, '0') + ':' + secs.toString().padStart(2, '0');
        }
        
        // Initialize playback controls
        function initControls(wavesurfer, soundId) {
            // Play button
            $('#play-btn').on('click', function() {
                wavesurfer.playPause();
            });
            
            // Stop button
            $('#stop-btn').on('click', function() {
                wavesurfer.stop();
            });
            
            // Speed control
            $('#speed-control').on('change', function() {
                const speed = parseFloat($(this).val());
                wavesurfer.setPlaybackRate(speed);
            });
            
            // Volume control
            $('#volume-control').on('input', function() {
                const volume = parseFloat($(this).val());
                wavesurfer.setVolume(volume);
            });
        }
    }
    
    // Trim sound function
    function trimSound(soundId, start, end, wavesurfer) {
        $.ajax({
            url: soundbuttons_editor.ajax_url,
            type: 'POST',
            data: {
                action: 'trim_sound',
                sound_id: soundId,
                start: start,
                end: end,
                nonce: soundbuttons_editor.nonce
            },
            success: function(response) {
                if (response.success) {
                    alert('Sound trimmed successfully!');
                    // Reload the editor with the new file
                    wavesurfer.load(response.data.file_url);
                } else {
                    alert('Error: ' + response.data);
                }
            },
            error: function() {
                alert('An error occurred while trimming the sound');
            }
        });
    }
    
    // Cut sound function
    function cutSound(soundId, start, end, wavesurfer) {
        $.ajax({
            url: soundbuttons_editor.ajax_url,
            type: 'POST',
            data: {
                action: 'cut_sound',
                sound_id: soundId,
                start: start,
                end: end,
                nonce: soundbuttons_editor.nonce
            },
            success: function(response) {
                if (response.success) {
                    alert('Selected region cut successfully!');
                    // Reload the editor with the new file
                    wavesurfer.load(response.data.file_url);
                } else {
                    alert('Error: ' + response.data);
                }
            },
            error: function() {
                alert('An error occurred while cutting the sound');
            }
        });
    }
    
    // Apply effects function
    function applyEffects(soundId, wavesurfer) {
        // Get effect values from the UI
        const effects = {
            volume: parseFloat($('#volume-control').val()),
            speed: parseFloat($('#speed-control').val()),
            bass: parseFloat($('#bass-control').val()) || 0,
            treble: parseFloat($('#treble-control').val()) || 0,
            echo: $('#echo-control').val() || 'off'
        };
        
        $.ajax({
            url: soundbuttons_editor.ajax_url,
            type: 'POST',
            data: {
                action: 'apply_effects',
                sound_id: soundId,
                effects: JSON.stringify(effects),
                nonce: soundbuttons_editor.nonce
            },
            success: function(response) {
                if (response.success) {
                    alert('Effects applied successfully!');
                    // Reload the editor with the new file
                    wavesurfer.load(response.data.file_url);
                } else {
                    alert('Error: ' + response.data);
                }
            },
            error: function() {
                alert('An error occurred while applying effects');
            }
        });
    }
    
    // Handle file upload for the user sound upload page
    if ($('#user-sound-upload').length > 0) {
        $('#sound-file').on('change', function() {
            const file = this.files[0];
            if (file) {
                // Update UI with file info
                $('#file-info').html(`
                    <p>Selected File: ${file.name} (${formatFileSize(file.size)})</p>
                    <div class="progress-bar">
                        <div class="progress" style="width: 0%"></div>
                    </div>
                `);
            }
        });
        
        // Handle form submission
        $('#user-sound-upload').on('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const fileInput = $('#sound-file')[0];
            
            if (!fileInput.files[0]) {
                alert('Please select a file to upload');
                return;
            }
            
            // Show progress
            $('.progress-bar').show();
            
            $.ajax({
                url: soundbuttons_editor.ajax_url,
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
                            $('.progress').css('width', percentComplete + '%');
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
                },
                error: function() {
                    alert('An error occurred during upload');
                }
            });
        });
        
        // Format file size
        function formatFileSize(bytes) {
            if (bytes === 0) return '0 Bytes';
            const k = 1024;
            const sizes = ['Bytes', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
        }
    }
    
    // Handle user dashboard
    if ($('#user-dashboard').length > 0) {
        loadUserDashboard();
        
        function loadUserDashboard() {
            $.ajax({
                url: soundbuttons_editor.ajax_url,
                type: 'POST',
                data: {
                    action: 'get_user_dashboard',
                    nonce: soundbuttons_editor.nonce
                },
                success: function(response) {
                    if (response.success) {
                        $('#total-sounds').text(response.data.total_sounds);
                        $('#total-plays').text(response.data.total_plays);
                        
                        // Populate sounds list
                        let soundsHtml = '';
                        response.data.sounds.forEach(function(sound) {
                            soundsHtml += `
                                <div class="sound-item">
                                    <div class="sound-info">
                                        <h4>${sound.sound_title}</h4>
                                        <p>Private • ${sound.play_count} plays • ${formatFileSize(sound.file_size)}</p>
                                        <p>Uploaded: ${new Date(sound.created_at).toLocaleDateString()}</p>
                                    </div>
                                    <div class="sound-actions">
                                        <a href="?edit_sound=${sound.id}" class="btn btn-primary">Edit</a>
                                        <button class="btn btn-danger" onclick="deleteSound(${sound.id})">Delete</button>
                                    </div>
                                </div>
                            `;
                        });
                        
                        $('#sounds-list').html(soundsHtml);
                    }
                }
            });
        }
        
        window.deleteSound = function(soundId) {
            if (confirm('Are you sure you want to delete this sound?')) {
                $.ajax({
                    url: soundbuttons_editor.ajax_url,
                    type: 'POST',
                    data: {
                        action: 'delete_user_sound',
                        sound_id: soundId,
                        nonce: soundbuttons_editor.nonce
                    },
                    success: function(response) {
                        if (response.success) {
                            alert('Sound deleted successfully');
                            loadUserDashboard(); // Refresh the dashboard
                        } else {
                            alert('Error: ' + response.data);
                        }
                    }
                });
            }
        };
    }
});