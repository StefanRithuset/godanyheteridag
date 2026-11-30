<?php
// Hämtar dagens tidning från GitHub. Körs av ett cronjobb hos Simply,
// antingen som "php sync.php" eller via https://godanyheteridag.se/sync.php?key=<GN_SYNC_KEY>
require __DIR__ . '/config.php';

if (PHP_SAPI !== 'cli' && !hash_equals(GN_SYNC_KEY, (string)($_GET['key'] ?? ''))) {
    http_response_code(403); exit("Nekad\n");
}
header('Content-Type: text/plain; charset=utf-8');

function gn_get(string $path): ?string {
    $url = GN_SOURCE . $path . '?t=' . time();
    if (function_exists('curl_init')) {
        $c = curl_init($url);
        curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_TIMEOUT => 30, CURLOPT_USERAGENT => 'godanyheteridag-sync']);
        $b = curl_exec($c); $code = curl_getinfo($c, CURLINFO_HTTP_CODE);
        return ($b !== false && $code === 200) ? $b : null;
    }
    $b = @file_get_contents($url);
    return $b === false ? null : $b;
}
function gn_put(string $file, string $data): void {
    $tmp = $file . '.tmp';
    file_put_contents($tmp, $data, LOCK_EX);
    rename($tmp, $file);
}

$dir = __DIR__;
$news = gn_get('news.json');
$json = $news ? json_decode($news, true) : null;
if (!is_array($json) || !isset($json['days'])) { echo "FEL: kunde inte hämta news.json\n"; exit(1); }

$html = gn_get('index.html');
if ($html === null || strpos($html, 'news.json') === false) { echo "FEL: kunde inte hämta index.html\n"; exit(1); }

if (!is_dir("$dir/img")) mkdir("$dir/img", 0755, true);
$hämtade = 0; $fel = 0;
foreach (($json['bilder'] ?? []) as $k => $p) {
    if (!is_string($p) || !preg_match('#^img/[A-Za-z0-9._-]+\.jpg$#', $p)) continue;
    if (is_file("$dir/$p")) continue;
    $b = gn_get($p);
    if ($b !== null && strlen($b) > 100) { gn_put("$dir/$p", $b); $hämtade++; } else { $fel++; }
}
// Fasta filer (logotyper, ikoner). Listan hämtas från GitHub (static.txt) så att nya filer kommer med automatiskt.
$static = ['logo.png', 'logo-dark.png'];
$list = gn_get('static.txt');
if ($list !== null) foreach (preg_split('/\s+/', trim($list)) as $f) if (preg_match('/^[A-Za-z0-9._-]+$/', $f)) $static[] = $f;
foreach (array_unique($static) as $f) {
    if (!is_file("$dir/$f") || (time() - filemtime("$dir/$f")) > 3600) {
        $b = gn_get($f); if ($b !== null) gn_put("$dir/$f", $b);
    }
}
gn_put("$dir/news.json", $news);
gn_put("$dir/sida.html", $html);
echo "OK " . date('Y-m-d H:i') . ": " . count($json['days']) . " dagar, $hämtade nya bilder" . ($fel ? ", $fel bilder misslyckades" : '') . "\n";
