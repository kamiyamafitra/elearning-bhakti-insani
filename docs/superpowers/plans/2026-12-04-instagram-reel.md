# Instagram Reel Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** A ~56 s vertical Instagram Reel (1080×1920, 30 fps) of the guru/siswa e-learning site, built in Remotion from real phone-size recordings.

**Architecture:** A Puppeteer recorder (adapted from `promo-video/capture/record.mjs`) drives the site on a throwaway SQLite copy at a phone viewport and writes one short MP4 clip per scene plus `cues.json` (taps, keystrokes, focus/zoom). A Remotion project plays those clips inside a flat 2D phone, with captions, motion-graphic hook/title/swap/outro, and synthesized SFX placed from the cues. All timing comes from one storyboard config.

**Tech Stack:** Node 26, Remotion 4 (`remotion`, `@remotion/cli`, `@remotion/google-fonts`, all on the same exact version), React 18/19 + TypeScript, Vitest, puppeteer-core + system Chrome, ffmpeg-static.

**Spec:** `docs/superpowers/specs/2026-12-04-instagram-reel-design.md`

## Global Constraints

- Output 1080×1920, 30 fps, H.264, total **50–60 s** (target ~56 s).
- **No admin anywhere**: no `/admin` URL, admin menu entry, or admin page in any recorded frame.
- Only the demo SQLite data; never the real MySQL. The recorder works on a fresh *copy* (`promo-reel/capture/demo-work.sqlite`), never on `promo-video/capture/demo.sqlite` itself.
- Captions in Indonesian, bold sans (Plus Jakarta Sans 800), ≥ 64 px, max two lines, inside the safe area: nothing important in the top 220 px or bottom 320 px.
- Look matches the 2D video: accent `#7C3AED`, light backgrounds (`#F6F7FC`), text `#0F1222`, rounded shapes, spring motion.
- Logo: `promo-video/assets/logo.png` (copied into `promo-reel/public/`).
- Outro text exactly: "SMK Bhakti Insani" + "Belajar lebih mudah. Mengajar lebih ringan." No handle, URL or registration line.
- No music, no voiceover. Two renders: `out/reel-instagram.mp4` (with SFX) and `out/reel-instagram-silent.mp4`.
- If any storyboard page looks broken at 390 px wide, **stop and ask the user** before changing app CSS.
- `promo-video/` is not modified. Large outputs (`node_modules/`, `out/`, `public/rec/`, `capture/*.sqlite`, `capture/frames/`) are git-ignored.

## Review Focus

- A recorded page links to or shows an admin area (e.g. an announcement author link, a redirect to `/admin`) → recording must fail loudly, not silently ship it. Tested in Task 2 (`guard` tests) and enforced per frame in Task 3.
- Re-running the recorder after a quiz/grade was already submitted → must start from a fresh DB copy, so the quiz is startable and the submission ungraded again. Task 2 `fresh-db` step, verified in Task 3 by recording twice.
- A clip longer than its storyboard slot → total must still land in 50–60 s (speed-up capped at 1.5×, else fail). Tested in Task 1 (`buildTimeline`).
- Captions with long words overflowing on two lines → `Caption` shrinks font to fit, never below 64 px; storyboard test asserts every caption ≤ 48 characters per line. Task 1 + Task 4.
- SFX for taps/keys landing outside their scene (clip trimmed or sped up) → cues must be mapped through speed and dropped beyond the scene end. Tested in Task 6 (`sfxCues`).

---

### Task 1: Remotion project scaffold and storyboard timeline

**Files:**
- Create: `promo-reel/package.json`, `promo-reel/tsconfig.json`, `promo-reel/remotion.config.ts`, `promo-reel/.gitignore`, `promo-reel/vitest.config.ts`
- Create: `promo-reel/src/index.ts`, `promo-reel/src/Root.tsx`, `promo-reel/src/Reel.tsx`
- Create: `promo-reel/src/storyboard.ts`, `promo-reel/src/timeline.ts`
- Test: `promo-reel/src/timeline.test.ts`

