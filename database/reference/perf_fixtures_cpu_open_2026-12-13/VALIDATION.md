# CPU package validation — 2026-12-13

**Bounded CPU FPS/image readiness PASS; one image is explicitly parked. No apply or publication.**

| Check | Observed result |
|---|---|
| Existing parser, enforced read-only catalog transaction | 5 valid /0 refused /0 parked: FPS3, PRODUCT2 |
| Existing FPS importer, default dry-run | apply=false, rows3, valid3, refused[] |
| Existing Commons image importer, default dry-run | apply=false, approved3, valid3, refused[]; one unapproved3600 candidate skipped |
| Existing catalog importer, default dry-run | create0/update2/refused0, both UPDATEs blocked; aliases new2/exists4/conflict0 |
| Data-specific DB-free checks | Three exact source chart pairs/platform identities, two referenced product-image hashes, four actual file hashes/MIME/dimensions/GPS/eligibility checks PASS |
| Cross-package import identity check | 20 ready FPS across0652d0c and this package; no duplicate product/game/resolution/quality/pairing keys |
| Shared DB before/after SELECT-only snapshots | Seven table counts/MAX IDs unchanged |

Actual commands/exits/logs are in `out/validation_commands.json`; all three existing importer commands exit0. Catalog exit0 does not remove its two UPDATE blockers. `out/data_audit.json` keeps image validity separate from approval/catalog eligibility: three valid ready images, zero refused, one parked. The parked3600 image has genuine reusable rights and exact visual identity, but importing it would require a product that does not exist. No such product is created.

No PHP/application code changed after0652d0c. Its syntax, parser fixture suite, Commons pure-rules test, isolated game_fps_test with authorized rollback, and required Phase0 regression remain the executed code baseline. They are not described as fresh executions in this data-only package. New source data is exercised through the real parser/importer dry-runs and the package-specific evidence/identity/file checks.

The parent inspected original whole-video CC grants and all three labelled aggregate chart pairs. The child independently read authored platform transcripts; it did not claim independent access to pixels where its browser was unavailable. Independent image QA inspected all four actual files and their exact markings/hash/format/privacy/CSV metadata; it independently confirmed ThomasVogt, Phiarc and3600 grants. The mismatched-name Fritz7800 source reader was unavailable to that reviewer, so that grant relies on the collecting agent's documented source inspection, without inventing a second independent review.

The parent confirmed CS2 is1920×1080 Low and the7800X3D chart is496/183, not instantaneous416. The2024 Cyberpunk chart is163/88, not instantaneous156. The2022 5800X chart is70/51, not instantaneous64. The original gaming GPU, PBO/memory facts and unknown states are preserved per record. No physical benchmark was independently reproduced, no raw frames were recomputed, and these differing platforms/years are not pooled into a CPU ranking or price calculation.

`catalog_snapshot.json` is a fresh read-only catalog. The before/after count equality is supporting evidence only, not proof against same-count updates; all application importers were inspected and invoked without apply. No shared DB row/schema, price engine, public file, credential, provider or paid service changed. Commit only this new staging directory and the owner-authorized PROJECT_STATUS update; preserve unrelated untracked files and do not push.
