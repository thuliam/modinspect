# LS-101 — "นำเข้าแคตตาล็อก → เพิ่มความครอบคลุม + วัดความแม่น" (locked 2026-12-05)

Locked by the owner ("ล็อก LS-101", 2026-12-05) as the next long sprint, to run **after LS-100**. It takes over the two live-database steps LS-100 deferred: building the catalog importer this round's candidate files need, then importing and re-resolving for coverage, plus a golden-set that measures the extraction accuracy LS-100 fixed.

Why the importer is needed: this round's candidate CSVs (`cpu_gpu_17_products.csv` + `cpu_gpu_17_aliases.csv`, `ram_candidates.csv`, `storage_candidates.csv` under `storage/import/facebook_20261202/catalog_candidates/`) are Import-Centre format; the only committed CLI consumer (`cli/archive/catalog_apply_candidates.php`) is archived and expects a different `models_to_add.csv` format, and the Import Centre itself is a web UI needing an admin login an agent cannot do.

## Copy-ready brief (run unattended)

```
เริ่ม LS-101 "นำเข้าแคตตาล็อก → เพิ่มความครอบคลุม + วัดความแม่น" ทำเองยาวจนจบ ไม่ต้องรอพี่
ทำบน studio ในโฟลเดอร์หลัก ห้ามสร้าง branch/worktree ค่าใช้จ่าย 0 บาท
ห้ามแตะ storage/import/facebook_20261202/ (ตัวเก็บข้อมูลใช้อยู่) อ่านได้อย่างเดียว

งาน
1. สร้าง CLI importer ที่มีเทสต์ สำหรับไฟล์ candidate รอบนี้ (cpu_gpu_17_products.csv + cpu_gpu_17_aliases.csv + ram_candidates.csv + storage_candidates.csv) โดยเรียกผ่าน service เดิม (ProductImport/RamImport/StorageImport/alias) ห้ามเขียน importer ใหม่ซ้ำตรรกะที่มีอยู่ ดีฟอลต์เป็น dry-run, --apply แยกขั้น, additive เท่านั้น, ยืนยัน slug/alias ไม่ชนของเดิม
2. ตรวจ provenance: ทุกสเปก RAM/SSD ต้องโยงกลับโพสต์จริง (unmatched_rows_served ≥ เกณฑ์) แถวไม่มีแหล่งอ้างอิง ตัดทิ้ง ห้ามเดา
3. สำรองฐาน → dry-run importer (ไม่มีข้อขัดแย้ง) → --apply นำเข้าแคตตาล็อกลงฐานที่ใช้ร่วมกับเว็บจริง
4. วัด re-resolve หลังนำเข้า: รายงานจะสร้างกี่แถว จับคู่ผิดกี่แถว (วัดด้วย ModelMismatch บนคู่ title/สินค้า) แล้ว re-resolve --apply --expect=N เฉพาะเมื่อแถวใหม่เป็น "รอตรวจ" ทั้งหมด และจับคู่ผิด ≤5%
5. Golden-set extraction accuracy: ชุดเทสต์จากโพสต์จริง วัด spec-as-price / คำปฏิเสธ(ไม่มีสนิม ฯลฯ) / หน่วย / วันประกัน รายงาน accuracy %
6. รายงานคิวรอตรวจรายรุ่น: รุ่นไหนถึงเกณฑ์ราคาแรก ต้องตรวจกี่แถว ห้ามอนุมัติเอง
7. ให้ QA subagent อิสระตรวจรับก่อน push

อนุญาต: push ขึ้น origin/studio เมื่อ QA ผ่าน; สำรองฐานแล้วนำเข้าแคตตาล็อก/re-resolve --apply ตามเงื่อนไขข้อ 3–4
ไม่อนุญาต: merge เข้า main, deploy, อนุมัติหรือถอนราคา, ตั้ง/แก้งานตามเวลา
ข้อไหนติด ให้บันทึกแล้วทำข้อต่อไป หยุดทั้งหมดเมื่อสำรองฐานไม่สำเร็จ หรือพบข้อมูลฐานเสียหาย
จบแล้วอัปเดต docs/PROJECT_STATUS.md และ docs/OWNER_TODO_TH.md และรายงานเป็นภาษาไทย
```

## Notes for the runner
- Measuring the ≤5% "mismatch" gate: `ModelMismatch` (title vs. assigned product) is self-consistent on re-resolve rows because the resolver assigns the product from the same title, so pair it with a check that the resolved model/spec is genuinely named in the title, or measure against the golden set. All re-resolve rows land PENDING (amber) and are human-reviewed before any price effect — that is the real safety; the gate is a quality bar, not the only guard.
- `cli/reresolve_stale.php --apply --expect=N` refuses unless the dry-run count equals N, which protects against the concurrent collector changing the queue between dry-run and apply.
- Backup: `php cli/db_backup.php` (logical, read-only on the DB; writes under git-ignored `storage/backups/`). Stop the whole sprint if the backup fails or the DB looks corrupted.
