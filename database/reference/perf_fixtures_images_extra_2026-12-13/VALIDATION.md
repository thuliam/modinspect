# Additional GPU image validation — 2026-12-13

Executed package checks pass with one image ready and one explicitly pending. This is an image-only readiness result, not a product/FPS/benchmark parser milestone or a publication decision.

| Check | Actual observed result |
|---|---|
| Fresh existing catalog | `PerfFixtureParser::catalog()` read inside its enforced read-only transaction, then rollback; 271 active products; exact GPU targets id72/RTX3080 and id70/RTX2060 match |
| Existing Commons image importer, default dry-run | PHP8.3.33 exit0; apply=false, approved1, valid1, refused[]; blank RTX2060 approval skipped |
| Actual file types and bounds | Both actual JPEGs pass finfo/getimagesize, <=3MiB and 200–6000px in each dimension |
| Actual SHA256 and metadata agreement | Both files agree with manifest bytes/dimensions/MIME/hash and CSV attribution/source metadata |
| Privacy check | Both actual files have no detected EXIF GPS section keys or textual EXIF/XMP GPS tag names; no coordinate values recorded |
| Parent independent visual review | Parent viewed both staged files: agrees RTX3080 ready from visible exact model signage; RTX2060 stays blank/pending because exact model marking is absent |
| Rights and dates | Both current primary description pages declare own work with explicit CC BY-SA4.0; author, deed, exact source/download URL, photo/footer/retrieval dates and unchanged/publisher-preview status preserved |
| Withdrawn candidate | Historical RTX4060 remains excluded for missing permission/deletion, without download/recovery |
| Database before/after | Seven table counts/MAX IDs unchanged; both snapshot transactions explicitly read-only and rolled back |
| Data audit | `out/data_audit.json`: passed=true, errors[], physical2/existing2/ready1/pending1 |

The two inspected file hashes are:

- RTX3080 original: `42eb8af9abea20e0da860c620cb7a05bc68e177ddc194bcc1afec52728001a6b`, 2800×1575, 925533 bytes.
- RTX2060 published 1280px preview: `9528b7e9c348944492d86de23088a0ea4debcf2fbd93521bcd5db288c194a04f`, 1280×1280, 260122 bytes.

[Actual commands and exit codes](out/validation_commands.json) preserve the full PHP8.3 binary path, argument vectors and log paths. The actual importer was invoked without apply, after inspection of its current implementation: default mode calls planning and writes database/public image files only within its apply branch. Local package outputs were written; no application/PHP source changed. No parser was run on this image-only package, and no parser/FPS/benchmark test or zero-record success is claimed.

The seven observed tables are products, product_aliases, product_images, product_benchmark_scores, game_fps_results, price_indices and price_observations. Count/MAX ID equality is supporting evidence, not proof against same-count updates; the enforced read-only snapshot transactions and default importer mode provide the behavioral basis for no DB writes. The technical audit reads the fresh preserved snapshot and actual local images without database access.

Model identity has explicit limits. RTX3080's pixels show the RTX3080 OC GUNDAM signage; its exact O10G 10GB SKU comes from the primary photographer description, not an invented memory-size label. RTX2060's photographer description says Twin X2 6GB GDDR6, but its pixels show only Inno3D GeForce RTX and two fans. Its licence and file checks pass while import approval remains blank. No lookalike inference silently overrides that pending review.

This task changed no shared code, schema, product/category/enum, public product image or existing package. Application syntax/regression suites were not rerun for this data-only addition; their earlier code baseline is separate and is not presented as a fresh run. Parent PROJECT_STATUS and explicit-path commit/QA handoff remain parent responsibilities. No apply, push or publication occurred.
