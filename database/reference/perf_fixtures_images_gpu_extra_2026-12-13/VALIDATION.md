# Radeon image validation — 2026-12-13

Executed checks pass for **one ready RX6600XT image**, with **one pending RX580 image** and **two parked research targets** preserved. Image validity is separate from exact numeric model approval; this image-only package claims no new PRODUCT/FPS/BENCH parser coverage.

| Check | Actual result |
|---|---|
| Current catalog | Existing `PerfFixtureParser::catalog()` read-only transaction, rollback;271 active products; exactGPU id76/RX6600XT and id238/RX580 match |
| Existing Commons importer default dry-run | PHP8.3.33 exit0; apply=false, approved1, valid1, refused[]; blank RX580 approval skipped |
| Actual MIME/dimensions/bounds | Both actual JPEGs pass finfo/getimagesize; <=3MiB and200–6000px in each dimension |
| Actual hash/manifest equality | Both actual SHA256/bytes/MIME/dimensions agree with attribution; CSV slug/file/source/author/licence/deed agree |
| Privacy | No detected EXIF GPS section keys or textual EXIF/XMP GPS tag names in either actual file; no coordinate values printed |
| Independent visual review | Worker and parent each viewed both actual files: physical ASUS card+box explicitlyRX6600XT/8GB ready; SapphireNitro backplate has no exactRX580 marking and remains blank/pending |
| Rights/dates | Current primaryCCBY2.0 reviewedFlickr grant for Chi Ho Chan; current own-workCCBYSA4.0 for Verte95. Photography/footer/retrieval dates and publisher-preview transformations preserved separately |
| Two gaps | Exact existing GTX1650/id186 and GTX1660Super/id69 preserved as research exclusions; no corresponding files/CSV rows; no Mobile/Ti/base substitute |
| Seven-table snapshots | Counts/MAX IDs unchanged before/after; both helper transactions explicitly read-only and rolled back |
| DB-free audit | `out/data_audit.json`: passed=true/errors[], physical2/existing2/ready1/pending1/parked-research2/focused-queries4 |

Actual image hashes:

- RX6600XT1280×853/158670bytes: `52ce74d24f438f970f3f86b20d7f113fe6804ee1e5e506e95ebf7607a9ee4ef0`.
- RX5801280×728/270010bytes: `80b93bd19b46bdcc3fe033684af3c6cf79d97a7f3af3edee940ade2679c6bc8e`.

Both remain downloaded publisher-preview bytes without local cropping/editing/re-encoding/metadata stripping. GPS checks are bounded tag-name detection, not a claim that all metadata is absent. The6600XT capacity/suffix comes from legible pictured box markings, independently supported by the source description. RX580's caption identity is not asserted as a pixel label or capacity proof; its exact model remains pending despite valid rights/file checks.

[Command metadata](out/validation_commands.json) retains full executable paths, actual argument vectors, complete inline helper commands, exits and logs. The existing Commons importer was inspected and invoked in default mode, with no apply flag: its planning path reads current slot capacity and local files; database/public mutations belong to the apply branch. The catalog parser file was included only to call its enforced read-only `catalog()` helper; no zero-record parser command was executed.

Seven observed tables are products, product_aliases, product_images, product_benchmark_scores, game_fps_results, price_indices and price_observations. Count/MAX equality supports the result but cannot by itself disprove same-count updates. Explicit read-only snapshot/catalog transactions with rollback and the existing importer's default behavior provide the no-write basis. The data audit uses actual files and preserved snapshots/logs without DB access.

This addition leaves the earlier frozen `123-v1`16-image snapshot and previous packages unchanged. After this separate +1 ready photo/model, cumulative local staging is20physical/17ready/15distinct-ready-models, with parked3600 and pending2060/RX580 excluded from ready counts; these are not applied database coverage. Parent release/status documentation and explicit-path commit/QA handoff remain separate.

No application/PHP source changed, so application syntax/regression suites were not rerun for this data-only addition and are not represented as fresh runs. No DB/schema, public image, product/category/enum, credential, API/paid service, previous fixture, shared README/PROJECT_STATUS or git state changed by this worker. No deleted RTX4060 recovery, apply, push or publication occurred.
