jQuery(document).ready(function($) {
    // Initialize all sound buttons
    $('.sound-button, .sound-button-item').each(function() {
        const $button = $(this);
        const soundId = $button.data('sound-id');
        
        if (soundId) {
            // Add click event to play sound
            $button.on('click', function(e) {
                // Prevent if clicking on a link inside the button
                if (e.target.tagName === 'A') return;
                
                playSound(soundId, $button);
            });
        }
    });
    
    // Handle play buttons in player controls
    $('.play-btn').on('click', function() {
        const soundId = $(this).data('sound-id');
        playSound(soundId);
    });
    
    // Handle pause buttons
    $('.pause-btn').on('click', function() {
        const soundId = $(this).data('sound-id');
        const audioElement = $('#sound-player-' + soundId)[0];
        
        if (audioElement) {
            audioElement.pause();
        }
    });
    
    // Handle stop buttons
    $('.stop-btn').on('click', function() {
        const soundId = $(this).data('sound-id');
        const audioElement = $('#sound-player-' + soundId)[0];
        
        if (audioElement) {
            audioElement.pause();
            audioElement.currentTime = 0;
        }
    });
    
    // Handle favorite buttons
    $('.btn-favorite').on('click', function() {
        const soundId = $(this).data('sound-id');
        toggleFavorite(soundId, $(this));
    });
    
    // Handle download buttons
    $('.btn-download').on('click', function() {
        const soundId = $(this).data('sound-id');
        downloadSound(soundId);
    });
    
    // Function to play a sound
    function playSound(soundId, $button = null) {
        // Stop any currently playing sounds
        $('audio').each(function() {
            if (!this.paused) {
                this.pause();
                this.currentTime = 0;
            }
        });
        
        // Find the audio element for this sound
        let audioElement = $('#sound-player-' + soundId)[0];
        
        // If no specific audio element, try to find it via AJAX
        if (!audioElement) {
            // Get the sound URL via AJAX
            $.post(soundButtonsAjax.ajax_url, {
                action: 'get_sound_url',
                post_id: soundId,
                nonce: soundButtonsAjax.nonce
            }, function(response) {
                if (response.success) {
                    // Create temporary audio element
                    const tempAudio = $('<audio id="sound-player-' + soundId + '" src="' + response.data.url + '"></audio>');
                    $('body').append(tempAudio);
                    audioElement = $('#sound-player-' + soundId)[0];
                    
                    // Play the sound
                    audioElement.play().then(function() {
                        // Update play count via AJAX
                        updatePlayCount(soundId);
                        
                        // Add visual feedback
                        if ($button) {
                            $button.addClass('playing');
                            setTimeout(function() {
                                $button.removeClass('playing');
                            }, 1000);
                        }
                    }).catch(function(error) {
                        console.error('Error playing sound:', error);
                    });
                }
            });
        } else {
            // Play the existing audio element
            audioElement.play().then(function() {
                // Update play count via AJAX
                updatePlayCount(soundId);
                
                // Add visual feedback
                if ($button) {
                    $button.addClass('playing');
                    setTimeout(function() {
                        $button.removeClass('playing');
                    }, 1000);
                }
            }).catch(function(error) {
                console.error('Error playing sound:', error);
            });
        }
    }
    
    // Function to update play count
    function updatePlayCount(soundId) {
        $.post(soundButtonsAjax.ajax_url, {
            action: 'sound_buttons_play',
            post_id: soundId,
            nonce: soundButtonsAjax.nonce
        }, function(response) {
            if (response.success) {
                // Update the play count display if it exists
                const $playCount = $('[data-sound-id="' + soundId + '"]').find('.play-count, .sound-stat-value.play-count');
                if ($playCount.length > 0) {
                    $playCount.text('▶ ' + response.data.new_count + ' plays');
                }
            }
        });
    }
    
    // Function to toggle favorite
    function toggleFavorite(soundId, $button) {
        $.post(soundButtonsAjax.ajax_url, {
            action: 'sound_buttons_favorite',
            post_id: soundId,
            nonce: soundButtonsAjax.nonce
        }, function(response) {
            if (response.success) {
                // Update button text/icons based on favorite status
                if (response.data.is_favorite) {
                    $button.html('❤ Added to Favorites');
                    $button.addClass('favorited');
                } else {
                    $button.html('❤ Add to Favorites');
                    $button.removeClass('favorited');
                }
                
                // Update the favorite count display if it exists
                const $favCount = $('[data-sound-id="' + soundId + '"]').find('.favorite-count, .sound-stat-value.favorite-count');
                if ($favCount.length > 0) {
                    $favCount.text('❤ ' + response.data.new_count + ' favorites');
                }
            } else {
                alert(response.data.message || 'Error toggling favorite');
            }
        });
    }
    
    // Function to handle download
    function downloadSound(soundId) {
        $.post(soundButtonsAjax.ajax_url, {
            action: 'sound_buttons_download',
            post_id: soundId,
            nonce: soundButtonsAjax.nonce
        }, function(response) {
            if (response.success) {
                // Create a temporary link and trigger download
                const link = document.createElement('a');
                link.href = response.data.download_url;
                link.download = '';
                link.target = '_blank'; // Open in new tab since direct download might be blocked
                link.click();
            } else {
                alert(response.data.message || 'Error downloading sound');
            }
        });
    }
    
    // Add CSS for playing state
    $('head').append(`
        <style>
            .sound-button.playing {
                animation: pulse 0.5s ease;
            }
            
            @keyframes pulse {
                0% { transform: scale(1); }
                50% { transform: scale(0.95); }
                100% { transform: scale(1); }
            }
            
            .btn-favorite.favorited {
                background: linear-gradient(135deg, #ff6b81 0%, #ff4757 100%) !important;
            }
        </style>
    `);
    
    // Handle "Add to Board" buttons
    $('.btn-add-to-board').on('click', function() {
        const soundId = $(this).data('sound-id');
        const boardName = prompt('Enter board name:', 'My Soundboard');
        
        if (boardName) {
            $.post(soundButtonsAjax.ajax_url, {
                action: 'sound_buttons_add_to_board',
                post_id: soundId,
                board_name: boardName,
                nonce: soundButtonsAjax.nonce
            }, function(response) {
                if (response.success) {
                    alert('Sound added to board: ' + boardName);
                } else {
                    alert(response.data.message || 'Error adding to board');
                }
            });
        }
    });
    
    // Initialize audio elements to handle ended event
    $(document).on('ended', 'audio', function() {
        // Optional: play next sound in queue if playlist mode is enabled
        // For now, just reset the playing state
        $('.sound-button').removeClass('playing');
    });
});