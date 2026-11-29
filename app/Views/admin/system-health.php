<?php
/** LS-89 BE-3: @var list<array{code:string,status:string,detail:string}> $checks  @var list<array> $runs  @var bool $jobsTable */
$tone = ['ok' => 'badge-success', 'warn' => 'badge-warning', 'fail' => 'badge-danger', 'running' => 'badge-info', 'failed' => 'badge-danger'];
?>
<?= mi_page_header($base, ['System health'], htmlspecialchars(t('health.title')), htmlspecialchars(t('health.intro'))) ?>

<div class="card mi-admin-card mi-table-card mb-3">
    <div class="card-header"><h2><?= htmlspecialchars(t('health.checks')) ?></h2></div>
    <div class="table-responsive">
        <table class="table table-hover mi-admin-table mb-0">
            <thead><tr><th><?= htmlspecialchars(t('health.col.check')) ?></th><th><?= htmlspecialchars(t('health.col.state')) ?></th><th><?= htmlspecialchars(t('health.col.detail')) ?></th></tr></thead>
            <tbody>
            <?php foreach ($checks as $check): ?>
                <tr><td title="<?= htmlspecialchars($check['code']) ?>"><?= htmlspecialchars(\App\Services\Admin\AdminWords::healthCheck($check['code'])) ?></td><td><span class="badge <?= $tone[$check['status']] ?? 'badge-secondary' ?>"><?= htmlspecialchars(\App\Core\Lang::status($check['status'])) ?></span></td><td><?= htmlspecialchars(\App\Services\Admin\AdminWords::healthDetail($check['detail'])) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card mi-admin-card mi-table-card">
    <div class="card-header"><h2><?= htmlspecialchars(t('health.runs')) ?></h2></div>
    <?php if (!$jobsTable): ?>
        <div class="card-body"><div class="alert alert-warning mb-0"><?= htmlspecialchars(t('health.no_job_table')) ?> <code>php cli/migrate_pending.php</code></div></div>
    <?php else: ?>
    <div class="table-responsive">
        <table class="table table-hover mi-admin-table mb-0">
            <thead><tr><th><?= htmlspecialchars(t('health.col.job')) ?></th><th><?= htmlspecialchars(t('health.col.state')) ?></th><th><?= htmlspecialchars(t('health.col.started')) ?></th><th><?= htmlspecialchars(t('health.col.finished')) ?></th><th><?= htmlspecialchars(t('health.col.detail')) ?></th></tr></thead>
            <tbody>
            <?php if (!$runs): ?><tr><td colspan="5" class="text-muted"><?= htmlspecialchars(t('health.no_runs')) ?> <details class="mt-1"><summary><?= htmlspecialchars(t('misc.admin_command')) ?></summary><code>php cli/daily_jobs.php</code></details></td></tr><?php endif; ?>
            <?php foreach ($runs as $run): ?>
                <tr>
                    <td><?= htmlspecialchars(\App\Services\Admin\AdminWords::jobName((string)$run['job_name'])) ?></td>
                    <td><span class="badge <?= $tone[$run['status']] ?? 'badge-secondary' ?>"><?= htmlspecialchars(\App\Core\Lang::status((string)$run['status'])) ?></span></td>
                    <td><?= htmlspecialchars((string)$run['started_at']) ?></td>
                    <td><?= htmlspecialchars((string)($run['finished_at'] ?? '-')) ?></td>
                    <td class="text-break"><?php $note = trim((string)($run['error_code'] ?? '') . ' ' . (string)($run['summary'] ?? '')); if ($note !== ''): ?><details><summary><?= htmlspecialchars(t('tbl.open')) ?></summary><small><?= htmlspecialchars($note) ?></small></details><?php else: ?>-<?php endif; ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php // LS-93 C1: pages of the parts of the site that are switched off (left out of the menu)
global $config; $off = \App\Services\Admin\AdminMenu::switchedOff($config);
$offLabels = ['/admin/moderation' => 'nav.moderation_queue', '/admin/seller-listings' => 'nav.seller_listings', '/admin/seller-reports' => 'nav.seller_reports', '/admin/community-moderation' => 'nav.community_moderation', '/admin/community-reports' => 'nav.community_reports', '/admin/privacy-requests' => 'nav.privacy_requests', '/admin/legal-documents' => 'nav.legal_documents', '/admin/member-capabilities' => 'nav.member_capabilities'];
if ($off): ?>
<div class="card mi-admin-card mt-3">
    <div class="card-header"><h2><?= htmlspecialchars(t('health.off_h')) ?></h2></div>
    <div class="card-body">
        <p class="text-muted"><?= htmlspecialchars(t('health.off_note')) ?></p>
        <?php foreach ($off as $href): ?><a class="btn btn-sm btn-outline-secondary mr-2 mb-2" href="<?= $base . $href ?>"><?= htmlspecialchars(t($offLabels[$href])) ?></a><?php endforeach; ?>
    </div>
</div>
<?php endif; ?>
