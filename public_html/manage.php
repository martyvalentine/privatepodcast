<?php
session_start();

// Redirect to login if not authenticated
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

// Config
$upload_dir = __DIR__ . '/episodes';
$upload_url = 'https://' . $_SERVER['HTTP_HOST'] . rtrim(dirname($_SERVER['PHP_SELF']), '/') . '/episodes/';
$message = '';
$message_type = '';

// Generate CSRF token if not present
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Handle file deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete'])) {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $message = "Invalid CSRF token.";
        $message_type = 'error';
    } else {
        $basename = basename($_POST['delete']); // sanitize filename
        $target = $upload_dir . '/' . $basename;
        $jsonname = pathinfo($basename, PATHINFO_FILENAME) . '.json';
        $jsontarget = $upload_dir . '/' . $jsonname;

        if (is_file($target) && strpos(realpath($target), realpath($upload_dir)) === 0) {
            $success = true;
            $details = [];
            
            if (unlink($target)) {
                $details[] = "Deleted: $basename";
            } else {
                $details[] = "Failed to delete: $basename";
                $success = false;
            }

            if (file_exists($jsontarget)) {
                if (unlink($jsontarget)) {
                    $details[] = "Deleted metadata: $jsonname";
                } else {
                    $details[] = "Failed to delete metadata: $jsonname";
                    $success = false;
                }
            }
            
            $message = implode(' • ', $details);
            $message_type = $success ? 'success' : 'error';
        } else {
            $message = "Invalid file or file not found.";
            $message_type = 'error';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Episodes - Private Podcast</title>
    <link rel="stylesheet" href="mobile_friendly.css">
</head>
<body>
    <div class="container upload-container">
        <h2 class="page-title">Manage Episodes</h2>
        
        <?php if (!empty($message)): ?>
            <div class="<?php echo $message_type === 'success' ? 'success-message' : 'error-message'; ?>" role="alert">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <div class="nav-section">
            <a href="upload.php" class="nav-link">📤 Upload New Episode</a>
            <a href="logout.php" class="nav-link">🔓 Logout</a>
        </div>

        <div class="episodes-section">
            <div class="episodes-list">
            <?php
            $files = glob($upload_dir . '/*.mp3');
            usort($files, function($a, $b) {
                return filemtime($b) - filemtime($a);  // newest first
            });

            foreach ($files as $file):
                $basename = basename($file);
                $url = htmlspecialchars($upload_url . rawurlencode($basename));
                $size = filesize($file);
                $size_mb = number_format($size / (1024 * 1024), 2);
                $mtime = date('M j, Y g:i A', filemtime($file));
                $jsonFile = pathinfo($file, PATHINFO_FILENAME) . '.json';
            ?>
                <div class="episode-item manage-item">
                    <div class="episode-header">
                        <a href="<?= $url ?>" class="episode-link" target="_blank">
                            <?= htmlspecialchars($basename) ?>
                        </a>
                        <div class="episode-meta">
                            <?= $size_mb ?> MB • Uploaded <?= $mtime ?>
                        </div>
                    </div>
                    
                    <div class="episode-actions">
                        <a href="edit.php?file=<?= urlencode($jsonFile) ?>" class="action-button edit-button">
                            ✏️ Edit Metadata
                        </a>
                        
                        <form method="post" class="delete-form" onsubmit="return confirmDelete('<?= htmlspecialchars($basename, ENT_QUOTES) ?>');">
                            <input type="hidden" name="delete" value="<?= htmlspecialchars($basename) ?>">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                            <button type="submit" class="action-button delete-button">
                                🗑️ Delete
                            </button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>

            <?php if (empty($files)): ?>
                <div class="episode-item" style="text-align: center; color: #666;">
                    <p>No episodes found.</p>
                    <p><a href="upload.php" class="nav-link">Upload your first episode</a></p>
                </div>
            <?php endif; ?>
            </div>
        </div>

    </div>

    <script>
        function confirmDelete(filename) {
            return confirm(`Are you sure you want to delete "${filename}"?\n\nThis action cannot be undone.`);
        }
        
        // Add loading state to delete buttons
        document.querySelectorAll('.delete-form').forEach(form => {
            form.addEventListener('submit', function(e) {
                const button = this.querySelector('.delete-button');
                if (confirmDelete(this.querySelector('input[name="delete"]').value)) {
                    button.innerHTML = '⏳ Deleting...';
                    button.disabled = true;
                } else {
                    e.preventDefault();
                }
            });
        });
        
        // Add confirmation for external links
        document.querySelectorAll('.episode-link').forEach(link => {
            link.addEventListener('click', function(e) {
                // Optional: Add a small delay to show the link is being followed
                this.style.opacity = '0.7';
            });
        });
    </script>
</body>
</html>
