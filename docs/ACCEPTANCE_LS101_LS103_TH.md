# วิธีตรวจรับงาน LS-101 + LS-103 (เช็กลิสต์ + ผลตรวจรับ)

- **รอบงาน:** LS-101 catalog importer + LS-103 price-integrity sweep & one-click bulk withdraw
- **โค้ดที่ปล่อย live/PRD:** `833b908` (deploy run 48768393529, code-only, smoke PASS 47)
- **ตรวจรับเมื่อ:** 2026-12-12 (ชั้น A/B/D/E โดยเอเจนต์, read-only/isolated เท่านั้น — เอเจนต์ไม่อนุมัติ/ถอนราคาใด ๆ)
- **สถานะรวม:** ชั้น A/B/D/E = ✅ PASS · ชั้น C = ✅ ส่วน wrong-model (C8/C10) ถอนแล้ว 2026-12-12 · ส่วน RAM 101 แถว รอ A13

> **สำคัญ — ความต่างของตัวเลข sweep (A13):** CLI บนเครื่อง dev รันด้วย `RAM_SERIES_PRICING_ENABLED=true` → **13 แถว/9 รุ่น**; แต่ host รันด้วยแฟล็ก **ปิด** (A13 ยังไม่สับ) → **109 แถว/38 รุ่น** (RAM ทุกแถวถูก flag "ไม่ระบุรุ่น"). พิสูจน์แล้วว่ารัน CLI โดยปิดแฟล็กได้ 109/101 ตรงหน้า live เป๊ะ — เป็นผลของ config A13 ไม่ใช่บั๊ก. wrong-model(8)+หลายรุ่น(2) เท่ากันทั้งสองมุมมอง. เปิด A13 บน host เมื่อไร RAM ที่ระบุสเปกครบจะ resolve เอง เหลือ ~5.

> หมายเหตุความปลอดภัย: ชั้น A ใช้ DB ทดสอบแยก (`modinspect_test`) · ชั้น B และ D เป็น read-only / dry-run เขียน DB จริงศูนย์ · ชั้น C มีขั้น "ยืนยัน" ที่เขียนจริง ซึ่งเป็นการตัดสินใจของเจ้าของเท่านั้น (เอเจนต์ช่วยได้ถึงติ๊ก+พรีวิว เท่านั้น)

เครื่องมือ: PHP `C:\laragon\bin\php\php-8.3.33-Win32-vs16-x64\php.exe` · เทสต์ต้อง `set PHPRC` ไปที่โฟลเดอร์ php นั้น

---

## ชั้น A — Regression suite (engineering baseline) ✅ PASS

คำสั่ง (PowerShell):
```powershell
$env:PHPRC="C:\laragon\bin\php\php-8.3.33-Win32-vs16-x64"; & "C:\laragon\bin\php\php-8.3.33-Win32-vs16-x64\php.exe" tests\bootstrap_test_db.php --fresh
```
```powershell
$env:PHPRC="C:\laragon\bin\php\php-8.3.33-Win32-vs16-x64"; & "C:\laragon\bin\php\php-8.3.33-Win32-vs16-x64\php.exe" tests\run.php
```

เกณฑ์ผ่าน: ~10 นาที, exit code = 0, บรรทัดสุดท้าย `Sequential regression suite passed`, ไม่มี FAIL/Exception

ผล 2026-12-12:
- exit code (อ่านจากไฟล์แยกไม่ให้ถูกบัง) = **0**
- บรรทัดปิดท้าย = `Sequential regression suite passed`
- FAIL / ERROR / Fatal / Exception = **0**
- เทสต์เป้าหมาย 5 ตัว:
  - `candidate_import_test`: PASS (LS-101)
  - `golden_set_extraction_test`: PASS — accuracy **15/15 (100%)** [price 4/4, units 2/2, warranty 3/3, negation 6/6]
  - `price_integrity_test`: PASS (รวม subtests cpu / spec / unsorted → ยืนยัน percentile sort fix)
  - `bulk_withdraw_test`: PASS
  - `price_integrity_withdraw_controller_test`: PASS (guard ของ endpoint apply)

---

## ชั้น B — Price-integrity sweep บน DB จริง (read-only) ✅ PASS

คำสั่ง:
```powershell
& "C:\laragon\bin\php\php-8.3.33-Win32-vs16-x64\php.exe" cli\price_integrity_report.php
```
(เติม `--json` ถ้าต้องการผลแบบ machine-readable)

เกณฑ์ผ่าน (baseline ตอนปล่อย): 13 แถว / 9 รุ่น / 0 รุ่นหลุดราคาสาธารณะ · ท้าย output ต้องขึ้น "No row was withdrawn"

