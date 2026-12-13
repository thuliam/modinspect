# Validation — open-licensed FPS and images, 2026-12-13

**FPS and image engineering readiness PASS for the bounded first package; no database apply or publication.** This does not certify the upstream hardware experiment or complete all-game/all-model coverage.

| Deliverable | Observed result |
|---|---|
| Existing parser, live catalog inside READ ONLY transaction | 20 valid / 0 refused / 0 parked; 17 FPS +3 PRODUCT |
| Existing FPS importer, default dry-run | apply=false, rows17, valid17, refused[] |
| Existing Commons image importer, default dry-run | apply=false, approved11, valid11, refused[] |
| Existing catalog importer, default dry-run | products3, create0/update3/refused0; all three UPDATEs blocked by default; aliases new3/exists6/conflict0 |
| PHP syntax | Existing parser and its fixture test PASS; no PHP source changed in this sprint |
| DB-free parser fixture tests | PASS |
| DB-free Commons licence/model/download-host rules | PASS; no external network request |
| Existing game_fps_test | PASS on owner-authorized modinspect_test transaction, rolled back |
| Required Phase0 mock acquisition regression | PASS, resolver100%, lanes green3/amber1/red1 |

Exact executable, arguments, exit codes and logs are in `out/validation_commands.json`. All nine commands exit0. A catalog dry-run's exit0 does not override its three reported UPDATE blockers. After replacing the two GPS-bearing originals with published Commons previews, only the affected image checks/dry-run require repetition; the source code and FPS CSV are unchanged.

## Evidence review

- The collecting agent read the original Geekerwan whole-video CC grant, authored platform transcript and chart labels. The parent independently viewed the original CC grant/publication date, the six aggregate chart pairs (147/95,81/62,76/45,42/31,74/57,112/90) and the 4K legend in the public player, and read the exported authored transcript's07:38–08:05 platform statements. Live OSD counters were visibly different and excluded. No video was downloaded. Actual test date, patch and RT subpreset remain unknown.
- The Open GPU Benchmarks selected objects carry official/maintainer-verified/in_game_benchmark/synthetic=false/run_count1, with individual IDs, dates and CPUs. The parent checked all eleven numeric pairs against the four original commit-pinned YAML pages and verified the publisher's explicit CC BY4.0 data grant. Raw frame captures were not available and were not independently recomputed. Minimum FPS is a separate source field and was never substituted for 1%low.
- An independent agent reviewed all11 local image files, hashes, MIME, dimensions, CSV/attribution agreement and exact-model/board descriptions. It independently read10/11 Commons grants; the Corsair TIFF page was unavailable to that reader, so its rights evidence is the collecting agent's direct live-browser inspection. The parent accepts that documented primary-source inspection without claiming a second independent grant check.
- Two original JPEGs contained GPS tags. They were replaced with Commons' existing960px previews, not locally edited or re-encoded. The independent reviewer rechecked both replacements and the privacy report; no GPS tag names remain in EXIF or the checked textual EXIF/XMP fields. No coordinates were printed, copied into reports or retained in this staging package. The other nine image hashes are unchanged.
- The old RTX4060 candidate is explicitly withdrawn after a live Commons No-permission deletion was observed; no binary or ready-image row exists for it. The separate licence notes are preserved even where source-reader access prevents a second independent inspection.

## Database and change boundary

`catalog_snapshot.json` is a fresh catalog read through the parser's READ ONLY transaction. `database_before.json` and `database_after.json` record SELECT-only counts/MAX IDs of seven shared tables. Equality supports the boundary but does not prove that an update never occurred; the stronger evidence is inspected read-only code paths and all importer calls omitting apply.

The sole authorized test-data exception is the existing game_fps_test on modinspect_test, rolled back. No shared database writes, schema047 use, price calculation, UI, library, credential, public asset or paid provider is involved. No old unrelated untracked path is part of this package. Only the new staging directory and the owner-authorized PROJECT_STATUS summary belong in its local commit. Do not push.

## Remaining limits

- FPS coverage is17 Cyberpunk results for three existing GPUs, across source-specific configurations and dates; CS2/RE6/CoD are not filled by inferred or estimated values.
- The 7500F video has a CC grant and a pairing, but its inspected live counters do not establish an average/resolution. It remains a research exclusion, not a loadable row.
- Image review is for dry-run only. Publication/DB apply remains an owner action. Different AIB/reference boards and image derivatives remain explicit.
- The mislabelled existing Ryzen9 9800X3D catalog identity is not corrected here. Its error cannot be used to substitute a CPU result.
- No full-market quality, cross-card ranking, application release, merge, deployment or push is claimed.
