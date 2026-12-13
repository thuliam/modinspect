# Handoff manifest — licensed-fps-123-v1

Snapshot date: 2026-12-13 (Asia/Bangkok). Only the six files in this directory are new handoff deliverables. Original package files are unchanged by the composer.

| Deliverable | SHA-256 | Bytes |
|---|---|---:|
| [out/fps.csv](out/fps.csv) | 4f3dbc9d5ce214a1157caadc4a3614ab95a73a81b44cac65f9ee6ab17481acf0 | 41982 |
| [out/fps_provenance_index.json](out/fps_provenance_index.json) | 83770dd7e5a4609ba880ac95d5f30a63715d7148d8b1b984fd8d31010128ae71 | 905291 |
| [out/coverage_report.json](out/coverage_report.json) | 0cd014718bd2c290737bef24c990fc5f786a439403d0616ed422a7f3de216909 | 45650 |
| [out/image_review_index.csv](out/image_review_index.csv) | aeb2006f055741856c938d3f8ee31f761bdcd7b3114392ad87782f8995cca7fa | 4068 |

| Input package | CSV SHA-256 | Report SHA-256 | FPS rows |
|---|---|---|---:|
| perf_fixtures_open_2026-12-13 | 23996ad2efad1e7ae23f4a62e67a8f282777ae6f2072bf03e267ff34ad882276 | 3f91bbe51978945735dbe6203c829362bb9e6af8b73fdd1fc7c84c00636a1fa5 | 17 |
| perf_fixtures_cpu_open_2026-12-13 | 70675977b966f534f14bc95dda29d8804691f0a30b43d4c919756626bb1a28a8 | 9b430a5575ba1fdd3f20b75c541c3a912434c02a44d2b3986f4da8120ba830cc | 3 |
| perf_fixtures_gpu_profiles_2026-12-13 | a811cfe5ce3b0396b85af7896b9e294acbb622dff740ffc7b62eb7a6ff2a54e8 | 8144b7095101e84e772e207a1672cda72c9330737330d84bab309ac27c85e7b4 | 24 |
| perf_fixtures_gpu_remaining_2026-12-13 | e2729404f07c5c36644d4ab1f834de4e8926281660bc68255b36d6b821fa17ab | f35fd62ee4b3c9fdebf55e22e7bb7ac8b803cb83e848adf043d55add0a9523a9 | 75 |
| perf_fixtures_cpu_geekerwan_2023_2026-12-13 | a377bcd10afdf66febc23289f8ac1cc283d882db765644fff919cd6a0fbbea72 | 52c5a07937f6139d2ddadc96ba5df843f199203c227f1b3686f425e2eebac945 | 4 |

Every row retains source text SHA, FPS marker line, CSV record/physical line/byte offset, parser JSON pointer, publisher ID if supplied, API provenance pointer and expanded licence/date/platform/evidence fields. The first header including BOM is unchanged; other headers are omitted. Data record bytes and order are preserved. Record numbers include the header as 1; byte offsets are zero-based.

Image review/attribution hashes and row pointers are in coverage_report.json: first open package has 11 ready; CPU open has 3 ready and 1 parked; extra has 1 ready and 1 pending; CPU extra has 1 ready. Combined out/image_review_index.csv contains 16 ready review-index rows, with parent-relative paths to original assets. It is NOT CLI-loadable: the current Commons CLI strips parent path components and refused all16 combined rows; the preserved combined_image_unsupported_paths.log records the unsuccessful attempt despite exit0. Only the four original source CSVs are load-ready (11/3/1/1 existing successful rows). Their model sets are disjoint,14 total, with at most2 images/model; no application/symlink/binary-copy workaround was made. Source author/licence/URL metadata remains unchanged. Ryzen 3600 and RTX 2060 exclusions remain explicit in index/coverage. Existing binary validation is referenced without a new binary test. The original 100 editorial metric cells and hashes are separate references only.

Exclusions: original historical FPS (0 valid, 4 refused, 13 parked); refused/parked candidates; mismatched catalog variants; withdrawn RTX 4060; parked Ryzen 3600 and pending RTX 2060 image readiness. OpenGPU cohort 216 = 35 prior + 85 unsupported + 15 Steam Deck + 6 nonindividual + 75 remaining, as documented in the original packages. No gaps were filled by estimates.

No apply, DB write, push, publication, credential, paid service, download, new CLI or app code. Full original rights observations remain in source packages. Unknown dates/settings stay unknown; no fresh independent video inspection is claimed by handoff construction. Future evidence belongs to a separate versioned snapshot.
