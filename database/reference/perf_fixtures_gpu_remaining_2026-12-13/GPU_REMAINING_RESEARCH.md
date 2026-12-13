# Remaining supported GPU profiles — 2026-12-13

This package closes the inspected Open GPU Benchmarks source cohort for the two existing catalog GPU models and currently supported games/resolutions. It retains **75 additional distinct official single-run Cyberpunk2077 profiles**: **64 RTX2080Ti** and **11 RTX5080**. The earlier eleven and subsequent24 profiles remain unchanged and are excluded by both source record ID and canonical importer identity. Together those packages cover110 eligible individual non-SteamDeck profiles from this snapshot. This is bounded source coverage, not evidence of broader live-market or hardware coverage.

## Source and reuse grant

The [publisher licence](https://opengpubenchmarks.com/license/) grants **CC BY4.0** for benchmark results, summaries, API responses, charts and data tables. Attribution: **Data from Open GPU Benchmarks**, with publisher and specific original source links. Blog/review prose is excluded and was not collected. Each plain block preserves grant evidence, licence deed, attribution, run date, retrieval date and original source/configuration evidence.

The [documented public GPU dataset](https://opengpubenchmarks.com/api/v1/gpus.json) was already downloaded in the preceding bounded task. This task reads that same local body without any new network request. Its complete original body is1,199,404bytes, SHA256 `659d6ef203d87a92ed293fc059ce8eee77da58118b0922f74ec3da0ef0851e92`. Source schema0.22, release1.20.0.0, commit `e054676c28abc0278423a2e3b5951e49e48d097c`.

`open_gpu_remaining_provenance.json` copies original `source_generation` and `source_metadata` directly through PHP JSON decoding/encoding. Their ISO strings are preserved verbatim, including `2026-11-22T19:52:37.110117+00:00`; they are not normalized through PowerShell date conversion. That instant is2026-11-22UTC, so block `source_updated_on=2026-11-22` remains the UTC API generation date. Each `tested_on` is the actual published run date; retrieval on2026-12-13 does not become a measurement date. Exact selected parsed source objects, nested metrics, board identities, game versions, CPU, driver, memory, OS, kernel/runtime and unknown blank fields remain in JSON.

Every selected object explicitly has `source=official`, `synthetic=false`, `run_count=1`, exactly one implementation, `frame_generation=false`, `capture_method=in_game_benchmark` and `proof_level=maintainer-verified`. Source global `metadata.synthetic_data=false` is also retained. Each object supplies an exact paired CPU, supported resolution, date and valid positive average/1%low. Top-level FPS agrees with nested original metrics; implementation CPU/OS/upscaling agrees with the record (absent nested native-upscaling is normalized only to the original empty string for this comparison).

These are **publisher-reported measured runs**, not independently reproduced hardware experiments. The [publisher capture method](https://github.com/MattyStacks/open-gpu-benchmarks/blob/e054676c28abc0278423a2e3b5951e49e48d097c/docs/CYBERPUNK_BENCHMARK.md) defines average FPS as frames divided by total frame time, and1%low as the first percentile of per-frame FPS from `frames.csv`. Minimum FPS remains a separate metric and is never substituted. All75 selected `proof_reference` fields are empty; original frame CSVs were not retrieved or recomputed. Maintainer verification does not establish independent reproduction.

## Exact cohort accounting

The full dataset contains seven GPU/platform identities. Only ZOTAC GAMING RTX2080Ti Blower and RTX5080 Founders Edition intersect the271-product preserved catalog: existing product IDs390 and173 respectively. Steam Machine, two Legion Go S variants, Steam Deck LCD and ONEXPLAYER do not provide another existing-model match. This source cannot expand catalog model breadth in the current scope.

Across those two matched boards, the source contains216 official game summaries, partitioned without double counting:

| Handling | Summaries |
|---|---:|
|Prior eleven plus24 source IDs|35|
|Unsupported games|85|
|Steam Deck preset, excluded before individual-run filtering|15|
|Other summaries failing individual-run eligibility|6|
|New eligible unique profiles staged here|75|
|Total matched-board summaries|216|

Of the15 excluded Steam Deck summaries,13 otherwise meet the single-run criteria and two are multi-run. They remain outside this bounded preset scope. Unsupported source games include Helldivers2, OpenBenchmarker Neon Flythrough and Black Myth Wukong. The entire source has **no CS2, Resident Evil6 or Call of Duty records**. No unsupported title is mapped to an existing game key merely to fill coverage.

| Existing GPU | OS | Native | DLSS Auto | FSR2.1 Auto | FSR2.1 Quality | Total |
|---|---|---:|---:|---:|---:|---:|
|RTX2080Ti|Windows|11|8|4|4|27|
|RTX2080Ti|Linux|15|10|6|6|37|
|RTX5080|Windows|0|3|4|4|11|
|Total||26|21|14|14|75|

The source CPU for every selected2080Ti run is **AMD Ryzen7 9800X3D 8-Core Processor**; the5080 CPU is **AMD Ryzen9 9950X3D 16-Core Processor**. They are retained as exact paired-part strings. The catalog's separate9800X3D naming issue is neither corrected nor used as a CPU product match. Actual ZOTAC Blower/Founders Edition board identity remains explicit rather than implying every AIB board has identical performance.

Original dates are2026-11-02,2026-11-04,2026-11-14,2026-11-16,2026-11-17 and2026-11-18 for2080Ti;2026-10-13 for5080. Windows/Linux, native/upscaled, original preset, game version, display mode, driver and runtime remain per record; no later or different-system configuration is borrowed. The source's Auto upscaling is preserved as a dynamic profile, not a fixed internal render-resolution claim. Native here means the source's blank upscaling field rendered Native in the publisher table.

## Canonical mapping and collisions

Use the same compact quality tokens as the prior package:

- Low/Medium/High/Ultra remain unchanged.
- Ray Tracing: Low/Medium/Ultra/Overdrive map to RT-Low/RT-Med/RT-Ultra/RT-Overdrive.
- Empty source upscaling maps to Native; FSR2.1 Auto/Quality map to FSR21-A/FSR21-Q; DLSS Auto maps to DLSS-A.
- Windows/Linux map to Win/Linux, and explicit frame-generation false maps to FG0.
- Normal presets append RT? because a separate ray-tracing flag is unknown; explicitly RT-named presets retain the named RT profile without inventing individual effect switches.

Normal quality is `<Preset> <upscaling> <OS> FG0 RT?`; RT quality is `<RT-preset> <upscaling> <OS> FG0`. The earlier native Windows formula `<Preset> Native Win FG0 RT?` stays canonical. Full original settings remain unabridged in each block and source object. Maximum new quality length is29, within the existing30-character limit. Pinned original source URLs are at most193bytes, within500.

Importer identity is product/game/resolution/quality/paired-part. An existing prior canonical identity takes precedence. For new source records sharing an identity, the documented rule is latest original run date first, then lexically smallest source ID. Any unselected colliding record must remain plain-only PARKED; arbitrary dates, versions or wording must never be inserted into quality to force another import. **This snapshot contains zero such collisions:**75 candidates yield75 unique ready records and zero parked duplicates. All original game-version strings remain visible even though version is not a separate importer key.

`avg_fps` and `low1_fps` preserve source numeric precision in plain blocks and eventual exported CSV strings. The existing `GameFpsImport::clean()` later rounds to one decimal for planned/stored values. This known downstream rounding does not overwrite source evidence or claim greater storage precision.

## Child validation and integration boundary

Database-free checks passed for all75 blocks: strict source-object equality against the already downloaded original body; strict source metadata/generation equality; original metric/CPU/date/preset/OS agreement; zero parser or FPS-cleaner errors; quality and pinned-URL limits; zero duplicate source IDs or canonical keys within this package or against the earlier35 records.

A pure in-memory parser plan used the preserved271-product catalog and the prior package's two existing-product membership blocks, without writing copies or opening a database connection. Result: **77 valid /0 refused /0 parked**, comprising two existing PRODUCT memberships and75 FPS exports. Only the75 FPS records are written by this child package. Parent integration supplies its selected PRODUCT files, refreshed snapshots, actual dry-run output files, source-wide/global identity audit, status update and path-only commit. No application code, database, apply operation, push, parent document or duplicate image binary was changed by this task.

No new download, paid service, API key, browser workaround, source retry, crawl or raw-frame retrieval occurred. The local original response was used only for these approved source facts and measurements.

## Parent timing-precision diagnostic

One source record,20261114 Cyberpunk benchmark index10 (RTX2080Ti Linux2160p RT-Low Native), has published avg22.28 while1431frames/64.2summary seconds yields22.28972. The publisher method derives average from frame CSV frame times but exports duration from summary.json time; they are not proven identical timing inputs, and the serialized64.2 does not establish original rounding precision. A fixed-two-decimal interval hypothesis does not overlap on that row. Keep the published22.28 unchanged and flag SOURCE_RATIO_PRECISION_WARNING, rather than claiming raw reproduction or inventing a corrected average. This is nonblocking for faithful source transcription/import compatibility; individual audit diagnostics retain it. All75 exact source objects and original numeric values agree. Numeric78.0 and78 differ in original JSON types on one top/nested1%low but have equal values; selected full objects still retain original types exactly.
