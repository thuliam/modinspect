<?php /** @var bool $enabled  @var ?string $error */ ?>
<section class="container page">
    <div class="mi-page-heading">
        <span class="eyebrow">สมาชิก</span>
        <h1>สมัครสมาชิกด้วยอีเมล</h1>
        <p class="lead">ตั้งอีเมลและรหัสผ่านของคุณเอง หรือจะเข้าสู่ระบบด้วย Google / Microsoft / Facebook ก็ได้ เช็กราคาและเช็กสภาพได้โดยไม่ต้องเข้าสู่ระบบ</p>
    </div>
    <?php if ($error): ?><div class="alert"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if (!$enabled): ?>
        <div class="mi-empty-state"><h2>ยังไม่เปิดรับสมาชิก</h2><p>การสมัครด้วยอีเมลยังไม่เปิดให้ใช้งาน เช็กราคาและเช็กสภาพได้โดยไม่ต้องเข้าสู่ระบบ</p><div class="mi-actions"><a class="button" href="<?= $base ?>/price">ไปเช็กราคา</a></div></div>
    <?php else: ?>
        <form class="card mi-filter-card" method="post" action="<?= $base ?>/account/register">
            <input type="hidden" name="_token" value="<?= \App\Core\Csrf::token() ?>">
            <div class="form-group"><label for="reg-name">ชื่อที่แสดง</label>
                <input class="form-control" id="reg-name" name="display_name" maxlength="120" required autocomplete="nickname" value="<?= htmlspecialchars((string)($_POST['display_name'] ?? '')) ?>"></div>
            <div class="form-group"><label for="reg-email">อีเมล</label>
                <input class="form-control" id="reg-email" name="email" type="email" maxlength="190" required autocomplete="email" value="<?= htmlspecialchars((string)($_POST['email'] ?? '')) ?>"></div>
            <div class="form-group"><label for="reg-password">รหัสผ่าน (อย่างน้อย 8 ตัวอักษร)</label>
                <input class="form-control" id="reg-password" name="password" type="password" minlength="8" maxlength="200" required autocomplete="new-password"></div>
            <div class="form-group"><label for="reg-password2">ยืนยันรหัสผ่าน</label>
                <input class="form-control" id="reg-password2" name="password_confirm" type="password" minlength="8" maxlength="200" required autocomplete="new-password"></div>
            <label class="d-flex align-items-start mb-3"><input type="checkbox" name="consent" value="1" required class="mr-2 mt-1"> <span>ฉันยอมรับการเก็บและใช้ข้อมูลตาม <a href="<?= $base ?>/privacy" target="_blank" rel="noopener">นโยบายความเป็นส่วนตัว</a> และ <a href="<?= $base ?>/terms" target="_blank" rel="noopener">ข้อกำหนดการใช้งาน</a> เราเก็บรหัสผ่านแบบเข้ารหัส ไม่เก็บรหัสผ่านจริง</span></label>
            <div class="mi-actions">
                <button type="submit">สมัครสมาชิก</button>
                <a class="button" href="<?= $base ?>/account/login">มีบัญชีอยู่แล้ว เข้าสู่ระบบ</a>
            </div>
        </form>
    <?php endif; ?>
</section>
