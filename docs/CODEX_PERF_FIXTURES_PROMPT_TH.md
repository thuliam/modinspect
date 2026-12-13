# ภารกิจ Codex — เก็บ fixture: สินค้าตัวอย่าง + ผลทดสอบเกม/เบนช์มาร์ก

> เอกสารนี้คือ prompt พร้อมส่งให้ Codex (สาขา `studio`, ทำในโฟลเดอร์หลัก)
> ปรับปรุงจากฉบับแรก: raw benchmark มีตารางรองรับแล้ว (`product_benchmark_measurements`, migration 047)
> จึง **เลิก park** ค่า raw แล้วให้โหลดเข้าตารางใหม่แทน + เพิ่มงานสร้าง importer ของตารางนั้น

---

## บทบาท
คุณเป็น Data Collector ของ ModInspect ทำงานตรงในโฟลเดอร์หลักบนสาขา `studio`
เป้าหมาย: เติม "ข้อมูลตัวอย่าง" ให้ 3 ส่วนที่ตอนนี้ว่างเปล่า โดยเก็บเป็น **PLAIN TEXT ที่อ่านด้วยตาคนได้**
ก่อนเป็นหลัก แล้วค่อยมีเครื่องมือ parse ตามทีหลัง — เผื่อ parser พลาด คนต้องอ่าน plain text แล้วกรอกมือได้

## สิ่งที่ต้องอ่านก่อนลงมือ (โค้ด/สคีมาคือความจริง ห้ามเดา)
- `app/Services/Catalog/GameFps.php`           -> ค่าเกม/ความละเอียดที่ระบบรับ (GAMES, RESOLUTIONS)
- `app/Services/Catalog/GameFpsImport.php`     -> กติกา validate + ชื่อคอลัมน์ไฟล์ importer FPS + csvTemplate()
- `cli/game_fps_import.php`                     -> วิธีโหลด FPS (dry-run default, `--apply` ถึงจะเขียน)
- `app/Services/Benchmark/BenchmarkMatcher.php`-> METRICS (editorial) + `normalize()` (ใช้จับคู่ product)
- `cli/benchmark_import_innoreviews.php`        -> วิธีโหลดคะแนน editorial
- `database/schema.sql` ตาราง: `products`, `product_aliases`, `product_images`,
  `product_benchmark_scores` (editorial 0-100), `product_benchmark_measurements` (RAW — migration 047), `game_fps_results`
- `cli/catalog_candidates_import.php`, `cli/catalog_candidates_models.php` -> สร้างรุ่นสินค้า + alias
- `cli/image_import.php`, `cli/commons_image_candidates.php`, `cli/commons_image_apply.php` -> รูปสินค้า (ต้องมี license)
- `database/reference/benchmark_research_2026-11-22/README.md` -> รูปแบบ staging + การอ้างอิงแหล่งที่ทีมใช้อยู่

ค่าที่โค้ดกำหนด (เกม, ความละเอียด, editorial metric_key, slug หมวด) ให้ยึดโค้ด ณ ตอนรัน ไม่ใช่ตัวอย่างในเอกสารนี้

## กติกาเหล็ก (ห้ามฝ่าฝืน)
1. งบ 0 บาท: ใช้เฉพาะแหล่งสาธารณะ/ฟรี เก็บแบบ manual/อ่านหน้าเว็บ ห้ามเปิด API เสียเงิน/บริการ crawl เสียเงิน
2. ถ้าแหล่งบล็อกหรือขอให้หยุด: หยุดแหล่งนั้น บันทึกเหตุใน MANIFEST ห้ามหาทางเลี่ยง/bypass
3. ทุกเรคคอร์ดต้องมีที่มาครบ: `source_name`, `source_url` (http/https), `license_note`, วันที่ — เน้นแหล่ง CC/เปิดสิทธิ์
   ถ้าไม่มี license ชัดเจน **ห้าม**ทำเป็นแถวโหลดได้ ให้ค้างไว้เป็น plain text ตั้ง `load_target: PARKED` + โน้ต
