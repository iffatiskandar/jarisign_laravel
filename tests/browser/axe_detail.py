from playwright.sync_api import sync_playwright
from pathlib import Path

BASE = "http://127.0.0.1:8001"
axe = str(Path("node_modules/axe-core/axe.min.js").resolve())

with sync_playwright() as pw:
    b = pw.chromium.launch(channel="msedge", headless=True)
    p = b.new_page(viewport={"width": 1280, "height": 900})
    for path in ("/", "/library"):
        p.goto(BASE + path, wait_until="load")
        if path == "/":
            p.wait_for_function("document.getElementById('status').textContent.includes('Ready')", timeout=180000)
        p.add_script_tag(path=axe)
        data = p.evaluate(
            """async () => {
                const r = await axe.run(document, {runOnly: ['wcag2a', 'wcag2aa']});
                return r.violations.map(v => ({id: v.id, impact: v.impact, help: v.help,
                    nodes: v.nodes.map(n => ({target: n.target, html: n.html.slice(0,300),
                        summary: n.failureSummary}))}));
            }"""
        )
        print("====", path)
        for v in data:
            print(v["id"], v["impact"], v["help"])
            for n in v["nodes"]:
                print("  ", n["target"])
                print("   ", n["summary"])
                print("   ", n["html"][:200])
    b.close()
