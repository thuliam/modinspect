# Source and rights manifest — 2026-12-13

Owner-authorized second sprint, first package: **20 plain-text records (17 FPS, 3 PRODUCT), all valid; refused 0, parked 0**. The separate image package contains **11 actual files for 10 existing models**, each with its own source, author, licence, dates, evidence and SHA-256 in `images/attribution.json`. All retrievals below are 2026-12-13. No database apply, public-file publication or paid service was performed.

| Source / evidence | Source or test date | Licence | Records | Staging |
|---|---|---|---:|---|
| [Original Geekerwan RTX4090 review](https://www.youtube.com/watch?v=p8puVPvR4PA), charts 14:16/14:46 and gaming platform 07:28–08:05 | Publication 2022-10-12 in original UI; related Commons 2022-10-11; actual test date unknown | CC BY 3.0, original whole-video reuse grant and Commons corroboration | 6 FPS | `fps_geekerwan_4090.txt` |
| [Open GPU Benchmarks, RTX2080Ti original run file](https://github.com/MattyStacks/open-gpu-benchmarks/blob/e054676c28abc0278423a2e3b5951e49e48d097c/data/official/rtx_2080_ti_11gb_zotac_gaming_blower/result_20261103_cyberpunk_2077_benchmark.yaml) | Tests 2026-11-03; API build 2026-11-22 | [CC BY 4.0](https://opengpubenchmarks.com/license/) | 8 FPS | `fps_opengpubenchmarks.txt` |
| [Open GPU Benchmarks, RTX2080Ti 4K Ultra](https://github.com/MattyStacks/open-gpu-benchmarks/blob/e054676c28abc0278423a2e3b5951e49e48d097c/data/official/rtx_2080_ti_11gb_zotac_gaming_blower/result_20261104_cyberpunk_2077_benchmark.yaml) | Test 2026-11-04; API build 2026-11-22 | CC BY 4.0 | 1 FPS | same source file |
| [Open GPU Benchmarks, RTX5080 4K High](https://github.com/MattyStacks/open-gpu-benchmarks/blob/e054676c28abc0278423a2e3b5951e49e48d097c/data/official/rtx_5080_16gb_fe/result_20261013_cyberpunk_2077_benchmark.yaml) | Test 2026-10-13; API build 2026-11-22 | CC BY 4.0 | 1 FPS | same source file |
| [Open GPU Benchmarks, RTX5080 1080p High](https://github.com/MattyStacks/open-gpu-benchmarks/blob/e054676c28abc0278423a2e3b5951e49e48d097c/data/official/rtx_5080_16gb_fe/result_20261015_cyberpunk_2077_benchmark.yaml) | Test 2026-10-15; API build 2026-11-22 | CC BY 4.0 | 1 FPS | same source file |
| [Wikipedia contributors, RTX20](https://en.wikipedia.org/wiki/GeForce_20_series), Desktop RTX2080Ti row and licence footer | Page updated 2026-12-03; release year 2018 | CC BY-SA 4.0 | 1 PRODUCT | `products_wikipedia_rtx20.txt` |
| [Wikipedia contributors, RTX40](https://en.wikipedia.org/wiki/GeForce_RTX_40_series), Desktop RTX4090 row and licence footer | Page updated 2026-10-22; release year 2022 | CC BY-SA 4.0 | 1 PRODUCT | `products_wikipedia_rtx40.txt` |
| [Wikipedia contributors, RTX50](https://en.wikipedia.org/wiki/GeForce_RTX_50_series), Desktop RTX5080 column and licence footer | Page updated 2026-12-04; release year 2025 | CC BY-SA 4.0 | 1 PRODUCT | `products_wikipedia_rtx50.txt` |

Each Open GPU Benchmarks selection is one publisher-reported measured run, identified by its original run ID and exact CPU; it is not a multi-machine mean or independent reproduction of the publisher's physical test. The selected original source objects, flags, machine details, response-body hash and commit are in `open_gpu_provenance.json`. Raw frame captures are unavailable; no raw-frame recomputation is claimed. Original graph means, 1% lows, settings and uncertainties remain in source blocks; instantaneous OSD counters and minimum FPS are excluded.

## Images and attribution

`images/review.csv` is the existing Commons importer's review contract. Its `approve=yes` denotes this fixture's visual/rights review for **dry-run**, without owner publication or apply approval. `images/attribution.json` is the complete per-file rights/evidence/derivative ledger. Actual JPEG/PNG bytes are staged; image metadata is verified independently of filename extensions. Two GPS-bearing originals were replaced with the same publisher's standard JPEG previews; originals are not retained here. `images/privacy_report.json` records checks without printing coordinates.

## Exclusions, access incidents and corrections

| Source | Observation | Handling |
|---|---|---|
| [Old RTX4060 URL-only candidate](https://commons.wikimedia.org/wiki/File:MSI-Nvidia-GeForce-RTX-4060-Ventus-2X-Black.webp) | Live Commons page reports deletion on 2026-11-25 for No permission since 2026-11-17. Earlier cached candidate metadata is superseded by this rights review. | **WITHDRAWN: do not use.** No binary, image approval or ready CSV entry is retained in this sprint. The prior commit remains an immutable, unreviewed historical snapshot; its old image claim is not current permission. No deleted-content recovery, alternate host or re-upload was attempted. |
| [Мой Компьютер Ryzen7500F review](https://www.youtube.com/watch?v=iDcFMRHqB_g) | Original CC grant and paired RTX3080Ti are explicit, but inspected CS2 segment supplies no verified whole-run mean or resolution. A later FullHD statement belongs to PUBG. | No FPS row staged. Live counters and settings from another game are not borrowed; see `FPS_CPU_RESEARCH.md`. |
| [TechPowerup32 dataset](https://github.com/TechPowerup32/fps-benchmark-dataset) | MIT-labelled CSV lacks original measurement/date provenance and includes malformed/duplicate/anomalous values. | Excluded from real measurements; no values relabelled as measured. |
| [GPU Battle CS2 table](https://gpubattle.com/guides/cs2-gpu-benchmarks) | Older selected cards are labelled Estimated; reuse grant was not established. | No estimated row substituted for a measured result. |
| [FPSHQ table](https://fpshq.com/data/game-fps-medians/) | Reader internal error; related public descriptions distinguish estimates and cross-GPU summaries. | Stopped this page; no alternate route or numbers staged. |
| [Mendeley power-consumption benchmark metadata](https://data.mendeley.com/datasets/h6v4vj3wzm/1) | CC BY4.0 metadata/configuration dataset, published 2026-07-28, describes benchmark planning rather than qualifying individual FPS measurements. | Excluded; configuration metadata does not become measured FPS. |
| Open GPU Benchmarks source-reader incidents | Selected GitHub raw button and some directory/API-reader requests returned internal errors; original pinned HTML and the separately documented public GPU JSON were readable. | Exact observations and the unavailable raw captures are in `FPS_OPEN_RESEARCH.md`. No protection bypass, credentials or paid endpoint. |

Source-tool inaccessibility is not relabelled as a publisher ban. No exposed HTTP403/429 or publisher stop request was bypassed. The explicit image rights withdrawal is respected. No additional game, metric, category or database schema was introduced.
