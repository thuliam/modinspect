# Licensed CPU gaming results and photographs — 2026-12-13

Continuation of the owner-authorized FPS/image sprint, separate from committed package `0652d0c`. **Three measured FPS rows** are ready for the existing importer: Ryzen7800X3D in CS2 and Cyberpunk2077, plus Ryzen5800X in Cyberpunk2077. Both are exact existing catalog identities. Two PRODUCT reference blocks establish sample membership. Parser result: **5 valid /0 refused /0 parked**.

Four actual JPEGs depict three CPU models. **Three image rows are ready for dry-run** (7800X3D twice,5600X once); the3600 picture is **PARKED** because no exact3600 product exists in the live catalog. It is not renamed to3600X/5600 or approved for import. Rights/format validity and catalog eligibility are separate. `images/attribution.json`, `review.csv` and `file_validation.json` preserve that distinction. The5800X PRODUCT reuses the GPS-free image committed in0652d0c; its binary is not duplicated.

The original video pages explicitly display a whole-video Creative Commons reuse grant. Source-specific research notes retain author, licence/deed, publication date, gaming platform, graph timestamps and unverified settings. Actual test dates remain empty. The2024 7800X3D tests use RTX4090 FE, AMD PBO and DDR5-6000CL28; the2022 5800X chart uses a ROG liquid-cooled RTX3090Ti and explicitly labels DDR4-3600CL16. No AM5 motherboard/DDR5/PBO claim is borrowed for the AM4 processor. Quality labels retain PBO-on or RT uncertainty. The Cyberpunk7800 result is a Dogtown driving route; its unknown RT/DLSS/FG flags do not become a native-render claim. The5800 result is source version1.6 and GPU-bound at the source's highest settings; it is not a controlled CPU ranking against another year's platform.

Images have clear CC BY2.0, CC0 or CC BY-SA4.0 rights, exact visible model markings, source dates, author/deed, derivative descriptions and hashes. The Fritz image whose source filename mentions7600 visibly depicts7800X3D and is attributed/labelled accordingly; it is never a7600 substitute. All four staged files pass MIME/bounds/hash/GPS checks. No local image editing, generated product photo, public file publication or database image row is involved. `approve=yes` is fixture review for dry-run, not owner apply approval.

Existing code is unchanged. `cli/perf_fixture_parse.php`, `cli/game_fps_import.php` and `cli/commons_image_apply.php` are used only in default dry-run. The two PRODUCT exports collide with existing slugs; the catalog importer blocks updates by default. No category/game/metric/schema, paid service, provider, library, credential, market observation or price calculation is added. Source figures remain reference evidence, never prices.

See `MANIFEST.md`, `VALIDATION.md` and `out/validation_commands.json`. Core commands use the configured local executable:

```powershell
& 'C:/laragon/bin/php/php-8.3.33-Win32-vs16-x64/php.exe' cli/perf_fixture_parse.php --dir=database/reference/perf_fixtures_cpu_open_2026-12-13
& 'C:/laragon/bin/php/php-8.3.33-Win32-vs16-x64/php.exe' cli/game_fps_import.php --file=database/reference/perf_fixtures_cpu_open_2026-12-13/out/fps.csv
& 'C:/laragon/bin/php/php-8.3.33-Win32-vs16-x64/php.exe' cli/commons_image_apply.php --csv=database/reference/perf_fixtures_cpu_open_2026-12-13/images/review.csv
```

No apply or push. Owner review remains necessary before publishing or importing.
