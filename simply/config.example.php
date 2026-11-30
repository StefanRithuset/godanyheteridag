<?php
date_default_timezone_set('Europe/Stockholm');
// Inställningar för godanyheteridag.se. Byt de två hemliga värdena innan uppladdning.
const GN_SOURCE = 'https://raw.githubusercontent.com/StefanRithuset/godanyheteridag/main/site/';
const GN_SYNC_KEY = 'BYT-MIG-sync';      // lösen för att köra sync.php via webbadress
const GN_STATS_PASSWORD = 'BYT-MIG-stats'; // lösen till statistiksidan
const GN_DATA = __DIR__ . '/data';         // räknardata (skyddas av .htaccess)