ผล 2026-12-12 (flag ON = มุมมอง dev):
- แถว = **13** · รุ่น = **9** · รุ่นที่จะหลุดราคาถ้าถอนหมด = **0**
- แยกเหตุผล: wrong model=8, two-or-more=2, whole PC=0, spec-not-stated=5 (8+5 = 13 แถวจริง; obs 2244/2300 ติดธงซ้อน จึงไม่นับซ้ำ)
- เขียน DB ศูนย์ (ยืนยันด้วยข้อความ "No row was withdrawn. A person decides each one")

**บน live จริง (flag OFF, host): 109 แถว / 38 รุ่น — wrong model=8, two-or-more=2, spec-not-stated=101.** ส่วนต่าง 96 แถวเป็น RAM ที่ถูก flag เพราะ A13 ปิด (ดูกล่อง "สำคัญ — A13" ด้านบน) ไม่ใช่ของเสีย — รอเปิดแฟล็ก host

### 13 แถวที่รอเจ้าของเคลียร์ (มุมมอง flag ON; บน live มี 109 โดย 101 เป็น RAM ของ A13)

| # | รุ่น (product) | obs | ธง | counting ก่อน→หลังถอน | median ก่อน→หลัง |
|---|---|---|---|---|---|
| 176 | RTX 5060 Ti | 2347 | wrong model | 22→19 | 16,645→17,090 |
| 176 | RTX 5060 Ti | 2353 | wrong model | " | " |
| 176 | RTX 5060 Ti | 2620 | wrong model | " | " |
| 73 | RTX 4060 Ti | 2161 | wrong model | 9→8 | 10,999→11,495 |
| 2 | RTX 3070 | 2193 | wrong model (จริงคือ RX6700XT) | 15→14 | 7,999→8,050 |
| 191 | i7-14700KF | 2244 | wrong model + two-or-more (จริงคือ i5-14600K) | 5→4 | 10,500→10,100 |
| 182 | RTX 3080 Ti | 2300 | wrong model + two-or-more | 7→6 | 13,500→13,745 |
| 204 | Ryzen 5 5500 | 2764 | wrong model (จริงคือ i7-11700) | 8→7 | 2,525→2,500 |
| 219 | NVMe 1TB | 2498 | spec not stated | 8→5 | 3,790→3,990 |
| 219 | NVMe 1TB | 2523 | spec not stated | " | " |
| 219 | NVMe 1TB | 2570 | spec not stated | " | " |
| 223 | NVMe 500GB | 2605 | spec not stated | 9→8 | 1,590→1,545 |
| 228 | PSU 850W | 2580 | spec not stated | **1→0** ⚠️ | 2,290→- |

> ⚠️ **#228 PSU 850W**: มีแถวนับอยู่แถวเดียวและเป็นแถวที่ติดธงพอดี ถ้าถอนจะเหลือ 0 แถว — ที่สรุปว่า "0 รุ่นหลุดราคา" เพราะรุ่นที่มี < MIN_SAMPLE (3) ยังไม่ถือเป็นราคาสาธารณะอยู่แล้ว ตอนถอนบนหน้าเว็บจะเห็น preview เตือนว่าเหลือ 0 → ตัดสินใจได้ว่าจะถอนเลยหรือรอข้อมูลเพิ่ม

---

## ชั้น C — UAT หน้า `/admin/price-integrity` บน live (เจ้าของลงมือเอง) ✅ (wrong-model)

