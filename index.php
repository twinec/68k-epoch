<?php
require_once __DIR__ . '/php/autoloader.php';
function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function plain_text($v) {
    $v = html_entity_decode(strip_tags((string)$v), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $v = strtr($v, array("‘"=>"' ", "’"=>"' ", "“"=>'"', "”"=>'"', "–"=>"-", "—"=>"-", "…"=>"..."));
    return trim(preg_replace('/\\s+/u', ' ', $v));
}
$sections = array(
 'top'=>array('Top Stories','https://feed.theepochtimes.com/us/feed'),
 'nation'=>array('U.S. News','https://feed.theepochtimes.com/us/feed'),
 'world'=>array('World News','https://feed.theepochtimes.com/world/feed'),
 'business'=>array('Business & Markets','https://feed.theepochtimes.com/business/feed'),
 'technology'=>array('Technology','https://feed.theepochtimes.com/tech/feed'),
 'entertainment'=>array('Entertainment','https://feed.theepochtimes.com/entertainment/feed'),
 'science'=>array('Science','https://feed.theepochtimes.com/science/feed'),
 'health'=>array('Health & Wellness','https://feed.theepochtimes.com/wellness/feed')
);
$section = isset($_GET['section']) ? strtolower($_GET['section']) : 'top';
if (!isset($sections[$section])) $section = 'top';

// Fetch and repair the RSS before SimplePie parses it. Cache repaired XML
// for 15 minutes, and fall back to an older cached copy if the publisher is down.
$feed_url = $sections[$section][1];
$cache_file = sys_get_temp_dir() . '/68k-epoch-' . hash('sha256', $feed_url) . '.xml';
$feed_xml = false;

if (is_file($cache_file) && (time() - filemtime($cache_file)) < 900) {
    $feed_xml = @file_get_contents($cache_file);
}

if ($feed_xml === false) {
    $downloaded_xml = @file_get_contents($feed_url);

    if ($downloaded_xml !== false) {
        // Escape bare ampersands but preserve XML's five predefined entities
        // and numeric character references.
        $feed_xml = preg_replace(
            '/&(?!(?:amp|lt|gt|quot|apos|#\\d+|#x[0-9a-fA-F]+);)/',
            '&amp;',
            $downloaded_xml
        );

        if ($feed_xml !== null) {
            @file_put_contents($cache_file, $feed_xml, LOCK_EX);
        }
    } elseif (is_file($cache_file)) {
        // Keep the site usable with stale data during a feed outage.
        $feed_xml = @file_get_contents($cache_file);
    }
}

$feed = new SimplePie();
if ($feed_xml === false || $feed_xml === null) {
    $feed_error = 'Unable to retrieve the news feed.';
} else {
    $feed->set_raw_data($feed_xml);
    $feed->enable_cache(false);
    $feed->init();
    $feed_error = $feed->error();
}
?>
<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 2.0//EN">
<html><head><title>68k.epoch - Epoch Times for vintage computers</title>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head>
<body>
<center><h1><b>68k.epoch</b></h1><i>Modern news, readable on vintage computers</i></center><hr>
<center><small>A lightweight text-first view of The Epoch Times</small></center>
<p><center>
<?php foreach ($sections as $key=>$entry): ?><a href="index.php?section=<?php echo h($key); ?>"><?php echo h(strtoupper($key)); ?></a> &nbsp;<?php endforeach; ?>
</center></p><hr>
<h2><?php echo h($sections[$section][0]); ?></h2>
<?php if ($feed_error): ?><p>Sorry, the news feed could not be loaded right now.</p>
<?php else: foreach ($feed->get_items() as $item): ?>
<h3><a href="article.php?url=<?php echo rawurlencode($item->get_permalink()); ?>"><?php echo h(plain_text($item->get_title())); ?></a></h3>
<?php $description=plain_text($item->get_description()); if ($description!==''): ?><p><?php echo h($description); ?></p><?php endif; ?>
<p><small><?php echo h($item->get_date('j F Y, g:i a')); ?></small></p><hr>
<?php endforeach; endif; ?>
<p><small>Powered by SimplePie and Mozilla Readability (PHP port).</small></p>
</body></html>
