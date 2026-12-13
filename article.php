<?php
require_once __DIR__ . '/vendor/autoload.php';
use fivefilters\Readability\Readability;
use fivefilters\Readability\Configuration;

function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function allowed_article_url($url) {
    if (!filter_var($url, FILTER_VALIDATE_URL)) return false;
    $p = parse_url($url);
    return $p && strtolower($p['scheme'] ?? '') === 'https'
        && in_array(strtolower($p['host'] ?? ''), array('theepochtimes.com','www.theepochtimes.com','m.theepochtimes.com'), true);
}
function fetch_article($url) {
    for ($i=0; $i<5; $i++) {
        if (!allowed_article_url($url)) throw new RuntimeException('Only Epoch Times article URLs are accepted.');
        $ch=curl_init($url);
        curl_setopt_array($ch,array(CURLOPT_RETURNTRANSFER=>true,CURLOPT_HEADER=>true,CURLOPT_FOLLOWLOCATION=>false,
            CURLOPT_CONNECTTIMEOUT=>10,CURLOPT_TIMEOUT=>20,CURLOPT_USERAGENT=>'68k.epoch/1.0',
            CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS));
        $response=curl_exec($ch);
        if ($response===false) { curl_close($ch); throw new RuntimeException('Could not retrieve the article.'); }
        $status=curl_getinfo($ch,CURLINFO_RESPONSE_CODE); $size=curl_getinfo($ch,CURLINFO_HEADER_SIZE);
        $headers=substr($response,0,$size); $body=substr($response,$size); curl_close($ch);
        if (in_array($status,array(301,302,303,307,308),true)) {
            if (!preg_match('/^Location:\s*(.+)$/im',$headers,$m)) throw new RuntimeException('Invalid publisher redirect.');
            $next=trim($m[1]);
            if (strpos($next,'/')===0) $next='https://www.theepochtimes.com'.$next;
            $url=$next; continue;
        }
        if ($status<200 || $status>=300) throw new RuntimeException('Publisher returned HTTP '.$status.'.');
        return $body;
    }
    throw new RuntimeException('Too many redirects.');
}
function copy_safe_nodes($source,$target) {
    $allowed=array('p','br','h1','h2','h3','h4','ul','ol','li','blockquote','strong','b','em','i','a');
    foreach ($source->childNodes as $child) {
        if ($child->nodeType===XML_TEXT_NODE) { $target->appendChild($target->ownerDocument->createTextNode($child->nodeValue)); continue; }
        if ($child->nodeType!==XML_ELEMENT_NODE) continue;
        $tag=strtolower($child->nodeName);
        if (!in_array($tag,$allowed,true)) { copy_safe_nodes($child,$target); continue; }
        $new=$target->ownerDocument->createElement($tag);
        if ($tag==='a') {
            $href=$child->getAttribute('href');
            if (filter_var($href,FILTER_VALIDATE_URL) && strtolower(parse_url($href,PHP_URL_SCHEME))==='https') $new->setAttribute('href',$href);
        }
        $target->appendChild($new);
        copy_safe_nodes($child,$new);
    }
}
function safe_article_html($html) {
    $src=new DOMDocument(); libxml_use_internal_errors(true);
    $src->loadHTML('<?xml encoding="UTF-8">'.$html,LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING); libxml_clear_errors();
    $dst=new DOMDocument('1.0','UTF-8'); $root=$dst->createElement('div'); $dst->appendChild($root);
    $body=$src->getElementsByTagName('body')->item(0);
    if ($body) copy_safe_nodes($body,$root);
    $out=''; foreach ($root->childNodes as $node) $out.=$dst->saveHTML($node);
    return $out;
}
$url=isset($_GET['url']) ? trim($_GET['url']) : '';
$title='Article'; $content=''; $error='';
try {
    if (!allowed_article_url($url)) throw new RuntimeException('Please open an article from The Epoch Times news feed.');
    $html=fetch_article($url);
    $config=new Configuration(); $config->setArticleByLine(false);
    $reader=new Readability($config); $reader->parse($html);
    $title=$reader->getTitle() ?: 'Article';
    $content=safe_article_html($reader->getContent());
} catch (Throwable $e) { $error=$e->getMessage(); }
?>
<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 2.0//EN">
<html><head><title><?php echo h($title); ?></title>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head>
<body><small><a href="index.php">Back to 68k.epoch</a><?php if (allowed_article_url($url)): ?> | <a href="<?php echo h($url); ?>">Original article</a><?php endif; ?></small>
<hr><h1><?php echo h($title); ?></h1>
<?php if ($error): ?><p><?php echo h($error); ?></p><?php else: ?><?php echo $content; ?><?php endif; ?>
<hr><small><a href="index.php">Back to headlines</a></small></body></html>