**Interfaces:**
- Produces:
  - `type ClipId = 's-dashboard'|'s-preview'|'s-quiz'|'s-pdf'|'s-grades'|'t-grading'|'t-rapor'|'t-discussion'`
  - `type SceneSpec = { id: string; kind: 'hook'|'title'|'phone'|'swap'|'outro'; caption: string; seconds?: number; clip?: ClipId; speed?: number }`
  - `SCENES: SceneSpec[]` in `storyboard.ts` (order and captions below)
  - `type ClipCues = { fps: number; frames: number; width: number; height: number; focus: [frame: number, scale: number, cx: number, cy: number][]; taps: [frame: number, x: number, y: number][]; keys: number[] }` (x/y/cx/cy normalized 0–1); `type Cues = Record<ClipId, ClipCues>`
  - `type TimedScene = SceneSpec & { from: number; durationInFrames: number; speed: number }`
  - `buildTimeline(scenes: SceneSpec[], cues: Partial<Cues>, fps: number): TimedScene[]`
  - `FPS = 30`, `WIDTH = 1080`, `HEIGHT = 1920`

`SCENES` (captions verbatim from the spec; `seconds` is the slot for non-phone scenes and the *target* for phone scenes):

| id | kind | clip | seconds | caption |
|---|---|---|---|---|
| hook | hook | s-dashboard | 3 | Belajar di SMK Bhakti Insani? Cukup dari HP. |
| title | title | – | 3 | Satu ruang belajar untuk Guru & Siswa |
| preview | phone | s-preview | 8 | Buka materi tanpa unduh. Hemat kuota. |
| quiz | phone | s-quiz | 8 | Kuis dengan timer. Nilai langsung keluar. |
| pdf | phone | s-pdf | 7 | Tugas di kertas? Foto, jadikan satu PDF. |
| grades | phone | s-grades | 4 | Nilai & umpan balik guru, transparan. |
| swap | swap | – | 2 | Untuk Guru |
| grading | phone | t-grading | 6 | Menilai tugas dalam hitungan detik. |
| rapor | phone | t-rapor | 6 | Rapor dihitung otomatis. |
| discussion | phone | t-discussion | 3 | Diskusi kelas, kapan saja. |
| outro | outro | – | 6 | SMK Bhakti Insani · Belajar lebih mudah. Mengajar lebih ringan. |

Timeline rule: non-phone scenes last `seconds`. A phone scene plays its clip at `speed = max(1, clipSeconds / seconds)`; if that exceeds 1.5, `buildTimeline` throws `"<id>: clip too long"`. Duration = `ceil(clipFrames / speed)` in Reel frames. A phone scene whose clip has no cues yet uses `seconds` (placeholder mode, so the project renders before recording). Scenes are back to back (`from` = sum of previous durations).

- [ ] **Step 1: Scaffold.** `package.json` (`"type": "module"`, scripts `studio: remotion studio`, `still: remotion still`, `render: remotion render`, `test: vitest run`), install `remotion @remotion/cli @remotion/google-fonts react react-dom` + dev `typescript @types/react vitest` — all `@remotion/*` and `remotion` pinned to the **same exact** 4.x version. `.gitignore`: `node_modules/ out/ public/rec/ capture/*.sqlite capture/frames/`. Copy `promo-video/assets/logo.png` to `promo-reel/public/logo.png`.

- [ ] **Step 2: Write failing tests** in `timeline.test.ts`:
  - `places scenes back to back`: with no cues, `from` of scene *n* = sum of earlier `durationInFrames`, first `from` = 0, total = 56 s × 30.
  - `speeds up a long clip`: clip of 300 frames at 30 fps, `seconds: 8` → `speed` = 1.25, `durationInFrames` = 240.
  - `keeps a short clip at 1x`: clip 180 frames, `seconds: 8` → `speed` = 1, duration 180.
  - `rejects a clip that needs more than 1.5x`: clip 400 frames, `seconds: 8` → throws `/clip too long/`.
  - `captions fit`: every `SCENES` caption except `outro` (Outro lays out its own text), split at `. ` / `? ` / ` · ` into at most 2 lines, has each line ≤ 48 characters.
  - `total within 50–60 s` for `SCENES` with no cues.

- [ ] **Step 3: Run** `npx vitest run` in `promo-reel/` → FAIL (module not found).

- [ ] **Step 4: Implement** `storyboard.ts` and `buildTimeline` in `timeline.ts`.

- [ ] **Step 5: Run** `npx vitest run` → all PASS.

