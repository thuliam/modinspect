# LS-99 Long Sprint — Resolver/Flagger ความแม่นรอบ 3: เคส "เทิร์น/แลก"

วันที่ 2026-12-04 · สาขา `studio` (โฟลเดอร์หลัก ไม่มี branch/worktree ใหม่) · ต่อยอดจาก `fb2547b` (LS-98)
commit แล้ว **ไม่ push เอง** — ปิง orchestrator พร้อม commit hash + ผลเทสต์ + ไฟล์ที่แตะ + ตัวเลขธงผิดที่ลดลง (กัน double-push)

## สรุป
รุ่นที่ถูกเอ่ยในบริบท "เทิร์น/แลก/trade" คือของที่เอามา/รับแลก ไม่ใช่ของที่ขาย จึงต้องไม่ถูก resolve เป็นสินค้าและไม่นับเข้า MULTI_MODEL/MODEL_MISMATCH — กลไกเดียวกับ LS-98 P2 (comparison) แต่คนละคำ
**deterministic PHP ล้วน · ไม่เขียนฐานจริง/ไม่รัน migration · วัดผลบนฐานจริงแบบ SELECT ล้วน · 0 บาท · ไม่โหลดไลบรารีใหม่ · ไม่แตะ pricing/confidence logic**

> หลักฐานจากฐานจริง (อ่านอย่างเดียว ก่อนเขียนกฎ): cpu/gpu ที่มี raw_title = **1,055 แถว** · มีคำ เทิร์น/แลก/trade = **10 แถว** · ในนั้นมีรุ่นตามหลังคำเทิร์น/แลกจริง = **1 แถว** (#3002) · ที่เหลือเป็น "รับเทิร์น/รับแลก/เทิร์นได้" แบบไม่มีรุ่นตาม (รับแลกบนประกาศขายปกติ) หรือ "trade for NVIDIA card" ที่ไม่มีเลขรุ่น

### กลไก — `app/Services/ProductResolver/TradeReference.php` (ใหม่, pure, มิเรอร์ `ComparisonReference`)
ลบรุ่นที่อยู่ในบริบทเทิร์น/แลก **สองทิศ**:
- **ตามหลังคำเทิร์น/แลก** (ของที่รับแลก/เอามาแลก): `รับเทิร์น/รับแลก/เทิร์น/แลก/แลกกับ/เทิร์นกับ/trade for/trade-in for` + รุ่น → "รับเทิร์น RTX 3050", "trade for RTX 2060"
- **นำหน้าคำเทิร์น** (ของที่เจ้าของเอามาเทิร์น) เฉพาะสัญญาณชัดเจน: `<รุ่น> (เอา)มาเทิร์น/มาแลก` หรือ `<รุ่น> เทิร์น/แลก + (บวก) เงิน` → "RTX 3050 มาเทิร์น", "RTX 3050 เทิร์น + เงินเพิ่ม"
- **ห้ามกินรุ่นที่ขายจริง**: ทิศนำหน้าจะ **ไม่** ยิงกับ "เทิร์นได้" (ประกาศขายที่แค่บอกว่ารับเทิร์น รุ่นนั้นคือของที่ขาย) และไม่ยิงเมื่อมี "รับ" คั่น เช่น "ขาย RTX 3070 รับเทิร์น RTX 3050" เหลือ 3070 ตัดแค่ 3050

เรียก `TradeReference::strip()` ใน `ProductResolver::resolve` และ `ModelMentions::distinct` **ต่อจาก** `ComparisonReference::strip` (ลำดับสำคัญ) · บัมพ์แคช `ModelMismatch` + `MultiModelFlag` `ls98-1→ls99-1`

### ผลบนฐานจริง (SELECT ล้วน)
- **แถวที่กฎแก้จริง: 1 แถว (#3002)** — "Colorful RTX 3070 Ti … Seller also offers trade for RTX 2060 plus cash" เคยนับเป็น 2 รุ่น (3070ti, 2060) → `two_models` → null และติดธง MULTI_MODEL ผิด · ตอนนี้ตัด "trade for RTX 2060" ทิ้ง → จับเป็น **NVIDIA GeForce RTX 3070 Ti** (ตรงกับรุ่นที่ผูกไว้ product 183), distinct = 1
- **MultiModelFlag 18→17** (ถอดธงผิดของ #3002) · **ModelMismatch 49→48** (#3002 กลับมา resolve ตรงรุ่นที่ผูก) — เดลตาทั้งคู่มาจาก #3002 ล้วน เพราะเป็นแถวเดียวที่ข้อความถูกแก้
- **over-strip = 0 / 1,055** — ไม่มีแถวไหนที่รุ่นที่ขายหายไปหลังตัด (ตรวจทุกแถวที่ TradeReference แก้ข้อความ → เหลือ 1 แถว และ resolve ตรงรุ่นที่ขาย)
- **ทิศนำหน้า (มาเทิร์น/เทิร์น+เงิน): ของจริง 0 แถว** — เป็นการกันไว้ล่วงหน้าสำหรับการนำเข้าใหม่ (เหมือน LS-98 P1 ค่าส่ง "+") · 3 แถวที่มี "`<รุ่น>` … เทิร์นได้" (#3580/#3662/#3665) ไม่ถูกแตะ รุ่นยังเป็นของขาย
- **โพสต์ตามหา "รับซื้อ/หาซื้อ": 0 แถว** ในชุด cpu/gpu — ไม่มีเศษให้รายงานรอบนี้ (ถ้าพบในอนาคตเสนอเป็น P2 ให้ orchestrator ตามกติกา)

## เทสต์ (fixture + wire ใน tests/run.php)
- `tests/trade_reference_test.php` (ใหม่): ตัดหลังคำ (รับเทิร์น/trade for/แลก), ตัดก่อนคำ (มาเทิร์น, เทิร์น+เงิน), **ไม่ตัดรุ่นขายจริง** ("ขาย RTX 3070 รับเทิร์น RTX 3050" เหลือ 3070; "เทิร์นได้" เก็บ 3080 Ti/9070 XT), resolver → ของขายไม่ใช่ของเทิร์น, โพสต์สองรุ่นจริง (5060ti กับ 3070) ยังนับ 2, MultiModelFlag ไม่ติดเคสเทิร์นแต่ยังติดเคสสองรุ่นจริง
- `tests/category_validation_test.php` (แก้ expectation 1 เคส): "RTX 4070 ราคา 16000 หรือแลก RTX 3070 เพิ่มเงิน 5000" เดิม LS-98 ตั้งเป็น red/UNRESOLVED_PRODUCT (ปฏิเสธเพราะเห็นสองรุ่น) · LS-99 เห็นว่า "แลก RTX 3070" เป็นของเทิร์น จึง resolve เป็น **RTX 4070 ที่ขาย** → amber/MULTIPLE_PRICES (ลงเลนเดียวกับเคส "แลกเครื่องเกม" บรรทัดบน) — เป็นการแก้ให้ถูก ไม่ใช่ถอยกลับ · `tests/fixtures/validation_golden_dataset.php` ตั้ง amber/rtx4070 ไว้อยู่แล้ว ตอนนี้ตัว resolver ตรงกับที่ golden คาดไว้พอดี
- รันชุดเต็มบนฐานทดสอบสะอาด (`modinspect_test`, PHP 8.3 pdo_mysql): **ผ่านทั้งหมด 235 สคริปต์, exit 0 "Sequential regression suite passed"** ไม่มี fail/fatal

## กติกาที่ยึด
- ไม่แตะโค้ดเกินสโคป · เข้ากันได้ย้อนหลัง (`TradeReference` เป็นของเพิ่ม; เคสที่เคย resolve/flag ถูกไม่เปลี่ยน ยกเว้น #3002 ที่ตอนนี้ถูกขึ้น และเคสเทสต์ RTX 4070 ที่ถูกขึ้น) · ไม่แตะ pricing/confidence
- ฝั่ง false-negative เลือกปลอดภัย: ทิศนำหน้ายิงเฉพาะสัญญาณเทิร์นชัดเจน (มา.../+เงิน) ไม่ยิง "เทิร์นได้" → over-strip 0
- ไม่ใช่ "แก้ของพัง" เชิง runtime error (เป็นการปรับความแม่น) จึงไม่เข้า G7

## ไฟล์ที่แตะ
- ใหม่: `app/Services/ProductResolver/TradeReference.php`, `tests/trade_reference_test.php`, `docs/LS99_LONG_SPRINT_PLAN_TH.md`
- แก้: `app/Services/ProductResolver/ProductResolver.php`, `app/Services/ProductResolver/ModelMentions.php`, `app/Services/Review/ModelMismatch.php`, `app/Services/Review/MultiModelFlag.php`, `tests/category_validation_test.php`, `tests/run.php`, `docs/PROJECT_STATUS.md`, `docs/OWNER_TODO_TH.md`

## สถานะ
- commit บน `studio` แล้ว (รอใส่ hash) · **ไม่ push** · ปิง orchestrator ให้ QA ตรวจรับแล้วจัดการ push
