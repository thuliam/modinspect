# LS-97 Long Sprint — hard guard ราคา + ข้อความเต็ม + สครับเบอร์โทร

วันที่ 2026-12-03 · สาขา `studio` (โฟลเดอร์หลัก ไม่มี branch/worktree ใหม่) · ต่อยอดจาก `e97f16d` (LS-96)
commit แล้ว **ไม่ push เอง** — ปิง orchestrator พร้อม commit hash + ผลเทสต์ + ไฟล์ที่แตะ (กัน double-push)

## สรุป 3 ชิ้น
LS-96 ใช้ soft guard (ป้ายเตือน) LS-97 เพิ่ม hard guard แบบ "มีเงื่อนไข" และปิดช่อง PII สองจุด

### ชิ้น 1 — กุญแจล็อกราคาใน CohortRules (เจ้าของเลือกนโยบาย "คนอนุมัติถึงจะนับ")
- บริการใหม่ `app/Services/Pricing/ModelFlagHold.php` (อ่านอย่างเดียว) = ชุดแถวที่ต้องกันออกจากราคาสาธารณะ: แถวที่ติดธง `MODEL_MISMATCH` หรือ `MULTI_MODEL` (รวมจาก `ModelMismatch` + `MultiModelFlag`) **ยกเว้น** แถวที่มีคนอนุมัติ
- **ตัวแยก "คนอนุมัติ" vs "กฎอนุมัติ" = reason code `rule_approved` ไม่ใช่ reviewer_id** เพราะการอนุมัติของคนบางรอบ (ของเก่า) ถูกบันทึกโดยไม่มี reviewer_id แต่ยังเป็นการตัดสินของคน (reason `human_approved`) — ถ้าใช้ reviewer_id จะกันผิดแถวที่คนตัดสินถูกแล้ว (ตรงกับที่ QA เตือน)
- `CohortRules::exclusionReason()` เพิ่มพารามิเตอร์ที่ 4 (optional) `$holdIds` คืนเหตุผลใหม่ `MODEL_FLAG_UNCONFIRMED` — ต่อท้ายสุด ลำดับเหตุผลเดิมไม่เปลี่ยน และค่า default = `null` → พฤติกรรมเดิมทุกตัวที่ไม่ได้ส่ง (เข้ากันได้ย้อนหลัง)
- ส่ง hold set ให้ทุกทางที่คิดราคา/พรีวิวให้ตรงกัน: `PriceSnapshotService` (ราคาจริง), `TrendBuilder` (กราฟเดือน), `PriceImpact` (พรีวิว LS-90), `ReviewModelSummary` (หน้า review-by-model). `RamSplit`/`RamReference`/`RuleApproval` ไม่ต้องส่ง (RAM ไม่ติดธงนี้ และ RuleApproval ปฏิเสธแถวติดธงอยู่แล้ว)
- **ไม่ใส่ hard block ทื่อๆ**: แถวที่คนอนุมัติ (เห็นธงแล้วตาม LS-96 + ชิ้น 2) ยังนับ = "คนตัดสินแล้ว"; เฉพาะแถวที่กฎอนุมัติหรือยังไม่มีคนตัดสินเท่านั้นที่ถูกกัน
- วัดผล read-only บนฐานจริง: กัน **40 จาก 49** แถวติดธงออกจากราคา; **9 แถวที่คนอนุมัติ (รวม C10 สี่แถว #2193/#2244/#2259/#2300) ถูกปล่อยผ่าน** ตามนโยบายที่เลือก — C10 ยังต้องให้เจ้าของถอนมือเอง (guard ไม่ถอนการตัดสินของคน)

### ชิ้น 2 — ข้อความเต็มจากประกาศบนหน้ารายละเอียดแถวติดธง
- หน้า `review-detail.php` ของแถวที่ติดธง (`MODEL_MISMATCH`/`MULTI_MODEL`) แสดงบล็อก "ข้อความเต็มจากประกาศ" โดย **ใช้ `OwnerIntakeDeduper::undouble()` ที่มีอยู่แล้ว** ตัดข้อความที่ importer เก็บซ้ำสองรอบ ("T T" → "T")
- แสดงเฉพาะเมื่อข้อความเต็มต่างจากหัวเรื่องย่อ (ไม่ซ้ำซ้อน) · ไม่เขียน CSS/JS มือ

### ชิ้น 3 — สครับเบอร์โทรตอนนำเข้า (เฉพาะนำเข้าใหม่)
- บริการใหม่ `app/Services/Collection/PhoneScrub.php` ลบเบอร์โทรไทยก่อนเก็บลงฐาน รวมแบบพรางด้วยตัวอักษร (o/O=0, l/I=1) และคั่นด้วยเว้นวรรค/จุด/ขีด เช่น `083-46o-7645`
- ลบเฉพาะชุดที่แปลงแล้วเป็นเบอร์โทรไทยจริง (ขึ้นต้น 0 ยาว 9–10 หลัก หรือ +66/66) — เลขรุ่น (5060), ราคา (7,900), ปี (2571), ไอดี 8 หลัก **ไม่ถูกแตะ**
- ใส่ที่ `OfflineEvidenceImportService::candidateFromRecord()` (หลัง normalize) — หลังด่านตรวจ/ปฏิเสธเบอร์เดิม จึงไม่เปลี่ยนพฤติกรรม reject เดิม และกันเฉพาะ **นำเข้าใหม่** ไม่ไล่แก้ข้อมูลเก่า

## เทสต์ (fixture ทุกชิ้น + wire ใน tests/run.php)
- `tests/model_flag_hold_test.php` — ชิ้น 1: กฎอนุมัติ→กัน, คนอนุมัติ→ปล่อย (รวมเคสคนอนุมัติที่ไม่มี reviewer_id), แถวสะอาดไม่โดนกัน, `MODEL_FLAG_UNCONFIRMED` ใน CohortRules, เข้ากันได้ย้อนหลังเมื่อไม่ส่ง hold, และ end-to-end ที่ snapshot กันแถว held ออก
- `tests/review_full_text_test.php` — ชิ้น 2: แถวติดธงโชว์ป้าย+ข้อความเต็มที่ตัดซ้ำแล้ว, แถวไม่ติดธงไม่โชว์
- `tests/phone_scrub_test.php` — ชิ้น 3: ลบเบอร์จริง/พราง, ไม่แตะรุ่น/ราคา/ปี/ไอดี
- แก้ที่ guard ข้อ 1 ทำให้เทสต์เดิมต้องปรับ (ไม่ลดทอน guard — ทำให้ fixture สมจริงขึ้น):
  - `category_validation_test.php`, `public_snapshot_validity_test.php`, `operations_jobs_test.php` เคยใส่ title ที่ไม่ระบุรุ่นบนสินค้าจริงที่มีเลขรุ่น → guard ถือออกถูกต้อง (จริงๆ ประกาศต้องระบุรุ่น) → แก้ title ให้ระบุรุ่น
  - `PublicReasons.php` เพิ่มคำไทยของโค้ดใหม่ `MODEL_FLAG_UNCONFIRMED` (public_pages_wording_test)
  - `PriceSnapshotService::holdIds()` คืนค่าว่างเมื่อถูกเรียกแบบ reflection โดยไม่มี DB (เทสต์ community_reports เรียก exclusionReason ตรงๆ เพื่อทดสอบกฎล้วน)
- ผลรันชุดเทสต์เต็มบนฐานทดสอบสะอาด (`modinspect_test`, PHP 8.1): **ผ่านทั้งหมด 231 สคริปต์, exit 0 "Sequential regression suite passed"** (รวม 3 เทสต์ใหม่ของ LS-97 และ 5 เทสต์ที่ปรับ fixture/ถ้อยคำ) ไม่มี fail/fatal

## กติกาที่ยึด
- ไม่เขียนฐานจริง ไม่รัน migration บนฐานจริง · วัดผล SELECT ล้วน · spend 0 บาท · ไม่โหลดไลบรารีใหม่
- ไม่แตะโค้ดเกินสโคป · เข้ากันได้ย้อนหลัง (พารามิเตอร์ใหม่เป็น optional) · UI ใช้ไลบรารีที่มี
- ไม่ใช่ "แก้ของพัง" (เป็นของเพิ่ม/ป้องกัน) จึงไม่เข้า G7; ส่วน C10 ยังเป็นงานถอนของเจ้าของ

## สถานะ
- commit บน `studio` แล้ว (รอใส่ hash ในรายงาน) · **ไม่ push** · ปิง orchestrator ให้ QA ตรวจรับแล้วจัดการ push
