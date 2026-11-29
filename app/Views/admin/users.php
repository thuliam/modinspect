<?php $token = htmlspecialchars(\App\Core\Csrf::token()); ?>
<?= mi_page_header($base, ['System', 'Users'], htmlspecialchars(t('v.users')), htmlspecialchars(t('v.create_accounts_change_roles_disable')), mi_modal_button('user-add-modal', htmlspecialchars(t('v.add_user')))) ?>

<?= mi_modal_open('user-add-modal', htmlspecialchars(t('v.add_user')), 'action="' . $base . '/admin/users/action" autocomplete="off"') ?>
    <input type="hidden" name="_token" value="<?= $token ?>">
    <input type="hidden" name="action" value="create">
        <div class="form-row">
            <div class="form-group col-md-6"><label><?= htmlspecialchars(t('v.name')) ?><input<?= mi_eg(t('ph.person_name')) ?> class="form-control" name="name" maxlength="120"></label></div>
            <div class="form-group col-md-6"><label><?= htmlspecialchars(t('v.email')) ?><?= mi_req() ?><input<?= mi_eg('name@example.com') ?> class="form-control" type="email" name="email" maxlength="190" required></label></div>
            <div class="form-group col-md-6"><label><?= htmlspecialchars(t('v.password_12_characters')) ?><?= mi_req() ?><input<?= mi_eg(t('ph.password')) ?> class="form-control" type="password" name="password" minlength="12" autocomplete="new-password" required></label></div>
            <div class="form-group col-md-6"><label><?= htmlspecialchars(t('v.role')) ?><select class="form-control" name="role"><?php foreach ($roles as $r): ?><option value="<?= $r ?>"><?= $r ?></option><?php endforeach; ?></select></label></div>
        </div>
        <small class="text-muted"><?= htmlspecialchars(t('v.admin_everything_reviewer_review_and')) ?></small>
<?= mi_modal_close('<button class="btn btn-primary" type="submit">' . htmlspecialchars(t('v.add')) . '</button>') ?>

<div class="card mi-admin-card mi-table-card">
    <div class="card-header"><h2><?= htmlspecialchars(t('v.accounts')) ?></h2></div>
    <div class="table-responsive">
        <table class="table table-hover mi-admin-table mb-0">
            <thead><tr><th><?= htmlspecialchars(t('v.name_email')) ?></th><th><?= htmlspecialchars(t('v.role')) ?></th><th><?= htmlspecialchars(t('v.status')) ?></th><th><?= htmlspecialchars(t('v.last_sign_in')) ?></th><th class="mi-th-widest"><?= htmlspecialchars(t('v.actions')) ?></th></tr></thead>
            <tbody>
            <?php $windows = ''; foreach ($users as $u): $self = (int) $u['id'] === $me; $uid = (int) $u['id']; ?>
                <tr>
                    <td><?= htmlspecialchars((string) $u['name']) ?><br><small class="text-muted"><?= htmlspecialchars((string) $u['email']) ?><?= $self ? ' · you' : '' ?></small></td>
                    <td><span class="badge badge-light"><?= htmlspecialchars((string) $u['role']) ?></span></td>
                    <td><?= (int) $u['is_active'] === 1 ? '<span class="badge badge-success">active</span>' : '<span class="badge badge-secondary">disabled</span>' ?></td>
                    <td><?= $u['last_login_at'] ? htmlspecialchars(substr((string) $u['last_login_at'], 0, 16)) : '<span class="text-muted">never</span>' ?></td>
                    <td>
                        <div class="mb-1">
                            <?php if ($self): ?><button class="btn btn-sm btn-outline-secondary mr-1" type="button" disabled><?= htmlspecialchars(t('v.set_role')) ?></button>
                            <?php else: ?><?= mi_modal_button('user-role-' . $uid, htmlspecialchars(t('v.set_role')), 'btn btn-sm btn-outline-secondary mr-1', '') ?><?php endif; ?>
                            <?= mi_modal_button('user-password-' . $uid, htmlspecialchars(t('v.set_password')), 'btn btn-sm btn-outline-secondary', '') ?>
                        </div>
                        <?php ob_start(); $who = htmlspecialchars((string) $u['email']); // this account's windows, printed after the table ?>
                        <?php if (!$self): ?>
                        <?= mi_modal_open('user-role-' . $uid, htmlspecialchars(t('v.set_role')) . ' · ' . $who, 'action="' . $base . '/admin/users/action"') ?>
                            <input type="hidden" name="_token" value="<?= $token ?>"><input type="hidden" name="user_id" value="<?= $uid ?>"><input type="hidden" name="action" value="role">
                            <label for="role-<?= $uid ?>"><?= htmlspecialchars(t('v.role')) ?></label>
                            <select id="role-<?= $uid ?>" class="form-control" name="role"><?php foreach ($roles as $r): ?><option value="<?= $r ?>" <?= $u['role'] === $r ? 'selected' : '' ?>><?= $r ?></option><?php endforeach; ?></select>
                        <?= mi_modal_close('<button class="btn btn-primary" type="submit">' . htmlspecialchars(t('v.set_role')) . '</button>') ?>
                        <?php endif; ?>
                        <?= mi_modal_open('user-password-' . $uid, htmlspecialchars(t('v.set_password')) . ' · ' . $who, 'action="' . $base . '/admin/users/action" autocomplete="off"') ?>
                            <input type="hidden" name="_token" value="<?= $token ?>"><input type="hidden" name="user_id" value="<?= $uid ?>"><input type="hidden" name="action" value="password">
                            <label for="password-<?= $uid ?>"><?= htmlspecialchars(t('v.new_password')) ?><?= mi_req() ?></label>
                            <input<?= mi_eg(t('ph.password')) ?> id="password-<?= $uid ?>" class="form-control" type="password" name="password" minlength="12" autocomplete="new-password" required>
                        <?= mi_modal_close('<button class="btn btn-primary" type="submit">' . htmlspecialchars(t('v.set_password')) . '</button>') ?>
                        <?php $windows .= ob_get_clean(); ?>
                        <form class="form-inline mb-1" method="post" action="<?= $base ?>/admin/users/capability">
                            <input type="hidden" name="_token" value="<?= $token ?>"><input type="hidden" name="user_id" value="<?= $uid ?>">
                            <?php $moderator = in_array('content_moderator', $u['capabilities'] ?? [], true); ?>
                            <input type="hidden" name="held" value="<?= $moderator ? '0' : '1' ?>">
                            <?php if ($moderator): ?><span class="badge badge-info mr-2"><?= htmlspecialchars(t('mod.moderator')) ?></span><?php endif; ?>
                            <button class="btn btn-sm btn-outline-secondary" type="submit"><?= htmlspecialchars(t($moderator ? 'mod.moderator_remove' : 'mod.moderator_add')) ?></button>
                        </form>
                        <form class="form-inline" method="post" action="<?= $base ?>/admin/users/action">
                            <input type="hidden" name="_token" value="<?= $token ?>"><input type="hidden" name="user_id" value="<?= $uid ?>">
                            <?php if ((int) $u['is_active'] === 1): ?>
                                <button class="btn btn-sm btn-outline-danger" type="submit" name="action" value="disable" <?= $self ? 'disabled' : '' ?>><?= htmlspecialchars(t('v.disable')) ?></button>
                            <?php else: ?>
                                <button class="btn btn-sm btn-outline-success" type="submit" name="action" value="enable"><?= htmlspecialchars(t('v.enable')) ?></button>
                            <?php endif; ?>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $windows ?? '' ?>
