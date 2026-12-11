"""TTS wiring check. Audio cannot be asserted in headless mode, but this verifies
the toggle persists, speak() runs, a voice decision is logged, and nothing errors."""
import sys

from playwright.sync_api import sync_playwright

BASE = "http://127.0.0.1:8001"
failures = []


def check(ok, label):
    print(("PASS " if ok else "FAIL ") + label)
    if not ok:
        failures.append(label)


with sync_playwright() as pw:
    browser = pw.chromium.launch(channel="msedge", headless=True)
    page = browser.new_page()
    messages = []
    page.on("console", lambda m: messages.append((m.type, m.text)))

    page.goto(BASE + "/", wait_until="load")
    page.wait_for_function(
        "document.getElementById('status').textContent.includes('Ready')", timeout=180000
    )

    voices = page.evaluate("speechSynthesis.getVoices().map(v => v.lang + ':' + v.name)")
    print("system voices:", len(voices), voices[:6])

    page.check("#tts-toggle")
    check(page.evaluate("localStorage.getItem('jarisign-tts')") == "on", "toggle persists")

    ok = page.evaluate("window.JariSign.speak('ujian suara')")
    check(ok is True, "speak() accepts the call")

    page.wait_for_timeout(1800)
    spoke = [m for m in messages if "[JariSign] speak" in m[1]]
    check(bool(spoke), "speak path ran")
    for line in spoke:
        print("  ", line[1])
    errors = [
        m for m in messages
        if m[0] == "error" and not m[1].startswith("INFO: Created TensorFlow Lite")
    ]
    check(not errors, "no console errors: " + "; ".join(m[1] for m in errors))

    browser.close()

print("failures:", failures)
sys.exit(1 if failures else 0)
