<?php
/**
 * IRCC Admin - Biometric Records Manager
 */
$adminPageTitle  = 'Biometric Records';
$adminActivePage = 'Biometric Records';
require_once __DIR__ . '/includes/admin_header.php';

$msg = '';
$action = $_GET['action'] ?? 'list';
$editId = $_GET['id'] ?? '';

function process_docs(): array {
  $docs = [];
  $allowed = ['application/pdf', 'image/jpeg', 'image/png'];
  $dir  = UPLOAD_PATH . 'biometric_records/';
  if (!is_dir($dir)) mkdir($dir, 0755, true);
  if (empty($_FILES['pdf_files']['name'][0])) return $docs;
  foreach ($_FILES['pdf_files']['name'] as $i => $name) {
    if ($_FILES['pdf_files']['error'][$i] !== UPLOAD_ERR_OK || !$name) continue;
    $fi = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($fi, $_FILES['pdf_files']['tmp_name'][$i]);
    finfo_close($fi);
    if (!in_array($mime, $allowed)) continue;
    $safe = time() . '_' . $i . '_' . preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $name);
    if (move_uploaded_file($_FILES['pdf_files']['tmp_name'][$i], $dir . $safe)) {
      $docs[] = [
        'id' => uniqid('doc_'), 
        'label' => trim($_POST['pdf_labels'][$i] ?? 'Document ' . ($i + 1)), 
        'filename' => $safe, 
        'url' => '/api/uploads/biometric_records/' . $safe, 
        'uploaded_at' => date('Y-m-d H:i:s')
      ];
    }
  }
  return $docs;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['_action'] ?? '';
    
    if ($act === 'create' || $act === 'update') {
        $data = [
            'uci'             => trim($_POST['uci'] ?? ''),
            'app_number'      => strtoupper(trim($_POST['app_number'] ?? '')),
            'full_name'       => trim($_POST['full_name'] ?? ''),
            'passport_number' => strtoupper(trim($_POST['passport_number'] ?? '')),
            'status'          => $_POST['status'] ?? 'Valid',
            'expiry_date'     => $_POST['expiry_date'] ?? '',
            'dob'             => $_POST['dob'] ?? '',
            'remarks'         => trim($_POST['remarks'] ?? ''),
        ];
        
        if ($data['uci'] && $data['full_name']) {
            $records = db_read('biometric_records');
            $newDocs = process_docs();
            if ($act === 'create') {
                $data['id'] = uniqid('bio_');
                $data['created_at'] = date('Y-m-d H:i:s');
                $data['documents'] = $newDocs;
                $records[] = $data;
                $msg = 'Biometric record created successfully.';
            } else {
                foreach ($records as &$r) {
                    if ($r['id'] === $_POST['edit_id']) {
                        $data['id'] = $r['id'];
                        $data['created_at'] = $r['created_at'];
                        $existingDocs = $r['documents'] ?? [];
                        $data['documents'] = array_merge($existingDocs, $newDocs);
                        $r = $data;
                        break;
                    }
                }
                unset($r);
                $msg = 'Biometric record updated successfully.';
            }
            db_write('biometric_records', $records);
            $action = 'list';
        } else {
            $msg = 'UCI and Full Name are required.';
        }
    } elseif ($act === 'delete') {
        $records = db_read('biometric_records');
        $records = array_values(array_filter($records, function($r) {
            return $r['id'] !== $_POST['del_id'];
        }));
        db_write('biometric_records', $records);
        $msg = 'Biometric record deleted.';
    } elseif ($act === 'delete_doc') {
        $records = db_read('biometric_records');
        $vid = $_POST['record_id'];
        $did = $_POST['doc_id'];
        foreach ($records as &$r) {
            if ($r['id'] === $vid) {
                if (isset($r['documents'])) {
                    $r['documents'] = array_values(array_filter($r['documents'], function($d) use ($did) {
                        if ($d['id'] === $did) {
                            $path = UPLOAD_PATH . 'biometric_records/' . $d['filename'];
                            if (file_exists($path)) unlink($path);
                            return false;
                        }
                        return true;
                    }));
                }
                break;
            }
        }
        unset($r);
        db_write('biometric_records', $records);
        $msg = 'Document deleted.';
        $action = 'edit';
        $editId = $vid;
    }
}