4. ข้อมูลนี้เป็น "ข้อมูลอ้างอิง" เท่านั้น **ห้ามเข้าสู่ price engine** (FPS/benchmark ไม่ใช่ราคา)
5. ห้ามเพิ่ม **เกม/ความละเอียด/editorial metric_key/หมวด** ใหม่เองในโค้ดหรือ enum — ถ้าไม่เข้าค่าที่มี ให้ PARKED + รายงาน
   (หมายเหตุ: `suite_key`/`metric_key` ของตาราง `product_benchmark_measurements` เป็น VARCHAR อิสระ ไม่ใช่ enum —
   เลือกคีย์ตัวพิมพ์เล็กที่คงที่เอง เช่น `cinebench_r23`/`multi` แล้ว **ลงทะเบียนคีย์ทั้งหมดใน MANIFEST**)
6. **ห้ามเขียนฐานข้อมูล** (ห้ามใช้ `--apply`): ส่งมอบแค่ plain text + ไฟล์พร้อมโหลด + รายงาน dry-run เท่านั้น
   การ `--apply` เป็นขั้นที่เจ้าของสั่งเอง
7. ห้ามแก้โค้ดที่ทำงานอยู่ เพิ่มเฉพาะไฟล์ใหม่ (staging + CLI/Service importer ใหม่) · commit ระบุ path ไม่ใช่ `-A` · ไม่ push
8. เลี่ยง PII ผู้ขาย/ผู้ทดสอบ เก็บเฉพาะข้อมูลสเปก/ผลวัด/ที่มา

---

## ผลงานที่ต้องส่ง (4 ชิ้น)

### ชิ้นที่ 1 — ชุดสินค้าตัวอย่าง (รุ่น CPU/GPU + ครบหมวด + รูป)
- อ่านหมวดที่ "มีจริง" จาก `products`/`product_categories` สด ๆ ก่อน (ฐานมีอย่างน้อย `cpu`, `gpu`, `ram`, `storage`)
  ทำเฉพาะหมวดที่มีอยู่ หมวดใหม่ (mainboard/psu/case/cooling) ถ้ายังไม่มี category row -> เสนอเป็นข้อตัดสินใจเจ้าของ อย่าสร้างเอง
- จำนวนแนะนำ: CPU 8–12 รุ่น, GPU 8–12 รุ่น (ให้ FPS/benchmark มีที่เกาะพอใช้งาน), หมวดอื่นหมวดละ 3–5 รุ่น
- แต่ละรุ่น: `model_name`, `slug`, `full_name`, `generation`, `release_year`, `spec_summary`, สเปกหลักของหมวด,
  alias ที่คนไทยพิมพ์จริง, และรูป 1 รูปที่มี license
- `slug`/`full_name` ต้อง "ตรงกับ" ที่ FPS/benchmark อ้างถึง (importer จับคู่ด้วย slug หรือ full_name ที่ normalize แล้ว)
- ใช้ importer เดิม (`catalog_candidates_import`, `image_import`/`commons_image_apply`) อย่าเขียน insert เอง · dry-run

### ชิ้นที่ 2 — ผล FPS เกม (ลง `game_fps_results`)
- เกม: เฉพาะ key ที่ `GameFps::GAMES` มี (ปัจจุบัน `cyberpunk2077` | `cs2` | `re6` | `cod`)
- ความละเอียด: `1080p` | `1440p` | `2160p` (ตาม `GameFps::RESOLUTIONS`)
- ฟิลด์ตาม `GameFpsImport::clean()`: `product`, `game`, `resolution`, `quality`, `avg_fps` (0<x<=1000),
  `low1_fps` (ไม่เกิน avg, ว่างได้), `paired_part` (บังคับ — GPU ใส่ CPU ที่จับคู่ / CPU ใส่ GPU), `source_name`,
  `source_url`, `license_note`, `sponsor_name` (ว่างได้), `tested_on` (YYYY-MM-DD ว่างได้)

