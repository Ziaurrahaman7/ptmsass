"""USER_GUIDE.md -> USER_GUIDE.html (styled, Feedback column)"""
import html
import re
from pathlib import Path

BASE = Path(__file__).parent
MD = BASE / "USER_GUIDE.md"
OUT = BASE / "USER_GUIDE.html"

CSS = """
:root {
  --bg:#0b0f14; --card:#141c27; --text:#e7edf4; --muted:#8b98a8;
  --accent:#22d3ee; --accent2:#a78bfa; --border:#243044;
  --feedback:#1a2420; --feedback-border:#2d4a3a;
}
* { box-sizing: border-box; }
body { margin:0; font-family: 'Segoe UI', system-ui, sans-serif; background: var(--bg); color: var(--text); line-height:1.65; }
.layout { display:grid; grid-template-columns: 260px 1fr; min-height:100vh; }
@media (max-width: 900px) { .layout { grid-template-columns: 1fr; } nav.toc { display:none; } }
nav.toc {
  position: sticky; top:0; align-self:start; height:100vh; overflow-y:auto;
  padding:1.25rem 1rem; border-right:1px solid var(--border); background:#0d1218;
}
nav.toc h2 { font-size:0.75rem; text-transform:uppercase; letter-spacing:0.08em; color:var(--muted); margin:0 0 10px; }
nav.toc a { display:block; font-size:0.85rem; color:var(--muted); text-decoration:none; padding:6px 8px; border-radius:6px; }
nav.toc a:hover { color:var(--accent); background:rgba(34,211,238,0.08); }
main { padding:2rem 2.5rem 4rem; max-width: 980px; }
.hero {
  padding:1.5rem 1.75rem; border-radius:14px; margin-bottom:2rem;
  background: linear-gradient(135deg, rgba(34,211,238,0.12), rgba(167,139,250,0.08));
  border:1px solid rgba(34,211,238,0.25);
}
.hero h1 { margin:0 0 8px; font-size:1.65rem; letter-spacing:-0.02em; }
.hero p { margin:4px 0; color:var(--muted); font-size:0.95rem; }
.badge { display:inline-block; font-size:10px; font-family:Consolas,monospace; padding:3px 8px; border-radius:6px;
  background:rgba(167,139,250,0.15); color:#c4b5fd; border:1px solid rgba(167,139,250,0.35); margin-right:6px; }
h2 { font-size:1.3rem; color:var(--accent); margin-top:2.5rem; padding-bottom:0.35rem; border-bottom:1px solid var(--border); }
h2.role-super { color:#f472b6; }
h2.role-admin { color:#a78bfa; }
h2.role-emp { color:#22d3ee; }
h2.role-client { color:#4ade80; }
h3 { font-size:1.05rem; color:var(--muted); margin-top:1.5rem; }
p { margin:0.6rem 0; }
table { width:100%; border-collapse:collapse; margin:1rem 0 1.5rem; font-size:0.88rem; background:var(--card); border-radius:10px; overflow:hidden; }
th, td { border:1px solid var(--border); padding:0.55rem 0.7rem; text-align:left; vertical-align:top; }
th { background:rgba(34,211,238,0.1); color:var(--accent); font-weight:600; }
th.feedback-col, td.feedback-col {
  min-width:120px; background:var(--feedback); border-color:var(--feedback-border);
  color:var(--muted); min-height:2.5em;
}
.feedback-hint { font-size:0.8rem; color:#4ade80; margin:-0.5rem 0 1rem; }
tr:nth-child(even) td:not(.feedback-col) { background:rgba(255,255,255,0.02); }
code { font-family:Consolas,monospace; font-size:0.86em; background:rgba(0,0,0,0.35); padding:0.12em 0.35em; border-radius:4px; }
pre { background:#080c10; border:1px solid var(--border); border-radius:8px; padding:1rem; overflow-x:auto; }
hr { border:none; border-top:1px solid var(--border); margin:2rem 0; }
.footer { margin-top:2.5rem; font-size:0.85rem; color:var(--muted); font-style:italic; }
@media print {
  body { background:#fff; color:#111; }
  nav.toc { display:none; }
  .layout { display:block; }
  td.feedback-col, th.feedback-col { background:#f5f5f5; min-height:48px; }
}
"""


