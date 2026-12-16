<?php use App\Services\Catalog\GameFps; ?>
<?php ob_start(); ?><?= htmlspecialchars(t('v.game_fps')) ?><?php $dxT = ob_get_clean(); ob_start(); ?><?= htmlspecialchars(t('v.in_game_frame_rates_shown_on_cpu_and')) ?><?php $dxD = ob_get_clean(); $dxA = !empty($has_table) ? mi_modal_button('game-fps-modal', htmlspecialchars(t('v.add_or_update_a_result'))) : ''; ?>
<?= mi_page_header($base, ['Content'], $dxT, $dxD, $dxA) ?>

<?php if (!$has_table): ?>
<?= mi_not_ready('php cli/migrate.php database/migrations/031_game_fps_results.sql') ?>
<?php else: ?>
<?= mi_modal_open('game-fps-modal', htmlspecialchars(t('v.add_or_update_a_result')), 'action="' . $base . '/admin/game-fps/save"') ?>
    <input type="hidden" name="_token" value="<?= htmlspecialchars(\App\Core\Csrf::token()) ?>">
        <div class="form-row">
            <div class="form-group col-12"><label for="gf-product"><?= htmlspecialchars(t('v.cpu_gpu_model')) ?><?= mi_req() ?></label><select class="form-control" id="gf-product" name="product_id" required><option value=""><?= htmlspecialchars(t('v.choose_a_model')) ?></option><?php foreach ($products as $p): ?><option value="<?= (int) $p['id'] ?>"><?= htmlspecialchars((string) $p['full_name']) ?></option><?php endforeach; ?></select></div>
            <div class="form-group col-md-6"><label for="gf-game"><?= htmlspecialchars(t('v.game')) ?><?= mi_req() ?></label><select class="form-control" id="gf-game" name="game" required><?php foreach (GameFps::GAMES as $k => $l): ?><option value="<?= $k ?>"><?= htmlspecialchars($l) ?></option><?php endforeach; ?></select></div>
            <div class="form-group col-md-6"><label for="gf-res"><?= htmlspecialchars(t('v.resolution')) ?><?= mi_req() ?></label><select class="form-control" id="gf-res" name="resolution" required><?php foreach (GameFps::RESOLUTIONS as $k => $l): ?><option value="<?= $k ?>"><?= htmlspecialchars($l) ?></option><?php endforeach; ?></select></div>
        </div>
        <div class="form-row">
            <div class="form-group col-md-6"><label for="gf-q"><?= htmlspecialchars(t('v.quality_preset')) ?><?= mi_req() ?></label><input<?= mi_eg('High') ?> class="form-control" id="gf-q" name="quality" maxlength="30" required></div>
            <div class="form-group col-md-6"><label for="gf-avg"><?= htmlspecialchars(t('v.average_fps')) ?><?= mi_req() ?></label><input<?= mi_eg('144') ?> class="form-control" id="gf-avg" name="avg_fps" inputmode="decimal" required></div>
            <div class="form-group col-md-6"><label for="gf-low"><?= htmlspecialchars(t('v.1_low_fps_optional')) ?></label><input<?= mi_eg('98') ?> class="form-control" id="gf-low" name="low1_fps" inputmode="decimal"></div>
            <div class="form-group col-md-6"><label for="gf-date"><?= htmlspecialchars(t('v.tested_on_optional')) ?></label><input class="form-control" id="gf-date" type="date" name="tested_on"></div>
        </div>
        <div class="form-row">
            <div class="form-group col-md-6"><label for="gf-pair"><?= htmlspecialchars(t('v.paired_part_the_gpu_for_a_cpu_result')) ?><?= mi_req() ?></label><input<?= mi_eg('GeForce RTX 3060') ?> class="form-control" id="gf-pair" name="paired_part" maxlength="120" required></div>
            <div class="form-group col-md-6"><label for="gf-sponsor"><?= htmlspecialchars(t('v.sponsor_optional_shown_publicly')) ?></label><input<?= mi_eg(t('ph.sponsor')) ?> class="form-control" id="gf-sponsor" name="sponsor_name" maxlength="80"></div>
        </div>
        <div class="form-row">
            <div class="form-group col-md-4"><label for="gf-sn"><?= htmlspecialchars(t('v.source_name')) ?><?= mi_req() ?></label><input<?= mi_eg(t('ph.test_source')) ?> class="form-control" id="gf-sn" name="source_name" maxlength="80" required></div>
            <div class="form-group col-md-5"><label for="gf-su"><?= htmlspecialchars(t('v.source_url')) ?><?= mi_req() ?></label><input<?= mi_eg('https://review.example.com/test') ?> class="form-control" id="gf-su" type="url" name="source_url" maxlength="500" required></div>
            <div class="form-group col-md-3"><label for="gf-ln"><?= htmlspecialchars(t('v.licence_permission')) ?><?= mi_req() ?></label><input<?= mi_eg('CC BY 4.0') ?> class="form-control" id="gf-ln" name="license_note" maxlength="80" required></div>
        </div>
        <small class="form-text text-muted"><?= htmlspecialchars(t('misc.gf_bulk')) ?></small><?= mi_admin_command('php cli/game_fps_import.php --file=results.csv', 'php cli/game_fps_import.php --file=results.csv --apply') ?>