### ชิ้นที่ 3 — ค่าเบนช์มาร์กดิบ (ลง `product_benchmark_measurements` — ตารางใหม่ migration 047)
ตารางนี้เก็บ **ค่าดิบ** (Cinebench R23, 3DMark, PassMark, Geekbench ฯลฯ) โดยแต่ละแถวพกสเกลของตัวเอง ไม่ปนกัน
ฟิลด์: `product`, `source_key`, `suite_key`, `metric_key`, `raw_value`, `unit`, `higher_is_better` (0/1),
`test_config` (preset/ความละเอียด/หมายเหตุ — ว่างได้), `scale_note` (อธิบายสั้น), `source_name`, `source_url`,
`license_note`, `sponsor_name` (ว่างได้), `tested_on`, `source_updated_on`, `retrieved_on`
- จับคู่ product ด้วย slug หรือ `BenchmarkMatcher::normalize(full_name)` ให้ตรง "พอดี 1 รุ่น"
- upsert ไม่ซ้ำด้วยคีย์ `(product_id, source_key, suite_key, metric_key, test_config)`
- ค่าที่เป็น **คะแนน editorial 0-100** (InnoReviews style) ยังลง `product_benchmark_scores` ผ่าน importer เดิมเหมือนเดิม
- `load_target: PARKED` ใช้เฉพาะเมื่อ "ไม่มี license ชัด" หรือ "แมป product ไม่ได้" เท่านั้น

### ชิ้นที่ 4 — เครื่องมือ parser + importer (dry-run เท่านั้น)
สร้างไฟล์ใหม่ (ห้ามแตะของเดิม):
- `cli/perf_fixture_parse.php` — อ่าน plain text ทั้งโฟลเดอร์ staging แยกบล็อก `[FPS]`/`[BENCH]`/`[PRODUCT]`,
  FPS ใช้ `GameFpsImport::clean()`+`matchProduct()`, BENCH ตรวจตามชนิด `load_target`, แล้วเขียนไฟล์พร้อมโหลด
  (CSV คอลัมน์ตรง `GameFpsImport::csvTemplate()` สำหรับ FPS; CSV/JSON สำหรับ measurements) + รายงาน JSON
  นับ valid/refused/parked พร้อมเหตุผลรายแถว · **ห้ามแตะ DB** (อ่านอย่างเดียวเพื่อจับคู่ product)
- `app/Services/Catalog/BenchmarkMeasurementImport.php` + `cli/benchmark_measurement_import.php` —
  คู่ขนานกับ `GameFpsImport`/`game_fps_import.php`: `readFile()` (csv/json), `clean()` (validate ฟิลด์ raw:
  raw_value เป็นตัวเลข, unit บังคับ, higher_is_better 0/1, ความยาว field ตามสคีมา), `matchProduct()`
  (reuse `BenchmarkMatcher::normalize`), `store()` upsert ตามคีย์ `uq_bench_meas`, `tableExists()`.
  dry-run default, `--apply` ถึงเขียน, `retrieved_on = CURDATE()`, reference-only ย้ำในหัวไฟล์
- มี `tests/` ของตัวเองแบบ fixture + รัน `tests/game_fps_test.php` ให้ผ่าน + ตรวจ syntax PHP ทุกไฟล์ที่แตะ

---

## รูปแบบ PLAIN TEXT (หัวใจของงาน — lossless + คนอ่านกรอกมือได้)
ไฟล์ `.md`/`.txt` หนึ่งไฟล์ต่อหนึ่งแหล่ง หนึ่งเรคคอร์ดหนึ่งบล็อก คั่นด้วยบรรทัดว่าง
ทุกบล็อกต้องมีบรรทัด `evidence:` อ้างคำ/ตัวเลขจริง + ตำแหน่งบนหน้า เพื่อตรวจย้อน/กรอกมือได้โดยไม่ต้องหาใหม่

