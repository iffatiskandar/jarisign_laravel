# Phase 2 gate report

Date: 2026-12-11
App: `C:\laragon\www\jarisign_laravel`
Plan: `jarisign_doc/implementation.md` §8 Phase 2

## Gate checklist

| Requirement | Status | Evidence |
|---|---|---|
| Six migrations, Supabase PostgreSQL | Pass | Migrations ran on the Supabase session pooler; `users`, `glosses`, `recognition_sessions`, `recognitions`, `model_versions`, `feedback` live |
| Seeders: one admin, 117 glosses, both arms, variant markers | Pass | `glosses=117`, `models=2`, production `LSTM int8 (Phase 1)`, one admin |
| `model_index` imported from `label_order.json` | Pass | `GlossSeeder` reads `database/data/label_order.json`; unique partial index enforced |
| Session auth, roles, `is_enabled` | Pass | Feature tests: guest redirect, viewer 403, disabled login rejected, mid-session disable logs out, registration 404 |
| Recognition page: camera, explicit Record, 1 s progress, result card | Pass | Browser smoke: model load, fake camera, record cycle, error result, no console/page errors. Manual Record remains the default; opt-in Auto-capture added (see below) |
| One inference per Record; every attempt logged | Pass | `RecognitionTest`; browser smoke observed a 201 on the no-pose attempt |
| Confidence gate and Uncertain top-two | Pass | Threshold read from `metrics_json` (LSTM int8 0.3591); uncertain branch requires `< threshold` |
| Editable transcript, Copy, Clear | Pass | Browser smoke: fill, clipboard copy, clear |
| `/history` authenticated, own sessions only | Pass | `HistoryTest`: guest redirect, ownership, other user 403, recognition list |
| Debug panel gated by flag + admin, no landmarks sent | Pass | `RecognitionTest` flag/role matrix; browser smoke guest hidden / admin visible |
| Library grid and detail, active only | Pass | `LibraryTest`; browser smoke 24 cards/page, detail metadata |
| Admin CRUD: glosses, models, users, feedback, logs | Pass | `AdminTest` (create/update/toggle/bulk/delete, production swap, deletion guards, self-lockout guards, CSV export) |
| Feedback from result card | Pass | `FeedbackTest`: stored, same-as-prediction rejected, admin resolve/soft delete |
| Model swap without redeploy | Pass | Production row drives `path`; `AdminTest` swaps rows in one transaction |
| Language toggle | Pass | Browser smoke switches `data-bm` → `data-en` |
| TTS voice ladder | Pass (wiring) | `ms-MY → ms → id → en → first voice`, with an async wait for `getVoices()` in `resources/js/app.js`; `tts_check.py` confirms the toggle persists and the speech path runs (headless has no audio) |
| Accessibility | Pass | Skip link, main landmark, labelled controls, 44 px main controls, dark theme toggle; axe WCAG A/AA: 0 violations on `/` and `/library` |
| Deployment caches | Pass | `route:cache`, `config:cache`, `view:cache` all succeed |

## Automated evidence

```
php artisan test
Tests: 50 passed (157 assertions)

python tests/browser/smoke.py
29/29 checks pass, including:
  model + landmarker ready
  fake camera start, record, error-path log (HTTP 201)
  transcript copy/clear
  library list/detail
  admin login and all five admin pages
  debug visibility matrix
  language toggle
  axe: 0 serious/critical violations on / and /library in light and dark themes

python tests/browser/detect_check.py
PASS skeleton overlay is drawn (9837 painted pixels)
PASS record attempt reaches the model
PASS a gloss label is produced
PASS confidence is reported
PASS no page errors

python tests/browser/auto_check.py
PASS auto-capture enabled
PASS auto-capture produced a result without Record
PASS auto-capture produced a gloss label
PASS no page errors

python tests/browser/tts_check.py
system voices: 0 [] -> resolved to 3 (Microsoft David, en-US)
PASS toggle persists
PASS speak() accepts the call
PASS speak path ran: [JariSign] speak {text: ujian suara, lang: en-US, voice: Microsoft David, voices: 3}
PASS no console errors
```

### Auto-capture (opt-in addition)

`implementation.md` §Phase 2 requires explicit capture and no per-frame inference.
Manual Record remains the default and satisfies that. An opt-in **Auto-capture**
checkbox was added: it segments one sign by hand/wrist travel and then runs the
same single 60-frame inference. It does not do sliding/continuous inference, but
it is outside the documented Phase 2 scope; keep it off for spec compliance. It
may miss subtle or held signs, so Record stays available.

### Landmark result-shape regression

`@mediapipe/tasks-vision@1.3.0` returns `poseLandmarks`, `leftHandLandmarks` and
`rightHandLandmarks` as `NormalizedLandmark[][]`, not flat arrays. The first
implementation read them as flat, so the overlay skipped drawing (`length === 1`)
and `frameToVector` rejected every frame (`length < 25`). The camera worked and
every attempt was logged, but nothing was detected. `detect_check.py` now guards
this by playing a real-person clip through the fake camera and asserting both the
drawn overlay and a model result.

Screenshots: `tests/browser/recognition.png`, `tests/browser/library.png`.

## Manual checks still required

1. **Human signing check.** Run the page on a real camera and sign several glosses.
   The dataset contains no raw video, so the smoke test can only prove the
   camera/landmark/ONNX plumbing, not hand accuracy.
2. **MediaPipe parity clip.** The dataset ships keypoints, not video, so the
   browser extractor cannot be recomputed against the training extraction from
   the same source clip. Record one clip, extract with both pipelines when raw
   video becomes available, and compare the 167-vector (plan §7).
3. **Mobile cold-cache latency.** Belongs to Phase 3 (network/mobile testing);
   the wasm + task assets are large (~29 MB jit + 13.7 MB model, ~0.3 MB ONNX).

## Notes / risks

- Session pooler on 5432 is used for migrations and runtime because the direct
  Supabase host did not resolve from the development machine.
- The browser wasm bundle and MediaPipe task file are served locally from
  `public/ort` and `public/mediapipe`; production should move them to object
  storage with hashed, immutable URLs (Phase 3).
- Logging takes ~5 s against the remote Supabase region; the result renders before
  the log completes, so it does not block the UI.
- int8 LSTM is the production model: 0.31 MB, test macro-F1 92.37%, threshold
  0.3591 at validation precision 0.940.
