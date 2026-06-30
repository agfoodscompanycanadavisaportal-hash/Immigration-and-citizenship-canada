<?php
$adminPageTitle  = 'Job Offers';
$adminActivePage = 'Job Offers';
require_once __DIR__ . '/includes/admin_header.php';

$companies = db_read('companies');
$compMap   = [];
foreach ($companies as $c) $compMap[$c['id']] = $c['name'];

$msg = '';
$msgType = 'success';
$action = $_GET['action'] ?? 'list';
$editId = $_GET['id'] ?? '';

// ── Upload multiple docs helper ─────────────────────────────────────────────
function process_docs(): array
{
  $docs = [];
  $allowed = ['application/pdf', 'image/jpeg', 'image/png'];
  $dir  = UPLOAD_PATH . 'job_offers/';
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
      $docs[] = ['id' => uniqid('doc_'), 'label' => trim($_POST['pdf_labels'][$i] ?? 'Document ' . ($i + 1)), 'filename' => $safe, 'url' => '/api/uploads/job_offers/' . $safe, 'uploaded_at' => date('Y-m-d H:i:s')];
    }
  }
  return $docs;
}

// ── POST handlers ───────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $pa = $_POST['_action'] ?? '';

  if ($pa === 'create' || $pa === 'update') {
    $fields = [
      'company_id' => $_POST['company_id'] ?? '',
      'client_name' => trim($_POST['client_name'] ?? ''),
      'full_name' => trim($_POST['client_name'] ?? ''),
      'sponsorship_number' => strtoupper(trim($_POST['sponsorship_number'] ?? '')),
      'passport_number' => strtoupper(trim($_POST['passport_number'] ?? '')),
      'dob' => $_POST['dob'] ?? '',
      'visa_type' => trim($_POST['visa_type'] ?? 'Work Permit'),
      'company_sponsorship_number' => trim($_POST['company_sponsorship_number'] ?? ''),
      'position_title' => trim($_POST['position_title'] ?? ''),
      'issue_date' => $_POST['issue_date'] ?? '',
      'expiry_date' => $_POST['expiry_date'] ?? '',
      'status' => $_POST['status'] ?? 'Verified',
      'confirmation_text' => trim($_POST['confirmation_text'] ?? ''),
    ];
    if (!$fields['client_name'] || !$fields['sponsorship_number'] || !$fields['company_id']) {
      $msg = 'Client name, sponsorship number, and company are required.';
      $msgType = 'error';
      $action = $pa === 'create' ? 'add' : 'edit';
      $editId = $_POST['edit_id'] ?? '';
    } elseif ($pa === 'create') {
      $fields['id'] = 'jol-' . uniqid();
      $fields['documents'] = process_docs();
      db_insert('job_offer_letters', $fields);
      $msg = 'Job offer created successfully.';
      $action = 'list';
    } else {
      $fields['full_name'] = $fields['client_name'];
      db_update('job_offer_letters', ['id' => $_POST['edit_id']], $fields);
      $msg = 'Job offer updated successfully.';
      $action = 'list';
    }
  } elseif ($pa === 'add_docs') {
    $jid = $_POST['jol_id'] ?? '';
    $letter = db_find('job_offer_letters', ['id' => $jid]);
    if ($letter) {
      $new = process_docs();
      if ($new) {
        db_update('job_offer_letters', ['id' => $jid], ['documents' => array_merge($letter['documents'] ?? [], $new)]);
        $msg = count($new) . ' file(s) uploaded successfully.';
      } else {
        $msg = 'No valid files uploaded. Please select a PDF or image file.';
        $msgType = 'error';
      }
    }
    $action = 'edit';
    $editId = $jid;
  } elseif ($pa === 'delete_doc') {
    $jid = $_POST['jol_id'] ?? '';
    $did = $_POST['doc_id'] ?? '';
    $letter = db_find('job_offer_letters', ['id' => $jid]);
    if ($letter) {
      db_update('job_offer_letters', ['id' => $jid], ['documents' => array_values(array_filter($letter['documents'] ?? [], function ($d) use ($did) {
        return $d['id'] !== $did;
      }))]);
      $msg = 'Document deleted.';
    }
    $action = 'edit';
    $editId = $jid;
  } elseif ($pa === 'delete') {
    db_delete('job_offer_letters', ['id' => $_POST['del_id']]);
    $msg = 'Letter deleted.';
    $action = 'list';
  }
}

