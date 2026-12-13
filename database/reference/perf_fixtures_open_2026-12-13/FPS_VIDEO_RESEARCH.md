# Open-video FPS evidence — 2026-12-13

Six actual Cyberpunk 2077 results are manually transcribed in `fps_geekerwan_4090.txt` from [the original 极客湾Geekerwan RTX4090 review](https://www.youtube.com/watch?v=p8puVPvR4PA). The video was viewed through the public YouTube player. Its expanded description explicitly shows **Creative Commons Attribution license (reuse allowed)**. Related [Commons screenshot13](https://commons.wikimedia.org/wiki/File:Leistungsanalyse_NVIDIA_GeForce_RTX_4090_(极客湾Geekerwan)_13.png) records CC BY3.0, original authorship and a 2026-06-07 review by TheImaCow. The original video predates the YouTube August2025 licence-version change. Attribution, source/deed links and transcription changes are preserved in every block. No video/media download, login, paid API, billing, crawler or database write was used.

The inspected YouTube page displays Oct12,2022; the related Commons page uses Oct11,2022. Both publication representations are disclosed. The actual measurement date remains empty, as permitted by the existing FPS importer. No retrieval or publication date is substituted for a test date. The 33:28 original video is longer than the 13:36 excerpt preserved on Commons; only the original video's charts were used for the numbers below.

## Gaming platform is explicit

The authored Chinese transcript, exported through the browser's built-in transcript feature, identifies the **gaming** platform at07:28-08:05:

- Intel Core i9-12900K, overclocked to5.5GHz single-core /5.2GHz all-core (07:38-07:41).
- G.Skill32GB DDR5-6000 kit, CL30 plus manually tuned subtimings (07:50-07:55).
- ROG Z690 Apex (07:58), ROG Thor1600W PSU (08:00), Windows11 21H2 (08:05).

This explicitly introduced gaming platform is independent of any encoding platform in other reviews. `paired_part` retains the OC condition; the detailed clocks remain in every record's platform evidence. Exact game patch, driver version, GPU power limit and RT subpreset are not stated and are not inferred.

## Visually read chart values

At [14:16](https://www.youtube.com/watch?v=p8puVPvR4PA&t=856s), the original chart labels Cyberpunk2077,2560×1440,最高画质(fps), and separate 平均帧 /1%低帧. At [14:46](https://www.youtube.com/watch?v=p8puVPvR4PA&t=886s), it labels3840×2160 with the same highest-quality wording. The RTX4090 rows are:

| Output | Exact chart mode | Average | 1%low | Export quality |
|---|---|---:|---:|---|
| 1440p | White 默认; RT/DLSS off |147|95| Highest RT-off DLSS-off |
| 1440p | Green 光追; RT on, DLSS off |81|62| Highest RT-on DLSS-off |
| 2160p | White 默认; RT/DLSS off |76|45| Highest RT-off DLSS-off |
| 2160p | Green 光追; RT on, DLSS off |42|31| Highest RT-on DLSS-off |
| 2160p | Yellow 光追+DLSS质量; RT+DLSSQuality, FG off |74|57| Highest RT-on DLSS-Q FG-off |
| 2160p | Blue 光追+DLSS质量+补帧; RT+DLSSQuality, FG on |112|90| Highest RT-on DLSS-Q FG-on |

Quality labels stay within the existing importer's30-character limit and retain mode differences in the database identity. DLSSQuality results describe2160p output, not native2160p internal rendering. The blue row includes generated frames and is never labelled native FPS or a latency result. Narration14:17 explicitly says DLSS off for the1440p comparison;14:49-15:00 explains the quality-upscaling and frame-generation steps.

The large right-side live OSD values (for example154/76 at1440p and75/41/70/108 at4K) differ from the aggregate chart numbers and were deliberately not used. The comparator is **RTX3090Ti**, not RTX3090. No comparator was substituted into an existing product. The selected RTX4090 is already a real catalog identity (snapshot id178); its PRODUCT membership/metadata is handled by the parent sprint integrator, without inserting a product.

## Other leads

- The previous [RTX4070SUPER review](https://www.youtube.com/watch?v=cvtgWc5UGQ8) remains useful evidence with unknown gaming CPU; its four rows were not made loadable by borrowing this2022 platform.
- An images-research handoff identified [Мой Компьютер, Ryzen7500F review](https://www.youtube.com/watch?v=iDcFMRHqB_g), dated2024-11-11 on related Commons records, as a possible further source. It has not been used for any numbers in this file; original licence/platform/charts require separate verification.

These are reference results, not market observations or price-engine inputs. This source-specific research note does not claim the whole sprint, image validation, tests or database imports are complete.
