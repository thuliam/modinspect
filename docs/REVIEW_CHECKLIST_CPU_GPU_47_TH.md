# เช็กลิสต์รีวิว CPU/GPU 47 รุ่น — ปลดราคาบน live

> อัปเดต 2026-12-12 · ข้อมูลสดจากฐานข้อมูล (shared DB) · ลิงก์พาเข้าหน้ารีวิวแถวสะอาดของรุ่นนั้นโดยตรง
> จุดประสงค์: อนุมัติประกาศ (approve) ให้แต่ละรุ่นมีประกาศ **ผ่านการตรวจ ≥ 3 ชิ้น** → ราคาจะขึ้นบนหน้าเว็บ

## กติกาและขอบเขต
- ราคาจะโชว์เมื่อรุ่นนั้นมีประกาศ **approved ≥ 3 ชิ้น** (MIN_SAMPLE = 3) — นโยบาย "ไม่สร้างราคาตลาดปลอม"
- **คนตัดสินทุกประกาศคือเจ้าของ** — เอเจนต์ไม่กดอนุมัติ/ปฏิเสธเอง ลิสต์นี้เป็นตัวชี้เป้า + ลิงก์ลัด
- คลิกชื่อรุ่น → เปิดหน้า `/admin/review-queue` กรอง `ของจริง · รอตรวจ · เฉพาะแถวสะอาด` ของรุ่นนั้น (ต้องล็อกอินแอดมินก่อน)
- ⚠️ ระวังแถวติดธง **"ชำรุด" / "ข้อความไม่ตรงข้อมูล" / "ขายทั้งเครื่อง"** — อ่านก่อนตัดสิน อย่าอนุมัติรวด
- **RAM ไม่อยู่ในลิสต์นี้** เพราะติด A13 (`RAM_SERIES_PRICING_ENABLED` ปิดบน host) — รีวิว RAM ไปก็ยังไม่ขึ้นราคาจนกว่าจะเปิด A13

## สรุป
- **47 รุ่น** (GPU 23 + CPU 24) ที่มีประกาศพอแล้ว ติดแค่ยังไม่ได้ตรวจ
- ส่วนใหญ่ approved = 0 → ต้องอนุมัติ **3 แถว** ที่สภาพ/ราคา/รุ่นถูกต้อง
- 🔥 = รุ่นยอดนิยม · "รอตรวจ" = จำนวนประกาศ pending ณ 2026-12-12 (อาจเพิ่มถ้า Codex เก็บต่อ)