$letters = $db_read = db_read('job_offer_letters');
$editItem = null;
if (in_array($action, ['edit']) && $editId) {
  $editItem = db_find('job_offer_letters', ['id' => $editId]);
  if (!$editItem) $action = 'list';
}
?>
<?php if ($msg): ?><div class="alert alert-<?= $msgType === 'error' ? 'error' : 'success' ?>"><?= htmlspecialchars($msg) ?></div><?php endif; ?>

<?php if ($action === 'add' || $action === 'edit'): ?>
  <div class="page-header">
    <h1><?= $action === 'add' ? 'Add Job Offer Letter' : 'Edit Job Offer Letter' ?></h1>
    <a href="/admin/job-offers.php" class="btn btn-secondary">← Back</a>
  </div>

  <!-- TAB NAV (edit only) -->
  <?php if ($action === 'edit' && $editItem): ?>
    <div style="display:flex;gap:0;margin-bottom:0;border-bottom:2px solid #e2e8f0;">
      <button onclick="showTab('info')" id="tab-info" style="padding:10px 22px;border:none;background:#c8102e;color:#fff;font-weight:700;font-size:0.88rem;cursor:pointer;border-radius:8px 8px 0 0;">INFO</button>
      <button onclick="showTab('docs')" id="tab-docs" style="padding:10px 22px;border:none;background:#f1f5f9;color:#374151;font-weight:700;font-size:0.88rem;cursor:pointer;border-radius:8px 8px 0 0;margin-left:4px;">DOCS (<?= count($editItem['documents'] ?? []) ?>)</button>
    </div>
    <script>
      function showTab(t) {
        document.getElementById('pane-info').style.display = t === 'info' ? 'block' : 'none';
        document.getElementById('pane-docs').style.display = t === 'docs' ? 'block' : 'none';
        document.getElementById('tab-info').style.background = t === 'info' ? '#c8102e' : '#f1f5f9';
        document.getElementById('tab-info').style.color = t === 'info' ? '#fff' : '#374151';
        document.getElementById('tab-docs').style.background = t === 'docs' ? '#c8102e' : '#f1f5f9';
        document.getElementById('tab-docs').style.color = t === 'docs' ? '#fff' : '#374151';
      }
    </script>
  <?php endif; ?>

  <!-- INFO PANE -->
