<?php
// Besöksstatistik. Öppna https://godanyheteridag.se/stats.php och ange lösenordet.
require __DIR__ . '/config.php';
session_start();
if (isset($_POST['pw']) && hash_equals(GN_STATS_PASSWORD, (string)$_POST['pw'])) $_SESSION['gn_ok'] = true;
header('Content-Type: text/html; charset=utf-8');
header('X-Robots-Tag: noindex');
echo '<!DOCTYPE html><html lang="sv"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Statistik – Goda nyheter</title>';
echo '<style>body{font:17px/1.5 system-ui,sans-serif;max-width:640px;margin:0 auto;padding:24px;color:#13233f}table{width:100%;border-collapse:collapse}td,th{padding:8px;border-bottom:1px solid #ddd;text-align:right}td:first-child,th:first-child{text-align:left}.bar{background:#c8961e;height:10px;border-radius:5px}input,button{font:inherit;padding:10px;min-height:44px}</style>';
if (empty($_SESSION['gn_ok'])) {
    echo '<h1>Statistik</h1><form method="post"><input type="password" name="pw" placeholder="Lösenord" autofocus> <button>Visa</button></form>'; exit;
}
$rows = [];
foreach (glob(GN_DATA . '/visits-*.log') ?: [] as $f) {
    $day = substr(basename($f, '.log'), 7);
    $lines = file($f, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
    $rows[$day] = [count($lines), count(array_unique($lines))];
}
krsort($rows);
$rows = array_slice($rows, 0, 60, true);
$max = max(array_map(fn($r) => $r[1], $rows ?: [[0, 1]]) ?: [1]);
$tot7 = 0; $i = 0; foreach ($rows as $r) { if ($i++ < 7) $tot7 += $r[1]; }
echo '<h1>Läsare av Goda nyheter</h1><p>Unika läsare senaste 7 dagarna: <b>' . $tot7 . '</b></p>';
echo '<table><tr><th>Dag</th><th>Unika läsare</th><th>Sidvisningar</th><th style="width:30%"></th></tr>';
foreach ($rows as $d => [$v, $u]) {
    $w = $max ? round($u / $max * 100) : 0;
    echo '<tr><td>' . htmlspecialchars($d) . "</td><td>$u</td><td>$v</td><td><div class=\"bar\" style=\"width:$w%\"></div></td></tr>";
}
echo '</table><p style="color:#666;font-size:14px">En "unik läsare" är en kombination av nätverksadress och webbläsare under en dag. Robotar räknas inte. Inga cookies används.</p>';
