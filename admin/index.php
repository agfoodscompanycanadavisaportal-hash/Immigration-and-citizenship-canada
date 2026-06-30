<?php

/**
 * IRCC Admin Panel - Dashboard
 * Shows all record counts directly from db.json — no gov_datastore dependency.
 */

$adminPageTitle  = 'Dashboard';
$adminActivePage = 'Dashboard';

require_once __DIR__ . '/includes/admin_header.php';

// ── Load all stats from db.json ─────────────────────────────────────────────
$users            = users_read();
$visa_records     = db_read('visa_records');
$lmia_records     = db_read('lmia_records');
$wp_records       = db_read('work_permit_records');
$job_offers       = db_read('job_offer_letters');
$biometrics       = db_read('biometric_records');
$recruitment      = db_read('recruitment_records');
$applications     = db_read('applications');
$companies        = db_read('companies');

$pending_users = array_filter($users, function($u) { return ($u['status'] ?? '') === 'pending'; });
$pending_apps  = count(array_filter($applications, function($a) { return ($a['status'] ?? '') === 'In Progress'; }));
?>

<style>
.stat-card-link {
    text-decoration: none;
    display: block;
    border-radius: 16px;
    background: #fff;
    border: 1px solid #e2e8f0;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
    padding: 24px;
    transition: transform 0.2s, box-shadow 0.2s, border-color 0.2s;
}
.stat-card-link:hover {
    transform: translateY(-4px);
    box-shadow: 0 10px 20px rgba(0,0,0,0.1);
    border-color: #cbd5e1;
}
.stat-icon-circle { width: 48px; height: 48px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.4rem; margin-bottom: 16px; }
.stat-lbl { font-weight: 700; color: #64748b; text-transform: uppercase; font-size: 0.72rem; letter-spacing: 0.06em; }
.stat-val { font-size: 2.6rem; font-weight: 900; margin: 8px 0 4px; color: #0f172a; line-height: 1; }
.stat-sub { font-size: 0.8rem; color: #94a3b8; font-weight: 600; }
</style>

<!-- Header Banner -->
<div style="background: linear-gradient(135deg, #26374a 0%, #1a2531 100%); color:#fff; padding:48px 40px; border-radius:20px; margin-bottom:36px; position:relative; overflow:hidden; box-shadow:0 16px 40px rgba(0,0,0,0.12);">
    <div style="position:absolute;top:-40px;right:-40px;width:180px;height:180px;background:rgba(255,255,255,0.03);border-radius:50%;"></div>
    <div style="font-size:0.75rem;text-transform:uppercase;font-weight:800;letter-spacing:0.15em;opacity:0.7;margin-bottom:12px;">IRCC Admin Panel</div>
    <h1 style="font-size:2.4rem;font-weight:900;margin:0;letter-spacing:-0.03em;">Command Center</h1>
    <p style="margin-top:12px;opacity:0.75;font-size:1rem;max-width:500px;line-height:1.6;">Real-time overview of all immigration records, portals, and system status.</p>
    <div style="margin-top:24px;font-size:0.8rem;opacity:0.6;">Last refreshed: <?= date('F j, Y — H:i T') ?></div>
</div>

<!-- Stats Grid -->
<div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(200px,1fr)); gap:20px; margin-bottom:36px;">

  <a href="/admin/user-list.php" class="stat-card-link">
    <div class="stat-icon-circle" style="background:#eff6ff;">👤</div>
    <div class="stat-lbl">Registered Users</div>
    <div class="stat-val" style="color:#2563eb;"><?= count($users) ?></div>
    <div class="stat-sub"><?= count($pending_users) ?> pending approval</div>
  </a>

  <a href="/admin/applications.php" class="stat-card-link">
    <div class="stat-icon-circle" style="background:#fef2f2;">📋</div>
    <div class="stat-lbl">Applications</div>
    <div class="stat-val" style="color:#c8102e;"><?= count($applications) ?></div>
    <div class="stat-sub"><?= $pending_apps ?> in progress</div>
  </a>

  <a href="/admin/visa-records.php" class="stat-card-link">
    <div class="stat-icon-circle" style="background:#f0fdf4;">🛂</div>
    <div class="stat-lbl">Visa Entries</div>
    <div class="stat-val" style="color:#16a34a;"><?= count($visa_records) ?></div>
    <div class="stat-sub">Visa Records entered</div>
  </a>

  <a href="/admin/lmia-records.php" class="stat-card-link">
    <div class="stat-icon-circle" style="background:#fefce8;">💼</div>
    <div class="stat-lbl">LMIA Records</div>
    <div class="stat-val" style="color:#ca8a04;"><?= count($lmia_records) ?></div>
    <div class="stat-sub">LMIA entries</div>
  </a>

  <a href="/admin/work-permit-records.php" class="stat-card-link">
    <div class="stat-icon-circle" style="background:#f0fdf4;">🛠</div>
    <div class="stat-lbl">Work Permits</div>
    <div class="stat-val" style="color:#15803d;"><?= count($wp_records) ?></div>
    <div class="stat-sub">Work permit records</div>
  </a>

  <a href="/admin/job-offers.php" class="stat-card-link">
    <div class="stat-icon-circle" style="background:#faf5ff;">📄</div>
    <div class="stat-lbl">Job Offer Letters</div>
    <div class="stat-val" style="color:#9333ea;"><?= count($job_offers) ?></div>
    <div class="stat-sub">Job offer entries</div>
  </a>

  <a href="/admin/biometric-records.php" class="stat-card-link">
    <div class="stat-icon-circle" style="background:#ecfeff;">🔍</div>
    <div class="stat-lbl">Biometrics</div>
    <div class="stat-val" style="color:#0891b2;"><?= count($biometrics) ?></div>
    <div class="stat-sub">Biometric records</div>
  </a>

  <a href="/admin/recruitment-records.php" class="stat-card-link">
    <div class="stat-icon-circle" style="background:#f8fafc;">🤝</div>
    <div class="stat-lbl">Recruitment</div>
    <div class="stat-val" style="color:#475569;"><?= count($recruitment) ?></div>
    <div class="stat-sub">Recruitment records</div>
  </a>

</div>

<!-- Two-column: Recent Applications + Quick Actions -->
<div style="display:grid; grid-template-columns: 2fr 1fr; gap:28px; margin-bottom:36px;">

  <!-- Recent Applications -->
  <div class="card" style="padding:0; overflow:hidden; border-radius:16px;">
    <div style="padding:20px 28px; background:#f8fafc; border-bottom:1px solid #e2e8f0; display:flex; justify-content:space-between; align-items:center;">
      <h3 style="font-size:1rem; font-weight:800; color:#0f172a; margin:0;">Recent Applications</h3>
      <a href="/admin/applications.php" class="btn btn-secondary btn-sm" style="background:#fff;">View All</a>
    </div>
    <div>
      <?php if (empty($applications)): ?>
        <div style="text-align:center; padding:60px 0;">
          <div style="font-size:3rem; margin-bottom:16px; opacity:0.15;">📂</div>
          <p style="color:#94a3b8; font-weight:600; font-size:0.9rem;">No applications found.</p>
        </div>
      <?php else: ?>
        <table style="width:100%; border-collapse:collapse;">
          <thead>
            <tr style="text-align:left; background:#fff;">
              <th style="padding:14px 28px; font-size:0.68rem; text-transform:uppercase; color:#94a3b8; border-bottom:1px solid #f1f5f9;">App ID</th>
              <th style="padding:14px 28px; font-size:0.68rem; text-transform:uppercase; color:#94a3b8; border-bottom:1px solid #f1f5f9;">Client</th>
              <th style="padding:14px 28px; font-size:0.68rem; text-transform:uppercase; color:#94a3b8; border-bottom:1px solid #f1f5f9;">Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach (array_slice(array_reverse($applications), 0, 8) as $app): ?>
              <tr style="border-bottom:1px solid #f8fafc;">
                <td style="padding:16px 28px; font-family:monospace; font-weight:700; font-size:0.83rem; color:#0f172a;"><?= htmlspecialchars($app['app_id'] ?? $app['id'] ?? '—') ?></td>
                <td style="padding:16px 28px; font-size:0.85rem; color:#374151;"><?= htmlspecialchars($app['client_id'] ?? $app['full_name'] ?? '—') ?></td>
                <td style="padding:16px 28px;">
                  <?php $st = $app['status'] ?? 'Pending';
                    $bc = 'badge-yellow';
                    if (in_array($st, ['Approved', 'Verified', 'In Effect'])) $bc = 'badge-green';
                    elseif (in_array($st, ['Refused', 'Rejected', 'Expired'])) $bc = 'badge-red';
                  ?>
                  <span class="badge <?= $bc ?>"><?= htmlspecialchars($st) ?></span>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>
  </div>

  <!-- Quick Actions Panel -->
  <div style="display:flex; flex-direction:column; gap:20px;">

    <?php if (count($pending_users) > 0): ?>
    <div style="background:#fefce8; border:1px solid #fde047; border-radius:16px; padding:20px;">
      <div style="display:flex; align-items:center; gap:10px; margin-bottom:10px;">
        <span style="font-size:1.4rem;">⚠️</span>
        <strong style="color:#854d0e;">Pending User Approvals</strong>
      </div>
      <p style="font-size:0.85rem; color:#92400e; margin-bottom:12px;"><?= count($pending_users) ?> new registration(s) awaiting review.</p>
      <a href="/admin/user-list.php" class="btn btn-primary btn-sm">Review Now</a>
    </div>
    <?php endif; ?>

    <div class="card" style="border-radius:16px; padding:24px;">
      <h3 style="font-size:0.95rem; font-weight:800; margin-bottom:18px; color:#0f172a;">Quick Entry</h3>
      <div style="display:grid; gap:10px;">
        <a href="/admin/lmia-records.php?action=add" class="btn btn-secondary" style="text-align:left; display:flex; align-items:center; gap:10px; border-radius:10px; padding:12px;">
          <span>💼</span> Add LMIA Record
        </a>
        <a href="/admin/visa-records.php?action=add" class="btn btn-secondary" style="text-align:left; display:flex; align-items:center; gap:10px; border-radius:10px; padding:12px;">
          <span>🛂</span> Add Visa Record
        </a>
        <a href="/admin/job-offers.php?action=add" class="btn btn-secondary" style="text-align:left; display:flex; align-items:center; gap:10px; border-radius:10px; padding:12px;">
          <span>📄</span> Add Job Offer
        </a>
        <a href="/admin/work-permit-records.php?action=add" class="btn btn-secondary" style="text-align:left; display:flex; align-items:center; gap:10px; border-radius:10px; padding:12px;">
          <span>🛠</span> Add Work Permit
        </a>
        <a href="/admin/biometric-records.php?action=add" class="btn btn-secondary" style="text-align:left; display:flex; align-items:center; gap:10px; border-radius:10px; padding:12px;">
          <span>🔍</span> Add Biometric Record
        </a>
        <a href="/admin/recruitment-records.php?action=add" class="btn btn-secondary" style="text-align:left; display:flex; align-items:center; gap:10px; border-radius:10px; padding:12px;">
          <span>🤝</span> Add Recruitment Record
        </a>
        <a href="/admin/user-add.php" class="btn btn-primary" style="text-align:left; display:flex; align-items:center; gap:10px; border-radius:10px; padding:12px;">
          <span>👤</span> Add New User
        </a>
      </div>
    </div>

    <div class="card" style="border-radius:16px; padding:24px; background:#f8fafc; border:1px dashed #cbd5e1;">
      <h3 style="font-size:0.9rem; font-weight:800; margin-bottom:10px;">System Info</h3>
      <div style="font-family:monospace; font-size:0.72rem; color:#64748b; line-height:1.8;">
        [<?= date('H:i') ?>] System OK<br>
        [<?= date('H:i') ?>] DB: db.json Active<br>
        [<?= date('H:i') ?>] PHP <?= phpversion() ?>
      </div>
    </div>

  </div>
</div>

<style>
@media (max-width: 1024px) {
    div[style*="grid-template-columns: 2fr 1fr"] {
        grid-template-columns: 1fr !important;
    }
}
</style>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>