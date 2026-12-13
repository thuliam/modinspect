# Radeon image manifest — 2026-12-13

## Source and decision ledger

| Exact existing target | Primary source / author / grant | Photography / observed footer / retrieval | Decision |
|---|---|---|---|
| RX6600XT/id76 | [ASUS card with box](https://commons.wikimedia.org/wiki/File:Asus_AMD_RX_6600_XT_graphics_card,_with_box_(52000061935).jpg); **Chi Ho Chan** (primary Summary credit); [CC BY2.0](https://creativecommons.org/licenses/by/2.0/); Flickr grant confirmed2022-05-24 | 2022-04-12 /2024-06-25 /2026-12-13 | Actual board+box pixels explicitly show RX6600XT and8GB. Worker and parent independently agree ready; one approved dry-run row. |
| RX580/id238 | [Sapphire RX580 Nitro+](https://commons.wikimedia.org/wiki/File:Sapphire_RX_580_Nitro%2B.jpg); **Verte95**, own work; copyright-holder [CC BY-SA4.0](https://creativecommons.org/licenses/by-sa/4.0/) declaration | 2019-06-08 /2026-10-16 /2026-12-13 | Actual SapphireNitro backplate has no legible RX580/capacity marking. Worker and parent independently agree pending; blank approval. |
| DesktopGTX1650/id186 | [GeForce16 category](https://commons.wikimedia.org/wiki/Category:Nvidia_GeForce_16_series_video_cards); no exact desktop board/box candidate established | Focused query2026-12-13; no inferred photo/update date | Research parked, no file/CSV row. Mobile/Super/Ti excluded as substitutes. |
| GTX1660Super/id69 | [GeForce16 category](https://commons.wikimedia.org/wiki/Category:Nvidia_GeForce_16_series_video_cards); only base1660/Ti-related material established | Focused query2026-12-13; no inferred photo/update date | Research parked, no file/CSV row. Base/Ti/die excluded as substitutes. |

All four exact GPU targets match [this package's fresh read-only catalog](catalog_snapshot.json). The6600XT source's structured author field says Eric Chan and its reviewed Flickr account is eric2b01.ec; exact primary Summary credit Chi Ho Chan is retained and source differences are disclosed. Rights/date and pixel identity statements are kept separate.

Both actual assets are standard published1280px JPEG previews, downloaded once each from the exact observed publisher links in `images/attribution.json`, separated by three seconds. No local edits/metadata stripping/re-encoding occurred. RX6600XT is1280×853/158670bytes; RX580 is1280×728/270010bytes. A valid file and grant do not override missing exact-model pixel evidence for RX580.

## File inventory

| File | Purpose |
|---|---|
| `.gitattributes` | LF text rules; JPEGs binary to preserve publisher bytes |
| `README.md` | Standalone scope/readiness/dry-run command and cumulative staging boundary |
| `MANIFEST.md` | Source, decision and file ledger |
| `VALIDATION.md` | Actual executed checks, parent visual results and interpretation limits |
| `IMAGES_RESEARCH.md` | Four-query collection, primary rights, exact-model/pending evidence and two gaps |
| `catalog_snapshot.json` | Fresh existing `PerfFixtureParser::catalog()` read-only catalog, transaction rolled back |
| `database_before.json`, `database_after.json` | Seven table count/MAX ID snapshots, each enforced read-only and rolled back |
| `images/amd-radeon-rx-6600-xt.jpg` | Actual physical board+exact labelled box JPEG; ready |
| `images/amd-radeon-rx-580.jpg` | Actual licensed backplate JPEG; pending exact numeric model review |
| `images/attribution.json` | Primary/download/original-source URLs, credits/deeds/dates/changes/hash/technical metadata, visual decisions and research exclusions |
| `images/review.csv` | Existing importer columns, RX6600XT yes and RX580 blank |
| `images/file_validation.json` | Actual MIME/dimensions/bounds/hash/GPS/fresh-catalog file checks and parent independent visual status |
| `out/catalog_and_database_before.log` | Fresh catalog and before-snapshot execution summary |
| `out/image_import_dry_run.log` | Existing default importer result: apply=false, approved1, valid1, refused[] |
| `out/database_after.log` | Seven-table count/MAX ID equality summary |
| `out/data_audit.json`, `out/data_audit.log` | DB-free actual-byte/provenance/catalog/CSV audit, parent visual states, two exact gap identities and importer/snapshot assertions |
| `out/validation_commands.json` | Actual executable paths, argument vectors/full inline helpers, exits and log paths |

Only this new package is mutable during its preparation. Prior image packages and frozen `123-v1` handoff indices stay unchanged. This adds one ready RX6600XT photo to the prior16-ready-image snapshot; cumulative20physical/17ready/15ready-model counts include parked3600 and pending2060/RX580 as non-ready assets. No shared database/public image change or application-code/parser-export claim is included.
