"""Auto-capture check: a moving person clip is played through Edge's fake camera,
the Auto-capture toggle is enabled, and the test waits for a result without ever
pressing Record."""
import os
import sys
from pathlib import Path

import numpy as np
from PIL import Image
from playwright.sync_api import sync_playwright

BASE = "http://127.0.0.1:8001"
FIXTURE = Path(__file__).resolve().parent / "fixtures" / "person.jpg"
CLIP = Path(os.environ["TEMP"]) / "jarisign-motion.y4m"
CANVAS_W, CANVAS_H = 1100, 1200
failures = []


def check(ok, label):
    print(("PASS " if ok else "FAIL ") + label)
    if not ok:
        failures.append(label)


def to_yuv(img):
    rgb = np.asarray(img.convert("RGB")).astype(np.float32)
    r, g, b = rgb[..., 0], rgb[..., 1], rgb[..., 2]
    y = np.clip(0.299 * r + 0.587 * g + 0.114 * b, 0, 255).astype(np.uint8).tobytes()
    u = np.clip(-0.168736 * r - 0.331264 * g + 0.5 * b + 128, 0, 255)
    v = np.clip(0.5 * r - 0.418688 * g - 0.081312 * b + 128, 0, 255)
    return y + u[::2, ::2].astype(np.uint8).tobytes() + v[::2, ::2].astype(np.uint8).tobytes()


def build_clip():
    person = Image.open(FIXTURE).convert("RGB")
    person = person.resize((800, 1200))
    frames = []
    # 90 frames at 30 fps = 3 s: still, move right, hold, move back, still.
    for i in range(90):
        if i < 10:
            offset = 0
        elif i < 30:
            offset = int(160 * (i - 10) / 19)
        elif i < 60:
            offset = 160
        elif i < 80:
            offset = int(160 * (1 - (i - 60) / 19))
        else:
            offset = 0
        canvas = Image.new("RGB", (CANVAS_W, CANVAS_H), (90, 90, 90))
        canvas.paste(person, (100 + offset, 0))
        frames.append(to_yuv(canvas))

    with CLIP.open("wb") as fh:
        fh.write(f"YUV4MPEG2 W{CANVAS_W} H{CANVAS_H} F30:1 Ip A1:1 C420jpeg\n".encode())
        for frame in frames:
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

    page.check("#auto-toggle")
    check(page.is_checked("#auto-toggle"), "auto-capture enabled")

    try:
        page.wait_for_function(
            "['Accepted','Uncertain'].includes(document.getElementById('result-state').textContent)",
            timeout=35000,
        )
    except Exception:
        for _ in range(6):
            print(page.evaluate(
                "({state: document.getElementById('recognition-root').dataset.autoState,"
                " motion: document.getElementById('recognition-root').dataset.autoMotion,"
                " status: document.getElementById('status').textContent,"
                " result: document.getElementById('result-state').textContent})"
            ))
            page.wait_for_timeout(1000)
        raise
    state = page.locator("#result-state").text_content().strip().lower()
    label = page.locator("#result-label").text_content().strip()
    print("auto result:", state, "|", label)
    check(state in ("accepted", "uncertain"), "auto-capture produced a result without Record")
    check(label not in ("", "—"), "auto-capture produced a gloss label")
    check(not errors, "no page errors: " + "; ".join(errors))

    browser.close()

CLIP.unlink(missing_ok=True)
print("failures:", failures)
sys.exit(1 if failures else 0)
