# Goda nyheter i dag

Publik version av Stefans tidning **Goda nyheter**, som visas på godanyheteridag.se.

- `site/` – det som visas: `index.html`, `news.json`, logotyper och `img/` (egna bilder, `<bildnyckel>.jpg`).
  Uppdateras varje morgon av Claudes schemalagda uppgifter.
- `simply/` – filer som laddas upp **en gång** till webbhotellet hos Simply (public_html):
  `index.php` (visar sidan + räknar besök), `sync.php` (hämtar från GitHub, körs av cronjobb),
  `stats.php` (statistik), `.htaccess` och `config.php` (skapas från `config.example.php`, ligger inte här).
- `tools/build_site.py` – bygger `site/` från Claude-artefaktens `index.html` och `news.json`.