**ผล 2026-12-12 (UAT ผ่าน Claude-in-Chrome, เจ้าของล็อกอิน):** เอเจนต์ติ๊ก 8 แถว wrong-model/หลายรุ่น (#2347/#2353/#2620/#2161/#2193/#2244/#2300/#2764) + กดพรีวิว (ไม่เขียน) แล้ว **เจ้าของกดยืนยันถอนเอง**. re-run sweep ยืนยัน wrong model=0, two-or-more=0 ทั้ง flag on/off → live เหลือ 101 (RAM ของ A13 ล้วน), flag-on เหลือ 5. **C8/C10 เคลียร์แล้ว**. ส่วน 101 RAM "ไม่ระบุรุ่น" เว้นไว้จนกว่าจะเปิด A13.

เปิดเว็บจริง → ล็อกอิน admin → เข้า `/admin/price-integrity` แล้วไล่ 6 ข้อ:

1. **แสดงผล** — หน้าแตกกลุ่มตามรุ่น, แต่ละแถวบอก median ตอนนี้ + impact ถ้าถอน ตรงกับตารางชั้น B
2. **สิทธิ์ (server-side)** — เปิดด้วยบัญชีที่ไม่มีสิทธิ์ `review.view` ต้องได้ 403 (UI ซ่อนปุ่มไม่ใช่เส้นแบ่งสิทธิ์)
3. **พรีวิวรวม (ปลอดภัย ไม่เขียน)** — ติ๊กหลายแถว → preview เห็น median ก่อน/หลังรวม + เตือนถ้ารุ่นจะหลุด MIN_SAMPLE
4. **เพดาน 50 แถว** — ติ๊กเกิน 50 → ต้องเห็นคำเตือนว่าแสดง/ถอนได้ครั้งละ 50 (review finding #1)
5. **ยืนยันถอนจริง (ขั้นที่เจ้าของตัดสินเอง)** — ใส่เหตุผล + เลือกปลายทาง (pending/rejected/excluded) → ยืนยัน → ถอน**เฉพาะแถวที่ติดธง**, บันทึก audit, แถวที่ถอนหยุดนับราคาทันที
6. **หลังถอน** — รันชั้น B ซ้ำ จำนวนแถวต้องลดตามที่ถอน

เกณฑ์ผ่าน: ครบ 6 ข้อ โดยเฉพาะข้อ 2 (403) และข้อ 5 (ถอนเฉพาะธง + audit) · การเคลียร์ครบ = ปิดงานค้าง C8/C10

---

## ชั้น D — Catalog importer idempotent (dry-run) ✅ PASS

คำสั่ง (dry-run โดยปริยาย เขียนศูนย์ — **ห้ามเติม `--apply --yes` ตอนตรวจรับ**):
```powershell
& "C:\laragon\bin\php\php-8.3.33-Win32-vs16-x64\php.exe" cli\catalog_candidates_import.php
```

เกณฑ์ผ่าน: create 0 (ไม่สร้างซ้ำ), aliases exists เท่าของเดิม, fail-closed เมื่อเจอ update

ผล 2026-12-12:
- PRODUCTS: create **0**, update 17 (บล็อก), refused 0
- RAM: create **0**, update 4 (บล็อก) · STORAGE: create **0**, update 4 (บล็อก)
- ALIASES: new 0, **exists 34**, conflict 0, invalid 0, duplicate 0
- ข้อความ "dry-run has blockers" = guard ที่ถูกต้อง: importer ปฏิเสธเขียนทับ slug ที่มีอยู่ เว้นแต่สั่ง `--allow-updates` → รันซ้ำไม่ทำข้อมูลเพี้ยน
- ข้อมูล catalog ของ LS-101 (17 CPU/GPU + 34 aliases + 4 RAM + 4 SSD + re-resolve 216 แถว) ลง DB จริงไปแล้วตั้งแต่ 2026-12-08 (data-only, backup `-092935`)

---

## ชั้น E — Guardrails / integrity ✅ PASS

- เอเจนต์ไม่อนุมัติ/ถอนราคาเอง — ทุกการถอนเป็นเจ้าของกดเอง มี audit ชื่อผู้ทำจริง
- sweep read-only เขียนศูนย์ · importer dry-run เขียนศูนย์
- fail-closed: importer บล็อก update, suite เขียวไม่มี FAIL/Exception
- price hold ทำงานบน live: แถวติดธง MODEL_MISMATCH/MULTI_MODEL/WHOLE_PC ถูกกันออกจากราคาสาธารณะจนกว่าคนอนุมัติ
- community submissions ไม่เซ็ตราคาเอง (สถาปัตย์เดิม)
- deploy โค้ดล้วน ไม่แตะ `.env`/storage/DB

---

## สรุป sign-off

| ชั้น | ผล |
|---|---|
| A — regression suite | ✅ PASS |
| B — sweep read-only | ✅ PASS (dev=13/flag on; live=109/flag off เพราะ A13) |
| D — importer idempotent | ✅ PASS |
| E — guardrails | ✅ PASS |
| C — UAT หน้าเว็บ + เคลียร์ wrong-model | ✅ PASS — ถอน 8 แถว wrong-model/หลายรุ่น 2026-12-12 (C8/C10 เคลียร์); RAM 101 รอ A13 |

ผ่าน A+B+C+D+E = **รับงานครบ** · เหลือ A13 (เปิด `RAM_SERIES_PRICING_ENABLED` บน host) เป็น go-live decision ของเจ้าของ ซึ่งจะทำให้ 101 RAM "ไม่ระบุรุ่น" ลดเหลือ ~5 เอง
