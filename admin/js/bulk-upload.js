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
        
        // Disable submit button to prevent double submission
        $('#start-upload').prop('disabled', true).text('Uploading...');
        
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
            error: function(xhr, status, error) {
                $('#progress-text').text('An error occurred during upload: ' + error);
                alert('An error occurred during upload: ' + error);
            },
            complete: function() {
                // Re-enable submit button
                $('#start-upload').prop('disabled', false).text('Start Upload');
            }
        });
    });
    
    // Update progress bar (simulated)
    function updateProgress(percent, text) {
        $('#progress-fill').css('width', percent + '%');
        $('#progress-text').text(text);
    }
    
    // Pause and cancel buttons (for demo purposes)
    $('#pause-upload').on('click', function() {
        alert('Upload paused (simulated)');
    });
    
    $('#cancel-upload').on('click', function() {
        if (confirm('Are you sure you want to cancel the upload?')) {
            $('#progress-fill').css('width', '0%');
            $('#progress-text').text('Upload cancelled');
        }
    });
    
    // Add drag and drop functionality
    var dropArea = $('#csv_file, #zip_file_csv, #zip_file, #sound_files');
    
    ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
        dropArea[0].addEventListener(eventName, preventDefaults, false);
    });
    
    function preventDefaults(e) {
        e.preventDefault();
        e.stopPropagation();
    }
    
    ['dragenter', 'dragover'].forEach(eventName => {
        dropArea[0].addEventListener(eventName, highlight, false);
    });
    
    ['dragleave', 'drop'].forEach(eventName => {
        dropArea[0].addEventListener(eventName, unhighlight, false);
    });
    
    function highlight(e) {
        dropArea.closest('.form-group').addClass('dragover');
    }
    
    function unhighlight(e) {
        dropArea.closest('.form-group').removeClass('dragover');
    }
    
    dropArea[0].addEventListener('drop', handleDrop, false);
    
    function handleDrop(e) {
        const dt = e.dataTransfer;
        const files = dt.files;
        
        // Handle the dropped files
        const input = dropArea[0];
        input.files = files;
    }
});

// Add CSS for drag and drop
jQuery('head').append(`
    <style>
        .form-group.dragover {
            background-color: #e6f7ff;
            border: 2px dashed #0073aa;
            border-radius: 4px;
        }
    </style>
`);