<?php
// --- Configuration ---
require './site_config.php';
// --- End Configuration ---

// --- HTTP Basic Authentication ---
if (!isset($_SERVER['PHP_AUTH_USER']) || !isset($_SERVER['PHP_AUTH_PW']) ||
    $_SERVER['PHP_AUTH_USER'] !== $feed_username ||
    $_SERVER['PHP_AUTH_PW'] !== $feed_password) {
    
    header('WWW-Authenticate: Basic realm="Private Podcast Feed"');
    header('HTTP/1.0 401 Unauthorized');
    echo 'Authentication required.';
    exit;
}
// --- End Authentication ---

// Begin 
date_default_timezone_set('UTC');

$episodes_dir = __DIR__ . '/episodes';
$episodes_url = $base_url . '/episodes';

// Episode sorting (by filename)
$files = glob($episodes_dir . '/*.json');
usort($files, function($a, $b) {
    return filemtime($b) - filemtime($a);  // Newest first
});

// Start output
header('Content-Type: application/rss+xml; charset=UTF-8');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');
echo "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
?>
<rss version="2.0"
     xmlns:itunes="http://www.itunes.com/dtds/podcast-1.0.dtd">
  <channel>
    <lastBuildDate><?= date(DATE_RSS) ?></lastBuildDate>
    <title><?= htmlspecialchars($title) ?></title>
    <link><?= htmlspecialchars($base_url) ?></link>
    <description><?= htmlspecialchars($description) ?></description>
    <language>en-us</language>
    <itunes:author>No Name</itunes:author>
    <itunes:explicit>no</itunes:explicit>
    <itunes:image href="<?= htmlspecialchars($artwork_url) ?>"/>
<?php foreach ($files as $file):
    $meta = json_decode(file_get_contents($file), true);
    $mp3file = $meta['mp3filename'];
    $guid = $mp3file; // optional: we may add the file modification time to $guid to make it more unique, but this is OK for now
    
    $mp3artist = trim($meta['artist'] ?? '');
    $mp3title = trim($meta['title'] ?? '');
    $mp3album = trim($meta['album'] ?? '');
    $mp3year = trim($meta['year'] ?? '');
    if ($mp3artist && $mp3title) {
        $epititle = "$mp3artist - $mp3title";
    } elseif ($mp3title) {
        $epititle = $mp3title;
    } elseif ($mp3artist) {
        $epititle = $mp3artist;
    } else {
        $epititle = 'untitled';
    }
    $epidescription = "Title: {$mp3title}\n"
                . "Artist: {$mp3artist}\n"
                . "Album: {$mp3album}\n"
                . "Year: " . substr($mp3year, 0, 4); // just the year part
    
    $url = $episodes_url . '/' . rawurlencode($mp3file);
    $length = filesize($mp3file);
    $pubDate = date(DATE_RSS, strtotime($meta['uploaded_at']));
    $duration = gmdate("H:i:s", $meta['duration']);
?>
    <item>
      <title><?= htmlspecialchars($epititle) ?></title>
      <description><![CDATA[<?= $epidescription ?>]]></description>
      <pubDate><?= $pubDate ?></pubDate>
      <enclosure url="<?= htmlspecialchars($url) ?>" length="<?= $length ?>" type="audio/mpeg"/>
      <guid isPermaLink="false"><?= htmlspecialchars($guid) ?></guid>
      <itunes:duration><?= $duration ?></itunes:duration>
    </item>
<?php endforeach; ?>
  </channel>
</rss>
