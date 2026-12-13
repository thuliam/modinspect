# Licensed FPS fixture handoff — 2026-12-13

Frozen snapshot licensed-fps-123-v1 combines **123 valid FPS rows** from five reviewed staging packages. This is private/admin fixture evidence. No apply, database write, push, paid service or publication was performed by this handoff.

| Input package | FPS rows |
|---|---:|
| [perf_fixtures_open_2026-12-13](../perf_fixtures_open_2026-12-13/README.md) | 17 |
| [perf_fixtures_cpu_open_2026-12-13](../perf_fixtures_cpu_open_2026-12-13/README.md) | 3 |
| [perf_fixtures_gpu_profiles_2026-12-13](../perf_fixtures_gpu_profiles_2026-12-13/README.md) | 24 |
| [perf_fixtures_gpu_remaining_2026-12-13](../perf_fixtures_gpu_remaining_2026-12-13/README.md) | 75 |
| [perf_fixtures_cpu_geekerwan_2023_2026-12-13](../perf_fixtures_cpu_geekerwan_2023_2026-12-13/README.md) | 4 |

[out/fps.csv](out/fps.csv) retains the original UTF-8 BOM, single unchanged header, LF endings and every raw data-record byte, including quoting and numeric strings. Nothing was averaged, renamed, rounded or normalized. [out/fps_provenance_index.json](out/fps_provenance_index.json) maps all 123 rows to the exact input CSV record, parser report record, source block line and SHA-256; 110 API rows also point to selected source objects. [out/coverage_report.json](out/coverage_report.json) contains independently derived counts, ranges, source/licence/date census, gaps and image/benchmark pointers.

There are **6 product models**, 116 GPU rows and 7 CPU rows: 120 Cyberpunk 2077 and 3 CS2. Open GPU Benchmarks supplies 110 rows under CC BY 4.0; 极客湾Geekerwan supplies 13 rows under CC BY 3.0. All 123 importer identities are unique. Profile volume does not imply product breadth; RE6 and Call of Duty remain uncovered.

**Review flags.** The 110 API run dates are retained; 13 video `tested_on` fields remain blank because measurement dates are unknown. Video `source_updated_on` means publication; API `source_updated_on` means generation, not new testing. Preserve full settings notes: RT? means unknown; FG, upscalers, OS, PBO/OC, game builds and routes differ. Do not pool these rows into a cross-source ranking. Measurements are publisher-reported; raw frames were not retrieved/recomputed. Existing importer cleaning may later round to one decimal, but this CSV preserves precision.

One nonblocking `SOURCE_RATIO_PRECISION_WARNING` remains for OpenGPU 2026-11-14 profile 10: published 22.28 FPS versus 1,431 frames / 64.2 seconds ≈ 22.28972 FPS. Duration precision is unknown, so published FPS is unchanged. The exact prior audit pointer and details appear in coverage_report.json.

Image ledgers remain in source packages: **18 assets, 16 ready dry-run rows for 14 distinct models, 1 parked Ryzen 5 3600 and 1 pending RTX 2060**. [out/image_review_index.csv](out/image_review_index.csv) is a **review index only; it is not CLI-loadable**. It preserves author/licence/source metadata and points to original assets through parent-relative paths. Parked 3600 and pending 2060 are excluded from the index and remain explicit in the provenance/coverage census. No binaries are copied here. Ryzen 7 5800X reuse is not double-counted; withdrawn RTX 4060 is excluded. Image `approve=yes` permits fixture dry-run and does not authorize apply/publication.

The existing Commons CLI strips parent path components at `cli/commons_image_apply.php:27`. The attempted combined path integration therefore refused all 16 rows despite process exit 0; see [the preserved unsupported-path log](out/combined_image_unsupported_paths.log). No application code, symlinks or copied binaries were introduced. Use the four original load-ready CSVs instead; their existing successful dry-runs cover 11, 3, 1 and 1 images. Their approved model sets are disjoint (10, 2, 1 and 1 models), with at most 2 images per model, so independent package planning does not repeat a model's slot sequence. Existing DB slot snapshots remain those used by the source dry-runs.

Run these from the project root with the configured PHP executable, without `--apply`:

```powershell
$fixturePhp = 'C:/laragon/bin/php/php-8.3.33-Win32-vs16-x64/php.exe'
& $fixturePhp cli/commons_image_apply.php --csv=database/reference/perf_fixtures_open_2026-12-13/images/review.csv
& $fixturePhp cli/commons_image_apply.php --csv=database/reference/perf_fixtures_cpu_open_2026-12-13/images/review.csv
& $fixturePhp cli/commons_image_apply.php --csv=database/reference/perf_fixtures_images_extra_2026-12-13/images/review.csv
& $fixturePhp cli/commons_image_apply.php --csv=database/reference/perf_fixtures_images_cpu_extra_2026-12-13/images/review.csv
```

The original historical **100 editorial score cells** are referenced only through CPU/GPU exports. They are neither raw benchmark measurements nor converted into FPS. Original historical refused/parked FPS are excluded. The handoff does not replace source evidence or validation reports.

Validation performed here is offline comparison: all 1,476 CSV fields match their original input strings and exact valid parser exports; raw record bytes, source block hashes/lines and identities agree. Existing package importer dry-runs remain the baseline. No new test suite or database import was run by this document/rollup task. Chart pixels were checked by collectors and the parent integrator as documented in source packages; this rollup does not claim an additional independent video viewing.

Parent integration: the existing FPS importer was subsequently executed on the combined CSV and reports apply=false, rows123/valid123/refused[]. Parent independent raw-byte/1476-field/540-reference audit passes. The attempted combined image input was refused for parent-relative paths and is now review-index only, as documented above; original per-package approved inputs remain ready. See [VALIDATION.md](VALIDATION.md) and [exact executed commands](out/validation_commands.json).

Current image supplements: the RX6600XT and [5700X packages](../perf_fixtures_images_cpu_final_2026-12-13/README.md) add two approved photos beyond the immutable sixteen-image snapshot. [out/current_images.json](out/current_images.json) records all six original CSVs and their18 successful ready rows,21 physical assets,16 ready model identities and three unapproved candidates. [Unified current attribution](out/current_image_attribution_index.json) covers all18 actual files. The fifth and sixth load-ready inputs are the Radeon and finalCPU packages images/review.csv; use the same PHP binary and Commons CLI without apply. Original frozen CSV/index data remain unchanged.

The additive [upstream YAML audit](UPSTREAM_RESEARCH.md) compares all110 API profiles with nine pinned original files,5418 fields without numeric discrepancies. Parent independently verified source body hashes,110 run anchors and4042 explicit scalar values. It exposes41 runs whose YAML lacks an upscaling key: existing Native labels remain publisher/default interpretations, without new independent render-switch proof. Frozen CSV/index bytes are unchanged. See [QA_HANDOFF.md](QA_HANDOFF.md) for the complete review summary and historical corpus/date gaps.
