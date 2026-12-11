"""End-to-end check with a real person: a still photo is turned into a Y4M clip,
Edge's fake camera plays it, then the test verifies the skeleton is drawn and a
record attempt reaches the model. Guards the landmark-result shape regression."""
import os
import sys
import subprocess
from pathlib import Path

import numpy as np
from PIL import Image
from playwright.sync_api import sync_playwright

BASE = "http://127.0.0.1:8001"
FIXTURE = Path(__file__).resolve().parent / "fixtures" / "person.jpg"
CLIP = Path(os.environ["TEMP"]) / "jarisign-person.y4m"
failures = []


def check(ok, label):
    print(("PASS " if ok else "FAIL ") + label)
    if not ok:
        failures.append(label)


def build_clip(frames=12):
    img = Image.open(FIXTURE).convert("RGB")
    w, h = img.size
    w -= w % 2
    h -= h % 2
    img = img.crop((0, 0, w, h))
    rgb = np.asarray(img).astype(np.float32)
    r, g, b = rgb[..., 0], rgb[..., 1], rgb[..., 2]
    y = np.clip(0.299 * r + 0.587 * g + 0.114 * b, 0, 255).astype(np.uint8).tobytes()
    u = np.clip(-0.168736 * r - 0.331264 * g + 0.5 * b + 128, 0, 255)
    v = np.clip(0.5 * r - 0.418688 * g - 0.081312 * b + 128, 0, 255)
    frame = y + u[::2, ::2].astype(np.uint8).tobytes() + v[::2, ::2].astype(np.uint8).tobytes()
    with CLIP.open("wb") as fh:
        fh.write(f"YUV4MPEG2 W{w} H{h} F30:1 Ip A1:1 C420jpeg\n".encode())
        for _ in range(frames):
            fh.write(b"FRAME\n")
            fh.write(frame)


build_clip()

with sync_playwright() as pw:
    browser = pw.chromium.launch(
        channel="msedge",
        headless=True,
        args=[
            "--use-fake-ui-for-media-stream",
            "--use-fake-device-for-media-stream",
            f"--use-file-for-fake-video-capture={CLIP}",
        ],
    )
    page = browser.new_page(viewport={"width": 1280, "height": 900})
    errors = []
    page.on("pageerror", lambda e: errors.append(str(e)))

    page.goto(BASE + "/", wait_until="load")
    page.wait_for_function(
        "document.getElementById('status').textContent.includes('Ready')", timeout=180000
    )
    page.click("#start-camera")
    page.wait_for_function(
        "document.getElementById('record').disabled === false", timeout=30000
    )
    page.wait_for_timeout(3500)

    painted = page.evaluate(
        """() => {
            const c = document.getElementById('camera-overlay');
            const d = c.getContext('2d').getImageData(0, 0, c.width, c.height).data;
            let n = 0;
            for (let i = 3; i < d.length; i += 4) if (d[i]) n += 1;
            return n;
        }"""
    )
    check(painted > 0, f"skeleton overlay is drawn ({painted} painted pixels)")
    print("status before record:", page.locator("#status").inner_text())

    page.click("#record")
    page.wait_for_function(
        "['Accepted','Uncertain'].includes(document.getElementById('result-state').textContent)",
        timeout=60000,
    )
    state = page.locator("#result-state").text_content().strip().lower()
    label = page.locator("#result-label").text_content().strip()
    confidence = page.locator("#result-confidence").text_content().strip()
    print("result:", state, "|", label, "|", confidence)
    check(state in ("accepted", "uncertain"), "record attempt reaches the model")
    check(label not in ("", "—"), "a gloss label is produced")
    check("%" in confidence, "confidence is reported")
    check(not errors, "no page errors: " + "; ".join(errors))

    browser.close()

CLIP.unlink(missing_ok=True)
print("failures:", failures)
sys.exit(1 if failures else 0)
