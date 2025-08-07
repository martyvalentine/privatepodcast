<?php
// All configuration of the podcast server happens here.
//
// Make sure that this PHP is 100% error-free, else the
// web-site and the podcast feed will be not operational!
//
// Also edit `index.html` in this folder, to reflect
// the contents and the usage of your podcast feed.
//

// Credentials for uploading/managing files (`login.php`)
$admin_username = 'upload';
$admin_password = 'pass777';

// Credentials for accessing the RSS feed (`feed.php`)
$feed_username = 'feed';
$feed_password = 'pass777';

// Info needed to generate the RSS feeds  (`feed.php` `index.html`)
$title = 'A Private Podcast';
$description = 'Private podcast feed. Needs authentication credentials.';
$base_url = 'https://myserver/podcast';
$artwork_file = 'artwork.jpg';

// Construct additional config variables needed
$artwork_url = $base_url . '/' . $artwork_file;
?>
