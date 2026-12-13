# Additional GPU profiles — 2026-12-13

This bounded package adds **24 distinct official single-run Cyberpunk2077 profiles** for two existing products: twelve RTX2080Ti records and twelve RTX5080 records. These extend the first package's eleven native Windows results with different actual OS/upscaling/RT-preset configurations. The earlier records are neither reimported nor relabelled. No new product, game, metric or category is created; product membership, catalog checks and dry-run integration belong to the parent sprint.

## Source, rights and evidence boundary

The [publisher licence](https://opengpubenchmarks.com/license/) grants **CC BY4.0** for benchmark results, summaries, API responses, charts and data tables. Attribution is **Data from Open GPU Benchmarks**, linked to the publisher and specific source. Blog/review prose is excluded and is not collected. Every block retains the licence deed, grant evidence, attribution, original source path, date and exact machine/configuration evidence.

The [documented public dataset](https://opengpubenchmarks.com/api/v1/gpus.json) has `metadata.synthetic_data=false`. Every selected object has `source=official`, `synthetic=false`, `run_count=1`, exactly one implementation, `capture_method=in_game_benchmark`, `proof_level=maintainer-verified`, known `frame_generation=false` and an explicit CPU. Source top-level average/1%low equal the nested original-run metrics for every selected object. No multi-run summary or community record is selected.

The response body is **1,199,404 bytes**, SHA256 `659d6ef203d87a92ed293fc059ce8eee77da58118b0922f74ec3da0ef0851e92`, matching the earlier source snapshot. The source commit is `e054676c28abc0278423a2e3b5951e49e48d097c`, schema0.22, release1.20.0.0. The original generation timestamp `2026-11-22T19:52:37.110117+00:00` is retained verbatim; it is equivalent to Bangkok2026-11-23T02:52:37.110117+07:00. Accordingly, `source_updated_on=2026-11-22` is the UTC generation date; original run dates remain separate. Retrieval is2026-12-13, not a new test date.

`open_gpu_profiles_provenance.json` preserves every selected parsed API object, nested metrics, full OS/runtime settings, original identity, source metadata and export mapping. Its response hash covers the complete original HTTP body before JSON parsing; unrelated GPUs and community records are omitted. No source values are estimated or calculated from another product.

The [publisher capture method](https://github.com/MattyStacks/open-gpu-benchmarks/blob/e054676c28abc0278423a2e3b5951e49e48d097c/docs/CYBERPUNK_BENCHMARK.md) defines average FPS as frames/total frame time and 1%low as the first percentile of per-frame FPS from `frames.csv`. Minimum FPS is a separate field and is never substituted. **These remain publisher-reported measured results, not independently reproduced experiments.** Each selected `proof_reference` is empty; matching raw frame CSVs were not retrieved or recomputed. Maintainer verification does not replace independent reproduction.

## Selected configurations

| Product / actual source board | Original run date | Resolution | Profiles | Count | Explicit paired CPU |
|---|---|---|---|---:|---|
| RTX2080Ti / ZOTAC GAMING Blower |2026-11-04|1440p|Windows RT Low/Medium/Ultra/Overdrive, DLSS Auto, FG off|4|AMD Ryzen7 9800X3D 8-Core Processor|
| RTX2080Ti / same board |2026-11-16|1440p|Linux native Low/Medium/High/Ultra, FG off|4|same explicit CPU|
| RTX2080Ti / same board |2026-11-18|1440p|Windows Low/Medium FSR2.1 Auto and High/Ultra FSR2.1 Quality, FG off|4|same explicit CPU|
| RTX5080 / Founders Edition |2026-10-13|4K|Windows Low/Medium FSR2.1 Auto and High/Ultra FSR2.1 Quality, FG off|4|AMD Ryzen9 9950X3D 16-Core Processor|
| RTX5080 / same board |2026-10-13|1440p|Windows RT Low/Medium/Ultra/Overdrive, DLSS Auto, FG off|4|same explicit CPU|
| RTX5080 / same board |2026-10-13|1080p|Windows RT Low/Medium/Ultra/Overdrive, DLSS Auto, FG off|4|same explicit CPU|

The native Linux runs retain **Nobara Linux44 / KDE Plasma**, kernel `7.3.4-201.nobara.fc44.x86_64`, driver620.70 and Proton11.0-100. Those are actual source settings, not Windows results relabelled Linux. Windows settings and board/game-version details likewise remain per record. The source's `Auto` upscaling is retained as a dynamic profile; no fixed internal render resolution is invented. The 2080Ti gaming CPU is the actual **Ryzen7**9800X3D string, never the catalog's unrelated Ryzen9 naming mistake.

Original source files, pinned to the inspected commit:

- [2080Ti2026-11-04](https://github.com/MattyStacks/open-gpu-benchmarks/blob/e054676c28abc0278423a2e3b5951e49e48d097c/data/official/rtx_2080_ti_11gb_zotac_gaming_blower/result_20261104_cyberpunk_2077_benchmark.yaml)
- [2080Ti2026-11-16](https://github.com/MattyStacks/open-gpu-benchmarks/blob/e054676c28abc0278423a2e3b5951e49e48d097c/data/official/rtx_2080_ti_11gb_zotac_gaming_blower/result_20261116_cyberpunk_2077_benchmark.yaml)
- [2080Ti2026-11-18](https://github.com/MattyStacks/open-gpu-benchmarks/blob/e054676c28abc0278423a2e3b5951e49e48d097c/data/official/rtx_2080_ti_11gb_zotac_gaming_blower/result_20261118_cyberpunk_2077_benchmark.yaml)
- [5080 first-run source2026-10-13](https://github.com/MattyStacks/open-gpu-benchmarks/blob/e054676c28abc0278423a2e3b5951e49e48d097c/data/official/rtx_5080_16gb_fe/result_20261013_cyberpunk_2077_benchmark.yaml)

## Canonical quality mapping

The existing importer identifies rows by product/game/resolution/quality/paired-part. Quality therefore preserves configuration differences within its30-character limit. Full unabridged source strings remain in each block and JSON object.

| Source setting | Compact quality token |
|---|---|
|Low / Medium / High / Ultra|unchanged|
|Ray Tracing: Low / Medium / Ultra / Overdrive|RT-Low / RT-Med / RT-Ultra / RT-Overdrive|
|blank upscaling, rendered Native in publisher table|Native|
|FSR2.1 Auto / FSR2.1 Quality|FSR21-A / FSR21-Q|
|DLSS Auto|DLSS-A|
|windows / linux|Win / Linux|
|explicit frame_generation=false|FG0|
|normal preset without separate RT boolean|RT? appended, meaning UNKNOWN|

Normal profiles use `<Preset> <upscaling> <OS> FG0 RT?`; explicitly RT-named presets use `<RT-preset> DLSS-A Win FG0`. Examples: `Medium FSR21-A Win FG0 RT?`, `Ultra Native Linux FG0 RT?`, `RT-Overdrive DLSS-A Win FG0`. No normal preset is silently labelled RT-off. RT-preset labels do not claim specific independent per-effect switches.

The first package's native Windows formula **`<Preset> Native Win FG0 RT?` remains canonical**. None of those eleven IDs or import identities is selected again. FSR21 identifies source version2.1 specifically, rather than collapsing it into another FSR2/FSR3 implementation. No resolution, OS or upscaler variant is represented only through prose.

Source FPS numbers retain their original numeric precision in plain blocks and exported CSV strings. `GameFpsImport::clean()` subsequently rounds to one decimal in planned/stored rows. That existing downstream rounding does not overwrite the source evidence.

## Bounded exclusions and checks

Steam Deck presets, all multi-run summaries, other games (including OpenBenchmarker Neon Flythrough), unsupported presets/resolutions, community data, synthetic objects and the earlier eleven IDs are excluded. Remaining otherwise eligible profiles are simply outside this24-row cap, not invalidated. Exact CPU identity, one implementation, original metric agreement, date, resolution and FG state are checked before selection.

Child checks are database-free: parser syntax for all24 blocks, existing FPS cleaner acceptance, numeric/provenance agreement, quality length, pinned URL length, no duplicate import identities within the new file or against the earlier eleven rows, and exact selected JSON equality against the downloaded response. Parent integration supplies catalog membership, actual dry-run exports and global cross-package identity checks. No database write, apply, push, product-image duplication or application-code change is part of this research task.

Source access used a public web-reader inspection plus one ordinary HTTP body download of the same documented JSON URL. No credentials, paid service, crawl, anti-block retry, alternate host or proxy was used. The source returned normally; no403/429/stop response was encountered. No additional raw-capture or repository-directory requests were made.
