# Additional GPU image staging — 2026-12-13

Two real licensed JPEGs cover two existing catalog GPU models. Final worker handoff: **2 physical files / 2 existing models / 1 ready row / 1 pending visual row**. The RTX3080 row has dry-run approval. RTX2060 approval remains blank because the exact numeric model/capacity cannot be read directly from its front-view pixels, despite explicit primary-caption identity. The parent independently viewed both actual files and agreed to these final states. The existing importer default dry-run passed with apply=false, approved1, valid1 and refused[], as recorded in this package's `out/image_import_dry_run.log`.

| Asset | Primary identity and rights | Source date / page update | Worker review |
|---|---|---|---|
| [RTX3080 Gundam](https://commons.wikimedia.org/wiki/File:ASUS_ROG_STRIX-RTX3080-O10G-Gundam_20210131.jpg) | Solomon203, own work, [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/). ROG STRIX-RTX3080-O10G-Gundam 10GB AIB board. | Photography 2021-01-31; Commons footer 2025-02-08; retrieved 2026-12-13. | Actual original visibly includes RTX3080 OC GUNDAM exhibition signage and Gundam shroud; source independently gives the exact O10G SKU. Ready for existing catalog id72 only. |
| [RTX2060 Twin X2](https://commons.wikimedia.org/wiki/File:Inno3D_GeForce_RTX_2060_Twin_X2_6GB_GDDR6_-_front_view.jpg) | ITEagle Europe - Sebastiaan Broekhoven, own work, [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/). Photographer identifies RTX2060 Twin X2 6GB GDDR6. | Photography 2026-04-11; Commons footer 2026-09-28; retrieved 2026-12-13. | Actual 1280px preview shows Inno3D GeForce RTX and two fans; no legible 2060 or 6GB marking. Caption identity is documented honestly. Existing id70, but pending exact visual model review and blank approval. |

Both identities exist in [this package's fresh preserved catalog snapshot](catalog_snapshot.json). Existing catalog membership, a valid copyright grant, technical file validity and exact pixel identity are separate checks. A valid licensed file is not automatically an approved import.

## Collection and file validation

The owner authorized actual licensed product asset staging. Bounded manual research read each current primary description page. The selected exact observed publisher links were downloaded once each as business deliverables, separated by a three-second pause: the RTX3080 original and the RTX2060 standard 1280px JPEG preview. Both ordinary HTTPS requests succeeded without HTTP403/429 or a stop request. The web reader had failed to render the RTX2060 preview with an internal tool error, without a publisher block status; the same already-observed published preview was used, with no proxy, recovery host, protected endpoint or alternate file search. No source protection was bypassed. Neither file was downloaded merely as a display workaround. Each actual business asset was inspected locally after staging and then independently viewed by the parent.

No local editing, resizing, metadata stripping or re-encoding occurred. The 3080 is the original JPEG; the 2060 is a publisher-resized preview, with that transformation recorded. Local filenames are descriptive. These are whole graphics-card photographs, not die shots; no Founders Edition or generic reference-board representation is claimed.

`images/attribution.json` preserves author, licence/deed, source page, exact download URL, photography/update/retrieval dates, transformations, catalogue eligibility, visual review, actual MIME/dimensions/bytes and SHA-256. `images/file_validation.json` records PHP finfo/getimagesize checks, 3MiB size limit, 200–6000px per dimension, actual hashes and GPS tag-name checks. Both pass the technical checks with no detected EXIF/XMP GPS tag names. Only tag names are examined/reported; no coordinate values are printed. This bounded check does not assert an absence of all metadata.

`images/review.csv` matches existing `cli/commons_image_apply.php` columns and relative-file behavior. Only RTX3080 has `approve=yes`, authorizing a dry-run candidate. The parent must run that importer against current slot capacity; no apply, database writes, public asset writes, slot replacement or publication is authorized by this worker approval.

## Preserved exclusions

The old [MSI RTX4060 candidate](https://commons.wikimedia.org/wiki/File:MSI-Nvidia-GeForce-RTX-4060-Ventus-2X-Black.webp) remains excluded: the prior live audit found a 2026-11-25 deletion by Krd for missing permission since 2026-11-17. No deleted content was requested, recovered or re-used. Old historical snapshots and the completed first/CPU image packages were not edited.

No code, product specifications, database, public assets, shared README, PROJECT_STATUS, previous package, new category or new product was changed by this image task. No paid service, API activation, login, library download, commit or push was performed.