def inline(text: str) -> str:
    text = html.escape(text)
    text = re.sub(r"\*\*(.+?)\*\*", r"<strong>\1</strong>", text)
    text = re.sub(r"`([^`]+)`", r"<code>\1</code>", text)
    return text


def h2_class(title: str) -> str:
    if "Superadmin" in title or title.startswith("১."):
        return "role-super"
    if "Company Admin" in title or title.startswith("২."):
        return "role-admin"
    if "Employee" in title or title.startswith("৩."):
        return "role-emp"
    if "Client" in title or title.startswith("৪."):
        return "role-client"
    return ""


def md_to_html(body: str) -> tuple[str, list[tuple[str, str]]]:
    lines = body.splitlines()
    out: list[str] = []
    toc: list[tuple[str, str]] = []
    i = 0
    while i < len(lines):
        line = lines[i]
        if line.startswith("# "):
            out.append(f'<div class="hero"><h1>{inline(line[2:].strip())}</h1>')
            i += 1
            while i < len(lines) and lines[i].strip() and not lines[i].startswith("#"):
                if lines[i].startswith("**"):
                    out.append(f"<p>{inline(lines[i].strip())}</p>")
                i += 1
            out.append('<p><span class="badge">Feedback column</span> UAT / training notes in green cells</p></div>')
            continue
        if line.startswith("## "):
            title = line[3:].strip()
            slug = re.sub(r"[^\w\u0980-\u09FF]+", "-", title).strip("-").lower()[:50]
            cls = h2_class(title)
            out.append(f'<h2 id="{slug}" class="{cls}">{inline(title)}</h2>')
            toc.append((title, slug))
            if "Feedback" in title or "শুরু" in title:
                pass
            i += 1
            continue
        if line.startswith("### "):
            out.append(f"<h3>{inline(line[4:].strip())}</h3>")
            i += 1
            continue
        if line.strip() == "---":
            out.append("<hr>")
            i += 1
            continue
        if line.startswith("|") and i + 1 < len(lines) and "---" in lines[i + 1]:
            header = [c.strip() for c in line.strip("|").split("|")]
            has_feedback = any("feedback" in h.lower() for h in header)
            i += 2
            rows = []
            while i < len(lines) and lines[i].strip().startswith("|"):
                rows.append([c.strip() for c in lines[i].strip("|").split("|")])
                i += 1
            if has_feedback:
                out.append('<p class="feedback-hint">Feedback column: client/UAT notes here.</p>')
            out.append("<table><thead><tr>")
            for hi, h in enumerate(header):
                fc = ' class="feedback-col"' if "feedback" in h.lower() else ""
                out.append(f"<th{fc}>{inline(h)}</th>")
            out.append("</tr></thead><tbody>")
            for row in rows:
                out.append("<tr>")
                for ci, cell in enumerate(row):
                    fc = ""
                    if ci < len(header) and "feedback" in header[ci].lower():
                        fc = ' class="feedback-col"'
                    cell_html = inline(cell) if cell else " "
                    out.append(f"<td{fc}>{cell_html}</td>")
                out.append("</tr>")
            out.append("</tbody></table>")
            continue
        if line.strip().startswith("*") and line.strip().endswith("*") and not line.strip().startswith("**"):
            out.append(f'<p class="footer">{inline(line.strip("*").strip())}</p>')
            i += 1
            continue
        if line.strip():
            out.append(f"<p>{inline(line.strip())}</p>")
        i += 1
    return "\n".join(out), toc


def main():
    content = MD.read_text(encoding="utf-8")
    body_html, toc = md_to_html(content)
    nav = ['<nav class="toc"><h2>Contents</h2>']
    for title, slug in toc:
        nav.append(f'<a href="#{slug}">{html.escape(title)}</a>')
    nav.append("</nav>")
    doc = f"""<!DOCTYPE html>
<html lang="bn">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>PTM SaaS — User Guide</title>
<style>{CSS}</style>
</head>
<body>
<div class="layout">
{"".join(nav)}
<main>
{body_html}
</main>
</div>
</body>
</html>
"""
    OUT.write_text(doc, encoding="utf-8")
    print(f"Wrote {OUT}")


if __name__ == "__main__":
    main()