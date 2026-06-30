<?php
/**
 * IRCC Admin - Government Data Store Editor
 * Full control over client metadata, applications, documents, and timelines.
 */

require_once __DIR__ . '/../includes/gov_datastore.php';
require_once __DIR__ . '/../includes/auth.php';

$adminPageTitle  = 'Government Record Editor';
$adminActivePage = 'Users';

require_once __DIR__ . '/includes/admin_header.php';

$clientId = $_GET['id'] ?? '';
if (!$clientId) { echo "Client ID required."; exit; }

$data = GovDataStore::get_full_profile($clientId);
if (!$data || empty($data['client'])) { echo "Government record not found."; exit; }

$client = $data['client'];
$applications = $data['applications'];
$documents = $data['documents'];
$timeline = $data['timeline'];

$msg = '';
$msgType = 'success';

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['_action'] ?? '';
    $admin_id = auth_get()['user_id'] ?? 'SYSTEM';

    if ($action === 'update_profile') {
        $clients = json_read_file(GOV_DATASTORE . 'core/clients.json');
        foreach ($clients as &$c) {
            if ($c['client_id'] === $clientId) {
                $c['profile']['given_names'] = $_POST['given_names'] ?? '';
                $c['profile']['last_name'] = $_POST['last_name'] ?? '';
                $c['identifiers']['passport_number'] = strtoupper(trim($_POST['passport_number'] ?? ''));
                $c['identifiers']['uci'] = trim($_POST['uci'] ?? '');
                $c['identifiers']['application_id'] = trim($_POST['application_id'] ?? '');
                $c['identifiers']['tracking_id'] = trim($_POST['tracking_id'] ?? '');
                break;
            }
        }
        json_write_file(GOV_DATASTORE . 'core/clients.json', $clients);
        GovDataStore::log_activity($admin_id, 'UPDATE_PROFILE', "Updated profile for client $clientId");
        $msg = 'Master profile updated.';
    } 
    elseif ($action === 'update_application') {
        $apps = json_read_file(GOV_DATASTORE . 'core/applications.json');
        $app_id = $_POST['app_id'] ?? '';
        foreach ($apps as &$a) {
            if ($a['app_id'] === $app_id) {
                $a['status'] = $_POST['status'] ?? 'In Progress';
                $a['category'] = $_POST['category'] ?? '';
                $a['biometric_status']['completed'] = isset($_POST['bio_completed']);
                $a['biometric_status']['date'] = $_POST['bio_date'] ?? '';
                $a['biometric_status']['expiry'] = $_POST['bio_expiry'] ?? '';
                $a['lmia_status'] = $_POST['lmia_status'] ?? 'Pending';
                break;
            }
        }
        json_write_file(GOV_DATASTORE . 'core/applications.json', $apps);
        GovDataStore::log_activity($admin_id, 'UPDATE_APP', "Updated application $app_id");
        $msg = 'Application status updated.';
    }
    elseif ($action === 'upload_doc') {
        $category = $_POST['category'] ?? 'Other';
        $portal   = $_POST['portal_type'] ?? 'VISA_PORTAL';
        
        if (isset($_FILES['file']) && $_FILES['file']['error'] === 0) {
            $ext = pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION);
            $filename = $_FILES['file']['name'];
            $targetDir = GOV_DATASTORE . 'profile-documents/' . $clientId . '/';
            
            if (!is_dir($targetDir)) mkdir($targetDir, 0777, true);
            
            if (move_uploaded_file($_FILES['file']['tmp_name'], $targetDir . $filename)) {
                $doc = [
                    'doc_id' => 'DOC-' . strtoupper(uniqid()),
                    'linked_identifiers' => [$clientId, $client['identifiers']['application_id'] ?? ''],
                    'category' => $category,
                    'portal_type' => $portal,
                    'filename' => $filename,
                    'file_url' => '/canadian-government-datastore/profile-documents/' . $clientId . '/' . $filename,
                    'upload_date' => date('Y-m-d'),
                    'visibility_scope' => ['ADMIN', 'USER']
                ];
                GovDataStore::index_document($doc);
                GovDataStore::log_activity($admin_id, 'UPLOAD_DOC', "Uploaded $filename for client $clientId");
                $msg = 'Document indexed and uploaded.';
            }
        }
    }
    elseif ($action === 'add_timeline') {
        GovDataStore::add_timeline_event($clientId, $_POST['title'] ?? '', $_POST['description'] ?? '', $_POST['status'] ?? 'Completed');
        GovDataStore::log_activity($admin_id, 'ADD_TIMELINE', "Added timeline event for $clientId");
        $msg = 'Timeline event added.';
    }

    // Refresh data
    $data = GovDataStore::get_full_profile($clientId);
    $client = $data['client'];
    $applications = $data['applications'];
    $documents = $data['documents'];
    $timeline = $data['timeline'];
}
?>