- [ ] **Step 6: Root + placeholder Reel.** `Root.tsx` registers `Reel` (1080×1920, 30 fps, `durationInFrames` = total of `buildTimeline(SCENES, cues, 30)`; cues loaded from `public/rec/cues.json` via `staticFile` + `calculateMetadata`, `{}` if missing) and `ReelSilent` (same, prop `silent: true`). `Reel` renders each `TimedScene` in a `<Sequence>` showing a plain card with its caption.

- [ ] **Step 7: Verify** `npx remotion still Reel out/check-title.png --frame=100` produces a 1080×1920 PNG with "Satu ruang belajar…" visible (open it).

- [ ] **Step 8: Commit** `feat(reel): scaffold Remotion project and storyboard timeline`.

---

### Task 2: Admin guard, fresh demo DB, mobile recorder core

**Files:**
- Create: `promo-reel/capture/guard.mjs`, `promo-reel/capture/guard.test.mjs`
- Create: `promo-reel/capture/fresh-db.mjs`
- Create: `promo-reel/capture/recorder.mjs` (Recorder class)
- Modify: `.claude/launch.json` (add `reel-demo`)

**Interfaces:**
- Produces:
  - `findAdminLeak({ url: string, html: string }): string | null` — returns a reason or null.
  - `assertNoAdmin(page): Promise<void>` — reads `page.url()` + `document.documentElement.outerHTML`, throws `Error('admin leak: <reason>')`.
  - `class Recorder { constructor(page, clip: ClipId, outDir: string); frame(); hold(sec); move(target, sec?); tap(act?, {nav?}); type(text, cps?); scroll(to, sec?, {el?, at?}); focus(scale: number, target?: string|ElementHandle|[x,y]); save(): ClipCues }` — writes JPEG frames to `capture/frames/<clip>/00000.jpg…`.
  - `fresh-db.mjs`: copies `promo-video/capture/demo.sqlite` → `promo-reel/capture/demo-work.sqlite` (overwrites).

Guard rules (`findAdminLeak`): url path starts with `/admin` → `"url <path>"`; any `href` or `action` attribute containing `/admin` → `"link <value>"`; visible text matching `/Panel Admin|Administrator/i` → `"text <match>"`. Author names such as "Admin" in an announcement byline are allowed only if not a link (covered by the href rule).

- [ ] **Step 1: Write failing tests** `guard.test.mjs` (Vitest):
  - `/siswa/dashboard` with plain HTML → `null`.
  - url `/admin/dashboard` → matches `/url/`.
  - html `<a href="/admin/users">x</a>` on `/siswa/dashboard` → matches `/link/`.
  - html `<form action="http://localhost:8125/admin/x">` → matches `/link/`.
  - html `<span>Panel Admin</span>` → matches `/text/`.
  - html `<small>oleh Admin</small>` → `null`.

- [ ] **Step 2: Run** `npx vitest run capture` → FAIL. **Step 3: Implement** `guard.mjs`. **Step 4: Run** → PASS.

- [ ] **Step 5: Recorder core.** Port `Recorder` from `promo-video/capture/record.mjs:52-130` with these changes: viewport **390×844, DSF 3, `isMobile: true`, `hasTouch: true`**, mobile Chrome user agent; **FPS 30**; the injected guide is a **tap dot** (34 px white circle, `#7C3AED` 3 px ring, 50% opacity, visible only while moving/tapping) instead of the arrow cursor, ripple kept; `tap()` uses `page.touchscreen.tap` (falls back to `mouse.click` for `'triple'`); records `taps` and `keys` frames and `focus` cues; calls `assertNoAdmin(page)` after every navigation and every 30th frame. Keep the virtual clock (`window.__vt`) so the quiz timer runs at video speed, and the slowed CSS animations.

- [ ] **Step 6: Launch config.** Add `reel-demo` to `.claude/launch.json`: same command as `promo-demo` but `DB_DATABASE="$PWD/promo-reel/capture/demo-work.sqlite"` and `--port=8125`.

- [ ] **Step 7: Verify** `node promo-reel/capture/fresh-db.mjs` creates the copy; start `reel-demo`; a throwaway `node -e` that logs in as `siswa`/`siswa123` with the Recorder, holds 1 s and saves produces 30 frames in `capture/frames/smoke/`. Delete `capture/frames/smoke`.

- [ ] **Step 8: Commit** `feat(reel): mobile recorder with admin guard`.

