# CPU image staging — 2026-12-13

Four real, visually reviewed JPEG previews cover three pictured CPU models. **Two models exist in the checked catalog**: Ryzen 7 7800X3D (two photographs) and Ryzen 5 5600X (one photograph). The licensed Ryzen 5 3600 photograph remains a **parked evidence candidate**, because no 3600 product exists in the fresh parent catalog checks or preserved snapshot. Final counts are **4 files / 3 pictured models / 2 existing models / 3 ready rows / 1 parked row**. No 7600, 7500F, non-X 5600, 5700X3D, GTX 1660 Super, RTX 3060 Ti or RX 6600 photo is approved by this CPU-wave package. It is separate from the earlier eleven-image package, which this wave does not modify.

The owner authorized actual licensed asset staging for importer dry-run. This worker's browser was unavailable; public Commons description pages remained readable. The web reader returned internal rendering errors for the linked image previews, without a publisher HTTP block status. Ordinary HTTPS business downloads of those **same exact observed linked standard Commons JPEG preview URLs** succeeded once each, with at least three seconds between selected requests. There was no proxy, alternate-host recovery, protected endpoint, API key, login, paid service or billing exposure. These are required business deliverables, not downloads made merely to bypass a display restriction. Each downloaded asset was then inspected locally before approval. No local image editing, metadata stripping or re-encoding occurred.

## Reviewed assets and rights

| File | Exact pictured model | Author / licence | Photography date / evidence |
|---|---|---|---|
| `images/amd-ryzen-7-7800x3d.jpg` | AMD Ryzen 7 7800X3D | Thomas Vogt / CC BY 2.0 | 2024-03-06. Photograph shows the processor installed in an open AM5 socket; the 7800X3D marking is readable. Commons licence review confirmed Flickr CC BY 2.0 on 2024-10-15. Standard published 960px preview. |
| `images/amd-ryzen-5-3600.jpg` | AMD Ryzen 5 3600 — PARKED, no existing product | Fritzchens Fritz / CC0 1.0 | 2019-07-11. Physical heat-spreader top visibly says AMD Ryzen 5 3600 and model part 100-000000031. This is not a silicon-die photo despite DSC in its filename. Commons Flickr review confirmed CC0 on 2019-07-16. Standard published 1280px preview; no importer approval. |
| `images/amd-ryzen-7-7800x3d_fritz.jpg` | AMD Ryzen 7 7800X3D | FritzchensFritz / CC0 1.0 | 2023-05-14. One complete processor on yellow background visibly says Ryzen 7 7800X3D and model part 100-000000910. Commons Flickr review confirmed CC0 on 2023-11-05. Standard published 1280px preview. Source filename mismatch is disclosed below. |
| `images/amd-ryzen-5-5600x.jpg` | AMD Ryzen 5 5600X — existing catalog id203 | Phiarc / CC BY-SA 4.0 | 2021-04-23. Exact AMD Ryzen 5 5600X marking is clearly visible on the physical processor in a socket. Own-work source; standard published 960px JPEG preview. This is distinct from the non-X 5600 model id20. |

Exact source description pages, observed download URLs, author credits, licence deeds, source dates, known page-update dates, visual evidence, preview transformations, actual MIME/dimensions/bytes and SHA-256 are preserved in `images/attribution.json`. Keep this attribution with any future use, including the CC BY 2.0 author credit and licence link. CC0 author names are retained as provenance even though attribution is not a CC0 condition. Empty source-update dates stay unknown; retrieval date is separate and never substitutes for photography or update date.

## Catalog eligibility correction

