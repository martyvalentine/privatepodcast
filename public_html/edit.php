<?php
session_start();

// Require login
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

$upload_dir = __DIR__ . '/episodes';
$message = '';
$message_type = '';
$filename = isset($_GET['file']) ? basename($_GET['file']) : '';
$filepath = $upload_dir . '/' . $filename;

// Load metadata
if (!is_file($filepath)) {
    die('Metadata file not found.');
}

$meta = json_decode(file_get_contents($filepath), true);
if (!is_array($meta)) {
    die('Invalid metadata.');
}

// Generate CSRF token if needed
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Handle form submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $message = 'Invalid CSRF token.';
        $message_type = 'error';
    } else {
        $meta['title']  = trim($_POST['title'] ?? '');
        $meta['artist'] = trim($_POST['artist'] ?? '');
        $meta['album']  = trim($_POST['album'] ?? '');
        $meta['year']   = trim($_POST['year'] ?? '');
        
        if (file_put_contents($filepath, json_encode($meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES))) {
            $message = 'Metadata updated successfully.';
            $message_type = 'success';
        } else {
            $message = 'Failed to save metadata. Please try again.';
            $message_type = 'error';
        }
    }
}

// Get the MP3 filename for display
$mp3_filename = $meta['mp3filename'] ?? pathinfo($filename, PATHINFO_FILENAME) . '.mp3';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Metadata - <?= htmlspecialchars($meta['title'] ?? 'Episode') ?></title>
    <link rel="stylesheet" href="mobile_friendly.css">
</head>
<body>
    <div class="container">
        <h2 class="page-title">Edit Episode Metadata</h2>
        
        <div class="info-message">
            <strong>Editing:</strong> <?= htmlspecialchars($mp3_filename) ?>
        </div>
        
        <?php if (!empty($message)): ?>
            <div class="<?php echo $message_type === 'success' ? 'success-message' : 'error-message'; ?>" role="alert">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <form method="post" novalidate>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
            
            <div class="form-group">
                <label for="title" class="form-label">Title</label>
                <input type="text" 
                       id="title" 
                       name="title" 
                       class="form-input" 
                       value="<?= htmlspecialchars($meta['title'] ?? '') ?>"
                       placeholder="Episode title">
            </div>
            
            <div class="form-group">
                <label for="artist" class="form-label">Artist</label>
                <input type="text" 
                       id="artist" 
                       name="artist" 
                       class="form-input" 
                       value="<?= htmlspecialchars($meta['artist'] ?? '') ?>"
                       placeholder="Artist name">
            </div>
            
            <div class="form-group">
                <label for="album" class="form-label">Album</label>
                <input type="text" 
                       id="album" 
                       name="album" 
                       class="form-input" 
                       value="<?= htmlspecialchars($meta['album'] ?? '') ?>"
                       placeholder="Album name">
            </div>
            
            <div class="form-group">
                <label for="year" class="form-label">Year</label>
                <input type="text" 
                       id="year" 
                       name="year" 
                       class="form-input" 
                       value="<?= htmlspecialchars($meta['year'] ?? '') ?>"
                       placeholder="Year (e.g., 2024)"
                       pattern="[0-9]{4}"
                       maxlength="4">
            </div>
            
            <button type="submit" class="primary-button">💾 Save Changes</button>
            
            <a href="manage.php" class="secondary-button" style="display: block; text-align: center; text-decoration: none; margin-top: 1rem;">
                ⬅ Back to Manage
            </a>
        </form>

        <div class="nav-section">
            <a href="upload.php" class="nav-link">📤 Upload New Episode</a>
            <a href="logout.php" class="nav-link">🔓 Logout</a>
        </div>
    </div>

    <script>
        // Auto-focus the first input field
        document.getElementById('title').focus();
        
        // Year field validation
        const yearInput = document.getElementById('year');
        yearInput.addEventListener('input', function(e) {
            // Only allow digits
            this.value = this.value.replace(/[^0-9]/g, '');
            // Limit to 4 characters
            if (this.value.length > 4) {
                this.value = this.value.slice(0, 4);
            }
        });
        
        // Form validation
        const form = document.querySelector('form');
        form.addEventListener('submit', function(e) {
            const title = document.getElementById('title').value.trim();
            if (!title) {
                alert('Please enter a title for the episode.');
                e.preventDefault();
                document.getElementById('title').focus();
                return false;
            }
        });
        
        // // Auto-save indication (optional enhancement)
        // let saveTimeout;
        // const inputs = document.querySelectorAll('.form-input');
        // const saveBtn = document.querySelector('.primary-button');
        
        // inputs.forEach(input => {
            // input.addEventListener('input', function() {
                // clearTimeout(saveTimeout);
                // saveBtn.innerHTML = '💾 Save Changes';
                // saveBtn.style.background = 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)';
            // });
        // });
    </script>
</body>
</html>