---

### Task 3: Mobile layout check and recording the eight clips

**Files:**
- Create: `promo-reel/capture/record-mobile.mjs` (segments + run loop + encode)
- Output (ignored): `promo-reel/public/rec/<clip>.mp4`, `promo-reel/public/rec/cues.json`

**Interfaces:**
- Consumes: `Recorder`, `assertNoAdmin`, `fresh-db.mjs` (Task 2); `ClipId`, `ClipCues` (Task 1).
- Produces: `public/rec/<ClipId>.mp4` (H.264, 1170×2532, 30 fps, `-crf 18`, `yuv420p`) and `public/rec/cues.json` matching `Cues`.

- [ ] **Step 1: Mobile layout check.** With `reel-demo` running, screenshot at 390×844 each page the clips use: `/siswa/dashboard`, `/siswa/subjects/2` + preview modal (PDF id 1, Word id 6, Excel id 7), `/siswa/quizzes/1` + an attempt, `/siswa/pdf-converter`, `/siswa/grades`, `/guru/dashboard`, a submissions page with the grade modal, `/guru/grades/2/1`, `/guru/discussions/1`. Look at each. **If any looks broken (overflowing table, cut-off modal, overlapping text), stop and report to the user with the screenshot before touching app CSS.**

- [ ] **Step 2: Segments.** `record-mobile.mjs` defines one async function per `ClipId`, each starting from `go(page, url)` and kept short (target ≤ slot × 1.5). Port the interactions from `promo-video/capture/record.mjs:170-305`, trimmed to one action per clip:
  - `s-dashboard` (≤ 4 s): dashboard, slow scroll past the schedule/deadline cards.
  - `s-preview` (≤ 12 s): subject 2 → open PDF (id 1), short scroll, close → Word (id 6) → Excel (id 7).
  - `s-quiz` (≤ 12 s): quiz 1 → Mulai → answer the 5 questions with the existing correct answers (faster holds) → submit → score card.
  - `s-pdf` (≤ 10 s): pdf-converter → upload `promo-video/capture/foto-tugas-{1,2,3}.jpg` → convert → hold on result.
  - `s-grades` (≤ 6 s): grades → scroll to the feedback row.
  - `t-grading` (≤ 9 s): open an ungraded submission from the dashboard → grade modal → score `88`, feedback `Perhitungan subnet sudah tepat. Mantap!` → save.
  - `t-rapor` (≤ 9 s): `/guru/grades/2/1` → weight `70` → Simpan → scroll to Nilai Rapor → tap Unduh Excel (no real download).
  - `t-discussion` (≤ 4.5 s): `/guru/discussions/1` → type `Betul! Ingat rumusnya 2^h − 2.` → Kirim Balasan.
  Each segment sets `focus` cues on its key element (scale 1.0–1.35).
  Before every recording run: stop `reel-demo`, run `node capture/fresh-db.mjs`, start `reel-demo` again (Windows may lock the SQLite file while the server is up). The run loop: one browser context per role, record wanted clips (`node capture/record-mobile.mjs [clip …]`, default all), then for each clip `ffmpeg -framerate 30 -i frames/<clip>/%05d.jpg -c:v libx264 -crf 18 -pix_fmt yuv420p public/rec/<clip>.mp4`, merge into `cues.json`.

- [ ] **Step 3: Record** all clips. Expected log: each clip's frame count and seconds within its limit; no `admin leak` error.

- [ ] **Step 4: Re-run check.** Stop the server, `fresh-db`, start it, and run the recorder a second time for `s-quiz t-grading`. Expected: same flow succeeds (quiz startable, submission ungraded again) — proves the fresh DB copy works.

- [ ] **Step 5: Frame review.** Make a contact sheet per clip (`ffmpeg -i public/rec/<clip>.mp4 -vf "fps=1,scale=234:-1,tile=6x2" out/sheet-<clip>.png`) and look at every sheet: readable UI, no admin, no real names, nothing broken.

- [ ] **Step 6: Commit** `feat(reel): record phone-size clips` (script only; outputs are ignored). Delete `storage/app/private/demo-promo` if the recorder created uploads there.

---

### Task 4: Phone, Caption and PhoneScene

