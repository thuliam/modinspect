# Open GPU Benchmarks evidence review — 2026-12-13

Eleven individual Cyberpunk 2077 built-in benchmark results are preserved in `fps_opengpubenchmarks.txt`: nine for the existing GeForce RTX 2080 Ti identity and two for the existing GeForce RTX 5080 identity. The selected cards extend the engineering sample; no product/category/database row is created. Both exact paired gaming CPUs, original run IDs, dates, board identities, presets, Windows context, game versions and two-decimal source values remain visible. Import eligibility still requires the parent's catalog/product-membership checks and dry-run.

## Rights and original evidence

- [Publisher licence](https://opengpubenchmarks.com/license/) explicitly grants CC BY 4.0 for benchmark results, summaries, GPU specs, API responses, charts and data tables. It excludes blog/review prose. Attribution: **Data from Open GPU Benchmarks**, linked to <https://opengpubenchmarks.com> and the specific source.
- [Public plain tables](https://opengpubenchmarks.com/benchmarks/) identify the board, CPU bench, preset, resolution, native/upscaled state, OS and number of contributing runs. Native here means the publisher's blank `upscaling` field, rendered as Native in its table. Frame generation is false in each selected object.
- [Original published JSON](https://opengpubenchmarks.com/api/v1/gpus.json) explicitly has `metadata.synthetic_data=false`; every selected object has `synthetic=false`, `source=official`, `proof_level=maintainer-verified`, and `capture_method=in_game_benchmark`. The site's initial JavaScript loading placeholder mentions synthetic scaffold data; that placeholder is not the measurement dataset. The original YAML and explicit non-synthetic metadata corroborate the selected records.
- [Test benches](https://opengpubenchmarks.com/api/v1/testbenches.json) independently identify Ryzen 7 9800X3D/DDR5-6000 and the interim Ryzen 9 9950X3D/DDR5-6000 bench. These CPUs are not inferred from a rendering/encoding segment or another review.
- [Capture methodology](https://github.com/MattyStacks/open-gpu-benchmarks/blob/e054676c28abc0278423a2e3b5951e49e48d097c/docs/CYBERPUNK_BENCHMARK.md) says average FPS and 1% low come from `frames.csv`; 1% low is the first percentile of per-frame FPS. Minimum/maximum FPS are separate fields. Without a matching frame capture the publisher omits 1% low rather than substituting minimum FPS.

The API generation is 2026-11-22, release 1.20.0.0, schema 0.22, source commit `e054676c28abc0278423a2e3b5951e49e48d097c`. This is a public-source retrieval on 2026-12-13, not a claim that tests were conducted today. The selected original tests date 2026-10-13, 2026-10-15, 2026-11-03 and 2026-11-04. The frame CSVs were not independently downloaded/recomputed; evidence establishes the publisher's measured result and method, not independent reproduction of its hardware experiment.

## Bounded selection

| GPU / exact board | Original date | Profiles retained | Count | Paired CPU |
|---|---|---|---:|---|
| RTX 2080 Ti / ZOTAC GAMING Blower 11GB | 2026-11-03 | 1080p and 1440p, Low/Medium/High/Ultra, Native Windows | 8 | AMD Ryzen 7 9800X3D 8-Core Processor |
| RTX 2080 Ti / same board | 2026-11-04 | 4K Ultra, Native Windows | 1 | same explicitly recorded gaming CPU |
| RTX 5080 / Founders Edition 16GB | 2026-10-13 | 4K High, Native Windows | 1 | AMD Ryzen 9 9950X3D 16-Core Processor |
| RTX 5080 / same board | 2026-10-15 | 1080p High, Native Windows | 1 | same explicitly recorded gaming CPU |

Every selection has `run_count=1`. Multi-run summaries, community submissions, Linux variants, upscaled/RT profiles, unknown games and unsupported resolutions were excluded from this bounded import set. No result is averaged across machines by this fixture. This does not imply that native Linux or upscaled results are invalid; they simply were not selected here.

Original commit-pinned run files:

- [2080 Ti, 2026-11-03](https://github.com/MattyStacks/open-gpu-benchmarks/blob/e054676c28abc0278423a2e3b5951e49e48d097c/data/official/rtx_2080_ti_11gb_zotac_gaming_blower/result_20261103_cyberpunk_2077_benchmark.yaml)
- [2080 Ti, 2026-11-04](https://github.com/MattyStacks/open-gpu-benchmarks/blob/e054676c28abc0278423a2e3b5951e49e48d097c/data/official/rtx_2080_ti_11gb_zotac_gaming_blower/result_20261104_cyberpunk_2077_benchmark.yaml)
- [5080, 2026-10-13](https://github.com/MattyStacks/open-gpu-benchmarks/blob/e054676c28abc0278423a2e3b5951e49e48d097c/data/official/rtx_5080_16gb_fe/result_20261013_cyberpunk_2077_benchmark.yaml)
- [5080, 2026-10-15](https://github.com/MattyStacks/open-gpu-benchmarks/blob/e054676c28abc0278423a2e3b5951e49e48d097c/data/official/rtx_5080_16gb_fe/result_20261015_cyberpunk_2077_benchmark.yaml)

`open_gpu_provenance.json` retains the exact selected API objects and their nested original metrics/implementation fields. It records the full original response-body SHA-256 and byte count before parsing; unrelated GPU/community records are omitted rather than retaining unnecessary contributor details. The HTTP response was a normal public request to the same documented JSON URL, with no credentials, paid API, proxy, anti-block workaround or browser impersonation.

## Mapping and precision

- Source `cyberpunk_2077_benchmark` maps to existing `cyberpunk2077`; 4K maps to existing 2160p. No enum/game/category/metric is added.
- Quality is `<original preset> Native Win FG0 RT?`, at most 25 characters. It preserves the preset and distinguishes Windows/native/frame-generation-off context within the importer's 30-character limit. The source has no independent ray-tracing boolean for these normal presets; RT? preserves that uncertainty instead of inventing an off/on flag. Full settings remain in each plain block.
- `avg_fps` and `low1_fps` retain original decimals in the plain blocks and the parser's exported CSV numeric strings. The existing importer's subsequent `GameFpsImport::clean()` rounds both to one decimal in planned/stored data; that later precision loss must remain documented and tested, never overwrite the source values.
- The existing catalog snapshot calls a 9800X3D CPU Ryzen 9. Do not match that erroneous CPU identity or rename it in this sprint. These are GPU records, and `paired_part` retains the actual source's **Ryzen 7 9800X3D** string.
- There is no sponsorship field in the source objects. `sponsor_name` remains blank; this does not certify the absence of sponsorship.

## Access and source-exclusion ledger

| Source | Observation on 2026-12-13 | Handling |
|---|---|---|
| GitHub repository `tree/main/data` | Web reader internal error, no exposed HTTP403/429 | No directory sweep. Exact original paths come from the independently published source JSON. |
| `api/v1/official.json` | Web reader internal error, no exposed publisher stop | No recovery loop. The separately documented GPU catalog JSON was readable and contains the selected official objects directly. |
| GitHub Raw button for the 2080Ti2026-11-03 file | Web reader internal error | No raw-host workaround or download attempted. The original pinned HTML file and public JSON provide the inspected evidence. |
| GitHub `artifacts` folder | Web reader internal error; one ordinary HTTP request to that same public page returned 200 and listed only GPU Atlas prototype HTML files | Those prototypes are not benchmark evidence. No raw frame capture is exposed by the selected records' empty `proof_reference`; no independent raw-frame recomputation is claimed. |
| TechPowerup32/fps-benchmark-dataset | MIT-labelled CSV has no original measurement/date provenance and contains malformed/duplicate/anomalous rows | Excluded; no numbers relabelled as measured. |
| GPU Battle older selected GPUs | Page labels those results Estimated; explicit first-party measured cards are different models and rights remain unestablished | Excluded from load-ready measurements. |
| PCGameBenchmarks/FPSHQ-derived estimator pages | Estimates or multi-system aggregate contexts do not establish one exact measured pairing | No estimated/aggregate result substituted for an individual run. |

No source requested payment/login or issued an exposed stop request. No database connection, apply operation, product image write, API key, provider or price-engine action was used by this research task. Existing fixtures are unchanged.
