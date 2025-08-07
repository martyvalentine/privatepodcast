<?php
require './site_config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title><?= htmlspecialchars($title) ?></title>
</head>
<body>
  <h1>Welcome to this self-hosted private podcast</h1>
  
  <p><img src="<?= $artwork_file?>"
          alt="Podcast Artwork"
          style="max-width: 100%; height: auto;"></p>
  <p>This is a private podcast. The service is highly experimental; for testing purposes only!</p>
  
  <h2>Subscribe</h2>
  
  <p>
    You can subscribe using your favorite podcast app by copying and pasting this link, and setting the user/password credentials:
  </p>
  
  <p>
    <code><a href="<?=$base_url?>/feed.php"><?=$base_url?>/feed.php</a></code>
  </p>
  
  <p>
    Most podcast apps let you add a feed manually by URL. Look for something like "Add by RSS feed" or "Add a show manually."
  </p>
  
  <p>
    You will need to provide credentials to access the feed and download episodes.
    Contact us to obtain a username and a password. Or try guessing them.
  </p>
  
  <p>
    Recommended podcast apps: <a href="https://antennapod.org/">AntennaPod</a> (Android)
    and <a href="https://overcast.fm/">Overcast</a> (iOS). The service will
    be tested using these apps.
  </p>

  <h2>Need Help?</h2>
  <p>If you have trouble accessing the episodes, just reach out and we’ll help you get set up.</p>

</body>
</html>