## GPU (23 รุ่น) — เรียงตามจำนวนรอตรวจ มาก→น้อย
- [ ] [**#70 · GeForce RTX 2060**](https://modinspect.thuliamdev.com/admin/review-queue?dataset=REAL&status=pending&product_id=70&signal=clean) — รอตรวจ 24 · ต้องอนุมัติอีก 3 🔥
- [ ] [**#240 · GeForce GTX 1060**](https://modinspect.thuliamdev.com/admin/review-queue?dataset=REAL&status=pending&product_id=240&signal=clean) — รอตรวจ 23 · ต้องอนุมัติอีก 3
- [ ] [**#385 · GeForce GTX 1050 Ti**](https://modinspect.thuliamdev.com/admin/review-queue?dataset=REAL&status=pending&product_id=385&signal=clean) — รอตรวจ 20 · ต้องอนุมัติอีก 3
- [ ] [**#69 · GeForce GTX 1660 Super**](https://modinspect.thuliamdev.com/admin/review-queue?dataset=REAL&status=pending&product_id=69&signal=clean) — รอตรวจ 17 · ต้องอนุมัติอีก 3 🔥
- [ ] [**#246 · GeForce GTX 1660 Ti**](https://modinspect.thuliamdev.com/admin/review-queue?dataset=REAL&status=pending&product_id=246&signal=clean) — รอตรวจ 14 · ต้องอนุมัติอีก 3
- [ ] [**#248 · Radeon RX 570**](https://modinspect.thuliamdev.com/admin/review-queue?dataset=REAL&status=pending&product_id=248&signal=clean) — รอตรวจ 14 · ต้องอนุมัติอีก 3
- [ ] [**#76 · Radeon RX 6600 XT**](https://modinspect.thuliamdev.com/admin/review-queue?dataset=REAL&status=pending&product_id=76&signal=clean) — รอตรวจ 13 · ต้องอนุมัติอีก 3 🔥
- [ ] [**#188 · Radeon RX 9060 XT**](https://modinspect.thuliamdev.com/admin/review-queue?dataset=REAL&status=pending&product_id=188&signal=clean) — รอตรวจ 12 · ต้องอนุมัติอีก 3
- [ ] [**#386 · GeForce RTX 2060 SUPER**](https://modinspect.thuliamdev.com/admin/review-queue?dataset=REAL&status=pending&product_id=386&signal=clean) — รอตรวจ 11 · ต้องอนุมัติอีก 3
- [ ] [**#388 · GeForce GTX 1080 Ti**](https://modinspect.thuliamdev.com/admin/review-queue?dataset=REAL&status=pending&product_id=388&signal=clean) — รอตรวจ 11 · ต้องอนุมัติอีก 3
- [ ] [**#393 · GeForce GTX 1650 SUPER**](https://modinspect.thuliamdev.com/admin/review-queue?dataset=REAL&status=pending&product_id=393&signal=clean) — รอตรวจ 10 · ต้องอนุมัติอีก 3
- [ ] [**#389 · GeForce GTX 1050**](https://modinspect.thuliamdev.com/admin/review-queue?dataset=REAL&status=pending&product_id=389&signal=clean) — รอตรวจ 9 · ต้องอนุมัติอีก 3
- [ ] [**#189 · Radeon RX 6500 XT**](https://modinspect.thuliamdev.com/admin/review-queue?dataset=REAL&status=pending&product_id=189&signal=clean) — รอตรวจ 9 · ต้องอนุมัติอีก 3
- [ ] [**#387 · GeForce GTX 1070**](https://modinspect.thuliamdev.com/admin/review-queue?dataset=REAL&status=pending&product_id=387&signal=clean) — รอตรวจ 8 · ต้องอนุมัติอีก 3
- [ ] [**#172 · GeForce RTX 5090**](https://modinspect.thuliamdev.com/admin/review-queue?dataset=REAL&status=pending&product_id=172&signal=clean) — รอตรวจ 8 · ต้องอนุมัติอีก 3
- [ ] [**#247 · GeForce GTX 1070 Ti**](https://modinspect.thuliamdev.com/admin/review-queue?dataset=REAL&status=pending&product_id=247&signal=clean) — รอตรวจ 7 · ต้องอนุมัติอีก 3
- [ ] [**#392 · GeForce RTX 5050**](https://modinspect.thuliamdev.com/admin/review-queue?dataset=REAL&status=pending&product_id=392&signal=clean) — รอตรวจ 6 · ต้องอนุมัติอีก 3
- [ ] [**#75 · GeForce RTX 4070 Ti**](https://modinspect.thuliamdev.com/admin/review-queue?dataset=REAL&status=pending&product_id=75&signal=clean) — รอตรวจ 6 · ต้องอนุมัติอีก 3 🔥
- [ ] [**#390 · GeForce RTX 2080 Ti**](https://modinspect.thuliamdev.com/admin/review-queue?dataset=REAL&status=pending&product_id=390&signal=clean) — รอตรวจ 6 · ต้องอนุมัติอีก 3
- [ ] [**#391 · GeForce GTX 1660**](https://modinspect.thuliamdev.com/admin/review-queue?dataset=REAL&status=pending&product_id=391&signal=clean) — รอตรวจ 5 · ต้องอนุมัติอีก 3
- [ ] [**#253 · Radeon RX 7600**](https://modinspect.thuliamdev.com/admin/review-queue?dataset=REAL&status=pending&product_id=253&signal=clean) — รอตรวจ 4 · ต้องอนุมัติอีก 3
- [ ] [**#78 · Radeon RX 7800 XT**](https://modinspect.thuliamdev.com/admin/review-queue?dataset=REAL&status=pending&product_id=78&signal=clean) — รอตรวจ 4 · ต้องอนุมัติอีก 3 🔥
- [ ] [**#243 · Radeon RX 5600 XT**](https://modinspect.thuliamdev.com/admin/review-queue?dataset=REAL&status=pending&product_id=243&signal=clean) — รอตรวจ 3 · ต้องอนุมัติอีก 3

## CPU (24 รุ่น) — เรียงตามจำนวนรอตรวจ มาก→น้อย
- [ ] [**#193 · Core i5-14400**](https://modinspect.thuliamdev.com/admin/review-queue?dataset=REAL&status=pending&product_id=193&signal=clean) — รอตรวจ 15 · ต้องอนุมัติอีก 3
- [ ] [**#376 · Core i5-14500**](https://modinspect.thuliamdev.com/admin/review-queue?dataset=REAL&status=pending&product_id=376&signal=clean) — รอตรวจ 11 · ต้องอนุมัติอีก 3
- [ ] [**#377 · Core i5-9400F**](https://modinspect.thuliamdev.com/admin/review-queue?dataset=REAL&status=pending&product_id=377&signal=clean) — รอตรวจ 10 · ต้องอนุมัติอีก 3
- [ ] [**#198 · Ryzen 7 9700X**](https://modinspect.thuliamdev.com/admin/review-queue?dataset=REAL&status=pending&product_id=198&signal=clean) — รอตรวจ 9 · ต้องอนุมัติอีก 3
- [ ] [**#202 · Ryzen 7 5700X**](https://modinspect.thuliamdev.com/admin/review-queue?dataset=REAL&status=pending&product_id=202&signal=clean) — รอตรวจ 9 · ต้องอนุมัติอีก 3
- [ ] [**#21 · Ryzen 7 5800X**](https://modinspect.thuliamdev.com/admin/review-queue?dataset=REAL&status=pending&product_id=21&signal=clean) — รอตรวจ 9 · ต้องอนุมัติอีก 3 🔥
- [ ] [**#245 · Ryzen 5 2600**](https://modinspect.thuliamdev.com/admin/review-queue?dataset=REAL&status=pending&product_id=245&signal=clean) — รอตรวจ 8 · ต้องอนุมัติอีก 3
- [ ] [**#252 · Core i5-8400**](https://modinspect.thuliamdev.com/admin/review-queue?dataset=REAL&status=pending&product_id=252&signal=clean) — รอตรวจ 7 (ตรวจแล้ว 1) · ต้องอนุมัติอีก 2
- [ ] [**#383 · Core i7-14700F**](https://modinspect.thuliamdev.com/admin/review-queue?dataset=REAL&status=pending&product_id=383&signal=clean) — รอตรวจ 7 · ต้องอนุมัติอีก 3
- [ ] [**#251 · Ryzen 5 1600**](https://modinspect.thuliamdev.com/admin/review-queue?dataset=REAL&status=pending&product_id=251&signal=clean) — รอตรวจ 7 · ต้องอนุมัติอีก 3
- [ ] [**#201 · Ryzen 5 8500G**](https://modinspect.thuliamdev.com/admin/review-queue?dataset=REAL&status=pending&product_id=201&signal=clean) — รอตรวจ 6 · ต้องอนุมัติอีก 3
- [ ] [**#190 · Core i9-13900K**](https://modinspect.thuliamdev.com/admin/review-queue?dataset=REAL&status=pending&product_id=190&signal=clean) — รอตรวจ 5 · ต้องอนุมัติอีก 3
- [ ] [**#378 · Ryzen 5 3500**](https://modinspect.thuliamdev.com/admin/review-queue?dataset=REAL&status=pending&product_id=378&signal=clean) — รอตรวจ 5 · ต้องอนุมัติอีก 3
- [ ] [**#22 · Ryzen 5 7600**](https://modinspect.thuliamdev.com/admin/review-queue?dataset=REAL&status=pending&product_id=22&signal=clean) — รอตรวจ 5 · ต้องอนุมัติอีก 3 🔥
- [ ] [**#381 · Core i7-3770**](https://modinspect.thuliamdev.com/admin/review-queue?dataset=REAL&status=pending&product_id=381&signal=clean) — รอตรวจ 5 · ต้องอนุมัติอีก 3
- [ ] [**#196 · Core i3-13100F**](https://modinspect.thuliamdev.com/admin/review-queue?dataset=REAL&status=pending&product_id=196&signal=clean) — รอตรวจ 5 · ต้องอนุมัติอีก 3
- [ ] [**#199 · Ryzen 9 7900X**](https://modinspect.thuliamdev.com/admin/review-queue?dataset=REAL&status=pending&product_id=199&signal=clean) — รอตรวจ 5 · ต้องอนุมัติอีก 3
- [ ] [**#207 · Ryzen 3 3400G**](https://modinspect.thuliamdev.com/admin/review-queue?dataset=REAL&status=pending&product_id=207&signal=clean) — รอตรวจ 5 · ต้องอนุมัติอีก 3
- [ ] [**#206 · Ryzen 5 2600X**](https://modinspect.thuliamdev.com/admin/review-queue?dataset=REAL&status=pending&product_id=206&signal=clean) — รอตรวจ 4 · ต้องอนุมัติอีก 3
- [ ] [**#384 · Core i7-14700**](https://modinspect.thuliamdev.com/admin/review-queue?dataset=REAL&status=pending&product_id=384&signal=clean) — รอตรวจ 4 · ต้องอนุมัติอีก 3
- [ ] [**#205 · Ryzen 7 2700X**](https://modinspect.thuliamdev.com/admin/review-queue?dataset=REAL&status=pending&product_id=205&signal=clean) — รอตรวจ 4 · ต้องอนุมัติอีก 3
- [ ] [**#380 · Core i3-10100**](https://modinspect.thuliamdev.com/admin/review-queue?dataset=REAL&status=pending&product_id=380&signal=clean) — รอตรวจ 4 · ต้องอนุมัติอีก 3
- [ ] [**#379 · Core i3-10105F**](https://modinspect.thuliamdev.com/admin/review-queue?dataset=REAL&status=pending&product_id=379&signal=clean) — รอตรวจ 3 · ต้องอนุมัติอีก 3
- [ ] [**#382 · Core i7-10700KF**](https://modinspect.thuliamdev.com/admin/review-queue?dataset=REAL&status=pending&product_id=382&signal=clean) — รอตรวจ 3 · ต้องอนุมัติอีก 3

## วิธีใช้
1. ล็อกอิน `/admin` ในเบราว์เซอร์ก่อน
2. คลิกชื่อรุ่นในลิสต์ → เปิดหน้ารีวิวแถวสะอาดของรุ่นนั้น
3. อ่านแต่ละแถว อนุมัติเฉพาะที่สภาพ/ราคา/รุ่นถูก ให้ครบ ≥ 3 ชิ้น
4. ติ๊ก [x] ในไฟล์นี้เมื่อรุ่นนั้นขึ้นราคาแล้ว
5. รีเฟรชหน้าแรก — ตัวเลข "รุ่นที่มีช่วงราคาอ้างอิง" จะเพิ่มตามที่ตรวจ

> เมื่อพร้อมปลด RAM เป็นก้อน → เปิด A13 บน host (งานตัดสินใจของเจ้าของ)
