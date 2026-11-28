# คู่มือเปิดรับสมาชิกและประกาศขาย (ทำตามทีละข้อ)

LS-91 T12 · 2026-11-28 · ตอนเขียน ทุกอย่างบนเว็บจริงยัง**ปิด** คู่มือนี้ไม่ได้เปิดอะไรเอง
ซ้อมเส้นทางครบในเครื่องด้วยผู้ให้บริการล็อกอินจำลอง (`tests/market_journey_test.php`) **ยังไม่เคยลองกับ Google, Microsoft หรือ Facebook จริง**

ตรวจผลได้ทุกเมื่อ (อ่านอย่างเดียว ไม่แสดงค่ากุญแจ) โดยรันที่เครื่องที่มี `.env` ที่ต้องการตรวจ:

```bash
php cli/market_preflight.php
```

โฮสต์ปัจจุบันไม่มี shell จึงรันบนโฮสต์ไม่ได้ ใช้การเปิดหน้าเว็บในข้อ 8 ตรวจแทน ถ้ารันจากเครื่อง Studio ผลส่วนฐานข้อมูลและเอกสารตรงกับเว็บจริง ส่วนกุญแจ สวิตช์ และโฟลเดอร์เป็นค่าของเครื่อง Studio

## 0. ก่อนเริ่ม

- [ ] เปลี่ยนรหัสผ่านที่เคยหลุด (`docs/OWNER_TODO_TH.md` ข้อ A2)
- [ ] สำรองฐานข้อมูล และรู้วิธีปิดกลับ (ข้อ 9)
- [ ] ตัดสินว่าใครดูแลคิว `/admin/moderation` และดูบ่อยแค่ไหน (ข้อ E4) และอายุประกาศ (ตอนนี้ 60 วัน)

## 1. ข้อความกฎหมาย

1. กรอกช่อง `[...]` ใน `docs/PRIVACY_TERMS_DRAFT_TH.md` แล้วให้ผู้รู้กฎหมายตรวจ
2. หลังบ้าน → `/admin/legal-documents` → สร้างฉบับร่างชนิด `privacy` และ `buyer_terms` → เผยแพร่ (ข้อความที่ยังมี `[...]` เผยแพร่ไม่ได้)
3. ถ้าต้องการข้อกำหนดผู้ขายแยก ให้สร้างและเผยแพร่ `seller_terms` ด้วย เมื่อเผยแพร่แล้วผู้ขายต้องกดยอมรับที่หน้า "บัญชีของฉัน" ก่อนส่งประกาศ

การเผยแพร่เขียนลงฐานเดียวกับเว็บจริง หน้าเว็บยังไม่แสดงจนกว่าจะเปิดสวิตช์ในข้อ 5

## 2. สร้างแอปล็อกอิน (เลือกอย่างน้อยหนึ่งเจ้า)

ใส่ **redirect URI** ให้ตรงตัวอักษร:

| ผู้ให้บริการ | redirect URI |
|---|---|
| Google (Google Cloud Console → APIs & Services → Credentials → OAuth client ID ชนิด Web) | `https://modinspect.thuliamdev.com/account/callback/google` |
| Microsoft (Entra admin center → App registrations บัญชีส่วนบุคคลและองค์กร) | `https://modinspect.thuliamdev.com/account/callback/microsoft` |
| Facebook (Meta for Developers → Facebook Login) | `https://modinspect.thuliamdev.com/account/callback/facebook` |

- แอปมักถามลิงก์นโยบายความเป็นส่วนตัวและข้อกำหนด: `https://modinspect.thuliamdev.com/privacy` และ `/terms` (เปิดได้หลังข้อ 5)
- Facebook ต้องผ่านการตรวจแอปก่อนให้คนทั่วไปใช้ (HG-13) แนะนำเริ่มที่ Google อย่างเดียว
- ห้ามเลือกบริการที่ต้องผูกบัตรหรือเสียเงิน ถ้าหน้าจอขอ ให้หยุดแล้วแจ้ง
- **อย่าส่ง client secret ในแชตหรือใส่ในที่เก็บโค้ด**

