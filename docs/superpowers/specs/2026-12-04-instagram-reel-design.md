# Instagram Reel — E-Learning SMK Bhakti Insani (design)

## Intent

A short vertical promo for the school's Instagram. The viewer is a parent or a
prospective student scrolling past. After watching, they should think: *this
school is modern and takes learning seriously* (prestige and enrollment). School
leadership will also see it, and the same file goes into the creator's university
final project, so it must look polished.

It is not a tutorial and not a login guide.

## Goals

- Vertical 1080×1920, 30 fps, about **50–60 s**, H.264 MP4 that Instagram accepts as a Reel.
- Readable and understandable **with the sound off**: big Indonesian captions carry every scene.
- Shows the real website, recorded at **phone size**, playing inside a flat 2D phone mockup.
- A strong first 2–3 seconds (hook) and a clear school-branded ending.
- Built in **Remotion** (React), so scenes can be tweaked and re-rendered.

## Non-goals

- No admin features. The admin side is confidential: no admin pages, menu items,
  URLs or admin wording may appear in any frame.
- No landscape version for now (the existing 2:13 landscape video in `promo-video/` covers presentations).
  Can be added later as a second composition.
- No new website features.

## Anti-goals (fails even if it technically works)

- Tiny, unreadable desktop UI squeezed into a phone frame.
- Looks like a fake illustration rather than the real site.
- Feels like a dry how-to (click-by-click narration).
- Any real student/teacher data on screen (only the demo database).

## Approaches considered

| | Approach | Trade-off |
|---|---|---|
| **A (chosen)** | Re-record the site at a phone viewport and play it in a 2D phone mockup in Remotion, with motion-graphic hook, title cards and outro | Real and readable on a phone; needs a recording session and a check that pages look right at mobile width |
| B | Reuse the existing landscape recordings (`promo-video/out/rec`), cropped and zoomed | Fastest, but desktop UI is cramped in 9:16 and the footage isn't new |
| C | Pure motion graphics: vector recreations of screens | Crispest, but most work and reads as an illustration, not the real app |

The user picked **A with a few motion-graphic elements from C** (logo reveal, feature title cards, outro).

## Storyboard (target ~56 s)

Students and parents are the enrollment audience, so **Siswa comes first**; Guru
shows the school's teaching is organised.

| Time | Scene | On-screen caption (draft, Indonesian) |
|---|---|---|
| 0–3 s | **Hook**: phone drops in, screen lights up on the student dashboard; logo stamp | "Belajar di SMK Bhakti Insani? Cukup dari HP." |
| 3–6 s | Title card: Guru & Siswa icons merge into one | "Satu ruang belajar untuk Guru & Siswa" |
| 6–14 s | Siswa: open a material, PDF → Word → Excel preview in the browser | "Buka materi tanpa unduh. Hemat kuota." |
| 14–22 s | Siswa: timed quiz, answer, submit, score appears | "Kuis dengan timer. Nilai langsung keluar." |
| 22–29 s | Siswa: pick homework photos → one PDF | "Tugas di kertas? Foto, jadikan satu PDF." |
| 29–33 s | Siswa: Nilai Saya with teacher feedback | "Nilai & umpan balik guru, transparan." |
| 33–35 s | Role swap motion graphic (card flip Siswa → Guru) | "Untuk Guru" |
| 35–41 s | Guru: open a submission, give score + feedback | "Menilai tugas dalam hitungan detik." |
| 41–47 s | Guru: Rapor Otomatis, change weight, recalculated, Unduh Excel | "Rapor dihitung otomatis." |
| 47–50 s | Guru: Diskusi Kelas reply | "Diskusi kelas, kapan saja." |
| 50–56 s | **Outro**: logo reveal, school name, tagline | "SMK Bhakti Insani · Belajar lebih mudah. Mengajar lebih ringan." |

Each phone scene is short: one action per scene, the phone zooms toward the
important part of the screen (zoom cues as in the old recorder), caption on top
third, phone in the middle/bottom.

## Look

- Flat 2D, same visual language as the existing `scene2d` video (purple accent
  `#7C3AED`, soft light backgrounds, rounded shapes, bouncy spring motion), so the
  school's two videos feel like a family.
- Logo: `promo-video/assets/logo.png`.
- Captions: bold sans, large (≥ 64 px at 1080 wide), max two lines, kept inside
  Instagram's safe area (avoid the bottom ~320 px and top ~220 px where the IG UI sits).
- Tap ripple + small cursor dot instead of a desktop arrow cursor (it's a phone).

## Sound

- Rendered with a soft UI SFX bed (taps, typing, whooshes, pops, ding) and **no music**.
  The school adds a trending track in the Instagram app when posting (avoids music licensing issues).
- No voiceover by default. The captions do the talking.
- Also render a fully silent version.

## How it's built

- **New folder `promo-reel/`** at the repo root: a Remotion project (TypeScript/React),
  separate from `promo-video/` (different toolchain). Large outputs (`out/`,
  recordings, `node_modules`) are git-ignored, like `promo-video/`.
- **Recording**: a mobile recorder adapted from `promo-video/capture/record.mjs`
  (Puppeteer, frame-by-frame, virtual clock, tap ripple), at a phone viewport
  (e.g. 390×844, DSF 3) with a mobile user agent. Uses the existing demo data
  (`capture/demo-data.php`, `demo.sqlite`) and the `promo-demo` server in
  `.claude/launch.json` (port 8123), logging in as the demo `guru` and `siswa`.
  Never touches the real MySQL database. Frames are encoded into short MP4 clips per
  scene for Remotion to play (`<OffthreadVideo>`), plus a JSON of tap/zoom cues.
- **Remotion**: one composition `Reel` (1080×1920, 30 fps) made of scene components
  (`Hook`, `TitleCard`, `PhoneScene`, `RoleSwap`, `Outro`), a reusable `Phone`
  frame, and `Caption`. Timing lives in one storyboard config so scenes can be
  re-timed without touching components.
- **SFX**: reuse the synthesis approach of `promo-video/sfx/make-sfx.mjs`, driven
  by the new tap/keystroke events, placed as Remotion `<Audio>`.
- **Output**: `promo-reel/out/reel-instagram.mp4` (with SFX) and
  `reel-instagram-silent.mp4`.

## Constraints and risks

- **Mobile layout**: the site has never been recorded at phone width. Before
  recording, every page in the storyboard is checked at 390 px. If a page looks
  broken, the builder stops and asks the user before changing any app CSS (that
  would be a change to the real website).
- The mobile sidebar must not reveal admin entries (it shouldn't for guru/siswa
  accounts, but verify on every frame).
- Remotion's license is free for individuals; the creator is building this
  personally, which fits. If the school ever wants to maintain it themselves,
  they should check Remotion's license terms.

## Outro content (decided)

The last screen shows **only the school name, logo and tagline**: "SMK Bhakti
Insani · Belajar lebih mudah. Mengajar lebih ringan." No @ handle, website or
registration (SPMB/PPDB) line, so the video stays valid all year. Text is easy to
add later and re-render.

## Left to the builder

- Exact caption wording polish, scene durations within the ~56 s total, transition
  styles, spring settings, SFX choice and levels, phone mockup details.
