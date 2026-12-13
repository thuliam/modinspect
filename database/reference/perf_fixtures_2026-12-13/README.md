# Performance fixture staging — 2026-12-13

**ยังไม่ review · ไม่ใช่ราคา · ห้ามรวมสเกล · ห้ามนำเข้าโดยอัตโนมัติ**

This folder is human-readable research evidence, not approved Product Master, measured first-party performance, or live-market quality. No file in this folder feeds the price engine. Public availability does not establish redistribution rights. Unclear rights, missing images, unsupported measurements and incomplete configurations stay parked. Do not replace unknown facts with estimates.

The owner's attached brief is implemented on `studio` in the main checkout. Existing application logic and the raw-benchmark schema committed separately in `e925f3f` are outside this change. No migration, category, game, resolution, editorial metric, library or paid service is added. Raw measurements remain parked under the attached brief; the repository's later expanded prompt does not silently replace it. The owner separately authorized the existing `game_fps_test.php` to write only inside its rolled-back `modinspect_test` transaction, authorized a task summary in `docs/PROJECT_STATUS.md`, and confirmed that the orchestrator stopped writing before finalization.

Tooling validation passes; **data coverage remains incomplete**. This is a reviewable staging delivery, not a claim that all panels can now be populated.

| Record type | Total | Valid | Refused | Parked |
|---|---:|---:|---:|---:|
| PRODUCT | 38 | 11 | 0 | 27 |
| FPS | 17 | 0 | 4 | 13 |
| BENCH | 111 | 100 | 0 | 11 |
| Total | 166 | 111 | 4 | 51 |

Four open-licensed FPS blocks have an unknown gaming CPU and are refused by the existing validator. Thirteen other FPS blocks lack a reuse grant. `fps.csv` consequently contains its header only. Eleven licensed image references are URL candidates, not downloaded or approved images. The catalog dry-run reports eleven existing-slug update blockers; nothing is applied.

## Read the evidence first

Each source text contains one record per block, with an evidence quotation or factual value and a page/table location. Unknown test dates remain empty; publication dates are explicitly identified. `retrieved_on` identifies this staging session. Source strings, original values, extra configuration notes and raw blocks survive in `out/report.json`; importer-compatible CSVs contain only eligible rows. Read `MANIFEST.md`, `PRODUCTS_RESEARCH.md`, `FPS_RESEARCH.md` and `VALIDATION.md` for rights, gaps and results.

`catalog_snapshot.json` was obtained from the configured database using SELECTs inside a read-only transaction. It contains categories and product metadata, no account details or seller PII. All eight categories already exist: cpu, gpu, ram, storage, motherboard, psu, case and cooling. It is an audit snapshot; the CLI always reads the actual catalog again rather than trusting this file as live truth.

## Historical editorial scores

`bench_innoreviews.txt` preserves 100 editorial scores for 20 selected CPU/GPU models: 40 CPU metrics and 60 GPU metrics. Values and source rows come from the pre-existing 2026-11-22 archive. `benchmark_archive_provenance.json` preserves SHA-256 hashes and distinguishes its inherited source-update date (2026-11-20), archive retrieval date (2026-11-22), and this extraction date (2026-12-13). The original archived CSVs need not be present to read each exact source row in the text.

The publisher's [data page](https://innoreviews.com/data) and [methodology](https://innoreviews.com/methodology) were read on 2026-12-13. The CC BY 4.0 grant covers its computed scores; it explicitly excludes underlying third-party benchmark results. The current data page says updated 2026-12-10. Current CSV links were inaccessible through the reading tool; attempts stopped. These fixtures are **historical scores**, not a claim to have downloaded current data. The existing benchmark CLI hardcodes source/date metadata, so the parser exports only rows compatible with those values and parks incompatible source dates.

`bench_fonearena.txt` preserves four Cinebench R23/Geekbench 5 raw results. `bench_geekerwan.txt` preserves a raw Time Spy Graphics score. `bench_sequencealigner.txt` preserves six dataset-specific CPU/CUDA throughput results in million alignments/s, with a visual-verification warning and an abstract/table discrepancy. All eleven raw measurements remain parked. No raw value is converted to a 0–100 score, and no raw-measurement table is used.

## Parser and output contract

```text
php cli/perf_fixture_parse.php --dir=database/reference/perf_fixtures_2026-12-13
```

On this machine PHP is not on PATH. Use `C:/laragon/bin/php/php-8.3.33-Win32-vs16-x64/php.exe` in its place. The CLI accepts `--dir` and an optional `--out` that must be a direct child of the input directory. It has no apply mode; unsupported options fail before database access. It reads UTF-8 .txt/.md recursively, excluding the output folder, and obtains one catalog snapshot in an enforced read-only transaction.

`valid` means structurally eligible for the existing importer, subject to human review and its own dry-run. It does not establish upstream measurement quality, image approval or live-market representativeness. `parked` means preserved but excluded from exports; `refused` means malformed or contradictory, with reasons. Duplicate import identities are refused rather than silently overwritten.

| Output | Existing consumer | Notes |
|---|---|---|
| `out/fps.csv` | `cli/game_fps_import.php` | Exact template columns; no fabricated FPS to fill gaps |
| `out/cpu_gpu_17_products.csv` | `cli/catalog_candidates_import.php --only=products,aliases` | Legacy filename from `CandidateImport::FILES`; the 17 is not a count |
| `out/cpu_gpu_17_aliases.csv` | Same catalog CLI | Headerless, matching `AliasImport` |
| `out/benchmark_cpu.csv` | `cli/benchmark_import_innoreviews.php --category=cpu` | Exact case-sensitive metric keys |
| `out/benchmark_gpu.csv` | Same benchmark CLI, category gpu | Editorial scales only |
| `out/report.json` | Human/analyst review | Complete blocks, source hashes, row reasons and counts |
| `out/commons_review.csv` | `cli/commons_image_apply.php` | Eleven URL references; local file and approve fields intentionally empty |
| `out/validation_commands.json` | Human/QA review | Commands, exit codes and exact log paths |

Extra CPU/GPU spec keys unsupported by `ProductImport::COLUMNS` remain in text/report with warnings. Image URLs and attribution remain separate from product CSVs: the existing image tools require locally reviewed files. No image download or image approval is implied by a valid product row. Missing licensed exact-model images park the product. RAM/storage models are preserved without inventing the genuine unmatched-post counts required by the current spec-class candidate importer.

## Dry-run commands only

```text
php cli/game_fps_import.php --file=database/reference/perf_fixtures_2026-12-13/out/fps.csv
php cli/catalog_candidates_import.php --dir=database/reference/perf_fixtures_2026-12-13/out --only=products,aliases
php cli/benchmark_import_innoreviews.php --category=cpu --file=database/reference/perf_fixtures_2026-12-13/out/benchmark_cpu.csv
php cli/benchmark_import_innoreviews.php --category=gpu --file=database/reference/perf_fixtures_2026-12-13/out/benchmark_gpu.csv
```

The catalog importer reports existing slugs as update collisions. Review those and alias conflicts; do not interpret a successful dry-run exit code as permission to update. The parser exits 1 when it reports the four intentionally incomplete FPS records; this is expected and is distinct from test failures. Image staging has its own review requirements described in `VALIDATION.md`. The owner controls any future import; this task never runs an import in apply mode.

## Remaining decisions

Obtain explicit reusable FPS evidence or owner-owned measurements with full pairing/settings, and complete exact-model licensed images where gaps remain. Raw benchmark storage, additional games/resolutions/metrics and any monetary cost require a separate owner decision. No schema or enum change is proposed by this staging tool.
