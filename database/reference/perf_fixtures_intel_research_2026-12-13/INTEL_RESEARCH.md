# Intel comparator research checkpoint — 2026-12-13

**PARKED: research evidence only; zero load-ready FPS rows.** The original video includes real Core i3-12100F and Core i5-12400F Cyberpunk2077 comparisons, but the inspected panels omit the numeric metric labels, resolution and full settings. The inspected CS2 comparison instead shows only two configurations of the mobile i7-1280P. No CPU substitution, guessed resolution or invented1%low field is permitted. This document contains no import blocks or exports.

## Original source, licence and dates

- Original: [Китайский МУТАНТ vs i3-12100 и i5-12400 | 14 ядер за 15 тысяч | ЛУЧШИЙ бюджетный Intel в 2024](https://www.youtube.com/watch?v=GcSkC8cc3uQ), by **Мой Компьютер**.
- Original publication: **2024-10-09**. Retrieved/reviewed: **2026-12-13**. Actual measurement date is unknown; neither publication nor retrieval is a substitute.
- Licence: **CC BY3.0**, [Attribution3.0 Unported deed](https://creativecommons.org/licenses/by/3.0/). The parent integrator directly inspected the original video's expanded description in the ordinary browser and verified the explicit **Creative Commons Attribution license (reuse allowed)** grant, together with the original publication date. The original2024 upload predates the YouTube licence-version change; retain3.0 for this source.
- Attribution: **Мой Компьютер**, original title and2024-10-09 publication above; timestamped numeric/text transcription and English translations by ModInspect,2026-12-13. No publisher endorsement is implied.
- Corroborating [Commons screenshot17](https://commons.wikimedia.org/wiki/File:Intel_Core_i7-1280P_as_mutant_in_a_desktop_computer_(Мой_Компьютер)_17.png) and [screenshot29](https://commons.wikimedia.org/wiki/File:Intel_Core_i7-1280P_as_mutant_in_a_desktop_computer_(Мой_Компьютер)_29.png) name the same source/author/date and carry CC BY3.0, but explicitly state **licence review needed**. They are supporting metadata, not an independent confirmed review or proof of particular game results. Screenshot19's web reader returned an internal accessibility error without an exposed HTTP status; no recovery attempt was made.

The child read the original native transcript export supplied by the parent browser. Its header states **Language: ru; Captions: auto-generated**. Timestamp translations below are qualified by automatic-caption errors and gaps; they are not authored-caption or independent chart verification claims. The parent separately read the actual video pixels described below. No video, screenshot or raw media file was downloaded for this checkpoint.

## Transcript method and identity anchors

| Original timestamp | Translated evidence / boundary |
|---|---|
|05:19–05:31|The narrator discusses the mobile1280P's stock constraints and disabling its eight E-cores so six P-cores can boost. These are configurations of1280P, not substitute12100F/12400F measurements.|
|05:34–05:41|All tests are said to run on Windows10 22H2.|
|05:59–06:15|The separate Core i3-12100F four-P-core and Core i5-12400F six-P-core comparators are named. The parent later confirmed their actual identities in the Cyberpunk panels.|
|06:21–06:25|Memory for those desktop comparators is left at3200. Exact timing details are not established here.|
|06:28–06:32|H610 appears as generic budget-buyer context; this does not identify the exact tested desktop motherboard.|
|06:35–06:46|Narration compares the desktops' lower RAM/cache latency with the mobile engineering processor, supporting distinct comparator hardware.|
|06:21|RTX4070 is mentioned as a capability example for12400F, not the actual gaming test GPU.|
|10:16–10:31|PCIe4 x4 restrictions concern the mobile1280P board. Do not assign them to the desktop comparators.|
|10:57–11:04|The narrator explicitly says the games are tested on the shown thick RTX3080Ti. This is the discrete gaming GPU; an exact AIB SKU is not spoken.|
|11:10–11:12|Cyberpunk segment begins.|
|12:02–12:05|Narration identifies Ultra graphics without ray tracing for the preceding Cyberpunk comparison. Resolution, DLSS and frame-generation state are not established.|
|12:05–12:11|Narration switches to enabling ray tracing at Ultra. Treat it as a separate profile, not an extra low-FPS metric of the earlier profile.|
|12:54–12:57|RTX3080Ti is repeated during the next game's discussion. No discrete GPU change is stated before the later explicit iGPU section.|
|16:07–16:12|CS2 uses a workshop benchmark with smoke and fast fly-throughs. Exact workshop-map identifier is not given here.|
|16:18–16:21|CS2 narration says High graphics and Full HD. The inspected CS2 panels show only1280P configurations, so this does not yield desktop-comparator FPS.|
|16:33 onward|The video switches to the mobile processor's Intel Xe integrated graphics. Later game results belong to that different GPU/platform context.|
|19:29 onward|Undervolting is a separate mobile1280P experiment. Its settings/results must not be assigned to either desktop CPU.|

## Parent-observed Cyberpunk panels: raw unlabelled sequences

At approximately **11:50**, the parent inspected four simultaneous game panels. Actual **i3-12100F** and **i5-12400F** identities are visible separately from the1280P configurations. The visible platform text includes **RTX3080Ti12086MB**, **Cyberpunk game2.13**, **Windows10Pro10.0.19045**, desktop NVIDIA driver **`v56590[r565_87]`**, and RAM **16384MB**. These strings preserve the parent's pixel transcription; the driver is not normalized into an invented alternate version string. This platform observation is anchored to11:50, rather than silently borrowing settings from the mobile/iGPU/undervolt sections.

The cropped panels omit the labels needed to interpret their numeric results and omit resolution/full settings. Preserve the visible number order exactly, without assigning average, minimum, maximum, duration, frame-count or percentile names:

| Original anchor / narrative context | Actual visible desktop CPU | Unlabelled numeric sequence, original order |
|---|---|---|
|Approximately11:50; preceding Ultra/no-RT comparison|Intel Core i3-12100F|`126.90 / 82.62 / 158.40 / 64.26 / 8154`|
|Approximately11:50; preceding Ultra/no-RT comparison|Intel Core i5-12400F|`150.26 / 99.88 / 187.31 / 64.27 / 9657`|
|Approximately12:05; transition to RT-Ultra comparison|Intel Core i3-12100F|`81.39 / 60.70 / 100.24 / 64.26 / 5230`|
|Approximately12:05; transition to RT-Ultra comparison|Intel Core i5-12400F|`93.68 / 71.62 / 113.61 / 64.25 / 6019`|

**PARKED reasons:** the chart/result labels are cropped; it is not established which numbers are average/minimum/maximum/other fields, and no1%low or0.1%low label is visible. The sequence shape or familiarity with the game's interface does not authorize guessing those names. Resolution is unknown, so no supported1080p/1440p/2160p key can be assigned. RT-off versus RT-Ultra is supported by narration, but that does not fill the missing resolution, metric labels or detailed render settings. DLSS and frame-generation states remain unknown. A valid source licence and exact CPU/GPU identification do not remove these data-quality blockers.

Desktop motherboard, RAM timing details, CPU power limits/OC settings and actual measurement date remain unknown. The11:50 visible RAM amount and driver/OS/game-version text are retained as evidence but do not prove unobserved profile settings. No percentage comparison is converted into an exact FPS observation.

## CS2 identity exclusion and other contexts

The parent inspected CS2 at approximately **16:05 and16:18**. Those panels show **only i7-1280P6P+8E versus i7-1280P6P**, not the actual12100F or12400F. Even with High/FullHD narration and a known discrete RTX3080Ti context, these mobile-CPU results must not be loaded for either desktop CPU. No desktop CS2 number is captured or derived here.

Later CS2 around18:03 uses Intel Xe at Low/FullHD; later Cyberpunk around19:12 uses that iGPU at720p with graphical problems. Both are excluded from the desktop/discrete-GPU research result. RTX4070's earlier capability mention is excluded as a test pairing, and19:29+ undervolting is not merged into the earlier discrete comparison. Unsupported game segments are not remapped into CS2, Resident Evil6, Call of Duty or Cyberpunk.

## Access and checkpoint outcome

The child's single original-YouTube web-reader attempt returned an internal accessibility error without an HTTP status. The parent subsequently used its working ordinary browser to inspect the original grant, publication date, transcript and selected frames. This is a tool-availability difference, not a publisher stop or permission to bypass one. No archive, alternate host, proxy, retry after block, media download, paid service or API was used.

Outcome: **PARKED research only; zero FPS records, zero exports, zero database writes**. Missing labels/resolution and absent desktop CS2 panels were not repaired through inference. No product/category/metric was created or renamed, and no code, database, git action or project-status file was changed by this child checkpoint.