**Files:**
- Create: `promo-reel/src/components/Phone.tsx`, `Caption.tsx`, `PhoneScene.tsx`, `promo-reel/src/theme.ts`, `promo-reel/src/focus.ts`
- Test: `promo-reel/src/focus.test.ts`
- Modify: `promo-reel/src/Reel.tsx`

**Interfaces:**
- Consumes: `TimedScene`, `ClipCues`, `FPS` (Task 1); clips + `cues.json` (Task 3).
- Produces:
  - `theme.ts`: `COLORS = { accent: '#7C3AED', bg: '#F6F7FC', ink: '#0F1222', soft: '#D8CCFA' }`, `SAFE = { top: 220, bottom: 320 }`, `fontFamily` from `@remotion/google-fonts/PlusJakartaSans` (weights 700, 800).
  - `<Phone>{children}</Phone>`: flat 2D phone, screen 780×1688 (clip aspect 1170:2532), 56 px outer radius, dark bezel, notch pill; centred horizontally, screen top at y = 430.
  - `<Caption text={string} />`: top band (y 220–420), springs in over 10 frames, splits at sentence boundaries into ≤ 2 lines, font 72 px shrinking to fit width 960, never < 64 px.
  - `focusAt(cues: ClipCues, clipFrame: number): { scale: number; cx: number; cy: number }`: interpolates between `focus` cues with ease-in-out over 12 frames; default `{1, 0.5, 0.5}`.
  - `<PhoneScene scene={TimedScene} cues={ClipCues} />`: `<OffthreadVideo src={staticFile('rec/<clip>.mp4')} playbackRate={scene.speed} muted />` inside `Phone`; the whole phone is scaled/translated by `focusAt` (scale applied around the focus point, kept so the phone never leaves the frame horizontally); phone springs up from below in the first 12 frames.

- [ ] **Step 1: Failing tests** `focus.test.ts`: no cues → `{1,0.5,0.5}`; single cue `[30,1.3,0.4,0.6]` → at frame 0 scale 1, at frame 42 scale 1.3 and cx 0.4; between two cues the value is monotonic.
- [ ] **Step 2: Run** → FAIL. **Step 3: Implement** `focusAt`. **Step 4: Run** → PASS.
- [ ] **Step 5: Implement** `theme.ts`, `Phone`, `Caption`, `PhoneScene`; `Reel` uses `PhoneScene` for `kind: 'phone'` scenes.
- [ ] **Step 6: Verify** stills at the middle of `preview`, `quiz` and `rapor` (`npx remotion still Reel out/check-<id>.png --frame=<from + duration/2>`). Look at each: phone centred, UI readable, caption inside the safe area, nothing in the bottom 320 px except phone body.
- [ ] **Step 7: Commit** `feat(reel): phone scenes with captions and focus zoom`.

---

### Task 5: Motion-graphic scenes (Hook, Title, RoleSwap, Outro)

**Files:**
- Create: `promo-reel/src/scenes/Hook.tsx`, `TitleCard.tsx`, `RoleSwap.tsx`, `Outro.tsx`
- Modify: `promo-reel/src/Reel.tsx`

**Interfaces:**
- Consumes: `Phone`, `Caption`, `COLORS`, `fontFamily` (Task 4); `TimedScene` (Task 1).
- Produces: each scene component takes `{ scene: TimedScene }`.

Behaviour:
- **Hook (3 s):** frame 0 already shows bold caption (no blank opening frame — Instagram autoplays mid-scroll); phone drops in with an overshoot spring (frames 0–15), screen "lights up" (white flash → `s-dashboard` clip); logo stamps onto the top-right corner of the phone at ~frame 45 with a small pop.
- **TitleCard (3 s):** two rounded cards "Guru" (accent) and "Siswa" (soft purple) slide in from left/right and merge into one card reading the caption.
- **RoleSwap (2 s):** a "Siswa" card flips (rotateY 0→180°) to "Untuk Guru"; background tint shifts slightly.
- **Outro (6 s):** logo scales in with spring, "SMK Bhakti Insani" (800, ~96 px), tagline below (700, ~56 px), soft shapes drift; last 15 frames hold still (clean final frame for the IG cover).

- [ ] **Step 1: Implement** the four scenes and wire them into `Reel` by `kind`.
- [ ] **Step 2: Verify** stills at frame 0, 45 (hook), mid-title, mid-swap, and last frame of the Reel. Look at each: frame 0 is not blank and the caption is readable; outro text exactly matches Global Constraints.
- [ ] **Step 3: Verify** `npx remotion render Reel out/draft.mp4 --scale=0.5` completes; watch it once end to end.
- [ ] **Step 4: Commit** `feat(reel): hook, title, role swap and outro scenes`.

