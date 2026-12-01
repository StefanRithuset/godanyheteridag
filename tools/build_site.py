#!/usr/bin/env python3
"""Bygger den publika sidan i site/ från artefaktens filer.

Användning:
  python3 tools/build_site.py <artefaktens index.html> <artefaktens news.json>

- site/index.html = artefaktens index.html, där bildkoden även accepterar
  lokala sökvägar (img/<nyckel>.jpg).
- site/news.json  = artefaktens news.json, men "bilder" pekar bara på bilder
  som faktiskt finns i site/img/ (<nyckel>.jpg). Övriga artiklar visar
  sin ritade illustration.
"""
import json, os, sys, re

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
SITE = os.path.join(ROOT, "site")

OLD = 'im&&/^[A-Za-z0-9]{8,64}$/.test(im)?`<img class="pic" src="/_blob/${im}"'
NEW = 'im&&/^(img\\/[A-Za-z0-9._-]+|[A-Za-z0-9]{8,64})$/.test(im)?`<img class="pic" src="${im.startsWith("img/")?im:"/_blob/"+im}"'

ICONS = ('<link rel="apple-touch-icon" href="apple-touch-icon.png">\n'
         '<link rel="icon" type="image/png" href="favicon.png">\n'
         '<link rel="manifest" href="manifest.webmanifest">')

COMPAT = [
    ('String(s??"")', 'String(s==null?"":s)'),
    ('window.claude?.use?.("db")', '(window.claude&&window.claude.use?window.claude.use("db"):null)'),
    ('days[0]?.date||null', '(days[0]&&days[0].date)||null'),
]

def build_index(src):
    html = open(src, encoding="utf-8").read()
    # Artefaktens fil kan vara inlindad i ett yttre dokument: ta ut den inre sidan.
    i = html.find("<!DOCTYPE html>")
    if i > 0:
        j = html.rfind("</html>", 0, html.rfind("</html>"))
        html = html[i:j + len("</html>")] + "\n" if j > i else html[i:]
    if OLD in html:
        html = html.replace(OLD, NEW)
    elif NEW not in html:
        sys.exit("FEL: hittade inte bildkoden i index.html – sidan har ändrats, anpassa tools/build_site.py")
    # Äldre Safari (iPad med iOS 12/13) förstår inte ?? och ?. – byt mot äldre skrivsätt.
    for a, b in COMPAT:
        html = html.replace(a, b)
    share = open(os.path.join(ROOT, "tools", "share.html"), encoding="utf-8").read()
    if "sharebtn" not in html:
        i = html.rfind("</body>")
        html = html[:i] + share + html[i:]
    if 'rel="apple-touch-icon"' not in html:
        html = html.replace("</title>", "</title>\n" + ICONS, 1)
    open(os.path.join(SITE, "index.html"), "w", encoding="utf-8").write(html)

def build_news(src):
    d = json.load(open(src, encoding="utf-8"))
    days = [x for x in d.get("days", []) if isinstance(x, dict) and isinstance(x.get("date"), str)]
    days.sort(key=lambda x: x["date"], reverse=True)
    days = days[:14]
    imgdir = os.path.join(SITE, "img")
    have = set(os.listdir(imgdir)) if os.path.isdir(imgdir) else set()
    bilder = {}
    for k in (d.get("bilder") or {}):
        if re.fullmatch(r"[A-Za-z0-9._-]+", k) and f"{k}.jpg" in have:
            bilder[k] = f"img/{k}.jpg"
    out = {"updated": d.get("updated"), "bilder": bilder, "days": days}
    p = os.path.join(SITE, "news.json")
    json.dump(out, open(p, "w", encoding="utf-8"), ensure_ascii=False)
    json.load(open(p, encoding="utf-8"))
    print(f"news.json: {len(days)} dagar, {len(bilder)} egna bilder (av {len(d.get('bilder') or {})})")

if __name__ == "__main__":
    if len(sys.argv) != 3:
        sys.exit(__doc__)
    build_index(sys.argv[1])
    build_news(sys.argv[2])
