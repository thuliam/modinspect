<?php /** In-app operations manual (Thai). Static content view; no DB access. Screenshots live in /assets/docs/manual. */ ?>
<?= mi_page_header($base, [htmlspecialchars('คู่มือการใช้งาน')], htmlspecialchars('คู่มือการใช้งานระบบ'), htmlspecialchars('คู่มือแอดมิน/เจ้าของแบบ step-by-step พร้อมภาพหน้าจอจริงและเช็กลิสต์สิ่งที่ต้องตรวจ')) ?>

<div class="row">
  <!-- สารบัญ -->
  <div class="col-lg-3 mb-3">
    <div class="card mi-admin-card sticky-top">
      <div class="card-header"><h2 class="h6 mb-0"><i class="fas fa-list-ol mr-2"></i>สารบัญ</h2></div>
      <div class="list-group list-group-flush">
        <a class="list-group-item list-group-item-action" href="#s-philosophy">0 · ปรัชญาระบบ</a>
        <a class="list-group-item list-group-item-action" href="#s-rules">1 · กติกาเหล็ก / ขอบเขต</a>
        <a class="list-group-item list-group-item-action" href="#s-start">2 · เริ่มต้น + เมนู</a>
        <a class="list-group-item list-group-item-action" href="#s-reference">A · อ้างอิงทุกเมนู/หน้า/ปุ่ม</a>
        <a class="list-group-item list-group-item-action" href="#s-review">3 · ตรวจรับประกาศราคา</a>
        <a class="list-group-item list-group-item-action" href="#s-integrity">4 · ความถูกต้องของราคา</a>
        <a class="list-group-item list-group-item-action" href="#s-import">5 · นำเข้าแคตตาล็อก/ประกาศ</a>
        <a class="list-group-item list-group-item-action" href="#s-price">6 · คำนวณราคา</a>
        <a class="list-group-item list-group-item-action" href="#s-health">7 · สุขภาพข้อมูล/ระบบ</a>
        <a class="list-group-item list-group-item-action" href="#s-flags">8 · ธงเตือน</a>
        <a class="list-group-item list-group-item-action" href="#s-checklist">9 · เช็กลิสต์ที่ต้องตรวจ</a>
        <a class="list-group-item list-group-item-action" href="#s-faq">10 · ปัญหาที่พบบ่อย</a>
      </div>
    </div>
  </div>

  <div class="col-lg-9">

    <!-- 0. ปรัชญา -->
    <div class="card mi-admin-card mb-3" id="s-philosophy">
      <div class="card-header"><h2 class="h5 mb-0">0 · ปรัชญาของระบบ (อ่านก่อนใช้งาน)</h2></div>
      <div class="card-body">
        <p>ModInspect เป็นแพลตฟอร์มราคาคอมมือสองแบบ <strong>"ตรวจแล้วค่อยโชว์"</strong> หลักการที่ต้องเข้าใจ:</p>
        <ol class="mb-0">
          <li><strong>ไม่สร้างราคาตลาดปลอม</strong> — รุ่นจะแสดงช่วงราคาบนเว็บก็ต่อเมื่อมีประกาศ <strong>ผ่านการตรวจ (approved) ≥ 3 ชิ้น</strong> (MIN_SAMPLE = 3)</li>
          <li><strong>คนเป็นคนตัดสิน ไม่ใช่ระบบ</strong> — ระบบช่วยคัดกรอง/จัดลำดับ/ชี้ธงเตือนได้ แต่การ <strong>อนุมัติ/ปฏิเสธ/ถอนราคา เป็นการตัดสินของคน</strong> เสมอ</li>
          <li><strong>ประกาศของชุมชนเป็นแค่หลักฐาน</strong> — ไม่เซ็ตราคาตรงๆ ต้องผ่านการตรวจก่อน</li>
          <li>แยก <strong>ราคาตั้งขาย (asking)</strong> ออกจาก <strong>ราคาขายจริง (sold)</strong> และแยกข้อมูลสินค้าออกจากประกาศในตลาด</li>
        </ol>
      </div>
    </div>

    <!-- 1. กติกา -->
    <div class="card mi-admin-card mb-3" id="s-rules">
      <div class="card-header"><h2 class="h5 mb-0">1 · กติกาเหล็ก / ขอบเขตที่ต้องรู้</h2></div>
      <div class="table-responsive">
        <table class="table mi-admin-table mb-0">
          <thead><tr><th class="mi-th-wide">เรื่อง</th><th>กติกา</th></tr></thead>
          <tbody>
            <tr><td><strong>การตัดสิน</strong></td><td>อนุมัติ/ปฏิเสธ/ถอนราคา = งานของคนเท่านั้น ระบบพรีวิวผลให้ แต่ไม่กดแทน</td></tr>
            <tr><td><strong>A13 (RAM)</strong></td><td>การตั้งราคา RAM ต้องเปิด <code>RAM_SERIES_PRICING_ENABLED</code> บน host <strong>ตอนนี้ปิดอยู่</strong> → รีวิว RAM ไปก็ยังไม่ขึ้นราคาจนกว่าจะเปิด (เป็นการตัดสินใจ go-live ของเจ้าของ)</td></tr>
            <tr><td><strong>Zero-cost POC</strong></td><td>เป้าค่าใช้จ่ายภายนอก = <strong>0 บาท</strong> ห้ามเปิด API/crawler/บริการที่มีค่าใช้จ่ายโดยไม่ได้รับอนุมัติ</td></tr>
            <tr><td><strong>สิทธิ์ (RBAC)</strong></td><td>ระบบเช็กสิทธิ์ที่เซิร์ฟเวอร์ ปุ่มที่เห็น/ไม่เห็นไม่ใช่เส้นแบ่งความปลอดภัย บางงาน (เช่น คำนวณราคา) ต้องมีสิทธิ์เฉพาะ</td></tr>
            <tr><td><strong>ความเป็นส่วนตัว</strong></td><td>เก็บ PII ผู้ขายให้น้อยที่สุด ไม่เก็บชื่อ/เบอร์/ที่อยู่/แชต/รูปโปรไฟล์ เพื่อทำราคา</td></tr>
            <tr><td><strong>แหล่งที่บล็อก</strong></td><td>ถ้าแหล่งข้อมูลบล็อกหรือขอให้หยุด → หยุดและบันทึก incident ห้ามทำ bypass</td></tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- 2. เริ่มต้น -->
    <div class="card mi-admin-card mb-3" id="s-start">
      <div class="card-header"><h2 class="h5 mb-0">2 · เริ่มต้นใช้งาน + เมนู</h2></div>
      <div class="card-body">
        <h3 class="h6">2.1 ล็อกอิน</h3>
        <ol>
          <li>เปิด <a href="<?= $base ?>/admin" target="_blank" rel="noopener"><?= htmlspecialchars($config['base_url']) ?>/admin</a> (หรือ <code>/login</code>)</li>
          <li>กรอกอีเมล + รหัสผ่านแอดมิน → กด "เข้าสู่ระบบ"</li>
          <li>ถ้าเซสชันหมดอายุระหว่างใช้งาน ระบบจะเด้งกลับหน้า login — ล็อกอินใหม่แล้วกลับไปทำต่อได้</li>
        </ol>
        <figure class="figure w-100">
          <img src="<?= $base ?>/assets/docs/manual/01-login.jpg" class="figure-img img-fluid rounded border" loading="lazy" alt="หน้าเข้าสู่ระบบแอดมิน">
          <figcaption class="figure-caption">หน้าเข้าสู่ระบบแอดมิน</figcaption>
        </figure>
        <h3 class="h6 mt-3">2.2 โครงเมนูหลังบ้าน</h3>
        <p class="text-muted mb-2">เมนูซ้ายจัดกลุ่มตามงาน: <strong>งานประจำ</strong> (คิวตรวจสอบ · ตรวจรายรุ่น · ความถูกต้องของราคา · ราคาที่เก็บได้ · ยังจับคู่ไม่ได้), <strong>แคตตาล็อก</strong>, <strong>ราคา</strong>, <strong>การเก็บข้อมูล</strong>, <strong>เนื้อหา</strong>, <strong>ระบบ</strong></p>
      </div>
    </div>

    <!-- A. อ้างอิงทุกเมนู/หน้า/ปุ่ม -->
    <div class="card mi-admin-card mb-3" id="s-reference">
      <div class="card-header"><h2 class="h5 mb-0">A · อ้างอิงทุกเมนู ทุกหน้า ทุกปุ่ม</h2></div>
      <div class="card-body">
        <p class="mb-2">คู่มือเจาะทุกหน้าในหลังบ้าน: ใช้ทำอะไร และปุ่ม/การทำงานแต่ละอย่างทำอะไร หัวข้อ 3–10 ด้านล่างเป็นลำดับงานจริง ส่วนนี้เป็นตารางอ้างอิงแบบรวดเร็ว</p>
        <div class="alert alert-info"><i class="fas fa-info-circle mr-1"></i> <strong>แถบบนสุด (ทุกหน้า):</strong> ช่องค้นหา (Ctrl K) · ปุ่ม <strong>ไทย/EN</strong> · เต็มจอ · 🌙/☀️ ธีม · 🔔 กระดิ่ง (มีจุดแดงเมื่อมีประกาศรอตรวจ กดไปคิวตรวจ) · เมนูผู้ใช้ (เปิดเว็บสาธารณะ · ออกจากระบบ)</div>
      </div>

      <div class="card-body pt-0"><h3 class="h6 mb-2"><i class="fas fa-tachometer-alt mr-1"></i>ภาพรวม (Dashboard)</h3></div>
      <div class="table-responsive">
        <table class="table mi-admin-table mb-0">
          <thead><tr><th class="mi-th-wide">หน้า</th><th>ใช้ทำอะไร + ปุ่ม/การทำงาน</th></tr></thead>
          <tbody>
            <tr><td><strong>ภาพรวม</strong><br><a href="<?= $base ?>/admin" target="_blank" rel="noopener">/admin</a></td><td>หน้าแรก การ์ด "งานวันนี้" (รอตรวจ · ยังจับคู่ไม่ได้ · ข้อมูลไม่ครบ · ไม่มีประกาศใหม่ 30 วัน) กดการ์ด = เปิดหน้างานนั้น · ปุ่ม "ตัวเลขของระบบ" = ตัวนับทั้งหมด · ไม่มีปุ่มเขียนข้อมูล</td></tr>
            <tr><td><strong>คู่มือการใช้งาน</strong><br><a href="<?= $base ?>/admin/manual" target="_blank" rel="noopener">/admin/manual</a></td><td>คู่มือในระบบ (หน้านี้)</td></tr>
          </tbody>
        </table>
      </div>

      <div class="card-body pt-3"><h3 class="h6 mb-2"><i class="fas fa-clipboard-check mr-1"></i>งานประจำ (Daily work)</h3></div>
      <div class="table-responsive">
        <table class="table mi-admin-table mb-0">
          <thead><tr><th class="mi-th-wide">หน้า</th><th>ใช้ทำอะไร + ปุ่ม/การทำงาน</th></tr></thead>
          <tbody>
            <tr><td><strong>คิวตรวจสอบ</strong><br><a href="<?= $base ?>/admin/review-queue" target="_blank" rel="noopener">/admin/review-queue</a></td><td>หัวใจงานตรวจ · ตัวกรอง: ชุดข้อมูล · สถานะ · lane · <strong>คำเตือน</strong> (clean/mismatch/multi/whole_pc/old/duplicate) · <strong>ผลต่อราคา</strong> (มีผล/ได้ราคาแรก) · รุ่น/แหล่ง/รอบ/เรียง · คลิกแถว = เปิดตรวจทีละรายการ · ติ๊กหลายแถว → <strong>อนุมัติ/ปฏิเสธ (หมู่)</strong> พาไปหน้าพรีวิว (ยังไม่เขียน) + พรีวิวราคาก่อน→หลัง → <strong>ยืนยัน</strong> จึงบันทึก + คำนวณราคาใหม่ · ปุ่ม <strong>Export CSV</strong></td></tr>
            <tr><td><strong>ตรวจทีละรายการ</strong><br>/admin/review/{id}</td><td><strong>อนุมัติ/ปฏิเสธ</strong> (อนุมัติ=คำนวณราคาใหม่ · มาจากคิวจะเด้งแถวถัดไป) · <strong>แก้ไขค่า</strong> (สภาพ/ประกันให้ตรงข้อความ) · <strong>ถอนออกจากราคา</strong> (แถวที่อนุมัติแล้ว เลือกปลายทาง+เหตุผล มีพรีวิวราคา+เตือนถ้าหลุดต่ำกว่า 3)</td></tr>
            <tr><td><strong>ตรวจรายรุ่น</strong><br><a href="<?= $base ?>/admin/review-by-model" target="_blank" rel="noopener">/admin/review-by-model</a></td><td>อ่านอย่างเดียว · สรุปคิวราย "รุ่น" เรียงตามมูลค่าที่รออยู่ + แผง "เริ่มตรงนี้" + พรีวิวราคาถ้าอนุมัติทั้งชุด · ปุ่ม "เปิดแถวสะอาด" ลิงก์เข้าคิวที่กรองรุ่นนั้น</td></tr>
            <tr><td><strong>ความถูกต้องของราคา</strong><br><a href="<?= $base ?>/admin/price-integrity" target="_blank" rel="noopener">/admin/price-integrity</a></td><td>อ่านอย่างเดียว · กวาดแถวที่ feed ราคาอยู่แต่ชื่อไม่ตรงรุ่น (C8/C10) · ติ๊ก → <strong>พรีวิวการถอน</strong> → ใส่เหตุผล+ปลายทาง+ติ๊กยืนยัน → <strong>ถอนจริง</strong> + คำนวณใหม่ · ⚠️ RAM "ไม่ระบุสเปก" คือ A13 อย่าถอน</td></tr>
            <tr><td><strong>วิเคราะห์การตรวจ</strong><br><a href="<?= $base ?>/admin/review-analytics" target="_blank" rel="noopener">/admin/review-analytics</a></td><td>อ่านอย่างเดียว · รายงาน calibration/คุณภาพการตรวจ (กรองหมวด/แหล่ง/ช่วงวัน)</td></tr>
            <tr><td><strong>Observations</strong><br><a href="<?= $base ?>/admin/price-observations" target="_blank" rel="noopener">/admin/price-observations</a></td><td>ไล่ดูประกาศทั้งหมดตามสถานะ/คำค้น (รายการอ่าน)</td></tr>
            <tr><td><strong>ยังจับคู่ไม่ได้</strong><br><a href="<?= $base ?>/admin/unresolved-listings" target="_blank" rel="noopener">/admin/unresolved-listings</a></td><td>ประกาศที่จับคู่รุ่นไม่ได้ (กรอง open/stale/decided + ประเภท) · ปุ่ม: <strong>เพิ่ม Alias</strong> (มีผลครั้งต่อไป ไม่แก้ย้อนหลัง) · <strong>ปัดทิ้ง</strong>/ปัดทิ้งหลายแถว · <strong>คืนค่า</strong></td></tr>
          </tbody>
        </table>
      </div>

      <div class="card-body pt-3"><h3 class="h6 mb-2"><i class="fas fa-microchip mr-1"></i>แคตตาล็อก (Catalog)</h3></div>
      <div class="table-responsive">
        <table class="table mi-admin-table mb-0">
          <thead><tr><th class="mi-th-wide">หน้า</th><th>ใช้ทำอะไร + ปุ่ม/การทำงาน</th></tr></thead>
          <tbody>
            <tr><td><strong>สินค้า</strong><br><a href="<?= $base ?>/admin/products" target="_blank" rel="noopener">/admin/products</a></td><td>ทะเบียนรุ่น · <strong>เพิ่ม/แก้ไข</strong> (บันทึก + อัปรูปหลัก · มีพรีวิวสดบอกชื่อ/กฎที่ผิด/รุ่นคล้าย) · <strong>เปิด/ปิดใช้งาน</strong> · เข้า สเปก/รูปภาพ ของรุ่นได้</td></tr>
            <tr><td><strong>ชื่อเรียกอื่น (Aliases)</strong><br><a href="<?= $base ?>/admin/product-aliases" target="_blank" rel="noopener">/admin/product-aliases</a></td><td><strong>บันทึก</strong>/<strong>ลบ</strong> alias · <strong>นำเข้าหลายบรรทัด</strong>: "ตรวจ" (ไม่เขียน) → "ยืนยัน" เพิ่มเฉพาะบรรทัดใหม่</td></tr>
            <tr><td><strong>ยี่ห้อและหมวด</strong><br><a href="<?= $base ?>/admin/catalog-lists" target="_blank" rel="noopener">/admin/catalog-lists</a></td><td>บันทึก/ลบ ยี่ห้อ · บันทึก/ลบ หมวด (slug+ลำดับ) · <strong>ลบต้องติ๊กยืนยัน</strong></td></tr>
            <tr><td><strong>ราคาของใหม่อ้างอิง</strong><br><a href="<?= $base ?>/admin/new-prices" target="_blank" rel="noopener">/admin/new-prices</a></td><td>ราคาสินค้าใหม่สำหรับหน้า Build · เพิ่ม (รุ่น+ราคา+ลิงก์ร้าน+วันที่ตรวจ) · ลบ</td></tr>
            <tr><td><strong>สเปก / รูปภาพ ของรุ่น</strong><br>/admin/products/{id}/specs · /pictures</td><td>สเปก: บันทึก/ลบ (คีย์/ค่า/หน่วย/แหล่ง) · รูป: อัปโหลด (slot+เครดิต) · ย้าย · ลบ · ล้างรูปหลัก (ลบ/ล้างต้องยืนยัน)</td></tr>
          </tbody>
        </table>
      </div>

      <div class="card-body pt-3"><h3 class="h6 mb-2"><i class="fas fa-tags mr-1"></i>ราคา (Prices)</h3></div>
      <div class="table-responsive">
        <table class="table mi-admin-table mb-0">
          <thead><tr><th class="mi-th-wide">หน้า</th><th>ใช้ทำอะไร + ปุ่ม/การทำงาน</th></tr></thead>
          <tbody>
            <tr><td><strong>คำนวณราคา / สถานะ</strong><br><a href="<?= $base ?>/admin/price-status" target="_blank" rel="noopener">/admin/price-status</a></td><td>รุ่นไหนโชว์ราคาอะไร + รุ่นไหนคำนวณใหม่แล้วจะต่าง · ปุ่ม <strong>คำนวณใหม่</strong> รายรุ่น หรือ <strong>ทั้งหมด</strong> (ต้องสิทธิ์ prices.recalculate) · ทุกครั้งบันทึก audit</td></tr>
            <tr><td><strong>ดัชนีราคา</strong><br><a href="<?= $base ?>/admin/price-indices" target="_blank" rel="noopener">/admin/price-indices</a></td><td>ตารางดัชนีราคาที่คำนวณไว้ (อ่าน)</td></tr>
            <tr><td><strong>แนวโน้ม &amp; พื้นที่</strong><br><a href="<?= $base ?>/admin/market-trends" target="_blank" rel="noopener">/admin/market-trends</a></td><td>รายงานแนวโน้มราคา + ประกาศซ้ำ (อ่าน)</td></tr>
          </tbody>
        </table>
      </div>

      <div class="card-body pt-3"><h3 class="h6 mb-2"><i class="fas fa-download mr-1"></i>การเก็บข้อมูล (Collection)</h3></div>
      <div class="table-responsive">
        <table class="table mi-admin-table mb-0">
          <thead><tr><th class="mi-th-wide">หน้า</th><th>ใช้ทำอะไร + ปุ่ม/การทำงาน</th></tr></thead>
          <tbody>
            <tr><td><strong>Import centre</strong><br><a href="<?= $base ?>/admin/import" target="_blank" rel="noopener">/admin/import</a></td><td>นำเข้าสินค้า+รูป: เทมเพลต → <strong>Dry-run</strong> (ตรวจก่อน) → <strong>Apply</strong> (เขียนจริง)</td></tr>
            <tr><td><strong>งานเก็บ (Imports)</strong><br><a href="<?= $base ?>/admin/collector-jobs" target="_blank" rel="noopener">/admin/collector-jobs</a></td><td>นำเข้าหลักฐาน: เทมเพลต CSV/JSON · <strong>Dry-run</strong> (test/real, limit) ต้องผ่านก่อน → <strong>Confirm</strong> (ตรวจ hash ไฟล์) · <strong>Requeue</strong> งานที่ล้ม</td></tr>
            <tr><td><strong>ตรวจไฟล์เจ้าของ (Intake)</strong><br><a href="<?= $base ?>/admin/intake" target="_blank" rel="noopener">/admin/intake</a></td><td>อัปโหลด CSV ทำแผนอนุมัติเจ้าของ · <strong>Dry-run เท่านั้น</strong> (หมวด gpu/cpu/spec ≤ 5MB)</td></tr>
            <tr><td><strong>แหล่งข้อมูล</strong><br><a href="<?= $base ?>/admin/sources" target="_blank" rel="noopener">/admin/sources</a></td><td>สุขภาพแหล่ง · ปุ่ม <strong>พัก/เปิดต่อ/ปิด/เปิด/บันทึก incident</strong> พร้อมเหตุผล (ต้องสิทธิ์ sources.control) · แหล่งบล็อก = พัก+บันทึก ห้าม bypass</td></tr>
          </tbody>
        </table>
      </div>

      <div class="card-body pt-3"><h3 class="h6 mb-2"><i class="fas fa-users mr-1"></i>ชุมชน · สมาชิก · เนื้อหา</h3>
        <p class="text-muted mb-2"><small>กลุ่มชุมชน/สมาชิกจะซ่อนเมื่อฟีเจอร์ยังปิด · ข้อมูลชุมชนเป็น "สัญญาณ/หลักฐาน" ไม่เซ็ตราคาสาธารณะโดยตรง</small></p>
      </div>
      <div class="table-responsive">
        <table class="table mi-admin-table mb-0">
          <thead><tr><th class="mi-th-wide">หน้า</th><th>ใช้ทำอะไร + ปุ่ม/การทำงาน</th></tr></thead>
          <tbody>
            <tr><td><strong>ชุมชน (Community)</strong><br>/admin/moderation · seller-listings · seller-reports · community-moderation · community-reports</td><td>คิวโมเดอเรชัน · ประกาศผู้ขาย · รายงานผู้ขาย (+ดูหลักฐาน) · จัดการกระทู้/รีวิว/โหวต/แฟล็ก · รายงานจากชุมชน — แต่ละหน้ามีปุ่มดำเนินการต่อรายการ</td></tr>
            <tr><td><strong>สมาชิก (Members)</strong><br>/admin/privacy-requests · legal-documents · member-capabilities</td><td>ดำเนินการคำขอความเป็นส่วนตัว · สร้าง/เผยแพร่ เอกสารกฎหมาย · ให้/ถอนความสามารถสมาชิก</td></tr>
            <tr><td><strong>บทความ (Content)</strong><br><a href="<?= $base ?>/admin/articles" target="_blank" rel="noopener">/admin/articles</a></td><td>บทความ SEO/guide · บันทึก (ร่าง/เผยแพร่/เก็บคลัง + ตั้งเวลาเผยแพร่) · เก็บเข้าคลัง</td></tr>
          </tbody>
        </table>
      </div>

      <div class="card-body pt-3"><h3 class="h6 mb-2"><i class="fas fa-shield-alt mr-1"></i>ระบบ (System)</h3></div>
      <div class="table-responsive">
        <table class="table mi-admin-table mb-0">
          <thead><tr><th class="mi-th-wide">หน้า</th><th>ใช้ทำอะไร + ปุ่ม/การทำงาน</th></tr></thead>
          <tbody>
            <tr><td><strong>ความครบของข้อมูล</strong><br><a href="<?= $base ?>/admin/data-health" target="_blank" rel="noopener">/admin/data-health</a></td><td>รายงานสุขภาพข้อมูล + รุ่นที่ชุมชนสนใจ + ผลลัพธ์ดีล · เข้า Beta readiness ต่อได้</td></tr>
            <tr><td><strong>สถานะระบบ</strong><br><a href="<?= $base ?>/admin/system-health" target="_blank" rel="noopener">/admin/system-health</a></td><td>เช็กระบบ (admin) + ประวัติการรันงาน</td></tr>
            <tr><td><strong>ผู้ใช้</strong><br><a href="<?= $base ?>/admin/users" target="_blank" rel="noopener">/admin/users</a></td><td>สร้าง · เปลี่ยน role · ปิด/เปิดบัญชี · ตั้งรหัสใหม่ · ให้/ถอน content moderator (ต้องสิทธิ์ users.manage) · กันพลาด: เปลี่ยน role/ปิดตัวเองไม่ได้ · admin คนสุดท้ายห้ามลด</td></tr>
            <tr><td><strong>บันทึกตรวจสอบ (Audit)</strong><br><a href="<?= $base ?>/admin/audit-logs" target="_blank" rel="noopener">/admin/audit-logs</a></td><td>บันทึกทุกการกระทำ ใครทำอะไรเมื่อไร (อ่าน)</td></tr>
            <tr><td><strong>ความปลอดภัยบัญชี</strong><br><a href="<?= $base ?>/admin/account-security" target="_blank" rel="noopener">/admin/account-security</a></td><td>จัดการ 2FA ของบัญชีตัวเอง · เริ่มตั้งค่า → ยืนยันโค้ด (โชว์ recovery codes ครั้งเดียว) → ปิด (ต้องกรอกโค้ด)</td></tr>
          </tbody>
        </table>
      </div>
      <div class="card-body pt-2"><div class="alert alert-warning mb-0"><i class="fas fa-user-check mr-1"></i> <strong>คนตัดสินเท่านั้น:</strong> อนุมัติ/ปฏิเสธ · ถอนราคา · คำนวณราคาใหม่ · ลบ (ยี่ห้อ/หมวด/สเปก/รูป/alias) · เปิด/ปิด/พักแหล่ง · จัดการผู้ใช้/สิทธิ์ — การลบติ๊กยืนยันก่อน · RAM รอ A13 · ห้ามเปิดของเสียเงินก่อนเจ้าของอนุมัติ</div></div>
    </div>

    <!-- 3. ตรวจรับประกาศ -->
    <div class="card mi-admin-card mb-3" id="s-review">
      <div class="card-header"><h2 class="h5 mb-0">3 · ตรวจรับประกาศราคา <span class="badge badge-success">งานที่ทำบ่อยสุด</span></h2></div>
      <div class="card-body">
        <p class="mb-2"><strong>เป้าหมาย:</strong> ทำให้รุ่นมีประกาศ approved ≥ 3 ชิ้น เพื่อปลดราคาบนเว็บ</p>

        <h3 class="h6">A1 · หาว่าควรเริ่มรุ่นไหน — <a href="<?= $base ?>/admin/review-by-model" target="_blank" rel="noopener">ตรวจรายรุ่น</a></h3>
        <ol>
          <li>หน้านี้เรียงรุ่นตาม "มูลค่าที่รออยู่" ให้แล้ว หัวตารางบอกว่า "มี X รุ่นจะได้ราคาแรกถ้าอนุมัติแถวสะอาด Y แถว"</li>
          <li>แต่ละแถวบอก: รอตรวจ · ต้องให้คนตัดสิน (ธง) · สะอาดและเข้าเกณฑ์ · ถ้าอนุมัติ (ราคาที่จะได้)</li>
          <li>เลือกรุ่นที่ขึ้น "ราคาแรก พอ(>=3)" → กด <strong>"เปิดแถวสะอาด"</strong></li>
        </ol>
        <figure class="figure w-100">
          <img src="<?= $base ?>/assets/docs/manual/02-review-by-model.jpg" class="figure-img img-fluid rounded border" loading="lazy" alt="หน้าตรวจรายรุ่น">
          <figcaption class="figure-caption">หน้า "ตรวจรายรุ่น" — เรียงรุ่นตามมูลค่าที่รออยู่ พร้อมปุ่ม "เปิดแถวสะอาด"</figcaption>
        </figure>

        <h3 class="h6 mt-3">A2 · ตรวจทีละแถว — <a href="<?= $base ?>/admin/review-queue" target="_blank" rel="noopener">คิวตรวจสอบ</a></h3>
        <ol>
          <li>คิวจะกรองให้: ของจริง · รอตรวจ · สินค้า = รุ่นที่เลือก · เฉพาะแถวสะอาด</li>
          <li>ตัวกรองสำคัญ: <strong>ผลต่อราคา</strong> (ทุกแถว / มีผลต่อราคา / จะได้ราคาแรก) และ <strong>คำเตือน</strong></li>
          <li>อ่านแต่ละแถว: ราคา · ข้อความประกาศ · วันที่ · ที่มา · <strong>ธงเตือน</strong></li>
          <li>ติ๊ก checkbox เฉพาะแถวที่สภาพ/ราคา/รุ่นถูกต้อง</li>
        </ol>
        <figure class="figure w-100">
          <img src="<?= $base ?>/assets/docs/manual/03-review-queue.jpg" class="figure-img img-fluid rounded border" loading="lazy" alt="หน้าคิวตรวจสอบ">
          <figcaption class="figure-caption">คิวตรวจสอบ — ปุ่มเขียว "อนุมัติแถวที่เลือก" / แดง "ปฏิเสธ" / "ไม่นับ" + ธงเตือนต่อแถว</figcaption>
        </figure>

        <h3 class="h6 mt-3">A3 · ตัดสิน (3 ทางเลือก)</h3>
        <ul>
          <li><span class="badge badge-success">อนุมัติ</span> ประกาศถูกต้อง → เข้าการคำนวณราคา</li>
          <li><span class="badge badge-danger">ปฏิเสธ</span> รุ่นผิด/ประกาศขยะ</li>
          <li><span class="badge badge-secondary">ไม่นับ (excluded)</span> ของจริงแต่ไม่อยากให้มีผลต่อราคา (เช่น ราคาเพี้ยนสุดโต่ง)</li>
        </ul>
        <div class="alert alert-info mb-0"><i class="fas fa-info-circle mr-1"></i> ก่อนกดอนุมัติ ระบบโชว์ <strong>พรีวิวผลต่อราคา</strong> (จำนวนประกาศหลังอนุมัติ + ราคาที่จะได้) ตรวจแล้วค่อยยืนยัน</div>

        <h3 class="h6 mt-3">A4 · ตรวจผล</h3>
        <p class="mb-0">รุ่นที่ approved ครบ ≥ 3 → เปิดหน้ารุ่นบนเว็บสาธารณะต้องเห็นช่วงราคา และตัวเลข "รุ่นที่มีช่วงราคาอ้างอิง" บนหน้าแรกจะเพิ่มขึ้น</p>
      </div>
    </div>

    <!-- 4. price-integrity -->
    <div class="card mi-admin-card mb-3" id="s-integrity">
      <div class="card-header"><h2 class="h5 mb-0">4 · ตรวจความถูกต้องของราคา — <a href="<?= $base ?>/admin/price-integrity" target="_blank" rel="noopener" class="text-white">price-integrity</a></h2></div>
      <div class="card-body">
        <p><strong>เป้าหมาย:</strong> หาและถอนประกาศที่ "มีผลต่อราคาแล้ว แต่ระบุรุ่นผิด/ปน" ออกจากการคำนวณ</p>
        <ol>
          <li><strong>กวาดตรวจ</strong> (อ่านอย่างเดียว ไม่เขียน DB) — ดูรายการจัดกลุ่มตามรุ่น พร้อมผลกระทบถ้าถอน</li>
          <li><strong>พรีวิวการถอน</strong> — ติ๊กแถว (สูงสุด 50/ครั้ง) → กดพรีวิว → ดูผลต่อราคาแต่ละรุ่น</li>
          <li><strong>ยืนยันถอน</strong> — ตรวจพรีวิวถูกต้อง → ติ๊กยืนยัน → กดถอนจริง → กวาดซ้ำให้ wrong-model = 0</li>
        </ol>
        <figure class="figure w-100">
          <img src="<?= $base ?>/assets/docs/manual/04-price-integrity.jpg" class="figure-img img-fluid rounded border" loading="lazy" alt="หน้าความถูกต้องของราคา">
          <figcaption class="figure-caption">ความถูกต้องของราคา — สรุป "รุ่นผิด/หลายรุ่น/ยกเครื่อง/ไม่ระบุคลาส" (ไม่ระบุคลาส = RAM ที่ติด A13)</figcaption>
        </figure>
        <div class="alert alert-warning mb-0"><i class="fas fa-exclamation-triangle mr-1"></i> การถอนเป็นการเขียน DB ที่ย้อนยาก — <strong>เจ้าของยืนยันแต่ละครั้ง</strong></div>
      </div>
    </div>

    <!-- 5. import -->
    <div class="card mi-admin-card mb-3" id="s-import">
      <div class="card-header"><h2 class="h5 mb-0">5 · นำเข้าแคตตาล็อก / ประกาศราคา</h2></div>
      <div class="card-body">
        <h3 class="h6">นำเข้าสินค้า + รูป — <a href="<?= $base ?>/admin/import" target="_blank" rel="noopener">Import centre</a></h3>
        <ol><li>ดาวน์โหลด template → กรอกข้อมูล</li><li>อัปโหลด → กด <strong>Dry-run</strong> (ตรวจก่อน ไม่เขียนจริง)</li><li>ถ้าผ่าน (ไม่มี blocker) → กด <strong>Apply</strong> เขียนจริง</li><li>ตรวจที่ <a href="<?= $base ?>/admin/products" target="_blank" rel="noopener">สินค้า</a></li></ol>
        <h3 class="h6 mt-2">นำเข้าประกาศราคา — <a href="<?= $base ?>/admin/collector-jobs" target="_blank" rel="noopener">Imports</a></h3>
        <ol><li>โหลด template .csv/.json → กรอกประกาศ</li><li>Import dry-run → ตรวจผล → Import confirm</li><li>งานที่ fail สามารถ requeue ได้</li><li>ประกาศที่นำเข้าจะไปโผล่ในคิวตรวจ (งาน A) รอการอนุมัติ</li></ol>
        <p class="text-muted mb-0">หลัก fail-closed: ถ้า dry-run เจอปัญหา จะไม่ให้ apply จนกว่าจะแก้ · อีกช่องทาง: <a href="<?= $base ?>/admin/intake" target="_blank" rel="noopener">ตรวจไฟล์เจ้าของ (intake)</a></p>
      </div>
    </div>

    <!-- 6. price -->
    <div class="card mi-admin-card mb-3" id="s-price">
      <div class="card-header"><h2 class="h5 mb-0">6 · คำนวณ/ตรวจสถานะราคา — <a href="<?= $base ?>/admin/price-status" target="_blank" rel="noopener" class="text-white">price-status</a></h2></div>
      <div class="card-body">
        <ol>
          <li>ดูภาพรวมราคาที่คำนวณแล้วทุกรุ่น (ราคากลาง/ช่วง/ความเชื่อมั่น/ความสด)</li>
          <li>ดูรายรุ่น → เห็น snapshot + หลักฐานที่ใช้คำนวณ</li>
          <li>ถ้าต้องคำนวณใหม่ → กด <strong>Recalculate</strong> (ต้องมีสิทธิ์ <code>prices.recalculate</code>, คำนวณเฉพาะรุ่นที่ทำได้)</li>
          <li>ทุกการคำนวณถูกบันทึกใน audit log</li>
        </ol>
        <p class="text-muted mb-0">ความเชื่อมั่นของราคาเป็นแบบ deterministic + มีเวอร์ชัน + อธิบายได้ คำนวณจากคุณภาพหลักฐาน ณ เวลา snapshot — ไม่เปลี่ยนราคาที่สังเกตได้</p>
      </div>
    </div>

    <!-- 7. health -->
    <div class="card mi-admin-card mb-3" id="s-health">
      <div class="card-header"><h2 class="h5 mb-0">7 · สุขภาพข้อมูล / ระบบ / แหล่งข้อมูล</h2></div>
      <div class="card-body">
        <ul class="mb-0">
          <li><a href="<?= $base ?>/admin/data-health" target="_blank" rel="noopener">ความครบของข้อมูล</a> — รุ่นไหนขาดสเปก/รูป/ราคา</li>
          <li><a href="<?= $base ?>/admin/system-health" target="_blank" rel="noopener">สถานะระบบ</a> — สถานะระบบโดยรวม</li>
          <li><a href="<?= $base ?>/admin/sources" target="_blank" rel="noopener">แหล่งข้อมูล</a> — นโยบาย/สถานะ/incident/pause/disable ต่อแหล่ง</li>
          <li><a href="<?= $base ?>/admin/unresolved-listings" target="_blank" rel="noopener">ยังจับคู่ไม่ได้</a> — ประกาศที่จับคู่รุ่นไม่ได้ (เพิ่ม <a href="<?= $base ?>/admin/product-aliases" target="_blank" rel="noopener">alias</a> ช่วยได้)</li>
          <li><a href="<?= $base ?>/admin/review-analytics" target="_blank" rel="noopener">วิเคราะห์การตรวจ</a> · <a href="<?= $base ?>/admin/audit-logs" target="_blank" rel="noopener">บันทึกตรวจสอบ</a> · <a href="<?= $base ?>/admin/account-security" target="_blank" rel="noopener">ความปลอดภัยบัญชี</a></li>
        </ul>
      </div>
    </div>

    <!-- 8. flags -->
    <div class="card mi-admin-card mb-3" id="s-flags">
      <div class="card-header"><h2 class="h5 mb-0">8 · ธง/คำเตือนในคิวตรวจ</h2></div>
      <div class="table-responsive">
        <table class="table mi-admin-table mb-0">
          <thead><tr><th>ธง</th><th>หมายความว่า</th><th>ควรทำ</th></tr></thead>
          <tbody>
            <tr><td>รุ่นไม่ตรงกับข้อความ</td><td>ชื่อในประกาศไม่ใช่รุ่นที่จับคู่ไว้</td><td>อย่าอนุมัติ ถ้าผิดจริง → ปฏิเสธ/แก้การจับคู่</td></tr>
            <tr><td>ระบุตั้งแต่สองรุ่นขึ้นไป</td><td>ประกาศพูดถึงหลายรุ่นในโพสต์เดียว</td><td>ปฏิเสธ/ไม่นับ (ราคาปนรุ่น)</td></tr>
            <tr><td>ขายคอมทั้งเครื่อง</td><td>ราคาเครื่องประกอบ ไม่ใช่ชิ้นเดียว</td><td>ไม่นับ (ไม่ใช่ราคาชิ้น)</td></tr>
            <tr><td>ข้อความไม่ตรงข้อมูล</td><td>เช่น "ไม่ติด/เสีย" แต่ระบบมองเป็นปกติ</td><td>อ่านละเอียด ถ้าเสีย/ราคาผิด → ไม่นับ/ปฏิเสธ</td></tr>
            <tr><td>โพสต์เก่า</td><td>ประกาศเก่า ราคาอาจล้าสมัย</td><td>พิจารณาน้ำหนัก/ความสด</td></tr>
            <tr><td>น่าจะซ้ำ</td><td>อาจเป็นประกาศซ้ำ</td><td>ตรวจไม่ให้นับซ้ำ</td></tr>
          </tbody>
        </table>
      </div>
      <div class="card-body pt-2"><small class="text-muted">"แถวสะอาด" = ไม่มีธงกลุ่มนี้และเข้าเกณฑ์ → ปลอดภัยที่สุดในการอนุมัติ (แต่ยังต้องอ่าน)</small></div>
    </div>

    <!-- 9. checklist -->
    <div class="card mi-admin-card mb-3" id="s-checklist">
      <div class="card-header"><h2 class="h5 mb-0">9 · ✅ เช็กลิสต์ที่ต้องเข้าไปตรวจ</h2></div>
      <div class="card-body">
        <h3 class="h6">ประจำวัน</h3>
        <ul>
          <li><a href="<?= $base ?>/admin" target="_blank" rel="noopener">ภาพรวม</a> — มีอะไรค้างผิดปกติไหม</li>
          <li><a href="<?= $base ?>/admin/review-by-model" target="_blank" rel="noopener">ตรวจรายรุ่น</a> — มีรุ่นพร้อมปลดราคาไหม ไล่ตรวจตามลำดับ</li>
          <li><a href="<?= $base ?>/admin/review-queue" target="_blank" rel="noopener">คิวตรวจสอบ</a> — เคลียร์คิว อย่าอนุมัติแถวติดธงโดยไม่อ่าน</li>
          <li><a href="<?= $base ?>/admin/unresolved-listings" target="_blank" rel="noopener">ยังจับคู่ไม่ได้</a> — มีประกาศจับคู่ไม่ได้ค้างไหม</li>
        </ul>
        <h3 class="h6">ประจำสัปดาห์</h3>
        <ul>
          <li><a href="<?= $base ?>/admin/price-integrity" target="_blank" rel="noopener">ความถูกต้องของราคา</a> — กวาดรุ่นผิดที่ยัง feed ราคา → ถอน (ยืนยันเอง)</li>
          <li><a href="<?= $base ?>/admin/price-status" target="_blank" rel="noopener">คำนวณราคา</a> — ราคาสมเหตุผลไหม ต้อง recalc รุ่นไหน</li>
          <li><a href="<?= $base ?>/admin/data-health" target="_blank" rel="noopener">ความครบของข้อมูล</a> · <a href="<?= $base ?>/admin/sources" target="_blank" rel="noopener">แหล่งข้อมูล</a> (incident/pause) · <a href="<?= $base ?>/admin/audit-logs" target="_blank" rel="noopener">บันทึกตรวจสอบ</a></li>
        </ul>
        <h3 class="h6">ก่อนปล่อย/ตัดสินใจใหญ่</h3>
        <ul class="mb-0">
          <li>ยืนยันรุ่นที่โชว์ราคา = ผ่านตรวจ ≥ 3 จริง (ไม่มีรุ่นผิดปน)</li>
          <li>ทบทวน <strong>A13</strong>: พร้อมเปิด RAM pricing บน host หรือยัง (ปลดราคา RAM เป็นก้อน)</li>
          <li>ทบทวน <strong>zero-cost</strong>: งานข้างหน้ามีอะไรจะเกิดค่าใช้จ่ายไหม + <a href="<?= $base ?>/admin/system-health" target="_blank" rel="noopener">สถานะระบบ</a> เขียว</li>
        </ul>
      </div>
    </div>

    <!-- 10. FAQ -->
    <div class="card mi-admin-card mb-3" id="s-faq">
      <div class="card-header"><h2 class="h5 mb-0">10 · ปัญหาที่พบบ่อย</h2></div>
      <div class="card-body">
        <p><strong>ทำไม "รุ่นที่มีช่วงราคาอ้างอิง" บนเว็บน้อย ทั้งที่มีสินค้าหลายร้อยรุ่น?</strong><br>
        เพราะโชว์เฉพาะรุ่น approved ≥ 3 คอขวดอยู่ที่คิวรีวิว ไม่ใช่จำนวนสินค้า — เคลียร์คิว (งาน A) ตัวเลขจะเพิ่ม</p>
        <p><strong>รีวิว RAM ครบแล้วทำไมราคายังไม่ขึ้น?</strong><br>
        RAM ติด A13 — ต้องเปิด <code>RAM_SERIES_PRICING_ENABLED</code> บน host ก่อน ระหว่างนี้โฟกัส CPU/GPU</p>
        <p><strong>หน้าเว็บขึ้น 503 / Service Unavailable?</strong><br>
        host จำกัดจำนวนคำขอเป็นช่วงๆ โดยเฉพาะหน้าที่ query หนัก (เช่น ภาพรวม) — รอสักครู่แล้วรีเฟรช หรือเว้นจังหวะไม่เปิดถี่เกินไป</p>
        <figure class="figure w-100">
          <img src="<?= $base ?>/assets/docs/manual/05-service-unavailable.jpg" class="figure-img img-fluid rounded border" loading="lazy" alt="หน้า 503 Service Unavailable">
          <figcaption class="figure-caption">หน้า 503 ที่อาจเจอเป็นช่วงๆ — ไม่ใช่ระบบล่ม รีเฟรชใหม่มักหาย</figcaption>
        </figure>
        <p class="mb-0"><strong>อนุมัติผิดไปแล้วแก้ยังไง?</strong><br>
        ไปที่ <a href="<?= $base ?>/admin/price-integrity" target="_blank" rel="noopener">ความถูกต้องของราคา</a> ถอนออก หรือเปลี่ยนสถานะประกาศในคิว แล้ว recalculate ·
        <strong>ประกาศจับคู่รุ่นไม่ได้เยอะ?</strong> เพิ่ม <a href="<?= $base ?>/admin/product-aliases" target="_blank" rel="noopener">alias</a></p>
      </div>
    </div>

    <div class="alert alert-secondary"><i class="fas fa-lightbulb mr-1"></i> <strong>หลักคิด 1 บรรทัด:</strong> "ตรวจก่อนโชว์ · คนตัดสินทุกครั้ง · ไม่มีค่าใช้จ่ายโดยไม่อนุมัติ" — ถ้าไม่แน่ใจแถวไหน อย่าอนุมัติ ปล่อยให้ค้างในคิวปลอดภัยกว่าอนุมัติผิด</div>

  </div>
</div>
