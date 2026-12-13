# Open-licensed CPU FPS research — 2026-12-13

This CPU source set is separate from the preceding open-GPU/image sprint. It does not modify that sprint's six RTX4090 measurements or its image review outputs. Results are reference information, never market observations or price inputs. No database apply, paid API, video download, crawler, billing or login is authorized or used here.

## Geekerwan 9800X3D review: original grant verified

The parent integrator inspected [the original Geekerwan video](https://www.youtube.com/watch?v=mpaEiU-a2R0), titled 史上最强游戏CPU！9800X3D首发评测. Its original expanded description explicitly shows **Creative Commons Attribution license (reuse allowed)** and publication date2024-11-06. Related [Commons screenshot15](https://commons.wikimedia.org/wiki/File:Video_zum_AMD_Ryzen_7_9800X3D_(极客湾Geekerwan)_15.png) names 极客湾Geekerwan, dates the source2024-11-06, and records CC BY3.0 with a pre-Aug2025 YouTube licence explanation. The Commons page has no explicit independent licence-reviewer confirmation box; none is claimed. The original grant, rather than that absent box, establishes the primary rights evidence.

The English transcript was exported using the original page's built-in browser transcript export. Its header says `Captions: authored or unspecified`; it is not asserted to be a reviewed manual translation. Directly stated method anchors are:

| Original timestamp | Statement retained |
|---|---|
|04:50-04:53|ROG Crosshair X870E Hero motherboard.|
|05:42|RTX4090 FE graphics card used to avoid GPU bottlenecks.|
|05:57|AMD memory at DDR5-6000 CL28, optimized for latency.|
|06:01|Intel memory at DDR5-7200 CL34.|
|06:07-06:09|Intel power restrictions unlocked; all AMD platforms have PBO enabled.|
|06:40-06:42|All tests are performed at1080p.|
|08:54-09:14|CS2 comparison, including7800X3D. Rounded narration is not substituted for chart values.|
|14:13-14:33|Cyberpunk2077 Dogtown driving route, including7800X3D. Approximate narration is not an exact measurement.|
|18:46 onwards|Separate manual9800X3D overclocking section; never substituted into the earlier comparison.|

PBO condition remains explicit in the exported identity and notes. The paired GPU is RTX4090 FE. The actual test date, game patch, driver and OS are not established by the transcript and are not invented.

### Original chart readings verified by the parent integrator

The parent integrator read the original player pixels, headers, exact row names, average/1%low legend and numbers. The child researcher read the exported transcript and ran DB-free field checks; it did not independently view these new chart pixels because its browser was unavailable. This distinction is retained rather than claiming two independent visual reviews.

| Original chart anchor | Product | Header / mode | Average |1%low| Export quality |
|---|---|---|---:|---:|---|
|Approximately09:12|R7 7800X3D orange row|CS2;搭配RTX4090 1920×1080 低画质(fps)|496|183|Low PBO-on|
|Approximately14:29|R7 7800X3D orange row|Cyberpunk2077;搭配RTX4090 1920×1080 特效超级高(fps)|163|88|Ultra PBO-on RT?|

`fps_cpu_geekerwan_9800x3d.txt` preserves these two results. CS2's instantaneous OSD416 is not its labelled mean496. Cyberpunk is the Dogtown driving route described at14:13-14:33, not the built-in benchmark. Its RT/DLSS/frame-generation flags are unstated: `RT?` explicitly means unknown, and the row is never represented as native or RT-off performance. The highest-effects Chinese wording is translated as Ultra effects. Both output-resolution labels are directly present on the charts as well as the general1080p methodology.

The existing7800X3D catalog identity is eligible for a selected PRODUCT block. The existing9800X3D catalog naming issue is outside this research change; it must not be silently corrected or loaded as a different CPU. No9800X3D measurement is approved for export here.

## Zen5 desktop review: rights unresolved, no FPS export

The original [Geekerwan Zen5 desktop review](https://www.youtube.com/watch?v=kQ9Y3LVySjc) shows publication date2024-08-07. The parent inspected its original expanded Video Details and found **no Creative Commons reuse grant displayed**, despite a related Commons attribution/CC claim. This discrepancy remains unresolved. No assumption is made that one video's grant applies to another, or that a Commons statement alone resolves the original-page discrepancy. No FPS block from this video is created or exported.

For future human review only, its exported transcript mentions RTX4090 at01:32, AMD DDR5-6000 CL28 with FCLK2000MHz at01:37,1080p high image quality at08:56, CS2 at09:08, and Cyberpunk2077 at10:18. These are research leads, not load-ready measurements. Rights resolution must precede use.

## Additional source lead: Ryzen7000 review

The initial bounded web-reader attempt to open [the original2022 Ryzen7000 review](https://www.youtube.com/watch?v=r6zYJftXIx8) returned an internal accessibility error with no exposed HTTP status. The child stopped that reader attempt; it did not try a proxy, alternate host, download or guessed endpoint. The parent subsequently used its ordinary public browser to verify the original whole-video CC reuse grant, publication date and exact 5800X chart. That later evidence supersedes the initial unresolved lead: one 5800X FPS row is now staged in `fps_cpu_geekerwan_ryzen7000.txt`; full method boundaries and anchors are in `FPS_CPU_2022_RESEARCH.md`.

## Access and evidence boundary

The child research agent's first attempt to open the new source found no available browser (`browsers: []`). The parent used its existing working browser and supplied native transcript-export files. This is an agent tool-availability limitation, not a publisher block; no alternate/proxy host, archive recovery, media download or access-control bypass was attempted. Source-page metadata on Commons remained readable through the web reader, but its image pixels were not supplied by that reader. No visual chart PASS is inferred from metadata.