Source availability, a valid reuse grant, exact visible model identity, and file validation are separate from catalog eligibility. The initial research task's inclusion of 3600 was incorrectly treated as proof that it was an existing product. The parent's fresh live-catalog check and [preserved catalog snapshot](../perf_fixtures_open_2026-12-13/catalog_snapshot.json) establish that no `amd-ryzen-5-3600` product exists. The actual licensed photo and its hash remain as evidence, but its manifest status is `PARKED_NO_EXISTING_PRODUCT` and its review CSV approval is blank. Any future product creation needs an owner decision; no identity, product, category, alias or database record was created or substituted. The two existing-7800X3D approvals remain intact. The additional 5600X photograph targets the separately verified existing `amd-ryzen-5-5600x` id203; it does not replace the non-X 5600 id20.

## Source filename mismatch: 7600 is actually 7800X3D

The FritzchensFritz source filename contains **Ryzen 5 7600 / 100-000001015**, but its source description says **AMD Ryzen 7600 & 7800X3D**. The actual published pixels unmistakably show **Ryzen 7 7800X3D / 100-000000910** on one complete processor. The local file therefore targets the exact visible 7800X3D, with source URL preserved unchanged and `source_title_mismatch` recorded in the manifest. It must never be used to complete a 7600 image or silently treated as proof of a 7600 photograph. No local cropping or editing changed that identity.

This is controlled manual collection for the existing review-file importer path. Automatic Commons search filename heuristics were not used as identity proof and were not changed. The exact visible part/model markings and source grant support these assets; a source filename alone does not.

## File/privacy validation and dry-run handoff

`images/file_validation.json` records PHP 8.3 validation of all four assets: true MIME through finfo, decoded dimensions through getimagesize, bytes within the existing ImageImport 3MiB limit, each dimension at least 200px and no dimension above 6000px, SHA-256, and GPS checks. GPS detection reads EXIF GPS section keys and scans textual EXIF/XMP GPS tag names; only tag names are recorded, never coordinate values. **All four pass, with no detected GPS tag names.** This is a bounded metadata check, not a claim that the files contain no metadata of any kind or that all four are catalog-eligible. The three earlier CPU asset hashes were checked unchanged before the additional 5600X metadata was appended.

`images/review.csv` uses existing Commons importer column names and relative file paths. Only its **two existing-7800X3D rows and one existing-5600X row have `approve=yes`**, for **dry-run only**. The 3600 row is retained with blank approval and parked status in attribution.json. These approvals do not authorize database apply, publication, product updates or slot replacement. The existing importer must calculate free slots from the live database and report any slot-capacity refusal. The parent sprint records the actual importer dry-run result separately.

## Bounded exclusions and remaining gaps

- [Zen 2 Matisse Ryzen-5-3600.jpg](https://commons.wikimedia.org/wiki/File:Zen_2_Matisse_Ryzen-5-3600.jpg) explicitly describes a die shot and was not downloaded. It is a distinct file from the approved DSCx1 physical processor-top photograph.
- [Ryzen 5 5600X in socket.jpg](https://commons.wikimedia.org/wiki/File:Ryzen_5_5600X_in_socket.jpg) is not usable for the non-X 5600 model. It was separately staged only after verifying that the actual 5600X model id203 exists. No variant substitution into a 5600 row.
- The previously noted exact 7600 top photo remains a FAL/GFDL lead, not relabelled CC. The new CC0 candidate whose filename mentions 7600 instead shows a 7800X3D, as recorded above. No 7600 image was approved.
- Some Мой Компьютер 7500F video frames have reviewed CC BY 3.0 rights, but generic source captions did not establish an exact product photograph in the chosen frame. No frame was downloaded or approved to fill the gap.
- GTX 1660 search hits represented base 1660 or Ti, not Super; RX 6600 hits were XT rather than non-XT. No lookalike or suffix substitution was used.
- No clear exact-model physical product photo with a verified reuse grant was established for the remaining listed gaps during this bounded wave. No arbitrary marketplace photo, manufacturer image or music-only CC credit was substituted.

No source issued HTTP403/429 or a stop request during these four asset downloads. No deleted RTX 4060 material was requested, recovered or re-used. No database, public asset, importer code, enum, category or previous staging package was changed by this image wave.
