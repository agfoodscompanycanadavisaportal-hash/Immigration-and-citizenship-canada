<?php
/**
 * IRCC Admin - Document Templates Manager
 */

$adminPageTitle  = 'Documents';
$adminActivePage = 'Documents';

require_once __DIR__ . '/includes/admin_header.php';

$msg     = '';
$msgType = 'success';
$action  = $_GET['action'] ?? 'list';
$editId  = $_GET['id'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postAction = $_POST['_action'] ?? '';

    if ($postAction === 'create' || $postAction === 'update') {
        $data = [
            'name'             => trim($_POST['name'] ?? ''),
            'category'         => trim($_POST['category'] ?? 'immigration'),
            'template_type'    => trim($_POST['template_type'] ?? 'visa_form'),
            'description'      => trim($_POST['description'] ?? ''),
            'template_content' => trim($_POST['template_content'] ?? ''),
            'is_active'        => isset($_POST['is_active']),
        ];
        if (!$data['name']) { $msg = 'Template name is required.'; $msgType = 'error'; }
        else {
            if ($postAction === 'create') {
                $data['id'] = 'tmpl-' . uniqid();
                db_insert('document_templates', $data);
                $msg = 'Template created.';
            } else {
                db_update('document_templates', ['id' => $_POST['edit_id']], $data);
                $msg = 'Template updated.';
            }
            $action = 'list';
        }
    } elseif ($postAction === 'delete') {
        db_delete('document_templates', ['id' => $_POST['del_id']]);
        $msg = 'Template deleted.';
        $action = 'list';
    }
}

$templates = db_read('document_templates');
$editItem  = null;
if ($action === 'edit' && $editId) $editItem = db_find('document_templates', ['id' => $editId]);
?>

<?php if ($msg): ?><div class="alert alert-<?= $msgType === 'error' ? 'error' : 'success' ?>"><?= htmlspecialchars($msg) ?></div><?php endif; ?>

<?php if ($action === 'add' || $action === 'edit'): ?>
<div class="page-header">
  <h1><?= $action === 'add' ? 'Add Document Template' : 'Edit Template' ?></h1>
  <a href="/admin/documents.php" class="btn btn-secondary">← Back</a>
</div>
<div class="card">
  <form method="POST">
    <input type="hidden" name="_action" value="<?= $action === 'add' ? 'create' : 'update' ?>">
    <?php if ($editItem): ?><input type="hidden" name="edit_id" value="<?= htmlspecialchars($editItem['id']) ?>"><?php endif; ?>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
      <div class="form-group" style="grid-column:span 2">
        <label>Template Name *</label>
        <input type="text" name="name" required value="<?= htmlspecialchars($editItem['name'] ?? '') ?>" placeholder="e.g. IMM 0008 - Generic Application">
      </div>
      <div class="form-group">
        <label>Category</label>
        <select name="category">
          <?php foreach (['immigration','temporary_residence','general'] as $c): ?>
            <option value="<?= $c ?>" <?= ($editItem['category'] ?? '') === $c ? 'selected' : '' ?>><?= ucwords(str_replace('_',' ',$c)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Template Type</label>
        <select name="template_type">
          <?php foreach (['visa_form','supporting_doc','checklist','letter'] as $t): ?>
            <option value="<?= $t ?>" <?= ($editItem['template_type'] ?? '') === $t ? 'selected' : '' ?>><?= ucwords(str_replace('_',' ',$t)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group" style="grid-column:span 2">
        <label>Description</label>
        <input type="text" name="description" value="<?= htmlspecialchars($editItem['description'] ?? '') ?>">
      </div>
    </div>
    <div class="form-group">
      <label>Template Content</label>
      <textarea name="template_content" rows="8" style="resize:vertical;"><?= htmlspecialchars($editItem['template_content'] ?? '') ?></textarea>
    </div>
    <div class="form-group">
      <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
        <input type="checkbox" name="is_active" <?= !empty($editItem['is_active']) ? 'checked' : '' ?>>
        <span>Active (visible to users)</span>
      </label>
    </div>
    <div style="display:flex;gap:10px;">
      <button type="submit" class="btn btn-primary"><?= $action === 'add' ? 'Create Template' : 'Save Changes' ?></button>
      <a href="/admin/documents.php" class="btn btn-secondary">Cancel</a>
    </div>
  </form>
</div>

<?php else: ?>
<div class="page-header">
  <h1>Document Templates</h1>
  <a href="/admin/documents.php?action=add" class="btn btn-primary">+ Add Template</a>
</div>
<div class="card overflow-auto">
  <table>
    <thead><tr><th>Name</th><th>Category</th><th>Type</th><th>Description</th><th>Active</th><th>Actions</th></tr></thead>
    <tbody>
      <?php if (empty($templates)): ?>
        <tr><td colspan="6" style="text-align:center;color:#94a3b8;padding:24px;">No templates found.</td></tr>
      <?php endif; ?>
      <?php foreach ($templates as $t): ?>
      <tr>
        <td><strong><?= htmlspecialchars($t['name'] ?? '') ?></strong></td>
        <td><?= htmlspecialchars(ucwords(str_replace('_',' ',$t['category'] ?? ''))) ?></td>
        <td><?= htmlspecialchars(ucwords(str_replace('_',' ',$t['template_type'] ?? ''))) ?></td>
        <td style="color:#64748b;"><?= htmlspecialchars(substr($t['description'] ?? '', 0, 60)) ?><?= strlen($t['description'] ?? '') > 60 ? '…' : '' ?></td>
        <td><?= !empty($t['is_active']) ? '<span class="badge badge-green">Active</span>' : '<span class="badge badge-gray">Inactive</span>' ?></td>
        <td style="white-space:nowrap;">
          <a href="/admin/documents.php?action=edit&id=<?= urlencode($t['id']) ?>" class="btn btn-secondary btn-sm">Edit</a>
          <form method="POST" style="display:inline;" onsubmit="return confirm('Delete template?')">
            <input type="hidden" name="_action" value="delete">
            <input type="hidden" name="del_id" value="<?= htmlspecialchars($t['id']) ?>">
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
