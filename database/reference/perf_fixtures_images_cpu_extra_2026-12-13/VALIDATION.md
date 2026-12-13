# CPU breadth image validation — 2026-12-13

Executed checks pass for **one existing exact-model image**. Five other targets remain research gaps without files or importer rows. This is an image-only package; no PRODUCT/FPS/BENCH parser result or application-code milestone is claimed.

| Check | Actual result |
|---|---|
| Current catalog | Existing `PerfFixtureParser::catalog()` inside its enforced read-only transaction then rollback; 271 active products; exact2600 CPU id245 matches |
| Existing Commons importer default dry-run | PHP8.3.33 exit0; apply=false, approved1, valid1, refused[] |
| Actual JPEG/hash/bounds | finfo image/jpeg; getimagesize1280×959;233640bytes; <=3MiB; each dimension200–6000; SHA256 and manifest agree |
| Privacy | No detected EXIF GPS section keys or textual EXIF/XMP GPS tag names; no coordinate values printed |
| Existing review CSV metadata | Exact slug/file/description source/author/licence/deed agree with attribution; one approved row |
| Exact model visual review | Worker and parent independently viewed the same actual staged JPEG and confirmed AMD Ryzen52600 and YD2600BBM6IAF, not2600X/die |
| Rights and date provenance | Current primary CC0 declaration and Flickr review confirmed; photography/footer/retrieval dates retained separately; source-side crop and publisher preview resize disclosed |
| Five research gaps | Exact requested slug/id/category membership matches fresh catalog; no missing-photo files or CSV rows manufactured |
| 12100F grant correction | Parent-verified original GcSkC8cc3uQ CC grant recorded; exact pixel identity remains blocking, independent from rights |
| Shared DB before/after | Seven table counts/MAX IDs unchanged; both snapshot transactions explicitly read-only and rolled back |
| DB-free audit | `out/data_audit.json`: passed=true, errors[], physical1/ready1/parked-image0/parked-research5/focused-queries6 |

The actual2600 file's SHA256 is `d353004dc84da90efdc3422d0f70c43bae73efab08211e3f8e857d0b3357d6b2`. It remains the original staged publisher-preview bytes, with no local editing, cropping, metadata stripping or re-encoding. GPS checks are bounded tag-name scans, not claims of no metadata of any kind.

[Actual command metadata](out/validation_commands.json) preserves full PHP8.3 binary paths, argument vectors, inline helper sources, exit codes and log paths. The existing `cli/commons_image_apply.php` was inspected: default mode plans using local assets and current slot capacity; DB/public writes belong to its apply branch. It was invoked without apply. The catalog helper was included for `catalog()` only, not executed as a zero-record parser command.

The seven snapshot tables are products, product_aliases, product_images, product_benchmark_scores, game_fps_results, price_indices and price_observations. Count/MAX ID equality is supporting evidence, not proof against same-count updates; enforced read-only helper transactions and the existing importer's default behavior provide the no-write basis. The data audit only reads actual files, preserved snapshots and logs, without a DB connection.

The parent independently verified actual2600 pixels. Parent original-video rights verification for12100F is documented in [Intel research](../perf_fixtures_intel_research_2026-12-13/INTEL_RESEARCH.md); it supersedes the worker's earlier incomplete grant check, while not proving that a comparison still visibly identifies12100F. No approximation or suffix substitution fills any remaining image gap.

No PHP/application source changed, so application syntax/regression suites were not rerun for this data-only image addition and are not represented as fresh executions. No database/schema, public product asset, product/category/enum, shared README/PROJECT_STATUS, previous fixture package, credential, API or paid service changed. Parent milestone documentation and explicit-path commit/QA handoff are separate. No apply, push or publication occurred.
