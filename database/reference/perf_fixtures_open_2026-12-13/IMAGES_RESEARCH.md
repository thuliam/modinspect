# Licensed product image staging — 2026-12-13

Eleven real image files for ten existing catalog models are staged in `images/`. Six source images are new to the previous sprint's URL-only candidate list: the Corsair case, two MSI motherboard views, and RTX 2080 Ti / 4090 / 5080. Five previously listed CPU/GPU candidates now have actual reviewed files. No public asset, database row, product image slot or catalog record was changed.

The owner explicitly requested licensed product images in this sprint. Collection was controlled and manual: read each Commons description and licence; inspect the displayed photograph; download that original or its displayed standard Commons preview using the supported browser download action. Requests were sequential, with at least three seconds between selected asset downloads. No automated Commons search helper, paid service, login, alternate recovery endpoint, image editing or re-encoding was used. Browser navigation may load the page's ordinary thumbnails and icons.

`images/attribution.json` is the per-image source of truth: exact description page and download URLs, author, selected licence/deed, creation date, observed page-update date when known, retrieval date, visual identity evidence, disclosed thumbnail transformations, bytes, dimensions, MIME type and SHA-256. Keep these credits and ShareAlike requirements with any future publication or derivative. Empty source-update dates remain unknown; the retrieval date is not substituted.

## Reviewed files

| File | Existing model | Rights / author | Identity and transformation |
|---|---|---|---|
| `images/corsair-4000d-airflow.jpg` | Corsair 4000D Airflow | CC BY-SA 4.0 / PJ | Black open case; no motherboard or GPU installed, bundled fans visible. Standard Commons 960px JPEG preview of the 40MB TIFF, downloaded unchanged. |
| `images/msi-mag-b550-tomahawk_board.jpg` | MSI MAG B550 Tomahawk | CC BY-SA 3.0 / Michael Wolf, Penig | Full board; MAG B550 TOMAHAWK printed on PCB. Standard Commons 1920px preview. |
| `images/msi-mag-b550-tomahawk_rear.jpg` | MSI MAG B550 Tomahawk | CC BY-SA 3.0 / Michael Wolf, Penig | Matching integrated rear I/O view, not a generic loose shield. Published Commons 960px JPEG preview; replaced GPS-bearing original. |
| `images/intel-core-i5-13600k.jpg` | Intel Core i5-13600K | CC BY 4.0 / 4300streetcar | Visible i5-13600K top marking. Standard Commons 1280px preview. |
| `images/amd-ryzen-7-5800x.jpg` | AMD Ryzen 7 5800X | CC BY-SA 3.0 / Michael Wolf, Penig | Visible Ryzen 7 5800X marking, no X3D substitution. Published Commons 960px JPEG preview; replaced GPS-bearing original. |
| `images/nvidia-geforce-rtx-4090.jpg` | NVIDIA GeForce RTX 4090 | CC BY-SA 4.0 / Benlisquare | ASUS ROG Strix AIB board, not Founders Edition. Identity comes from own-work author description. Current published JPEG was cropped/rotated by its author; our copy is unchanged. |
| `images/nvidia-geforce-rtx-2080-ti.jpg` | NVIDIA GeForce RTX 2080 Ti | CC BY-SA 4.0 / Iosef Stalin | Founders Edition board with visible RTX 2080Ti marking. Original JPEG. |
| `images/nvidia-geforce-rtx-5080.png` | NVIDIA GeForce RTX 5080 | CC BY 4.0 / XD7006 | Full Founders Edition board; exact model comes from own-work source caption, no legible model marking on this face. Original PNG, 478×267px. |
| `images/nvidia-geforce-rtx-3060.jpg` | NVIDIA GeForce RTX 3060 | CC BY-SA 4.0 / Qurren | ZOTAC blower board with visible RTX 3060 marking; 12GB/LHR specified by the author. Original JPEG. |
| `images/nvidia-geforce-rtx-3070.jpg` | NVIDIA GeForce RTX 3070 | CC BY 4.0 / TheStriker | MSI VENTUS 3X OC AIB board; exact variant from own-work caption. Original JPEG. |
| `images/nvidia-geforce-rtx-4070.jpg` | NVIDIA GeForce RTX 4070 | CC BY-SA 4.0 / Jacek Halicki | White Gigabyte Aero OC 12GB AIB board, not Founders Edition. Standard Commons 1920px preview. |

