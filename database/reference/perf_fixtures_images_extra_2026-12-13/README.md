# Additional licensed GPU image fixtures — 2026-12-13

Image-only staging for two actual existing GPU models: **2 physical JPEGs / 2 existing models / 1 ready image / 1 pending visual review**. There are no PRODUCT, FPS or BENCH blocks in this package. The performance parser was not run with zero records, and this package makes no new product-data or FPS coverage claim.

| Target | Actual asset | Final review | Importer dry-run |
|---|---|---|---|
| `nvidia-geforce-rtx-3080`, catalog id72 | ASUS ROG Strix RTX3080 OC Gundam Edition O10G, original JPEG | Worker and parent independently viewed the actual file; exact RTX3080/Gundam signage is visible. Source gives the O10G 10GB board variant. CC BY-SA 4.0, Solomon203. | `approve=yes`; approved1 / valid1 / refused0; apply=false |
| `nvidia-geforce-rtx-2060`, catalog id70 | Inno3D GeForce RTX Twin X2 front view, published 1280px JPEG preview | Photographer's own-work caption identifies RTX2060 6GB GDDR6. The actual image shows the brand/family but no exact numeric model/capacity marking. Worker and parent agree pending. CC BY-SA 4.0, ITEagle Europe - Sebastiaan Broekhoven. | Approval blank; skipped |

Source availability, a copyright grant, file validity, existing catalog membership and exact pixel identity are separate checks. RTX2060 remains a licensed evidence candidate; it is not counted as ready from an approximate shroud match. No generic, 12GB, Founders Edition or die photograph is substituted for the pictured AIB variants.

Start with [MANIFEST](MANIFEST.md), [rights and visual research](IMAGES_RESEARCH.md), and [actual validation results](VALIDATION.md). Per-file author, licence deed, primary description page, exact publisher download URL, source photography/update/retrieval dates, transformations, hashes, MIME/dimensions and eligibility are in [attribution.json](images/attribution.json). Keep author/licence/source attribution with future use.

The owner authorized actual licensed business asset staging. Two bounded downloads used the exact observed Commons original/published-preview links once each, separated by three seconds. The original RTX3080 and publisher-resized RTX2060 preview were preserved without local editing, metadata stripping or re-encoding. Both actual files passed file bounds/hash/MIME and GPS tag-name checks. No coordinates are recorded.

The historical MSI RTX4060 URL remains **excluded for missing permission and Commons deletion**. It is not a current approved open image and no deleted file was recovered. No previous fixture package is modified by this package.

## Reproduce the image importer dry-run

Run from the project root using the existing CLI's default mode:

```powershell
& 'C:/laragon/bin/php/php-8.3.33-Win32-vs16-x64/php.exe' cli/commons_image_apply.php --csv=database/reference/perf_fixtures_images_extra_2026-12-13/images/review.csv
```

The recorded result is [out/image_import_dry_run.log](out/image_import_dry_run.log). [validation_commands.json](out/validation_commands.json) preserves the actual arguments, full inline audit/read-only snapshot commands, exit codes and log paths. The CLI reads the current database and local files and calculates remaining image slots. No apply flag was supplied. Snapshot helpers explicitly use `SET TRANSACTION READ ONLY` and rollback; the live catalog uses existing `PerfFixtureParser::catalog()`.

This package changes no application/PHP code, shared DB/schema, public product asset, enum, category or product. No paid API/service, login, library download, push or publication occurred. Parent milestone documentation and explicit-path commit/QA handoff are handled outside this owned package.
