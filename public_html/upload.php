<?php
require_once 'getid3/getid3.php'; // if manually included

use getID3;

session_start();

// Redirect to login if not authenticated
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

// Generate CSRF token if not already set
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Config
$upload_dir = __DIR__ . '/episodes';
$upload_url = 'https://' . $_SERVER['HTTP_HOST'] . rtrim(dirname($_SERVER['PHP_SELF']), '/') . '/episodes/';

$message = '';
$message_type = '';

// Handle file upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['mp3'])) {
    // CSRF token check
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $message = 'Invalid CSRF token.';
        $message_type = 'error';
    } else {
        $file = $_FILES['mp3'];

        if ($file['error'] === UPLOAD_ERR_OK && strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) === 'mp3') {
            $safeName = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', basename($file['name']));
            $destination = $upload_dir . '/' . $safeName;

            if (move_uploaded_file($file['tmp_name'], $destination)) {
                // Extract ID3 metadata
                $getID3 = new getID3;
                $info = $getID3->analyze($destination);
                getid3_lib::CopyTagsToComments($info);

                $metadata = [
                    'title' => $info['comments']['title'][0] ?? pathinfo($safeName, PATHINFO_FILENAME),
                    'artist' => $info['comments']['artist'][0] ?? '',
                    'album' => $info['comments']['album'][0] ?? '',
                    'year' => $info['comments']['year'][0] ?? '',
                    'genre' => $info['comments']['genre'][0] ?? '',
                    'duration' => isset($info['playtime_seconds']) ? round($info['playtime_seconds'], 2) : round((filesize($destination) / 24000), 2),// crude guess: 192kbps ≈ 24KB/s,
                    'uploaded_at' => date('c'),
                    'mp3filename' => $safeName
                ];

                // Save metadata to a .json file
                $jsonFile = $upload_dir . '/' . pathinfo($safeName, PATHINFO_FILENAME) . '.json';
                file_put_contents($jsonFile, json_encode($metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

                $link = htmlspecialchars($upload_url . $safeName);
                $message = "Uploaded successfully: <a href=\"$link\" style=\"color: inherit; text-decoration: underline;\">$safeName</a>";
                $message_type = 'success';
            } else {
                $message = 'Upload failed. Could not move file.';
                $message_type = 'error';
            }
        } else {
            $message = 'Invalid file or upload error. Please select a valid MP3 file.';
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
    <title>Upload Episode - Private Podcast</title>
    <link rel="stylesheet" href="mobile_friendly.css">
</head>
<body>
    <div class="container upload-container">
        <h2 class="page-title">Upload New Episode</h2>
        
        <?php if (!empty($message)): ?>
            <div class="<?php echo $message_type === 'success' ? 'success-message' : 'error-message'; ?>" role="alert">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data" id="uploadForm">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
            
            <div class="form-group">
                <input type="file" id="mp3" name="mp3" accept=".mp3" required>
            </div>
             
            <button type="submit" class="primary-button" id="submitBtn">Upload Episode</button>
        </form>

        <div class="nav-section">
            <a href="manage.php" class="nav-link">📂 Manage Episodes</a>
            <a href="logout.php" class="nav-link">🔓 Logout</a>
        </div>

        <div class="episodes-section">
            <h3 class="page-title" style="font-size: 1.4rem; margin-bottom: 1rem;">Recent Episodes</h3>
            
            <ul class="episodes-list">
            <?php
            $files = glob($upload_dir . '/*.mp3');
            usort($files, function($a, $b) {
                return filemtime($b) - filemtime($a);  // newest first
            });

            foreach ($files as $file) {
                $basename = basename($file);
                $url = htmlspecialchars($upload_url . rawurlencode($basename));
                $size = filesize($file);
                $size_mb = number_format($size / (1024 * 1024), 2);
                $mtime = date('M j, Y g:i A', filemtime($file));

                echo "<li class=\"episode-item\">";
                echo "<a href=\"$url\" class=\"episode-link\">$basename</a>";
                echo "<div class=\"episode-meta\">$size_mb MB • Uploaded $mtime</div>";
                echo "</li>";
            }

            if (empty($files)) {
                echo "<li class=\"episode-item\" style=\"text-align: center; color: #666;\">No episodes uploaded yet.</li>";
            }
            ?>
            </ul>
        </div>
    </div>

    <script>
        // File input enhancement
        const fileInput = document.getElementById('mp3');
        const fileLabel = document.getElementById('fileLabel');
        const submitBtn = document.getElementById('submitBtn');
        const uploadForm = document.getElementById('uploadForm');

        fileInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                fileLabel.innerHTML = `📁 Selected: ${file.name}<br><small>${(file.size / (1024 * 1024)).toFixed(2)} MB</small>`;
                fileLabel.classList.add('file-selected');
            } else {
                fileLabel.innerHTML = '📁 Choose MP3 file or drag and drop here<br><small>Maximum file size varies by server configuration</small>';
                fileLabel.classList.remove('file-selected');
            }
        });

        // Upload progress indication
        uploadForm.addEventListener('submit', function() {
            if (fileInput.files.length > 0) {
                submitBtn.innerHTML = '⏳ Uploading...';
                submitBtn.disabled = true;
            }
        });
    </script>
</body>
</html>