Each file was inspected visually in the live source page before download. Local image decoding subsequently checks its true JPEG/PNG format and dimensions against the existing ImageImport bounds: at most 3MiB, each dimension at least 200px and no dimension above 6000px. No image binary was edited. These checks and candidate approval do not prove the photographer's identity or approve public publication.

For preview downloads the browser chose a higher-density `currentSrc` from the image's `srcset`, rather than the smaller literal HTML `src`. The four actual rendition URLs were read back from the live DOM and are recorded as `download_url`; `browser_literal_src` preserves the initially observed fallback. The decoded binary dimensions agree with the actual 960/1920/1280/1920px renditions. No URL was guessed from a filename or used to recover blocked media.

## Privacy correction after independent QA

Independent QA detected photographer GPS metadata in the initially downloaded 5800X and MSI rear-view original JPEGs. Both staging originals were replaced with **the same Commons source image's already-published 960px JPEG preview**, obtained once each by ordinary bounded HTTP business-download from observed page links. No local image editing, EXIF stripping or re-encoding was performed, and no source protection or display restriction was bypassed. The source originals are not retained in this staging package.

Both replacement previews were inspected locally: the 5800X model marking and matching rear I/O view remain clear. Attribution, licence, source creation date and description-page URL remain intact; exact rendition URL, bytes, dimensions and SHA-256 were updated. The files are 960×931 (5800X) and 960×294 (rear view), within importer bounds. The Commons previews contain no detected GPS section keys or textual EXIF/XMP GPS tag names.

`images/privacy_report.json` records a PHP 8.3 check of all eleven staged assets using `exif_read_data` GPS section keys and textual EXIF/XMP GPS tag-name scanning, plus SHA-256 agreement with the manifest. It records only tag names, never coordinate values. The check passes for all eleven. This is a specific check for GPS fields; it is not a claim that the JPEGs contain no metadata of any kind.

The automatic Commons search helper's filename heuristics are not being used to infer model identity. This is manual collection for the existing `commons_image_apply.php` review-file path. For example, `RTX-2080Ti.jpg` concatenates the model suffix, while the visible board explicitly says RTX2080Ti. Exact physical identity is documented instead of silently changing the title-matching helper.

## Existing importer handoff

`images/review.csv` uses the existing Commons importer's columns, with `file` relative to the review CSV's directory and `approve=yes` only for these reviewed assets. This is approval to validate the staging files in **dry-run**. It is not permission to run apply, publish, insert records or overwrite product images. Do not add an apply flag.

The importer determines free slots from the live database; the local board/rear filenames do not prescribe slots. Two files target the MSI motherboard and one targets each other model. If live slot capacity has changed, the importer must report it rather than replacing anything silently. The parent sprint runs and records the actual existing importer dry-run; this document makes no claim about that result before it runs.

## Rights withdrawal erratum and exclusions

**The earlier sprint's RTX 4060 URL-only candidate is withdrawn from consideration.** On 2026-12-13 the live [Commons file page](https://commons.wikimedia.org/wiki/File:MSI-Nvidia-GeForce-RTX-4060-Ventus-2X-Black.webp) explicitly showed deletion at 04:59 on 2026-11-25 by Krd, reason **No permission since 17 November 2026**, and no file by that name exists. The old cached CC0 candidate is historical, not a currently approved asset. No deleted media was requested or downloaded, recovered from archives, found under another host or re-labelled. It is excluded from this staging set and recorded in attribution.json.

Other bounded exclusions:

- Samsung 970 EVO Plus: the new CC BY-SA 4.0 Jacek Halicki photo identifies 250GB; selected model is 1TB. No capacity substitution.
- Samsung 990 EVO Plus: the new CC BY-SA 4.0 Raimond Spekking photo identifies 2TB MZ-V9S2T0; selected model is 1TB. No capacity substitution.
- Ryzen 5 7600 exact top photo remains a FAL/GFDL lead rather than a supported CC-family candidate. No licence relabelling or importer-policy change.
- Memory PC Ryzen 7000 screenshot still carries Commons licence-review-needed status. No candidate from it was approved.
- RX 6600 XT photographs do not represent the selected non-XT RX 6600. No variant substitution.

The initial web reader could not render the new Corsair TIFF description and MSI original JPEG. Normal live Commons pages were readable in the browser and their photographs displayed there; authorized asset downloads followed visual inspection. This was not media downloading as a workaround for display restrictions. No HTTP403/429, visible stop request, login wall or payment requirement occurred during the staged asset downloads. The only rights incident is the withdrawn RTX 4060 file, which was stopped and excluded immediately.