$records = db_read('biometric_records');
$editItem = null;
if ($action === 'edit' && $editId) {
    foreach ($records as $r) {
        if ($r['id'] === $editId) {
            $editItem = $r;
            break;
        }
    }
}
?>

<?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>

<?php if ($action === 'add' || $action === 'edit'): ?>
<div class="page-header">
  <h1><?= $action === 'add' ? 'Add Biometric Record' : 'Edit Biometric Record' ?></h1>
  <a href="biometric-records.php" class="btn btn-secondary">Back to List</a>
</div>

<style>
.canada-box { background: #fff; border: 1px solid #ccc; border-radius: 4px; padding: 30px; margin-bottom: 20px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); border-top: 4px solid #26374a; }
.canada-box h2 { font-size: 1.5rem; margin-top: 0; margin-bottom: 20px; color: #26374a; font-weight: 600; border-bottom: 2px solid #eaebed; padding-bottom: 10px; }
.form-group { margin-bottom: 20px; }
.form-group label { display: block; font-weight: 600; margin-bottom: 8px; color: #333; }
.form-group input[type="text"], .form-group input[type="date"], .form-group select, .form-group textarea { width: 100%; padding: 12px; border: 1px solid #767676; border-radius: 3px; font-size: 1rem; box-sizing: border-box; }
.field-hint { color: #64748b; font-size: 0.85rem; display: block; margin-top: 4px; }
</style>

<div class="canada-box">
  <h2>Data Entry Details</h2>
  <form method="POST" enctype="multipart/form-data">
    <input type="hidden" name="_action" value="<?= $action === 'add' ? 'create' : 'update' ?>">
    <?php if ($editItem): ?><input type="hidden" name="edit_id" value="<?= htmlspecialchars($editItem['id']) ?>"><?php endif; ?>
    
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(300px, 1fr)); gap:20px;">
        <div class="form-group">
          <label>UCI / BIL Number (e.g. BIL12345678 or 11-2233-4455) *</label>
          <input type="text" name="uci" required value="<?= htmlspecialchars($editItem['uci'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label>Application Number</label>
          <input type="text" name="app_number" value="<?= htmlspecialchars($editItem['app_number'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label>Full Name (Applicant) *</label>
          <input type="text" name="full_name" required value="<?= htmlspecialchars($editItem['full_name'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label>Passport Number</label>
          <input type="text" name="passport_number" value="<?= htmlspecialchars($editItem['passport_number'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label>Status</label>
          <select name="status">
            <option value="Valid" <?= ($editItem['status']??'')==='Valid'?'selected':'' ?>>Valid</option>
            <option value="Invalid" <?= ($editItem['status']??'')==='Invalid'?'selected':'' ?>>Invalid</option>
            <option value="Expired" <?= ($editItem['status']??'')==='Expired'?'selected':'' ?>>Expired</option>
          </select>
        </div>
        <div class="form-group">
          <label>Expiry Date</label>
          <input type="date" name="expiry_date" value="<?= htmlspecialchars($editItem['expiry_date'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label>Date of Birth</label>
          <input type="date" name="dob" value="<?= htmlspecialchars($editItem['dob'] ?? '') ?>">
        </div>
    </div>
    
    <div class="form-group">
      <label>Internal Remarks / Notes</label>
      <textarea name="remarks" rows="2"><?= htmlspecialchars($editItem['remarks'] ?? '') ?></textarea>
    </div>

    <?php if ($action === 'edit' && !empty($editItem['documents'])): ?>
    <div style="margin-top: 1.5rem;">
      <h3 style="font-size: 1.1rem; margin-bottom: 0.5rem;">Uploaded Documents</h3>
      <div style="border: 1px solid #ccc; border-radius: 4px; padding: 10px;">
        <?php foreach ($editItem['documents'] as $doc): ?>
          <div style="display: flex; justify-content: space-between; margin-bottom: 10px; border-bottom: 1px solid #eee; padding-bottom: 5px;">
            <div>
              <strong><?= htmlspecialchars($doc['label']) ?></strong><br>
              <a href="<?= htmlspecialchars($doc['url']) ?>" target="_blank" style="font-size: 0.85rem;">View File</a>
            </div>
            <form method="POST" onsubmit="return confirm('Delete this document?');" style="margin:0;">
              <input type="hidden" name="_action" value="delete_doc">
              <input type="hidden" name="record_id" value="<?= htmlspecialchars($editItem['id']) ?>">
              <input type="hidden" name="doc_id" value="<?= htmlspecialchars($doc['id']) ?>">
              <button type="submit" class="btn btn-danger btn-sm">Remove</button>
            </form>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

    <div style="margin-top: 1.5rem; border-top: 1px solid #eee; padding-top: 1rem;">
      <h3 style="font-size: 1.1rem; margin-bottom: 0.5rem;">Upload New Documents</h3>
      <div id="docs-container">
        <div style="display: flex; gap: 10px; margin-bottom: 10px;" class="doc-row">
          <input type="text" name="pdf_labels[]" placeholder="Document Name" style="flex: 1; padding: 8px;">
          <input type="file" name="pdf_files[]" accept=".pdf,image/*" style="flex: 1;">
          <button type="button" class="btn btn-secondary btn-sm" onclick="this.closest('.doc-row').remove()">X</button>
        </div>
      </div>
      <button type="button" class="btn btn-secondary btn-sm" onclick="addDocRow()">+ Add Another Document</button>
    </div>
    
    <div style="margin-top: 1.5rem;">
      <button type="submit" class="btn btn-primary"><?= $action === 'add' ? 'Create Record' : 'Save Changes' ?></button>
    </div>
  </form>
</div>

<script>
function addDocRow() {
  const tpl = `<div style="display: flex; gap: 10px; margin-bottom: 10px;" class="doc-row">
    <input type="text" name="pdf_labels[]" placeholder="Document Name" style="flex: 1; padding: 8px;">
    <input type="file" name="pdf_files[]" accept=".pdf,image/*" style="flex: 1;">
    <button type="button" class="btn btn-secondary btn-sm" onclick="this.closest('.doc-row').remove()">X</button>
  </div>`;
  document.getElementById('docs-container').insertAdjacentHTML('beforeend', tpl);
}
</script>

<?php else: ?>
<div class="page-header">
  <h1>Biometric Records</h1>
  <a href="biometric-records.php?action=add" class="btn btn-primary">Add New Biometric</a>
</div>

<div class="card overflow-auto">
  <table>
    <thead>
        <tr>
            <th>UCI / BIL</th>
            <th>Name</th>
            <th>Passport</th>
            <th>Status</th>
            <th>Docs</th>
            <th>Expiry</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
      <?php foreach ($records as $r): ?>
      <tr>
        <td><code><?= htmlspecialchars($r['uci'] ?? '') ?></code></td>
        <td><?= htmlspecialchars($r['full_name'] ?? '') ?></td>
        <td><?= htmlspecialchars($r['passport_number'] ?? '—') ?></td>
        <td>
            <span class="badge badge-<?= ($r['status']??'')==='Valid'?'green':'red' ?>">
                <?= htmlspecialchars($r['status'] ?? '') ?>
            </span>
        </td>
        <td><?= count($r['documents'] ?? []) ?></td>
        <td><?= htmlspecialchars($r['expiry_date'] ?? '—') ?></td>
        <td style="white-space:nowrap;">
          <a href="biometric-records.php?action=edit&id=<?= urlencode($r['id']) ?>" class="btn btn-secondary btn-sm">Edit</a>
          <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this record?')">
            <input type="hidden" name="_action" value="delete">
            <input type="hidden" name="del_id" value="<?= htmlspecialchars($r['id']) ?>">
            <button type="submit" class="btn btn-danger btn-sm">Del</button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if(empty($records)): ?><tr><td colspan="7" style="text-align:center; color:#888;">No Biometric records found.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
