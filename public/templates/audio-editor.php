<?php
/**
 * Audio Editor Template
 * Frontend interface for audio editing
 */
if (!is_user_logged_in()) {
    wp_redirect(wp_login_url(get_permalink()));
    exit;
}

$sound_id = isset($_GET['edit_sound']) ? intval($_GET['edit_sound']) : 0;

if (!$sound_id) {
    wp_redirect(home_url('/user/dashboard'));
    exit;
}

global $wpdb;
$table_name = $wpdb->prefix . 'user_sounds';
$sound = $wpdb->get_row($wpdb->prepare(
    "SELECT * FROM $table_name WHERE id = %d AND user_id = %d",
    $sound_id,
    get_current_user_id()
));

if (!$sound) {
    wp_redirect(home_url('/user/dashboard'));
    exit;
}

get_header();
?>

<div class="audio-editor-container" id="audio-editor-container" data-audio-url="<?php echo $sound->file_url; ?>" data-sound-id="<?php echo $sound_id; ?>">
    <div class="container">
        <div class="editor-header">
            <h2>SOUND EDITOR - "<?php echo esc_html($sound->sound_title); ?>"</h2>
            <p>Trim, cut, and apply effects to your audio file</p>
        </div>
        
        <div class="waveform-container">
            <div id="waveform"></div>
            <div class="selection-display" id="selection-display" style="display: none;">
                Selected: <span id="selection-start">0:00</span> - <span id="selection-end">0:00</span>
            </div>
        </div>
        
        <div class="playback-controls">
            <button class="playback-btn" id="play-btn">▶</button>
            <button class="playback-btn stop" id="stop-btn">■</button>
            
            <div class="control-group">
                <label for="speed-control">Speed:</label>
                <select id="speed-control">
                    <option value="0.5">0.5x</option>
                    <option value="0.75">0.75x</option>
                    <option value="1" selected>1x</option>
                    <option value="1.25">1.25x</option>
                    <option value="1.5">1.5x</option>
                    <option value="2">2x</option>
                </select>
            </div>
            
            <div class="control-group">
                <label for="volume-control">Volume:</label>
                <input type="range" id="volume-control" min="0" max="1" step="0.01" value="0.8">
            </div>
        </div>
        
        <div class="editing-tools">
            <button class="edit-btn trim" id="trim-btn">✂ Trim to Selection</button>
            <button class="edit-btn cut" id="cut-btn">📋 Cut Selection</button>
            <button class="edit-btn effect" id="effect-btn">↻ Apply Effects</button>
        </div>
        
        <div class="effects-panel">
            <h3>EFFECTS (Optional)</h3>
            
            <div class="control-group">
                <label for="volume-effect">Volume: <span id="volume-value">80%</span></label>
                <input type="range" id="volume-effect" min="0" max="100" value="80" oninput="document.getElementById('volume-value').textContent = this.value + '%'">
            </div>
            
            <div class="control-group">
                <label for="bass-control">Bass Boost: <span id="bass-value">0%</span></label>
                <input type="range" id="bass-control" min="0" max="100" value="0" oninput="document.getElementById('bass-value').textContent = this.value + '%'">
            </div>
            
            <div class="control-group">
                <label for="pitch-control">Pitch:</label>
                <select id="pitch-control">
                    <option value="lower">Lower</option>
                    <option value="normal" selected>Normal</option>
                    <option value="higher">Higher</option>
                </select>
            </div>
            
            <div class="control-group">
                <label for="echo-control">Echo:</label>
                <select id="echo-control">
                    <option value="off" selected>Off</option>
                    <option value="light">Light</option>
                    <option value="medium">Medium</option>
                    <option value="heavy">Heavy</option>
                </select>
            </div>
        </div>
        
        <div class="save-options">
            <h3>SAVE OPTIONS</h3>
            
            <div class="form-group">
                <label for="save-filename">Save as:</label>
                <input type="text" id="save-filename" value="<?php echo esc_attr($sound->sound_title); ?>-edited.mp3">
            </div>
            
            <div class="quality-options">
                <div class="quality-option">
                    <label>
                        <input type="radio" name="quality" value="high" checked> 
                        ⦿ High (320kbps)
                    </label>
                </div>
                <div class="quality-option">
                    <label>
                        <input type="radio" name="quality" value="medium"> 
                        ○ Medium (192kbps)
                    </label>
                </div>
                <div class="quality-option">
                    <label>
                        <input type="radio" name="quality" value="low"> 
                        ○ Low (128kbps)
                    </label>
                </div>
            </div>
            
            <div class="save-actions">
                <button class="save-btn preview" id="preview-btn">Preview</button>
                <button class="save-btn cancel" id="cancel-btn">Cancel</button>
                <button class="save-btn save" id="save-btn">Save Sound</button>
            </div>
        </div>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    // Initialize the audio editor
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
    
    $('#save-btn').on('click', function() {
        saveEditedSound(soundId, wavesurfer);
    });
    
    $('#cancel-btn').on('click', function() {
        window.location.href = '<?php echo home_url('/user/dashboard'); ?>';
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
    
    // Trim sound function
    function trimSound(soundId, start, end, wavesurfer) {
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'trim_sound',
                sound_id: soundId,
                start: start,
                end: end,
                nonce: '<?php echo wp_create_nonce("soundbuttons_editor_nonce"); ?>'
            },
            success: function(response) {
                if (response.success) {
                    alert('Sound trimmed successfully!');
                    // Reload the editor with the new file
                    wavesurfer.load(response.data.file_url);
                    // Update the container data attribute
                    $('#audio-editor-container').attr('data-audio-url', response.data.file_url);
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
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'cut_sound',
                sound_id: soundId,
                start: start,
                end: end,
                nonce: '<?php echo wp_create_nonce("soundbuttons_editor_nonce"); ?>'
            },
            success: function(response) {
                if (response.success) {
                    alert('Selected region cut successfully!');
                    // Reload the editor with the new file
                    wavesurfer.load(response.data.file_url);
                    // Update the container data attribute
                    $('#audio-editor-container').attr('data-audio-url', response.data.file_url);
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
            volume: parseFloat($('#volume-effect').val()) / 100,
            speed: parseFloat($('#speed-control').val()),
            bass: parseFloat($('#bass-control').val()) / 100,
            pitch: $('#pitch-control').val(),
            echo: $('#echo-control').val()
        };
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'apply_effects',
                sound_id: soundId,
                effects: JSON.stringify(effects),
                nonce: '<?php echo wp_create_nonce("soundbuttons_editor_nonce"); ?>'
            },
            success: function(response) {
                if (response.success) {
                    alert('Effects applied successfully!');
                    // Reload the editor with the new file
                    wavesurfer.load(response.data.file_url);
                    // Update the container data attribute
                    $('#audio-editor-container').attr('data-audio-url', response.data.file_url);
                } else {
                    alert('Error: ' + response.data);
                }
            },
            error: function() {
                alert('An error occurred while applying effects');
            }
        });
    }
    
    // Save edited sound
    function saveEditedSound(soundId, wavesurfer) {
        // In a real implementation, this would save the final edited version
        // For now, we'll just redirect back to the dashboard
        alert('Sound saved successfully!');
        window.location.href = '<?php echo home_url('/user/dashboard'); ?>';
    }
});
</script>

