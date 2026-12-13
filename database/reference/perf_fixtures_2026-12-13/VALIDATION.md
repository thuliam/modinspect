# Validation and handoff — 2026-12-13

**Tooling checks PASS; data coverage INCOMPLETE. No production data import performed.**

166 records are preserved: 38 PRODUCT (11 valid / 27 parked), 17 FPS (4 refused / 13 parked), and 111 BENCH (100 valid editorial / 11 parked raw). Overall: **111 valid, 4 refused, 51 parked**. The independent reviewer recomputed these counts from the catalog snapshot, checked the new source extracts and units, and found no remaining code/data defects. This does not approve upstream measurements, image publication or database imports.

## Parser dry-run

```text
php cli/perf_fixture_parse.php --dir=database/reference/perf_fixtures_2026-12-13
```

Expected exit **1**, because four open-licensed Geekerwan FPS records intentionally have empty paired_part. `GameFpsImport::clean()` refuses them. This is an honest validation result, not a test failure or permission to infer the gaming CPU. `out/parser_dry_run.log` and `out/report.json` record the final run. All FPS exports are excluded; fps.csv has its exact template header only.

The parser never calls database storage/apply methods. Its catalog method opens its own `SET TRANSACTION READ ONLY` transaction, performs SELECTs and rolls back. Including the CLI file for tests defines the class without loading application config or connecting to a database. Unknown options, including an apply option, are rejected before bootstrap; the negative test exercises that rejection only.

## Executed checks

Exact executable paths, arguments, exit codes and log paths are preserved in `out/validation_commands.json`. PHP 8.3.33 is the configured local CLI used for the existing application tests. The DB-free parser suite also ran on PHP 8.4.12 with E_ALL and display_errors enabled, without warnings.

| Check | Result |
|---|---|
| PHP syntax, cli/perf_fixture_parse.php | PASS |
| PHP syntax, tests/perf_fixture_parse_test.php | PASS |
| New parser fixtures, PHP 8.3 | PASS; no DB/network/config access |
| New parser fixtures, PHP 8.4 E_ALL | PASS; no warnings |
| tests/game_fps_test.php | PASS; owner-authorized isolated modinspect_test transaction, rolled back |
| tests/phase0_pipeline_test.php | PASS; resolver accuracy 100%, lanes green3/amber1/red1 |
| Existing FPS importer dry-run | apply=false, rows0, valid0, refused[] |
| Existing CPU benchmark importer dry-run | apply=false, 10 models matched, 40 metrics, ambiguous[] |
| Existing GPU benchmark importer dry-run | apply=false, 10 models matched, 60 metrics, ambiguous[] |
| Existing catalog importer dry-run | 11 valid products, all UPDATE collisions; aliases new15/exists18/conflict0/invalid0 |
| Existing Commons image apply CLI in default dry-run | apply=false, approved0, valid0, refused[]; candidates have no local files or approvals |

All eleven validation commands exit 0. The catalog CLI's default dry-run still exits 0 when it reports blockers, so the logged blocker list must be read. No allow-updates override was supplied. Image dry-run with zero approved rows is **not** a claim that eleven image binaries passed validation.

Fixture coverage checks provenance/real dates, ambiguity and selected-sample membership, malformed markers/duplicate fields, supported games/resolutions, finite scores and raw/editorial separation, legacy source/date constraints, duplicate import identities, conflicting benchmark URLs, exact-case metric headers, alias delimiter/control characters, UTF-8 evidence preservation and safe output paths. Synthetic test values are labelled and never copied into research evidence.

## Database and change boundary

`database_before.json` and `database_after.json` were obtained using SELECTs in read-only transactions. Counts and maximum IDs are unchanged for products, aliases, images, editorial scores, FPS results, price indices and price observations. This is supporting evidence only: matching counts do not prove the absence of updates. The stronger boundary is the inspected read-only parser path and every existing importer being executed without apply.

The sole authorized test-data exception is the existing game_fps_test transaction on modinspect_test, rolled back by that test. No shared/production database row, migration, price calculation, UI, library, provider, credential or public image was changed. No paid service or billing was activated.

Commit scope is the new CLI, its new fixture test, this staging directory and the separately owner-approved PROJECT_STATUS summary. The older untracked benchmark archive, other docs/ZIPs/marketplace files, existing 7500F public image and storage tree must remain excluded. Commit locally on studio; do not push. Orchestrator session 291b7d performs the next QA before any push.

## Remaining acceptance gaps

- FPS ready for import: **0**. Thirteen rights gaps and four missing gaming CPU pairings remain visible; no estimated or substituted result fills them.
- Product/image completeness: eleven URL candidates, twenty-seven parked products, no downloaded/approved image binaries. Authored aliases are fixture candidates, not measured popularity evidence.
- All eleven raw measurements remain parked, with versions/units/configurations separate. The SequenceAligner table needs visual review; raw storage is outside the original attached sprint despite the later schema commit.
- Eleven product CSV rows target existing slugs and would update current master data. Review these collisions and source facts before any future import.

No full-data milestone PASS, merge, deployment or push is claimed by this handoff.