<?= mi_modal_close('<button class="btn btn-primary" type="submit">' . htmlspecialchars(t('v.save_result')) . '</button>') ?>

<div class="card mi-table-card">
    <div class="card-header"><h2><?= htmlspecialchars(t('v.latest_results')) ?><?= count($rows) ?>)</h2></div>
    <div class="table-responsive">
        <table class="table table-hover mi-admin-table mb-0">
            <thead><tr><th><?= htmlspecialchars(t('v.model')) ?></th><th><?= htmlspecialchars(t('v.game')) ?></th><th><?= htmlspecialchars(t('v.resolution')) ?></th><th><?= htmlspecialchars(t('v.avg_1_low')) ?></th><th><?= htmlspecialchars(t('v.paired_with')) ?></th><th><?= htmlspecialchars(t('v.source')) ?></th><th><?= htmlspecialchars(t('v.status')) ?></th><th><?= htmlspecialchars(t('v.action')) ?></th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td class="align-middle"><?= \App\Services\Admin\ProductThumb::named($base, $r, htmlspecialchars((string) $r['full_name'])) ?></td>
                    <td><?= htmlspecialchars(GameFps::GAMES[$r['game_key']] ?? (string) $r['game_key']) ?></td>
                    <td><?= htmlspecialchars((string) $r['resolution']) ?> · <?= htmlspecialchars((string) $r['quality']) ?></td>
                    <td><?= rtrim(rtrim(number_format((float) $r['avg_fps'], 1), '0'), '.') ?><?= $r['low1_fps'] !== null ? ' / ' . rtrim(rtrim(number_format((float) $r['low1_fps'], 1), '0'), '.') : '' ?></td>
                    <td><?= htmlspecialchars((string) $r['paired_part']) ?></td>
                    <td><a href="<?= htmlspecialchars((string) $r['source_url']) ?>" target="_blank" rel="noopener noreferrer"><?= htmlspecialchars((string) $r['source_name']) ?></a><?= $r['sponsor_name'] ? ' · ' . htmlspecialchars((string) $r['sponsor_name']) : '' ?></td>
                    <td class="align-middle"><?php $st = (string) ($r['status'] ?? 'pending'); $bc = $st === 'approved' ? 'success' : ($st === 'rejected' ? 'secondary' : 'warning'); $bl = $st === 'approved' ? t('v.approved') : ($st === 'rejected' ? t('v.reject') : t('v.pending')); ?><span class="badge badge-<?= $bc ?>"><?= htmlspecialchars($bl) ?></span></td>
                    <td class="align-middle"><?php if ($can_manage): ?><?php if ($st !== 'approved'): ?><form method="post" action="<?= $base ?>/admin/game-fps/status" class="d-inline mr-1"><input type="hidden" name="_token" value="<?= htmlspecialchars(\App\Core\Csrf::token()) ?>"><input type="hidden" name="result_id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="status" value="approved"><button class="btn btn-sm btn-outline-success" type="submit"><?= htmlspecialchars(t('v.approve')) ?></button></form><?php endif; ?><?php if ($st !== 'rejected'): ?><form method="post" action="<?= $base ?>/admin/game-fps/status" class="d-inline mr-1"><input type="hidden" name="_token" value="<?= htmlspecialchars(\App\Core\Csrf::token()) ?>"><input type="hidden" name="result_id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="status" value="rejected"><button class="btn btn-sm btn-outline-secondary" type="submit"><?= htmlspecialchars(t('v.reject')) ?></button></form><?php endif; ?><form method="post" action="<?= $base ?>/admin/game-fps/delete" class="d-inline"><input type="hidden" name="_token" value="<?= htmlspecialchars(\App\Core\Csrf::token()) ?>"><input type="hidden" name="result_id" value="<?= (int) $r['id'] ?>"><button class="btn btn-sm btn-outline-danger" type="submit"><?= htmlspecialchars(t('v.delete')) ?></button></form><?php endif; ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="8" class="text-muted"><?= htmlspecialchars(t('v.no_results_yet')) ?></td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>
