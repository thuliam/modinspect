# FPS research — 2026-12-13

Seventeen manually transcribed measurements are retained in three human-readable source files. The original thirteen are **PARKED**, because an explicit reuse licence for the measured review data was not established. Four additional Geekerwan rows have an open licence but are **REFUSED** by the validator because the gaming CPU is unknown and paired_part is intentionally empty. No row is approved for an importer. They are reference evidence, never market observations or price inputs. No API, crawler, paid service, login, database write or media download was used.

| Publisher/page | File / rows | Rights and dates | Result |
|---|---|---|---|
| [GPUreport, Cyberpunk Kabuki](https://www.gpureport.cz/testy/gpu-test-scene-detail.aspx?idgpu=297&idsettings=200) | `fps_gpureport.txt`, 3 | InfoTrade copyright footer; no reuse grant found. Measurement/update date not supplied. Retrieved 2026-12-13. | PARKED: RTX 4070, RTX 4060, RX 6600 at 1440p. |
| [Notebookcheck, Zotac RTX 4070 AMP Airo review](https://www.notebookcheck.net/Zotac-Gaming-GeForce-RTX-4070-AMP-Airo-Review-RTX-3080-ish-performance-for-US-200-markup-over-RTX-3070.707067.0.html) | `fps_notebookcheck.txt`, 7 | No explicit reuse grant found. Published 2023-04-13; footer update 2026-10-05; retrieved 2026-12-13. | PARKED: four Cyberpunk results, three Modern Warfare II (2022) results. |
| [Notebookcheck, Ryzen 7 7800X3D review](https://www.notebookcheck.net/AMD-Ryzen-7-7800X3D-desktop-CPU-review-Faster-than-a-Core-i9-13900K-thanks-to-3D-V-Cache-and-only-8-cores.734483.0.html) | `fps_notebookcheck.txt`, 3 | No explicit reuse grant found. Published 2023-07-15; footer update 2026-10-05; retrieved 2026-12-13. | PARKED: three CPU results with an explicitly identified Palit RTX 4090. |

These are selected factual extracts with brief numeric evidence anchors and page locations. They are not mirrors of the review articles or whole source datasets. Plain-text preservation is lossless for the fields transcribed: exact individual-run values, board model, matching partner, known version/settings and uncertainty remain visible. Unstated fields remain empty; the retrieval date never substitutes for a measurement date.

Verification anchors:

- GPUreport: scene metadata gives RT/upscaling/frame generation off; performance-measurement description gives Ultra, TAA and AF16. Resolution selector is 2560×1440. Individual table rows provide different CPU, OS, patch and driver combinations; the RX 6600 run is not a controlled comparison with the two Nvidia runs.
- Zotac review: **The test bench** section explicitly identifies i9-13900K. The end-of-gaming-section results table provides the individually reviewed card's values. [GPU database corroboration](https://www.notebookcheck.net/NVIDIA-GeForce-RTX-4070-Desktop-GPU-Benchmarks-and-Specs.742254.0.html), under Cyberpunk 2077 1.6, distinguishes the Zotac run (patch 1.62) from other CPUs and rounded aggregate rows. The staged rows retain the individual Zotac figures, never the averages across test systems.
- CPU review: **Our test system in detail** identifies the Palit GeForce RTX 4090 GameRock OC. The gaming-results table supplies the 1080p/1440p/2160p Ultra measurements. A blank 4K DLSS cell is not treated as a setting for the adjacent 4K result.
- `low1_fps` is empty in all thirteen records: none of the extracted tables supplied an unambiguous numerical 1%low for those runs. A minimum FPS value must not be copied into that field.
- `cod` exists in the application but is only an umbrella label. Its three parked records preserve **Modern Warfare II (2022)** in notes and request review before any lossy import. No new game key was introduced. CS2 and RE6 were not populated without adequate evidence.

## Sources checked but not staged

| Source / URL | Observation on 2026-12-13 | Handling |
|---|---|---|
| [OpenBenchmarking CS2 result](https://openbenchmarking.org/result/2402170-PTS-CS2LINUX53) and [test profile](https://openbenchmarking.org/test/pts/cs2-1.1.0) | Web reader returned an internal access error for both. No HTTP 403/429 was exposed, so this is recorded as tool-unavailable, not a proven publisher ban. | Stopped source; no alternate host, archive or direct-download workaround used. No numbers extracted. |
| [TechSpot RTX 4060 review](https://www.techspot.com/review/2701-nvidia-geforce-rtx-4060/) | Article text provides a Cyberpunk average and exact CPU, but not the chart's full quality settings in accessible text. Footer reserves rights. | Skipped; did not infer a quality preset or borrow a calculator's claimed setting. |
| [TechSpot RTX 3060 / RX 6600 XT comparison](https://www.techspot.com/review/2460-geforce-rtx-3060-vs-radeon-6600-xt/) | Initial reader access succeeded; follow-up find returned internal access error. | Stopped this page; no measurements extracted. |
| [GPUreport game index](https://www.gpureport.cz/testy/test-scenes.aspx) | Reader shows navigation but not the game selector contents. | No guessed URL IDs, no crawl. |
| [Windows Central 7800X3D review](https://www.windowscentral.com/hardware/computers-desktops/amd-ryzen-7-7800x3d-review) | Search result exposes a measured average but wording leaves the benchmark's frame-generation state ambiguous. A first guessed historical URL was unavailable. | Skipped; preferred clearly labelled source-table results. |
| [Commons Geekerwan RTX 4070 screenshot 14](https://commons.wikimedia.org/wiki/File:Video_%C3%BCber_die_RTX_4070_Super_und_Vergleichskarten_(%E6%9E%81%E5%AE%A2%E6%B9%BEGeekerwan)_14.png) | File page explicitly states CC BY 3.0 and licence review 2026-06-07, but describes GPU dies, not FPS. Image preview reader unavailable. | No FPS inferred, no media download workaround. Original video or other screenshots would require separate evidence review. |
| FPSHQ, PC-metrics, CheckFPS and similar estimated-result search hits | Search text describes modelling/estimation or aggregated data rather than one exact measured configuration. | Excluded from measurement fixtures; no estimated FPS relabelled as measured. |

No source requested login or payment. Clearing licensing, missing dates, exact patch/settings and title retention is a review task; it does not authorize changing enums, schema or any database data.

## Follow-up: original Geekerwan video

Browser inspection of https://www.youtube.com/watch?v=cvtgWc5UGQ8 verified the expanded description's Creative Commons Attribution reuse grant and publication date 2024-01-17. Related Commons description pages establish CC BY 3.0 for this pre-August-2025 video and a 2026-06-07 licence review. No media was downloaded.

The selected RTX 4070 has CS2 Highest results at 1440p (177 average / 76 1% low, 03:48) and 2160p (90 / 27, 04:07), plus Cyberpunk 2077 version 2.1 at 1440p (75 / 57, 05:17) and 2160p (31 / 24, 05:24), Highest with RT/DLSS off. The chart's averages and 1% lows are distinct from the instantaneous OSD values. Full evidence remains in fps_geekerwan.txt.

The gaming CPU is not established. A 14900K mentioned at 08:56 describes encoding work; it is not substituted into the game results. All four paired_part fields stay empty and the parser refuses them. No fictitious pairing is used to produce loadable rows. The later 4060 video lead https://www.youtube.com/watch?v=exHvYy0x66w likewise lacked verified platform/chart values through the reader; no rows were staged from it.