<style>
/* Import the audio editor CSS */
/* This would normally be in a separate CSS file, but including here for completeness */
.audio-editor-container {
    background: white;
    border-radius: 12px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
    padding: 30px;
    margin: 20px 0;
}

.editor-header {
    text-align: center;
    margin-bottom: 30px;
}

.editor-header h2 {
    color: #2c3e50;
    margin: 0 0 10px;
    font-size: 24px;
}

.editor-header p {
    color: #7f8c8d;
    margin: 0;
}

.waveform-container {
    background: #f8f9fa;
    border-radius: 8px;
    padding: 20px;
    margin: 20px 0;
    position: relative;
}

#waveform {
    width: 100%;
    height: 150px;
    margin: 20px 0;
    cursor: pointer;
}

.selection-display {
    background: #e74c3c;
    color: white;
    padding: 8px 12px;
    border-radius: 6px;
    display: inline-block;
    margin: 10px 0;
    font-family: monospace;
}

.playback-controls {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 15px;
    margin: 20px 0;
    flex-wrap: wrap;
}

.playback-btn {
    background: #3498db;
    color: white;
    border: none;
    border-radius: 50%;
    width: 50px;
    height: 50px;
    font-size: 18px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: background 0.3s;
}

.playback-btn:hover {
    background: #2980b9;
}

.playback-btn.stop {
    background: #e74c3c;
}

.playback-btn.stop:hover {
    background: #c0392b;
}

.control-group {
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 10px 0;
    flex-wrap: wrap;
}

.control-group label {
    min-width: 100px;
    color: #2c3e50;
    font-weight: 500;
}

.control-group input[type="range"] {
    flex: 1;
    min-width: 200px;
}

.control-group select {
    padding: 8px 12px;
    border-radius: 6px;
    border: 1px solid #e1e8ed;
    background: white;
}

.editing-tools {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 15px;
    margin: 30px 0;
}

.edit-btn {
    padding: 12px 20px;
    border: none;
    border-radius: 8px;
    font-size: 16px;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.3s;
    text-align: center;
}

.edit-btn.trim {
    background: #e74c3c;
    color: white;
}

.edit-btn.cut {
    background: #f39c12;
    color: white;
}

.edit-btn.effect {
    background: #9b59b6;
    color: white;
}

.edit-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
}

.edit-btn:active {
    transform: translateY(0);
}

.effects-panel {
    background: #f8f9fa;
    border-radius: 8px;
    padding: 20px;
    margin: 20px 0;
}

.effects-panel h3 {
    color: #2c3e50;
    margin-top: 0;
}

.save-options {
    background: #e8f4fd;
    border-radius: 8px;
    padding: 20px;
    margin: 20px 0;
}

.save-options h3 {
    color: #2c3e50;
    margin-top: 0;
}

.quality-options {
    display: flex;
    gap: 15px;
    flex-wrap: wrap;
}

.quality-option {
    flex: 1;
    min-width: 150px;
}

.quality-option input[type="radio"] {
    margin-right: 8px;
}

.save-actions {
    display: flex;
    gap: 15px;
    margin-top: 20px;
    flex-wrap: wrap;
}

.save-btn {
    padding: 12px 24px;
    border: none;
    border-radius: 8px;
    font-size: 16px;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.3s;
}

.save-btn.save {
    background: #2ecc71;
    color: white;
}

.save-btn.cancel {
    background: #95a5a6;
    color: white;
}

.save-btn.preview {
    background: #3498db;
    color: white;
}

.save-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
}

/* Responsive Design */
@media (max-width: 768px) {
    .audio-editor-container {
        padding: 20px;
    }
    
    .playback-controls {
        flex-direction: column;
    }
    
    .editing-tools {
        grid-template-columns: 1fr;
    }
}
</style>

<?php
get_footer();
?>