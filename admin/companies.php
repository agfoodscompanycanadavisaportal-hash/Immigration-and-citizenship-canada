<?php
/**
 * IRCC Admin - Companies Manager (Full CRUD)
 */

$adminPageTitle  = 'Companies';
$adminActivePage = 'Companies';

require_once __DIR__ . '/includes/admin_header.php';

$msg     = '';
$msgType = 'success';
$action  = $_GET['action'] ?? 'list';
$editId  = $_GET['id'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postAction = $_POST['_action'] ?? '';

    if ($postAction === 'create' || $postAction === 'update') {
        $data = [
            'name'        => trim($_POST['name'] ?? ''),
            'abn_number'  => trim($_POST['abn_number'] ?? ''),
            'address'     => trim($_POST['address'] ?? ''),
            'city'        => trim($_POST['city'] ?? ''),
            'province'    => trim($_POST['province'] ?? ''),
            'postal_code' => trim($_POST['postal_code'] ?? ''),
            'website'     => trim($_POST['website'] ?? ''),
            'industry'    => trim($_POST['industry'] ?? ''),
            'is_verified' => isset($_POST['is_verified']),
        ];
        if (!$data['name']) {
            $msg = 'Company name is required.'; $msgType = 'error';
        } else {
            if ($postAction === 'create') {
                $data['id'] = 'comp-' . uniqid();
                db_insert('companies', $data);
                $msg = 'Company added.';
            } else {
                db_update('companies', ['id' => $_POST['edit_id']], $data);
                $msg = 'Company updated.';
            }
            $action = 'list';
        }
    } elseif ($postAction === 'delete') {
        db_delete('companies', ['id' => $_POST['del_id']]);
        $msg = 'Company deleted.';
        $action = 'list';
    }
}

$companies = db_read('companies');
$editItem  = null;
if ($action === 'edit' && $editId) $editItem = db_find('companies', ['id' => $editId]);
?>

<?php if ($msg): ?>
  <div class="alert alert-<?= $msgType === 'error' ? 'error' : 'success' ?>"><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>

<?php if ($action === 'add' || $action === 'edit'): ?>
<div class="page-header">
  <h1><?= $action === 'add' ? 'Add Company' : 'Edit Company' ?></h1>
  <a href="/admin/companies.php" class="btn btn-secondary">← Back</a>
</div>
<div class="card">
  <form method="POST">
    <input type="hidden" name="_action" value="<?= $action === 'add' ? 'create' : 'update' ?>">
    <?php if ($editItem): ?><input type="hidden" name="edit_id" value="<?= htmlspecialchars($editItem['id']) ?>"><?php endif; ?>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
      <div class="form-group" style="grid-column:span 2">
        <label>Company Name *</label>
        <input type="text" name="name" required value="<?= htmlspecialchars($editItem['name'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label>Business Number (ABN/BN)</label>
        <input type="text" name="abn_number" value="<?= htmlspecialchars($editItem['abn_number'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label>Industry</label>
        <input type="text" name="industry" placeholder="e.g. Technology" value="<?= htmlspecialchars($editItem['industry'] ?? '') ?>">
      </div>
      <div class="form-group" style="grid-column:span 2">
        <label>Street Address</label>
        <input type="text" name="address" value="<?= htmlspecialchars($editItem['address'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label>City</label>
        <input type="text" name="city" value="<?= htmlspecialchars($editItem['city'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label>Province</label>
        <select name="province">
          <?php foreach (['Ontario','Quebec','British Columbia','Alberta','Manitoba','Saskatchewan','Nova Scotia','New Brunswick','Newfoundland and Labrador','Prince Edward Island','Northwest Territories','Nunavut','Yukon'] as $prov): ?>
            <option value="<?= $prov ?>" <?= ($editItem['province'] ?? '') === $prov ? 'selected' : '' ?>><?= $prov ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Postal Code</label>
        <input type="text" name="postal_code" value="<?= htmlspecialchars($editItem['postal_code'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label>Website URL</label>
        <input type="url" name="website" value="<?= htmlspecialchars($editItem['website'] ?? '') ?>">
      </div>
    </div>
    <div class="form-group">
      <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
        <input type="checkbox" name="is_verified" <?= !empty($editItem['is_verified']) ? 'checked' : '' ?>>
        <span>Mark as IRCC Verified Sponsor</span>
      </label>
    </div>
    <div style="display:flex;gap:10px;margin-top:8px;">
      <button type="submit" class="btn btn-primary"><?= $action === 'add' ? 'Add Company' : 'Save Changes' ?></button>
      <a href="/admin/companies.php" class="btn btn-secondary">Cancel</a>
    </div>
  </form>
</div>

<?php else: ?>
<div class="page-header">
  <h1>Sponsor Companies</h1>
  <a href="/admin/companies.php?action=add" class="btn btn-primary">+ Add Company</a>
</div>
<div class="card overflow-auto">
  <table>
    <thead><tr><th>Company Name</th><th>City</th><th>Province</th><th>Industry</th><th>BN Number</th><th>Verified</th><th>Actions</th></tr></thead>
    <tbody>
      <?php if (empty($companies)): ?>
        <tr><td colspan="7" style="text-align:center;color:#94a3b8;padding:24px;">No companies found.</td></tr>
      <?php endif; ?>
      <?php foreach ($companies as $c): ?>
      <tr>
        <td><strong><?= htmlspecialchars($c['name'] ?? '') ?></strong></td>
        <td><?= htmlspecialchars($c['city'] ?? '—') ?></td>
        <td><?= htmlspecialchars($c['province'] ?? '—') ?></td>
        <td><?= htmlspecialchars($c['industry'] ?? '—') ?></td>
        <td><code><?= htmlspecialchars($c['abn_number'] ?? '—') ?></code></td>
        <td><?= !empty($c['is_verified']) ? '<span class="badge badge-green">Verified</span>' : '<span class="badge badge-gray">Unverified</span>' ?></td>
        <td style="white-space:nowrap;">
          <a href="/admin/companies.php?action=edit&id=<?= urlencode($c['id']) ?>" class="btn btn-secondary btn-sm">Edit</a>
          <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this company?')">
            <input type="hidden" name="_action" value="delete">
            <input type="hidden" name="del_id" value="<?= htmlspecialchars($c['id']) ?>">
            <button class="btn btn-danger btn-sm">Delete</button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