<style>
.canada-box { background: #fff; border: 1px solid #ccc; border-radius: 4px; padding: 30px; margin-bottom: 20px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); border-top: 4px solid #26374a; }
.canada-box h2 { font-size: 1.5rem; margin-top: 0; margin-bottom: 20px; color: #26374a; font-weight: 600; border-bottom: 2px solid #eaebed; padding-bottom: 10px; }
.form-group { margin-bottom: 20px; }
.form-group label { display: block; font-weight: 600; margin-bottom: 8px; color: #333; }
.form-group input[type="text"], .form-group input[type="date"], .form-group select, .form-group textarea { width: 100%; padding: 12px; border: 1px solid #767676; border-radius: 3px; font-size: 1rem; box-sizing: border-box; }
.field-hint { color: #64748b; font-size: 0.85rem; display: block; margin-top: 4px; }
</style>
  <div id="pane-info" class="canada-box" style="border-radius:<?= $action === 'edit' ? '0 8px 8px 8px' : '4px' ?>;">
    <h2>Data Entry Details</h2>
    <form method="POST" action="/admin/job-offers.php" enctype="multipart/form-data">
      <input type="hidden" name="_action" value="<?= $action === 'add' ? 'create' : 'update' ?>">
      <?php if ($editItem): ?><input type="hidden" name="edit_id" value="<?= htmlspecialchars($editItem['id']) ?>">
      <?php endif; ?>
      <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(300px, 1fr));gap:16px;">
        <div class="form-group"><label>Client Full Name *</label><input type="text" name="client_name" required value="<?= htmlspecialchars($editItem['client_name'] ?? $_POST['client_name'] ?? '') ?>"></div>
        <div class="form-group"><label>Sponsorship Number *</label><input type="text" name="sponsorship_number" required placeholder="e.g. S1234567" value="<?= htmlspecialchars($editItem['sponsorship_number'] ?? $_POST['sponsorship_number'] ?? '') ?>"></div>
        <div class="form-group"><label>Passport Number</label><input type="text" name="passport_number" value="<?= htmlspecialchars($editItem['passport_number'] ?? '') ?>"></div>
        <div class="form-group">
          <label>Sponsor Company *</label>
          <select name="company_id" id="company_id" required onchange="updateBN()">
            <option value="">-- Select --</option>
            <?php foreach ($companies as $c): ?>
              <option value="<?= htmlspecialchars($c['id']) ?>" data-bn="<?= htmlspecialchars($c['abn_number'] ?? '') ?>" <?= ($editItem['company_id'] ?? '') === $c['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($c['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group"><label>Company BN Number</label><input type="text" name="company_sponsorship_number" id="company_bn" value="<?= htmlspecialchars($editItem['company_sponsorship_number'] ?? '') ?>"></div>
        <div class="form-group">
          <label>Position Title / Job Category</label>
          <select name="position_title">
            <option value="">-- Select Category --</option>
            <option value="Food Packaging Worker" <?= ($editItem['position_title'] ?? '') === 'Food Packaging Worker' ? 'selected' : '' ?>>Food Packaging Worker</option>
            <option value="PCL Construction - General Laborer" <?= ($editItem['position_title'] ?? '') === 'PCL Construction - General Laborer' ? 'selected' : '' ?>>PCL Construction - General Laborer</option>
            <option value="PCL Construction - Supervisor" <?= ($editItem['position_title'] ?? '') === 'PCL Construction - Supervisor' ? 'selected' : '' ?>>PCL Construction - Supervisor</option>
            <option value="PCL Construction - Site Engineer" <?= ($editItem['position_title'] ?? '') === 'PCL Construction - Site Engineer' ? 'selected' : '' ?>>PCL Construction - Site Engineer</option>
            <option value="PCL Construction - Heavy Equipment Operator" <?= ($editItem['position_title'] ?? '') === 'PCL Construction - Heavy Equipment Operator' ? 'selected' : '' ?>>PCL Construction - Heavy Equipment Operator</option>
            <option value="Agricultural Worker" <?= ($editItem['position_title'] ?? '') === 'Agricultural Worker' ? 'selected' : '' ?>>Agricultural Worker</option>
            <option value="Truck Driver" <?= ($editItem['position_title'] ?? '') === 'Truck Driver' ? 'selected' : '' ?>>Truck Driver</option>
            <option value="Factory / Warehouse Worker" <?= ($editItem['position_title'] ?? '') === 'Factory / Warehouse Worker' ? 'selected' : '' ?>>Factory / Warehouse Worker</option>
            <option value="Hotel / Restaurant Staff" <?= ($editItem['position_title'] ?? '') === 'Hotel / Restaurant Staff' ? 'selected' : '' ?>>Hotel / Restaurant Staff</option>
            <option value="Administrative Assistant" <?= ($editItem['position_title'] ?? '') === 'Administrative Assistant' ? 'selected' : '' ?>>Administrative Assistant</option>
            <option value="Other" <?= ($editItem['position_title'] ?? '') === 'Other' ? 'selected' : '' ?>>Other</option>
          </select>
        </div>
        <div class="form-group"><label>Visa Category</label><select name="visa_type"><?php foreach (['Work Permit', 'LMIA Approved Work Permit', 'Open Work Permit', 'Employer-Specific Work Permit', 'Seasonal Agricultural Worker Program (SAWP)', 'Study Permit', 'Visitor Visa', 'Express Entry', 'Family Sponsorship', 'Permanent Resident'] as $vt): ?><option value="<?= $vt ?>" <?= ($editItem['visa_type'] ?? 'Work Permit') === $vt ? 'selected' : '' ?>><?= $vt ?></option><?php endforeach; ?></select></div>
        <div class="form-group">
          <label>Status</label>
          <select name="status">
            <?php 
            $statuses = [
              'In Effect', 'In Progress', 'Finalized', 'Approved', 'Verified', 
              'Awaiting Documents', 'Biometrics Requested', 'Interview Scheduled', 
              'Under Review', 'Expired', 'Rejected'
            ];
            foreach ($statuses as $st): ?>
              <option value="<?= $st ?>" <?= ($editItem['status'] ?? 'In Effect') === $st ? 'selected' : '' ?>><?= $st ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group"><label>Issue Date</label><input type="date" name="issue_date" value="<?= htmlspecialchars($editItem['issue_date'] ?? '') ?>"></div>
        <div class="form-group"><label>Expiry Date</label><input type="date" name="expiry_date" value="<?= htmlspecialchars($editItem['expiry_date'] ?? '') ?>"></div>
        <div class="form-group"><label>Date of Birth (Applicant)</label><input type="date" name="dob" value="<?= htmlspecialchars($editItem['dob'] ?? '') ?>"><span class="field-hint">Used for identity verification in the public Job Offer search portal.</span></div>
      </div>
      <div class="form-group"><label>Confirmation Text</label><textarea name="confirmation_text" rows="3"><?= htmlspecialchars($editItem['confirmation_text'] ?? '') ?></textarea></div>

      <script>
        function updateBN() {
          const select = document.getElementById('company_id');
          const bnInput = document.getElementById('company_bn');
          const selectedOption = select.options[select.selectedIndex];
          if (selectedOption.dataset.bn) {
            bnInput.value = selectedOption.dataset.bn;
          }
        }
      </script>

      <?php if ($action === 'add'): ?>
        <!-- Document upload for new entries -->
        <div style="border-top:1px solid #e2e8f0;padding-top:20px;margin-top:8px;">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
            <label style="font-weight:700;color:#0f172a;font-size:0.95rem;">Attach Documents (PDF / JPG / PNG)</label>
            <button type="button" onclick="addFileRow()" class="btn btn-secondary btn-sm">Add More</button>
          </div>
          <div id="file-rows">
            <div class="file-row" style="display:grid;grid-template-columns:1fr 2fr auto;gap:10px;align-items:center;margin-bottom:10px;">
              <input type="text" name="pdf_labels[]" placeholder="Label (e.g. Job Offer Letter)" style="padding:8px 10px;border:1px solid #e2e8f0;border-radius:7px;font-size:0.85rem;">
              <input type="file" name="pdf_files[]" accept=".pdf,.jpg,.jpeg,.png" style="padding:6px;border:1px dashed #cbd5e1;border-radius:7px;font-size:0.83rem;background:#f8fafc;">
              <button type="button" onclick="this.closest('.file-row').remove()" style="background:#fee2e2;border:none;color:#dc2626;border-radius:6px;padding:6px 10px;cursor:pointer;">X</button>
            </div>
          </div>
          <p style="font-size:0.75rem;color:#94a3b8;margin-top:8px;">You can upload multiple PDFs. Each will be displayed to the applicant when they search their sponsorship number.</p>
        </div>
        <script>
          function addFileRow() {
            const row = document.createElement('div');
            row.className = 'file-row';
            row.style.cssText = 'display:grid;grid-template-columns:1fr 2fr auto;gap:10px;align-items:center;margin-bottom:10px;';
            row.innerHTML = '<input type="text" name="pdf_labels[]" placeholder="Label (e.g. Work Permit)" style="padding:8px 10px;border:1px solid #e2e8f0;border-radius:7px;font-size:0.85rem;"><input type="file" name="pdf_files[]" accept=".pdf,.jpg,.jpeg,.png" style="padding:6px;border:1px dashed #cbd5e1;border-radius:7px;font-size:0.83rem;background:#f8fafc;"><button type="button" onclick="this.closest(\'.file-row\').remove()" style="background:#fee2e2;border:none;color:#dc2626;border-radius:6px;padding:6px 10px;cursor:pointer;">✕</button>';
            document.getElementById('file-rows').appendChild(row);
          }
        </script>
      <?php endif; ?>

      <div style="display:flex;gap:10px;margin-top:16px;">
        <button type="submit" class="btn btn-primary"><?= $action === 'add' ? 'Create Letter' : 'Save Changes' ?></button>
        <a href="/admin/job-offers.php" class="btn btn-secondary">Cancel</a>
      </div>
    </form>
  </div>

  <?php if ($action === 'edit' && $editItem): ?>
    <!-- DOCUMENTS PANE -->
    <div id="pane-docs" class="card" style="display:none;border-radius:0 8px 8px 8px;">
      <h2 style="font-size:0.95rem;font-weight:700;color:#0f172a;margin-bottom:16px;">Attached Documents for: <span style="color:#c8102e;"><?= htmlspecialchars($editItem['client_name']) ?></span></h2>

      <!-- Existing docs -->
      <?php $existingDocs = $editItem['documents'] ?? []; ?>
      <?php if (empty($existingDocs)): ?>
        <p style="color:#94a3b8;font-size:0.88rem;margin-bottom:20px;">No documents attached yet.</p>
      <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:10px;margin-bottom:24px;">
          <?php foreach ($existingDocs as $doc): ?>
            <div style="display:flex;align-items:center;justify-content:space-between;padding:12px 16px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;">
              <div style="display:flex;align-items:center;gap:12px;">
                <span style="font-size:1.4rem;font-weight:bold;color:#64748b;"><?= str_ends_with($doc['filename'] ?? '', '.pdf') ? 'PDF' : 'IMG' ?></span>
                <div>
                  <div style="font-weight:600;font-size:0.9rem;color:#0f172a;"><?= htmlspecialchars($doc['label'] ?? 'Document') ?></div>
                  <div style="font-size:0.75rem;color:#94a3b8;"><?= htmlspecialchars($doc['filename'] ?? '') ?> &bull; <?= htmlspecialchars(substr($doc['uploaded_at'] ?? '', 0, 10)) ?></div>
                </div>
              </div>
              <div style="display:flex;gap:8px;align-items:center;">
                <a href="<?= htmlspecialchars($doc['url'] ?? '') ?>" target="_blank" class="btn btn-secondary btn-sm">👁 View</a>
                <a href="<?= htmlspecialchars($doc['url'] ?? '') ?>" download class="btn btn-dark btn-sm">Download</a>
                <form method="POST" onsubmit="return confirm('Delete this document?')" style="display:inline;">
                  <input type="hidden" name="_action" value="delete_doc">
                  <input type="hidden" name="jol_id" value="<?= htmlspecialchars($editItem['id']) ?>">
                  <input type="hidden" name="doc_id" value="<?= htmlspecialchars($doc['id'] ?? '') ?>">
                  <button class="btn btn-danger btn-sm">✕ Delete</button>
                </form>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <!-- Upload more docs -->
      <div style="border-top:1px solid #e2e8f0;padding-top:20px;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
          <h3 style="font-size:0.9rem;font-weight:700;color:#374151;">Upload Additional Documents</h3>
          <button type="button" onclick="addFileRow2()" class="btn btn-secondary btn-sm">Add Row</button>
        </div>
        <form method="POST" action="/admin/job-offers.php" enctype="multipart/form-data">
          <input type="hidden" name="_action" value="add_docs">
          <input type="hidden" name="jol_id" value="<?= htmlspecialchars($editItem['id']) ?>">
          <div id="file-rows2">
            <div class="file-row2" style="display:grid;grid-template-columns:1fr 2fr auto;gap:10px;align-items:center;margin-bottom:10px;">
              <input type="text" name="pdf_labels[]" placeholder="Label (e.g. LMIA Approval)" style="padding:8px 10px;border:1px solid #e2e8f0;border-radius:7px;font-size:0.85rem;">
              <input type="file" name="pdf_files[]" accept=".pdf,.jpg,.jpeg,.png" style="padding:6px;border:1px dashed #cbd5e1;border-radius:7px;font-size:0.83rem;background:#f8fafc;">
              <button type="button" onclick="this.closest('.file-row2').remove()" style="background:#fee2e2;border:none;color:#dc2626;border-radius:6px;padding:6px 10px;cursor:pointer;">✕</button>
            </div>
          </div>
          <div style="display:flex;gap:10px;margin-top:12px;">
            <button type="submit" class="btn btn-primary">Upload Documents</button>
          </div>
        </form>
        <script>
          function addFileRow2() {
            const row = document.createElement('div');
            row.className = 'file-row2';
            row.style.cssText = 'display:grid;grid-template-columns:1fr 2fr auto;gap:10px;align-items:center;margin-bottom:10px;';
            row.innerHTML = '<input type="text" name="pdf_labels[]" placeholder="Document Label" style="padding:8px 10px;border:1px solid #e2e8f0;border-radius:7px;font-size:0.85rem;"><input type="file" name="pdf_files[]" accept=".pdf,.jpg,.jpeg,.png" style="padding:6px;border:1px dashed #cbd5e1;border-radius:7px;font-size:0.83rem;background:#f8fafc;"><button type="button" onclick="this.closest(\'.file-row2\').remove()" style="background:#fee2e2;border:none;color:#dc2626;border-radius:6px;padding:6px 10px;cursor:pointer;">✕</button>';
            document.getElementById('file-rows2').appendChild(row);
          }
        </script>
      </div>
    </div>
  <?php endif; ?>

<?php else: ?>
  <!-- LIST VIEW -->
  <div class="page-header">
    <h1>Job Offer Letters</h1>
    <a href="/admin/job-offers.php?action=add" class="btn btn-primary">+ Add Letter</a>
  </div>
  <div class="card overflow-auto">
    <table>
      <thead>
        <tr>
          <th>Sponsorship #</th>
          <th>Client</th>
          <th>Company</th>
          <th>Position</th>
          <th>Docs</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($letters)): ?><tr>
            <td colspan="7" style="text-align:center;color:#94a3b8;padding:24px;">No letters found.</td>
          </tr><?php endif; ?>
        <?php foreach ($letters as $l): ?>
          <tr>
            <td><code><?= htmlspecialchars($l['sponsorship_number'] ?? '') ?></code></td>
            <td><?= htmlspecialchars($l['client_name'] ?? '') ?></td>
            <td><?= htmlspecialchars($compMap[$l['company_id'] ?? ''] ?? '—') ?></td>
            <td><?= htmlspecialchars($l['position_title'] ?? '—') ?></td>
            <td><span class="badge badge-blue"><?= count($l['documents'] ?? []) ?> file(s)</span></td>
            <td><?php $st = $l['status'] ?? 'Pending';
                $bc = 'badge-yellow';
                if ($st === 'Verified') $bc = 'badge-green';
                elseif ($st === 'Expired' || $st === 'Rejected') $bc = 'badge-red'; ?><span class="badge <?= $bc ?>"><?= htmlspecialchars($st) ?></span></td>
            <td style="white-space:nowrap;">
              <a href="/admin/job-offers.php?action=edit&id=<?= urlencode($l['id']) ?>" class="btn btn-secondary btn-sm">Edit</a>
              <form method="POST" style="display:inline;" onsubmit="return confirm('Delete?')">
                <input type="hidden" name="_action" value="delete"><input type="hidden" name="del_id" value="<?= htmlspecialchars($l['id']) ?>">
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