---

### Task 6: Sound effects

**Files:**
- Create: `promo-reel/sfx/make-sounds.mjs` (writes `public/sfx/{tap,key,whoosh,pop,ding,chord}.wav`)
- Create: `promo-reel/src/sfx.ts`, `promo-reel/src/components/SfxTrack.tsx`
- Test: `promo-reel/src/sfx.test.ts`
- Modify: `promo-reel/src/Reel.tsx`

**Interfaces:**
- Consumes: `TimedScene`, `Cues` (Task 1).
- Produces:
  - `type SoundId = 'tap'|'key'|'whoosh'|'pop'|'ding'|'chord'`
  - `sfxCues(timeline: TimedScene[], cues: Partial<Cues>): { sound: SoundId; frame: number; volume: number }[]` — sorted by frame.
  - `<SfxTrack timeline cues />` renders one `<Sequence from={frame}><Audio src={staticFile('sfx/<sound>.wav')} volume={volume} /></Sequence>` per cue; `Reel` omits it when `silent`.

Rules: phone-scene tap at clip frame *f* → Reel frame `scene.from + floor(f / scene.speed)`, dropped if ≥ `scene.from + scene.durationInFrames`; keys likewise at volume 0.35, at most one key sound every 2 Reel frames; `whoosh` at every scene start except the first; `pop` at hook frame 45 (logo stamp); `ding` at the start of `quiz` scene's last 30 frames (score) and when `t-rapor` taps "Unduh Excel" (its last tap); `chord` at outro start. Taps at volume 0.6, whoosh 0.5, pop 0.6, ding 0.5, chord 0.6.

- [ ] **Step 1: Failing tests** `sfx.test.ts`: tap at clip frame 60 with `speed` 1.5 and `from` 300 → cue at 340; tap beyond scene end is dropped; two keys 1 frame apart → one cue; a whoosh at every scene start but the first; output sorted.
- [ ] **Step 2: Run** → FAIL. **Step 3: Implement** `sfxCues`. **Step 4: Run** → PASS.
- [ ] **Step 5: Sounds.** `make-sounds.mjs` synthesizes the six short WAVs (48 kHz) by porting the `S` synth functions from `promo-video/sfx/make-sfx.mjs:46-72` (tap = soft click, key = tick, whoosh, pop, ding = bell pair, chord = outro chord). Run it; check six files exist.
- [ ] **Step 6: Implement** `SfxTrack`, wire into `Reel`.
- [ ] **Step 7: Verify** render a 10 s slice `npx remotion render Reel out/sfx-check.mp4 --frames=150-450` and listen: taps line up with ripples, no clipping.
- [ ] **Step 8: Commit** `feat(reel): synthesized UI sound effects`.

---

### Task 7: Final render and checks

**Files:**
- Create: `promo-reel/README.md`
- Output (ignored): `promo-reel/out/reel-instagram.mp4`, `promo-reel/out/reel-instagram-silent.mp4`

- [ ] **Step 1: Render** `npx remotion render Reel out/reel-instagram.mp4 --codec=h264 --crf=18` and `npx remotion render ReelSilent out/reel-instagram-silent.mp4 --codec=h264 --crf=18`.
- [ ] **Step 2: Check specs** with `ffprobe` (from `ffmpeg-static`'s sibling or `npx remotion ffprobe`): 1080×1920, 30 fps, h264, duration 50–60 s; silent file has no audio stream; the other has AAC audio.
- [ ] **Step 3: Full-video admin/privacy check.** Contact sheet of the final video at 2 fps; look at every tile: no admin, no real data, captions readable, nothing important in the top 220 / bottom 320 px.
- [ ] **Step 4: Run** `npx vitest run` → all PASS.
- [ ] **Step 5: README**: what it is, how to re-record (`fresh-db` → start `reel-demo` → `node capture/record-mobile.mjs`), edit captions in `src/storyboard.ts`, preview with `npm run studio`, render commands, and "add music in the Instagram app when posting".
- [ ] **Step 6: Commit** `docs(reel): README and final render notes`.
