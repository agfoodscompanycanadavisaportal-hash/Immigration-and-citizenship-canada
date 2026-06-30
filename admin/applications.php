<?php
/**
 * IRCC Admin - Applications Manager
 * View all applications and update their status.
 */

$adminPageTitle  = 'Applications';
$adminActivePage = 'Applications';

require_once __DIR__ . '/includes/admin_header.php';

$msg = '';
$visaCategories = db_read('visa_categories');
$catMap = [];
foreach ($visaCategories as $vc) $catMap[$vc['id']] = $vc['name'];

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['_action'] ?? '') === 'status') {
    db_update('applications', ['id' => $_POST['item_id']], ['status' => $_POST['new_status']]);
    
    // ─── INTEGRATION WITH GOV_DATASTORE ────────────────────────────────
    $app = db_find('applications', ['id' => $_POST['item_id']]);
    if ($app) {
        $identifier = $app['passport_number'] ?? $app['email'] ?? $app['id'];
        GovDataStore::add_timeline_event(
            $identifier,
            'Application Status Updated',
            'Your application status has been updated to: ' . $_POST['new_status'],
            $_POST['new_status']
        );
    }
    // ──────────────────────────────────────────────────────────────────
    
    $msg = 'Application status updated.';
}

// Handle delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['_action'] ?? '') === 'delete') {
    db_delete('applications', ['id' => $_POST['del_id']]);
    $msg = 'Application deleted.';
}

$applications = db_read('applications');
usort($applications, function($a, $b) { return strcmp($b['created_at'] ?? '', $a['created_at'] ?? ''); });

// Filter
$filterStatus = $_GET['status'] ?? '';
if ($filterStatus) {
    $applications = array_values(array_filter($applications, function($a) use ($filterStatus) { return ($a['status'] ?? '') === $filterStatus; }));
}

// Detail view
$detailId   = $_GET['id'] ?? '';
$detailItem = $detailId ? db_find('applications', ['id' => $detailId]) : null;
?>

<?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>

<?php if ($detailItem): ?>
<!-- DETAIL VIEW -->
<div class="page-header">
  <h1>Application Detail</h1>
  <a href="/admin/applications.php" class="btn btn-secondary">← Back to List</a>
</div>
<div class="card" style="max-width:640px;">
  <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:24px;">
    <?php
    $fields = [
      'Reference ID' => $detailItem['id'],
      'First Name'   => $detailItem['first_name'] ?? '—',
      'Last Name'    => $detailItem['last_name'] ?? '—',
      'Email'        => $detailItem['email'] ?? '—',
      'Date of Birth'=> $detailItem['date_of_birth'] ?? '—',
      'Nationality'  => $detailItem['nationality'] ?? '—',
      'Passport No.' => $detailItem['passport_number'] ?? '—',
      'Program'      => $catMap[$detailItem['category_id'] ?? ''] ?? '—',
      'Submitted'    => $detailItem['created_at'] ?? '—',
      'Status'       => $detailItem['status'] ?? '—',
    ];
    foreach ($fields as $label => $val): ?>
    <div>
      <div style="font-size:0.72rem;color:#64748b;font-weight:600;text-transform:uppercase;letter-spacing:.04em;margin-bottom:4px;"><?= $label ?></div>
      <div style="font-size:0.92rem;color:#0f172a;font-weight:500;"><?= htmlspecialchars($val) ?></div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php if (!empty($detailItem['purpose'])): ?>
  <div style="margin-bottom:24px;">
    <div style="font-size:0.72rem;color:#64748b;font-weight:600;text-transform:uppercase;margin-bottom:6px;">Purpose</div>
    <p style="font-size:0.9rem;color:#374151;line-height:1.6;background:#f8fafc;padding:12px;border-radius:8px;"><?= htmlspecialchars($detailItem['purpose']) ?></p>
  </div>
  <?php endif; ?>

  <form method="POST" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
    <input type="hidden" name="_action" value="status">
    <input type="hidden" name="item_id" value="<?= htmlspecialchars($detailItem['id']) ?>">
    <select name="new_status" style="padding:8px 12px;border:1px solid #e2e8f0;border-radius:7px;font-size:0.88rem;">
      <?php foreach (['Pending','Under Review','Approved','Rejected'] as $s): ?>
        <option value="<?= $s ?>" <?= ($detailItem['status'] ?? '') === $s ? 'selected' : '' ?>><?= $s ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-primary">Update Status</button>
    <a href="/admin/applications.php" class="btn btn-secondary">Cancel</a>
  </form>
</div>

<?php else: ?>
<!-- LIST VIEW -->
<div class="page-header">
  <h1>Applications</h1>
  <div style="display:flex;gap:8px;flex-wrap:wrap;">
    <?php foreach (['', 'Pending', 'Under Review', 'Approved', 'Rejected'] as $s): ?>
      <a href="/admin/applications.php<?= $s ? '?status=' . urlencode($s) : '' ?>"
         class="btn <?= $filterStatus === $s ? 'btn-dark' : 'btn-secondary' ?> btn-sm"><?= $s ?: 'All' ?></a>
    <?php endforeach; ?>
  </div>
</div>
<div class="card overflow-auto">
  <table>
    <thead><tr><th>Ref ID</th><th>Applicant</th><th>Email</th><th>Program</th><th>Nationality</th><th>Submitted</th><th>Status</th><th>Action</th></tr></thead>
    <tbody>
      <?php if (empty($applications)): ?>
        <tr><td colspan="8" style="text-align:center;color:#94a3b8;padding:24px;">No applications found<?= $filterStatus ? " with status \"$filterStatus\"" : '' ?>.</td></tr>
      <?php endif; ?>
      <?php foreach ($applications as $app): ?>
      <tr>
        <td><code><?= htmlspecialchars($app['id']) ?></code></td>
        <td><?= htmlspecialchars(($app['first_name'] ?? '') . ' ' . ($app['last_name'] ?? '')) ?></td>
        <td style="color:#64748b;"><?= htmlspecialchars($app['email'] ?? '—') ?></td>
        <td><?= htmlspecialchars($catMap[$app['category_id'] ?? ''] ?? '—') ?></td>
        <td><?= htmlspecialchars($app['nationality'] ?? '—') ?></td>
        <td style="color:#64748b;"><?= htmlspecialchars(substr($app['created_at'] ?? '', 0, 10)) ?></td>
        <td>
          <?php $s = $app['status'] ?? 'Pending'; $bc='badge-yellow'; if($s==='Approved') $bc='badge-green'; elseif($s==='Rejected') $bc='badge-red'; elseif($s==='Under Review') $bc='badge-blue'; ?>
          <span class="badge <?= $bc ?>"><?= htmlspecialchars($s) ?></span>
        </td>
        <td style="white-space:nowrap;">
          <a href="/admin/applications.php?id=<?= urlencode($app['id']) ?>" class="btn btn-secondary btn-sm">Review</a>
          <form method="POST" style="display:inline;" onsubmit="return confirm('Delete application?')">
            <input type="hidden" name="_action" value="delete">
            <input type="hidden" name="del_id" value="<?= htmlspecialchars($app['id']) ?>">
            <button class="btn btn-danger btn-sm">Del</button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