## 3. กำหนดผู้ดูแล

หลังบ้าน → `/admin/users` → ให้สิทธิ์ "content moderator" กับบัญชีที่จะดูแล (บัญชี admin และ reviewer ดูแลประกาศได้อยู่แล้ว สิทธิ์นี้ใช้กับบัญชีอื่น และทำให้รู้ว่าใครรับผิดชอบ)

## 4. โฟลเดอร์บนโฮสต์

ต้องมีและเขียนได้ (อยู่นอก document root): `storage/uploads/listings`, `storage/cache/oauth`, `storage/cache/ratelimit`, `storage/logs`

## 5. แก้ `.env` บนโฮสต์ (File Manager ของโฮสต์)

เปิดทีละขั้น ขั้นแรกให้สมาชิกล็อกอินได้แต่ประกาศยังไม่แสดงต่อสาธารณะ:

```
LEGAL_PAGES_ENABLED=true
MEMBER_GOOGLE_CLIENT_ID=<จากข้อ 2>
MEMBER_GOOGLE_CLIENT_SECRET=<จากข้อ 2>
LISTING_EXPIRY_DAYS=60
SELLER_LISTINGS_PUBLIC=false
```

`APP_URL` ต้องเป็น `https://modinspect.thuliamdev.com`

ระบบไม่รับล็อกอินถ้า `LEGAL_PAGES_ENABLED` ปิด หรือยังไม่ได้เผยแพร่ `privacy` และ `buyer_terms` ถึงจะใส่กุญแจแล้วก็ตาม

## 6. ทดลองเองด้วยบัญชีทดสอบ

1. เปิด `/privacy`, `/terms` อ่านได้
2. `/account/login` เห็นปุ่มผู้ให้บริการ ติ๊กยอมรับ ล็อกอิน เห็นหน้า `/account`
3. `/seller` ลงประกาศ เพิ่มรูป กดส่งตรวจ (ถ้ามี `seller_terms` ต้องยอมรับก่อน)
4. หลังบ้านอนุมัติที่ `/admin/seller-listings`
5. ลบบัญชีทดสอบที่ `/account` แล้วตรวจว่าประกาศหายไป

## 7. เปิดให้คนทั่วไปเห็นประกาศ (เมื่อข้อ 6 ผ่าน และตัดสินเรื่อง marketplace HG-16 แล้ว)

```
SELLER_LISTINGS_PUBLIC=true
```

ตั้งงานตามเวลาบนโฮสต์ (ถ้าโฮสต์รองรับ cron): `php cli/notify_process.php --apply` ทุกชั่วโมง การแจ้งเตือน**เขียนลงไฟล์บันทึกเท่านั้น** ไม่มีอีเมลหรือ push ผู้ขายเห็นผลตรวจเองที่หน้า `/seller`

## 8. ตรวจหลังเปิด

```bash
php cli/smoke_check.php https://modinspect.thuliamdev.com --links
```

- `/listings` ตอบ 200 เมื่อเปิดข้อ 7 และ 404 เมื่อยังปิด
- เปิด `/admin/moderation` วันละครั้ง

## 9. ปิดกลับ (ใช้เวลาไม่ถึงนาที)

ใน `.env` บนโฮสต์:

```
SELLER_LISTINGS_PUBLIC=false
MEMBER_GOOGLE_CLIENT_ID=
MEMBER_GOOGLE_CLIENT_SECRET=
```

หน้าประกาศตอบ 404 และหน้าล็อกอินไม่มีปุ่มทันที ข้อมูลไม่ถูกลบ ไม่ต้องย้อน migration

## สิ่งที่ยังไม่มี

ข้อความระหว่างผู้ซื้อผู้ขาย คำสั่งซื้อ การชำระเงิน อีเมลหรือ push แจ้งเตือน รีวิวผูกกับคำสั่งซื้อ
