<?php /** @var array<string,\App\Services\Member\OAuthProvider> $providers  @var bool $passwordAuth  @var ?string $error */
$passwordAuth = $passwordAuth ?? false; ?>
<section class="container page">
    <div class="mi-page-heading">
        <span class="eyebrow">สมาชิก</span>
        <h1>เข้าสู่ระบบสมาชิก</h1>
        <p class="lead">เช็กราคาและเช็กสภาพได้โดยไม่ต้องเข้าสู่ระบบ เข้าสู่ระบบเพื่อบันทึกชุดประกอบและติดตามราคา</p>
    </div>
    <?php if ($error): ?><div class="alert"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if (!$providers && !$passwordAuth): ?>
        <div class="mi-empty-state"><h2>ยังไม่เปิดรับสมาชิก</h2><p>ระบบสมาชิกยังไม่เปิดให้ใช้งาน เช็กราคาและเช็กสภาพได้โดยไม่ต้องเข้าสู่ระบบ</p><div class="mi-actions"><a class="button" href="<?= $base ?>/price">ไปเช็กราคา</a></div></div>
    <?php else: ?>
        <?php if ($passwordAuth): ?>
            <form class="card mi-filter-card" method="post" action="<?= $base ?>/account/password-login">
                <input type="hidden" name="_token" value="<?= \App\Core\Csrf::token() ?>">
                <h2 class="h5">เข้าสู่ระบบด้วยอีเมล</h2>
                <div class="form-group"><label for="login-email">อีเมล</label>
                    <input class="form-control" id="login-email" name="email" type="email" maxlength="190" required autocomplete="email"></div>
                <div class="form-group"><label for="login-password">รหัสผ่าน</label>
                    <input class="form-control" id="login-password" name="password" type="password" maxlength="200" required autocomplete="current-password"></div>
                <div class="mi-actions">
                    <button type="submit">เข้าสู่ระบบ</button>
                    <a class="button" href="<?= $base ?>/account/register">ยังไม่มีบัญชี สมัครสมาชิก</a>
                </div>
            </form>
        <?php endif; ?>
        <?php if ($providers): ?>
            <form class="card mi-filter-card" method="post" action="<?= $base ?>/account/login">
                <input type="hidden" name="_token" value="<?= \App\Core\Csrf::token() ?>">
                <h2 class="h5">หรือเข้าสู่ระบบด้วยบัญชีอื่น</h2>
                <ul>
                    <li>ชื่อที่แสดงและอีเมลที่ผู้ให้บริการยืนยันแล้ว เพื่อระบุบัญชีของคุณ</li>
                    <li>ชุดประกอบคอมที่คุณบันทึก และประกาศหรือรายงานที่คุณส่งเอง</li>
                    <li>เราไม่เก็บรหัสผ่านของบัญชีภายนอก ไม่เก็บรูปโปรไฟล์ ไม่โพสต์อะไรแทนคุณ และคุณลบบัญชีได้เองทุกเมื่อ</li>
                </ul>
                <label class="d-flex align-items-start mb-3"><input type="checkbox" name="consent" value="1" required class="mr-2 mt-1"> <span>ฉันยอมรับการเก็บและใช้ข้อมูลตามที่ระบุด้านบน <a href="<?= $base ?>/privacy" target="_blank" rel="noopener">นโยบายความเป็นส่วนตัว</a> และ <a href="<?= $base ?>/terms" target="_blank" rel="noopener">ข้อกำหนดการใช้งาน</a></span></label>
                <div class="mi-actions">
                    <?php foreach ($providers as $key => $p): ?>
                        <button type="submit" name="provider" value="<?= htmlspecialchars($key) ?>">เข้าสู่ระบบด้วย <?= htmlspecialchars($p->label()) ?></button>
                    <?php endforeach; ?>
                </div>
            </form>
        <?php endif; ?>
    <?php endif; ?>
</section>