<style>
    .admin-grid { display: grid; grid-template-columns: 1fr 380px; gap: 30px; }
    .config-section { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 24px; margin-bottom: 24px; }
    .section-label { font-size: 0.75rem; font-weight: 800; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }
    .section-label::after { content: ''; flex: 1; height: 1px; background: #f1f5f9; }
</style>

<div class="page-header">
  <div>
    <a href="index.php" style="color:#64748b; font-size:0.85rem; display:block; margin-bottom:4px;">← Back to Command Center</a>
    <h1>Manage Government Record</h1>
  </div>
  <div style="text-align:right;">
    <span class="badge badge-blue">ID: <?= htmlspecialchars($clientId) ?></span>
  </div>
</div>

<?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>

<div class="admin-grid">
    
    <div>
        <!-- Master Profile -->
        <div class="config-section">
            <div class="section-label">Master Client Identity</div>
            <form method="POST">
                <input type="hidden" name="_action" value="update_profile">
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px;">
                    <div class="form-group">
                        <label>Given Names</label>
                        <input type="text" name="given_names" value="<?= htmlspecialchars($client['profile']['given_names'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label>Last Name</label>
                        <input type="text" name="last_name" value="<?= htmlspecialchars($client['profile']['last_name'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label>UCI Number</label>
                        <input type="text" name="uci" value="<?= htmlspecialchars($client['identifiers']['uci'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label>Passport Number</label>
                        <input type="text" name="passport_number" value="<?= htmlspecialchars($client['identifiers']['passport_number'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label>Application ID</label>
                        <input type="text" name="application_id" value="<?= htmlspecialchars($client['identifiers']['application_id'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label>Tracking ID</label>
                        <input type="text" name="tracking_id" value="<?= htmlspecialchars($client['identifiers']['tracking_id'] ?? '') ?>">
                    </div>
                </div>
                <div style="text-align:right; margin-top:20px;">
                    <button type="submit" class="btn btn-primary">Update Master Record</button>
                </div>
            </form>
        </div>

        <!-- Applications -->
        <?php foreach ($applications as $app): ?>
        <div class="config-section">
            <div class="section-label">Application: <?= htmlspecialchars($app['type']) ?> (<?= htmlspecialchars($app['app_id']) ?>)</div>
            <form method="POST">
                <input type="hidden" name="_action" value="update_application">
                <input type="hidden" name="app_id" value="<?= $app['app_id'] ?>">
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px;">
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status">
                            <option <?= $app['status'] === 'In Progress' ? 'selected' : '' ?>>In Progress</option>
                            <option <?= $app['status'] === 'Approved' ? 'selected' : '' ?>>Approved</option>
                            <option <?= $app['status'] === 'Rejected' ? 'selected' : '' ?>>Rejected</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Category</label>
                        <input type="text" name="category" value="<?= htmlspecialchars($app['category'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label>Biometric Date</label>
                        <input type="date" name="bio_date" value="<?= $app['biometric_status']['date'] ?? '' ?>">
                    </div>
                    <div class="form-group">
                        <label>Biometric Expiry</label>
                        <input type="date" name="bio_expiry" value="<?= $app['biometric_status']['expiry'] ?? '' ?>">
                    </div>
                    <div class="form-group">
                        <label>LMIA Status</label>
                        <input type="text" name="lmia_status" value="<?= htmlspecialchars($app['lmia_status'] ?? 'N/A') ?>">
                    </div>
                    <div class="form-group" style="padding-top:30px;">
                        <label style="display:flex; align-items:center; gap:10px;">
                            <input type="checkbox" name="bio_completed" <?= ($app['biometric_status']['completed'] ?? false) ? 'checked' : '' ?>> Biometrics Received
                        </label>
                    </div>
                </div>
                <div style="text-align:right; margin-top:20px;">
                    <button type="submit" class="btn btn-secondary">Update Application</button>
                </div>
            </form>
        </div>
        <?php endforeach; ?>

        <!-- Documents -->
        <div class="config-section">
            <div class="section-label">Document Vault & Categorization</div>
            <table style="width:100%; border-collapse:collapse;">
                <thead>
                    <tr style="text-align:left; border-bottom:1px solid #f1f5f9;">
                        <th style="padding:12px; color:#94a3b8; font-size:0.75rem;">Category</th>
                        <th style="padding:12px; color:#94a3b8; font-size:0.75rem;">Filename</th>
                        <th style="padding:12px; color:#94a3b8; font-size:0.75rem;">Portal</th>
                        <th style="padding:12px; color:#94a3b8; font-size:0.75rem;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($documents as $doc): ?>
                    <tr style="border-bottom:1px solid #f1f5f9;">
                        <td style="padding:12px; font-weight:700;"><?= htmlspecialchars($doc['category']) ?></td>
                        <td style="padding:12px; font-size:0.85rem;"><?= htmlspecialchars($doc['filename']) ?></td>
                        <td style="padding:12px;"><span class="badge badge-gray"><?= htmlspecialchars($doc['portal_type']) ?></span></td>
                        <td style="padding:12px;"><a href="<?= $doc['file_url'] ?>" target="_blank" class="btn btn-secondary btn-sm">View</a></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Sidebar Controls -->
    <div>
        <div class="config-section">
            <div class="section-label">Upload New File</div>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="_action" value="upload_doc">
                <div class="form-group">
                    <label>Category</label>
                    <select name="category">
                        <option>Passport</option>
                        <option>Visa</option>
                        <option>Work Permit</option>
                        <option>LMIA</option>
                        <option>Job Offer</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Target Portal</label>
                    <select name="portal_type">
                        <option value="VISA_PORTAL">Visa Portal</option>
                        <option value="LMIA_PORTAL">LMIA Portal</option>
                        <option value="WORK_PERMIT_PORTAL">Work Permit Portal</option>
                        <option value="JOB_OFFER_PORTAL">Job Offer Portal</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Select File</label>
                    <input type="file" name="file" required>
                </div>
                <button type="submit" class="btn btn-dark" style="width:100%; margin-top:10px;">Upload & Index</button>
            </form>
        </div>

        <div class="config-section">
            <div class="section-label">Add Timeline Milestone</div>
            <form method="POST">
                <input type="hidden" name="_action" value="add_timeline">
                <div class="form-group">
                    <label>Event Date</label>
                    <input type="date" name="date" value="<?= date('Y-m-d') ?>">
                </div>
                <div class="form-group">
                    <label>Event Title</label>
                    <input type="text" name="title" placeholder="e.g. Visa Issued">
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" rows="2"></textarea>
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select name="status">
                        <option>Completed</option>
                        <option>In Progress</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-secondary" style="width:100%; margin-top:10px;">Append Milestone</button>
            </form>
        </div>

        <div class="config-section" style="background:#26374a; color:#fff; border:none;">
            <div class="section-label" style="color:#fff; opacity:0.6;">System Status</div>
            <p style="font-size:0.8rem; line-height:1.6; opacity:0.8;">You are editing a live government record. All changes are logged for audit purposes.</p>
            <a href="/pages/dashboard.php?preview_id=<?= $clientId ?>" target="_blank" class="btn btn-secondary btn-sm" style="width:100%; margin-top:10px; background:rgba(255,255,255,0.1); border:none; color:#fff; text-align:center;">Preview Dashboard</a>
        </div>
    </div>

</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>

