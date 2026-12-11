import json
import re
import sys
from pathlib import Path

from playwright.sync_api import sync_playwright

BASE = "http://127.0.0.1:8001"
OUT = Path(r"C:\laragon\www\jarisign_laravel\tests\browser")
OUT.mkdir(parents=True, exist_ok=True)
failures = []


def check(condition, label):
    print(("PASS " if condition else "FAIL ") + label)
    if not condition:
        failures.append(label)


with sync_playwright() as pw:
    browser = pw.chromium.launch(
        channel="msedge",
        headless=True,
        args=[
            "--use-fake-ui-for-media-stream",
            "--use-fake-device-for-media-stream",
        ],
    )
    context = browser.new_context(
        viewport={"width": 1280, "height": 900},
        permissions=["clipboard-read", "clipboard-write"],
    )
    page = context.new_page()
    console_errors = []
    page_errors = []
    logged = []

    def on_console(m):
        # TFLite prints a benign "INFO: Created TensorFlow Lite ... delegate" line
        # on its stderr stream, which Playwright surfaces as a console error.
        if m.type == "error" and not m.text.startswith("INFO: Created TensorFlow Lite"):
            console_errors.append(m.text)

    page.on("console", on_console)
    page.on("pageerror", lambda e: page_errors.append(str(e)))
    page.on("response", lambda r: logged.append((r.url, r.status)) if r.url.endswith("/recognitions") else None)

    # 1. Public recognition page and model loading
    page.goto(BASE + "/", wait_until="load")
    check(page.title().startswith("JariSign"), "page title")
    check(page.locator("a[href='#main']").count() == 1, "skip link present")
    check(page.locator("main#main").count() == 1, "main landmark")
    page.wait_for_function("document.getElementById('status').textContent.includes('Ready')", timeout=180000)
    check(True, "model and landmarker load (status Ready)")
    check(page.locator("#debug-toggle").is_hidden(), "debug toggle hidden for guest")
    check(page.locator("#record").is_disabled(), "record disabled before camera")

    # 2. Camera (fake device), capture, uncertain attempt is logged
    page.click("#start-camera")
    page.wait_for_function("document.getElementById('record').disabled === false", timeout=30000)
    check(True, "camera starts and record enables")
    with page.expect_response(lambda r: r.url.endswith("/recognitions"), timeout=90000) as response_info:
        page.click("#record")
        page.wait_for_function("document.getElementById('result-state').textContent === 'Not recognised'", timeout=60000)
    logged_response = response_info.value
    check(logged_response.status in (200, 201), "failed attempt logged")
    check(page.locator("#result-secondary").inner_text().strip() != "", "error result explains the failure")
    check(not page_errors, "no page errors: " + "; ".join(page_errors))
    check(not console_errors, "no console errors: " + "; ".join(console_errors))

    # 3. Transcript edit, copy, clear
    page.fill("#transcript", "abang kucing")
    page.click("#copy-transcript")
    page.wait_for_timeout(300)
    copied = page.evaluate("navigator.clipboard.readText()")
    check(copied.strip() == "abang kucing", "transcript copy")
    page.click("#clear-transcript")
    check(page.locator("#transcript").inner_text().strip() == "", "transcript clear")

    # 4. Library
    page.goto(BASE + "/library", wait_until="load")
    check(page.locator("ul img").count() >= 20, "library lists diagrams (paginated)")
    check(page.locator("nav a", has_text="Library").count() >= 1, "library nav link")
    first_card = page.locator("main ul li a").first
    first_card.click()
    page.wait_for_load_state("load")
    check(page.locator("main img").count() >= 1, "library detail diagram")
    check(page.locator("main dl").count() == 1, "library detail metadata")

    # 5. Admin login and CRUD pages
    page.goto(BASE + "/login", wait_until="load")
    page.fill("#email", "admin@jarisign.test")
    page.fill("#password", "password")
    page.click("button[type=submit]")
    page.wait_for_url(BASE + "/", timeout=30000)
    check(page.locator("nav a", has_text="Admin").count() >= 1, "admin nav visible after login")
    check(page.locator("#debug-toggle").is_visible(), "debug toggle visible to admin when flag on")

    for path, marker in [
        ("/admin/glosses", "New gloss"),
        ("/admin/models", "Register a model"),
        ("/admin/users", "Create a user"),
        ("/admin/feedback", "Feedback"),
        ("/admin/logs", "Export CSV"),
    ]:
        page.goto(BASE + path, wait_until="load")
        check(page.locator("body").inner_text().find(marker) >= 0, f"admin page {path}")

    # 6. Language toggle on library
    page.goto(BASE + "/library", wait_until="load")
    label = page.locator("main ul li a p[data-bm]").first
    bm_text = label.inner_text()
    page.click("[data-lang-toggle]")
    page.wait_for_timeout(200)
    en_text = label.inner_text()
    expected_en = label.get_attribute("data-en")
    check(en_text == expected_en and en_text != bm_text, "language toggle switches labels")
    page.click("[data-lang-toggle]")

    page.screenshot(path=str(OUT / "library.png"), full_page=False)
    page.goto(BASE + "/", wait_until="load")
    page.wait_for_function("document.getElementById('status').textContent.includes('Ready')", timeout=180000)
    page.screenshot(path=str(OUT / "recognition.png"), full_page=True)

    # 7. Accessibility scan (WCAG A/AA), light and dark themes
    axe_path = str(Path("node_modules/axe-core/axe.min.js").resolve())
    for theme in ("light", "dark"):
        page.goto(BASE + "/", wait_until="load")
        page.evaluate(f"localStorage.setItem('jarisign-theme', '{theme}')")
        for path in ("/", "/library"):
            page.goto(BASE + path, wait_until="load")
            page.add_script_tag(path=axe_path)
            violations = page.evaluate(
                """async () => (await axe.run(document, { runOnly: ['wcag2a', 'wcag2aa'] }))
                    .violations.map(v => ({ id: v.id, impact: v.impact, nodes: v.nodes.length }))"""
            )
            print("axe", theme, path, violations)
            serious = [v for v in violations if v["impact"] in ("serious", "critical")]
            check(not serious, f"no serious axe violations on {path} ({theme})")

    browser.close()

print("failures:", json.dumps(failures, indent=2))
sys.exit(1 if failures else 0)
