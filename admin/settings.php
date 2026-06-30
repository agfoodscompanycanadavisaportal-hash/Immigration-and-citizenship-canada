<?php
/**
 * IRCC Admin - Site Settings Manager
 */

$adminPageTitle  = 'Settings';
$adminActivePage = 'Settings';

require_once __DIR__ . '/includes/admin_header.php';

$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['_action'] ?? '') === 'save') {
    $settings = db_read('site_settings');
    foreach ($_POST['settings'] as $key => $value) {
        $found = false;
        foreach ($settings as &$s) {
            if ($s['setting_key'] === $key) {
                $s['setting_value'] = trim($value);
                $found = true;
                break;
            }
        }
        unset($s);
        if (!$found) {
            $settings[] = ['id' => uniqid(), 'setting_key' => $key, 'setting_value' => trim($value)];
        }
    }
    db_write('site_settings', $settings);
    $msg = 'Settings saved successfully.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['_action'] ?? '') === 'update_security') {
    $newEmail = trim($_POST['new_email'] ?? '');
    $newPass = $_POST['new_password'] ?? '';
    
    $users = db_read('users');
    $adminId = $adminSession['user_id'];
    
    $updated = false;
    foreach ($users as &$u) {
        if ($u['id'] === $adminId) {
            if ($newEmail && filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
                $u['email'] = strtolower($newEmail);
                $updated = true;
            }
            if ($newPass && strlen($newPass) >= 6) {
                $u['password'] = password_hash($newPass, PASSWORD_DEFAULT);
                $updated = true;
            }
            break;
        }
    }
    unset($u);
    
    if ($updated) {
        db_write('users', $users);
        $msg = 'Admin credentials updated successfully.';
    } else {
        $msg = 'No valid changes provided or password too short (min 6 chars).';
    }
}

$settings = db_read('site_settings');
$settingsMap = [];
foreach ($settings as $s) $settingsMap[$s['setting_key']] = $s['setting_value'];

$fields = [
    'site_brand_name'     => ['label' => 'Brand Name', 'type' => 'text', 'placeholder' => 'Immigration Canada'],
    'site_brand_sub_text' => ['label' => 'Brand Subtitle', 'type' => 'text', 'placeholder' => 'Immigration, Refugees and Citizenship'],
    'site_logo_url'       => ['label' => 'Logo Filename (in /api/uploads/)', 'type' => 'text', 'placeholder' => 'logo.png'],
    'admin_email'         => ['label' => 'Admin Contact Email', 'type' => 'email', 'placeholder' => 'admin@ircc.ca'],
    'contact_phone'       => ['label' => 'Contact Phone Number', 'type' => 'text', 'placeholder' => '+1-613-944-4000'],
];
?>

<?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>

<div class="page-header"><h1>Site Settings</h1></div>

<div class="card" style="max-width:640px;">
  <h2 style="font-size:1.05rem;font-weight:700;margin-bottom:16px;">General Details</h2>
  <form method="POST">
    <input type="hidden" name="_action" value="save">
    <?php foreach ($fields as $key => $f): ?>
    <div class="form-group">
      <label><?= htmlspecialchars($f['label']) ?></label>
      <input type="<?= $f['type'] ?>" name="settings[<?= $key ?>]"
             value="<?= htmlspecialchars($settingsMap[$key] ?? '') ?>"
             placeholder="<?= htmlspecialchars($f['placeholder']) ?>">
    </div>
    <?php endforeach; ?>
    <button type="submit" class="btn btn-primary">Save Settings</button>
  </form>
</div>

<div class="card" style="max-width:640px;margin-top:24px;">
  <h2 style="font-size:1.05rem;font-weight:700;margin-bottom:16px;">Security: Change Admin Credentials</h2>
  <form method="POST">
    <input type="hidden" name="_action" value="update_security">
    <div class="form-group">
      <label>New Email (Username)</label>
      <input type="email" name="new_email" placeholder="Leave blank to keep current">
    </div>
    <div class="form-group">
      <label>New Password</label>
      <input type="password" name="new_password" placeholder="Leave blank to keep current (min 6 chars)">
    </div>
    <button type="submit" class="btn btn-dark">Update Credentials</button>
  </form>
</div>

<!-- Raw Settings Table -->
<div class="card overflow-auto" style="margin-top:24px;">
  <h2 style="font-size:0.9rem;font-weight:700;color:#0f172a;margin-bottom:14px;">All Settings (Raw View)</h2>
  <table>
    <thead><tr><th>Key</th><th>Value</th></tr></thead>
    <tbody>
      <?php foreach ($settings as $s): ?>
      <tr>
        <td><code><?= htmlspecialchars($s['setting_key'] ?? '') ?></code></td>
        <td><?= htmlspecialchars($s['setting_value'] ?? '') ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
