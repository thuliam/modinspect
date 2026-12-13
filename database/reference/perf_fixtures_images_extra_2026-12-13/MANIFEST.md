# Additional GPU image manifest — 2026-12-13

## Source and decision ledger

| Existing product | Primary source | Author / explicit grant | Photography / source footer / retrieval | Decision |
|---|---|---|---|---|
| RTX3080 id72 | [ASUS ROG STRIX-RTX3080-O10G-Gundam](https://commons.wikimedia.org/wiki/File:ASUS_ROG_STRIX-RTX3080-O10G-Gundam_20210131.jpg) | Solomon203; Own work; [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/) | 2021-01-31 / 2025-02-08 / 2026-12-13 | Actual original locally inspected by worker and independently by parent. Visible RTX3080/Gundam signage; source identifies O10G variant. Ready for default dry-run. |
| RTX2060 id70 | [Inno3D RTX2060 Twin X2 6GB GDDR6 front view](https://commons.wikimedia.org/wiki/File:Inno3D_GeForce_RTX_2060_Twin_X2_6GB_GDDR6_-_front_view.jpg) | ITEagle Europe - Sebastiaan Broekhoven; Own work; [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/) | 2026-04-11 / 2026-09-28 / 2026-12-13 | Actual published preview locally inspected by worker and independently by parent. Exact numeric model/capacity not directly legible. Pending; approval blank. |
| RTX4060 exclusion | [Old MSI Ventus 2X Black URL](https://commons.wikimedia.org/wiki/File:MSI-Nvidia-GeForce-RTX-4060-Ventus-2X-Black.webp) | No currently approved grant: prior live audit found Commons deletion by Krd on 2026-11-25 for missing permission since 2026-11-17. | Prior audit checked 2026-12-13; no new download | Excluded. Historical URL does not authorize reuse; no recovery/alternate host/reupload. |

Exact download URLs and transformations are preserved per image in `images/attribution.json`; they are not guessed from filenames. The 3080 is an original 2800×1575 JPEG, 925533 bytes. The 2060 is a publisher-generated 1280×1280 JPEG preview, 260122 bytes. The author attribution and licence deed remain attached to both. Source dates, source page-update dates and retrieval date are separate.

## File inventory

| File | Purpose |
|---|---|
| `.gitattributes` | LF text rules; JPEGs binary, preserving downloaded image bytes |
| `README.md` | Standalone image-only scope, readiness, exclusions and dry-run command |
| `MANIFEST.md` | This source/decision/file inventory |
| `VALIDATION.md` | Actual executed checks, limits and parent visual status |
| `IMAGES_RESEARCH.md` | Collection method, rights, exact model evidence and pending rationale |
| `catalog_snapshot.json` | Fresh existing `PerfFixtureParser::catalog()` SELECT-only catalog; read-only transaction rolled back |
| `database_before.json`, `database_after.json` | Seven-table count/MAX ID snapshots, each in an enforced read-only transaction with rollback |
| `images/nvidia-geforce-rtx-3080.jpg` | Unmodified licensed Commons original, ready candidate |
| `images/nvidia-geforce-rtx-2060.jpg` | Unmodified licensed published preview, pending visual candidate |
| `images/attribution.json` | Author, deed, source/download/date/change provenance, hashes, review state and 4060 exclusion |
| `images/review.csv` | Existing importer review format: RTX3080 yes, RTX2060 blank |
| `images/file_validation.json` | Initial actual MIME/dimensions/bounds/hash/GPS validation |
| `out/catalog_and_database_before.log` | Fresh catalog and before-snapshot execution summary |
| `out/image_import_dry_run.log` | Existing Commons importer: apply=false, approved1, valid1, refused[] |
| `out/database_after.log` | Seven-table count/MAX ID equality summary |
| `out/data_audit.json`, `out/data_audit.log` | Independent reread of actual files, source metadata completeness, fresh catalog/CSV agreement, parent visual outcomes, pending/excluded states and dry-run/snapshot assertions |
| `out/validation_commands.json` | Full executed PHP commands, argument vectors, exits and log paths |

No manufactured PRODUCT/FPS/BENCH rows or zero-record parser output is included. No paid service, source block bypass, DB apply, public/ write, shared document edit or previous package edit is part of this work.
