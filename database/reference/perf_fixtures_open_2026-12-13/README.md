# Open-licensed FPS and image staging — 2026-12-13

Second sprint, authorized by the owner after the original fixture commit `4283f2f` received independent QA ACCEPT. This directory is separate from that historical snapshot.

Scope: measured gaming FPS with an explicit reuse licence and evidenced CPU/GPU pairing, plus actual licensed product image files. Existing catalog identities only; no new game, category, resolution, metric, migration, application logic, database import or public image publication. Reference information, never price evidence. No paid service is authorized.

The original parser remains `cli/perf_fixture_parse.php`. Human-readable source blocks are authoritative; generated CSV/report files live in `out/`. PRODUCT blocks establish the selected catalog sample and preserve source facts. They do not authorize updates to existing product master rows. Image bytes and their individual attribution/review records live under `images/`; all database/public-file import commands must remain in default dry-run mode.

The first package has **17 load-ready FPS rows**, **3 existing PRODUCT identities**, and **11 actual JPEG/PNG files for 10 existing models**. Parser result: **20 valid / 0 refused / 0 parked**. The unchanged FPS importer accepts all17 rows in default dry-run; the unchanged Commons image importer accepts all11 files in default dry-run. Tests and exact logs are in `VALIDATION.md` and `out/validation_commands.json`.

FPS coverage is Cyberpunk2077 for RTX2080Ti, RTX4090 and RTX5080. Six historical Geekerwan chart results have an explicitly introduced i9-12900K OC gaming platform. Eleven Open GPU Benchmarks results identify the individual run, test date and exact Ryzen gaming CPU. These are source-reported measurements; the publisher's physical tests were not independently repeated. No missing test date, RT flag or game patch is guessed. Different test years, CPU/memory configurations, presets, ray tracing, upscaling and generated-frame modes must remain separate; this is not a controlled cross-card ranking.

`out/fps.csv` preserves the original decimal strings. The existing FPS importer's subsequent `clean()` rounds planned/stored FPS to one decimal; original precision and full configuration remain in the plain blocks and JSON. Quality labels retain mode differences within the existing30-character limit. The explicit FG-on result includes generated frames; `RT?` on the Open GPU Benchmarks normal-preset rows means the source has no independent RT boolean. It does not claim RT off.

The three PRODUCT CSV rows target existing slugs and are **UPDATE collisions**, which the catalog importer blocks by default. They establish the parser's selected sample, without authorizing a product-master update. The existing catalog's wrongly labelled Ryzen9 9800X3D is not changed or matched as a CPU; GPU results retain the source's actual Ryzen7 9800X3D pairing text.

Images are genuine local files with individual author/licence/deed/source/date/derivative/hash records in `images/attribution.json`. `approve=yes` in the review CSV means this fixture was checked for dry-run; it is not owner publication or apply approval. Two GPS-bearing originals were replaced with Commons' published previews; no original with GPS is retained here. The image named for an AIB card is described as that board, not the exact review sample or Founders Edition. `images/privacy_report.json` records metadata checks without exposing coordinates.

**Rights correction:** the old RTX4060 URL-only candidate in the original historical staging was deleted from Commons for missing permission. It is withdrawn and excluded from all actual files and ready-image lists in this package. The original commit's cached licence claim is not current permission. See `MANIFEST.md` and `IMAGES_RESEARCH.md`; no deleted-media recovery was attempted.

To reproduce with the configured local PHP8.3 executable, use the commands recorded in `out/validation_commands.json`. The core dry-runs are:

```powershell
& 'C:/laragon/bin/php/php-8.3.33-Win32-vs16-x64/php.exe' cli/perf_fixture_parse.php --dir=database/reference/perf_fixtures_open_2026-12-13
& 'C:/laragon/bin/php/php-8.3.33-Win32-vs16-x64/php.exe' cli/game_fps_import.php --file=database/reference/perf_fixtures_open_2026-12-13/out/fps.csv
& 'C:/laragon/bin/php/php-8.3.33-Win32-vs16-x64/php.exe' cli/commons_image_apply.php --csv=database/reference/perf_fixtures_open_2026-12-13/images/review.csv
```

No new PHP/application code, database row/schema, enum, provider, paid service or public image was changed. Every import remains a future owner action. Additional CPU-source research is staged separately so that it cannot alter this package's counts or source hashes.
