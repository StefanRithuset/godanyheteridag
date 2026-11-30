<?php
// Visar tidningen och räknar besöket (ingen cookie, inga personuppgifter sparas).
require __DIR__ . '/config.php';

function gn_is_bot(string $ua): bool {
    return $ua === '' || preg_match('/bot|crawl|spider|slurp|preview|facebookexternalhit|curl|wget|python|monitor|uptime/i', $ua) === 1;
}

$page = __DIR__ . '/sida.html';
$ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && !gn_is_bot($ua)) {
    if (!is_dir(GN_DATA)) @mkdir(GN_DATA, 0750, true);
    $day = date('Y-m-d');
    // Dagligt salt gör att samma besökare inte kan följas mellan dagar.
    $saltFile = GN_DATA . "/salt-$day";
    if (!is_file($saltFile)) @file_put_contents($saltFile, bin2hex(random_bytes(16)), LOCK_EX);
    $salt = @file_get_contents($saltFile) ?: 'x';
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $id = substr(hash('sha256', $salt . $ip . $ua), 0, 16);
    @file_put_contents(GN_DATA . "/visits-$day.log", $id . "\n", FILE_APPEND | LOCK_EX);
    // Rensa salt äldre än i dag.
    foreach (glob(GN_DATA . '/salt-*') ?: [] as $f) if (basename($f) !== "salt-$day") @unlink($f);
}

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-cache');
if (is_file($page)) {
    readfile($page);
} else {
    echo '<!DOCTYPE html><meta charset="utf-8"><title>Goda nyheter</title><p style="font:18px sans-serif;padding:2em">Dagens tidning är på väg. Titta in igen om en stund.</p>';
}