```
[FPS]
product: nvidia-geforce-rtx-4070
game: cs2
resolution: 1080p
quality: High
avg_fps: 310.5
low1_fps: 220
paired_part: Ryzen 7 7800X3D
source_name: Example Lab
source_url: https://example.org/review
license_note: CC BY 4.0
sponsor_name:
tested_on: 2026-11-01
evidence: "RTX 4070 @1080p High = 310 avg / 220 1%low, paired 7800X3D" (ตาราง 3)

[BENCH]
product: amd-ryzen-5-7500f
load_target: measurement          # measurement (ค่าดิบ) | innoreviews (editorial) | PARKED (ไม่มี license/แมปไม่ได้)
source_key: hwlab                 # คีย์แหล่งที่คงที่
suite_key: cinebench_r23          # ชุดเบนช์มาร์ก (คีย์อิสระ ลงทะเบียนใน MANIFEST)
metric_key: multi                 # เมตริกในชุดนั้น
raw_value: 18500
unit: pts
higher_is_better: 1
test_config:                      # preset/หมายเหตุ (ว่างได้)
scale_note: Cinebench R23 Multi-Core
source_name: Example Lab
source_url: https://example.org/review
license_note: CC BY 4.0
source_updated_on: 2026-11-01
tested_on: 2026-11-01
evidence: "R5 7500F Cinebench R23 multi = 18,500" (กราฟ)

[PRODUCT]
category: cpu
model_name: Ryzen 5 7500F
slug: amd-ryzen-5-7500f
full_name: AMD Ryzen 5 7500F
generation: Zen 4
release_year: 2023
spec_summary: 6 cores / 12 threads, AM5
specs: cpu_cores=6; cpu_threads=12; socket=AM5; tdp_watt=65; base_ghz=3.7; boost_ghz=5.0; has_igpu=0
aliases: 7500f | r5 7500f | ไรเซน 7500f
image_url: https://commons.wikimedia.org/....
image_license: CC BY-SA 4.0
evidence: "AMD Ryzen 5 7500F, 6C/12T, AM5" (สเปกหน้าผู้ผลิต)
```

## โครงโฟลเดอร์
```
database/reference/perf_fixtures_<YYYY-MM-DD>/
  README.md        -> ขอบเขต + คำเตือน "ยังไม่ review, ไม่ใช่ราคา, ห้ามรวมสเกล"
  MANIFEST.md      -> ตารางแหล่ง (ชื่อ/URL/license/วันที่/จำนวนเรคคอร์ด/แหล่งที่ถูกบล็อก) + ทะเบียน suite_key/metric_key
  products.txt, fps_<source>.txt, bench_<source>.txt
  out/             -> ไฟล์ CSV/JSON พร้อมโหลด + รายงาน dry-run (ผลจาก parser)
```

## เกณฑ์ส่งมอบ (acceptance)
- plain text ครบ 3 ชนิดเรคคอร์ด ทุกบล็อกมี source+license+date+evidence
- parser + measurement importer รัน dry-run ได้ รายงานชัดว่าแถวไหน valid/refused/parked เพราะอะไร
- FPS/benchmark ที่ valid จับคู่ product ในชุดตัวอย่างได้ "พอดี 1 รุ่น" ทุกแถว (ไม่กำกวม)
- suite_key/metric_key ทุกตัวถูกลงทะเบียนใน MANIFEST
- syntax PHP ผ่านทุกไฟล์ที่แตะ, tests ใหม่ + `tests/game_fps_test.php` ผ่าน
- ไม่มีการ `--apply` / ไม่มีการเขียน DB / ไม่มีการเปิดบริการเสียเงิน
- commit ระบุ path, ไม่ push (ถ้า flow ทีมให้ ping orchestrator ก็ทำตามนั้น)

## เมื่อไรต้องหยุดแล้วถาม
- จะเพิ่มเกม/ความละเอียด/editorial metric_key/หมวดใหม่ -> หยุด เสนอเป็นข้อตัดสินใจเจ้าของ
- แหล่งไม่มี license ชัด หรือสงสัยว่าเป็นข้อมูลมีลิขสิทธิ์ -> PARKED + รายงาน อย่าโหลด
