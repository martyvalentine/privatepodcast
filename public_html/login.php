<?php
session_start();

require './site_config.php';


// If already logged in, redirect to upload
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    header('Location: upload.php');
    exit;
}

// Handle login form submission
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($_POST['username'] === $admin_username && $_POST['password'] === $admin_password) {
        $_SESSION['logged_in'] = true;
        header('Location: upload.php');
        exit;
    } else {
        $error = 'Invalid username or password.';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Private Podcast</title>
    <link rel="stylesheet" href="mobile_friendly.css">
</head>
<body>
    <div class="container">
        <h2 class="page-title">Login</h2>
        
        <?php if (!empty($error)): ?>
            <div class="error-message" role="alert">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <form method="post" novalidate>
            <div class="form-group">
                <label for="username" class="form-label">Username</label>
                <input type="text" 
                       id="username" 
                       name="username" 
                       class="form-input" 
                       required 
                       autocomplete="username"
                       autocapitalize="none">
            </div>
            
            <div class="form-group">
                <label for="password" class="form-label">Password</label>
                <input type="password" 
                       id="password" 
                       name="password" 
                       class="form-input" 
                       required 
                       autocomplete="current-password">
            </div>
            
            <button type="submit" class="primary-button">Login</button>
        </form>
    </div>
</body>
</html>