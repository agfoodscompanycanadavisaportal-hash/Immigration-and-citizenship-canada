<?php
/**
 * IRCC Admin Panel - Shared Layout Header
 * Include at the top of every admin page.
 * Expects: $adminPageTitle, $adminActivePage
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';

// Prevent browser caching for admin pages
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

// All admin pages require admin role
$adminSession = auth_check('admin');
$adminTitle = $adminPageTitle ?? 'Admin Panel';

function adminNav(string $href, string $icon, string $label, string $active): string {
    $isActive = ($active === $label);
    $style = $isActive
        ? 'background:rgba(200,16,46,.15);color:#c8102e;font-weight:700;'
        : 'color:#d1d5db;';
    return "<a href=\"$href\" style=\"display:flex;align-items:center;gap:10px;padding:10px 16px;border-radius:8px;font-size:0.88rem;text-decoration:none;transition:background .2s;$style\">
        <span>$icon</span><span>$label</span></a>";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($adminTitle) ?> — IRCC Admin</title>
  <link rel="icon" href="/favicon.ico">
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap">
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: 'Inter', sans-serif; background: #0f172a; color: #1f2937; min-height: 100vh; display: flex; }
    a { text-decoration: none; }

    /* Sidebar */
    .sidebar { width: 240px; min-height: 100vh; background: #1e293b; display: flex; flex-direction: column; flex-shrink: 0; }
    .sidebar-logo { padding: 22px 20px 18px; border-bottom: 1px solid #334155; }
    .sidebar-logo img { height: 36px; filter: brightness(0) invert(1); margin-bottom: 8px; }
    .sidebar-logo strong { display: block; font-size: 0.88rem; color: #fff; }
    .sidebar-logo span { font-size: 0.72rem; color: #64748b; }
    .sidebar-nav { padding: 16px 12px; flex: 1; display: flex; flex-direction: column; gap: 4px; }
    .sidebar-section { font-size: 0.68rem; font-weight: 700; text-transform: uppercase; letter-spacing: .08em; color: #475569; padding: 12px 16px 6px; }
    .sidebar-bottom { padding: 16px 12px; border-top: 1px solid #334155; }

    /* Main Content Area */
    .main { flex: 1; min-height: 100vh; background: #f8fafc; display: flex; flex-direction: column; overflow-x: hidden; }
    .topbar { background: #fff; border-bottom: 1px solid #e2e8f0; padding: 0 28px; height: 60px; display: flex; align-items: center; justify-content: space-between; flex-shrink: 0; }
    .topbar-title { font-size: 1rem; font-weight: 700; color: #0f172a; }
    .topbar-user { display: flex; align-items: center; gap: 10px; font-size: 0.85rem; color: #475569; }
    .topbar-user .avatar { width: 32px; height: 32px; border-radius: 50%; background: #c8102e; color: #fff; display: flex; align-items: center; justify-content: center; font-size: 0.75rem; font-weight: 700; }
    .content { padding: 28px; flex: 1; }

    /* Reusable components */
    .card { background: #fff; border-radius: 12px; padding: 24px; box-shadow: 0 1px 3px rgba(0,0,0,.08); }
    .stat-card { background: #fff; border-radius: 12px; padding: 22px; box-shadow: 0 1px 3px rgba(0,0,0,.08); display: flex; flex-direction: column; gap: 8px; }
    .stat-value { font-size: 2rem; font-weight: 800; color: #0f172a; }
    .stat-label { font-size: 0.8rem; color: #64748b; font-weight: 500; }
    .stat-icon { font-size: 1.5rem; }
    .badge { display: inline-block; padding: 3px 9px; border-radius: 999px; font-size: 0.7rem; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; }
    .badge-green  { background: #dcfce7; color: #166534; }
    .badge-red    { background: #fee2e2; color: #991b1b; }
    .badge-yellow { background: #fef9c3; color: #92400e; }
    .badge-blue   { background: #dbeafe; color: #1e40af; }
    .badge-gray   { background: #f1f5f9; color: #475569; }
    .btn { display: inline-block; padding: 8px 16px; border-radius: 7px; font-size: 0.82rem; font-weight: 600; cursor: pointer; border: none; transition: opacity .2s; font-family: inherit; }
    .btn:hover { opacity: .88; }
    .btn-primary   { background: #c8102e; color: #fff; }
    .btn-secondary { background: #f1f5f9; color: #374151; border: 1px solid #e2e8f0; }
    .btn-dark      { background: #1e293b; color: #fff; }
    .btn-danger    { background: #ef4444; color: #fff; }
    .btn-sm        { padding: 5px 12px; font-size: 0.78rem; }
    table { width: 100%; border-collapse: collapse; }
    th { text-align: left; padding: 10px 14px; font-size: 0.72rem; text-transform: uppercase; letter-spacing: .05em; color: #64748b; border-bottom: 2px solid #f1f5f9; background: #f8fafc; }
    td { padding: 13px 14px; border-bottom: 1px solid #f1f5f9; font-size: 0.88rem; color: #374151; vertical-align: middle; }
    tr:last-child td { border-bottom: none; }
    tr:hover td { background: #fafbff; }
    .form-group { margin-bottom: 16px; }
    .form-group label { display: block; font-size: 0.82rem; font-weight: 600; color: #374151; margin-bottom: 5px; }
    .form-group input, .form-group select, .form-group textarea {
      width: 100%; padding: 9px 12px; border: 1px solid #e2e8f0; border-radius: 7px;
      font-size: 0.9rem; font-family: inherit; color: #1f2937; transition: border-color .2s;
    }
    .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
      outline: none; border-color: #c8102e; box-shadow: 0 0 0 3px rgba(200,16,46,.1);
    }
    .alert { padding: 12px 16px; border-radius: 8px; margin-bottom: 18px; font-size: 0.87rem; }
    .alert-error   { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; }
    .alert-success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; }
    .page-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 24px; flex-wrap: wrap; gap: 12px; }
    .page-header h1 { font-size: 1.4rem; font-weight: 800; color: #0f172a; }
    .overflow-auto { overflow-x: auto; }
    code { background: #f1f5f9; padding: 2px 7px; border-radius: 4px; font-size: 0.8rem; font-family: monospace; }

    @media (max-width: 768px) {
      body { flex-direction: column; }
      .sidebar { width: 100%; min-height: auto; border-bottom: 1px solid #334155; }
      .sidebar-nav { flex-direction: row; overflow-x: auto; padding: 8px; }
      .sidebar-section { display: none; }
      .sidebar-nav a { padding: 8px 12px; white-space: nowrap; }
      .main { min-height: auto; width: 100vw; }
      .content { padding: 16px; overflow-x: hidden; }
      .page-header { flex-direction: column; align-items: flex-start; }
      
      /* Responsive Tables for Mobile */
      table { display: block; overflow-x: auto; white-space: nowrap; -webkit-overflow-scrolling: touch; }
      th, td { padding: 10px; font-size: 0.8rem; }
    }
  </style>
</head>
<body>

<!-- Sidebar -->
<aside class="sidebar">
  <div class="sidebar-logo">
    <img src="/api/uploads/header-all-accounts.png" alt="IRCC">
    <strong>IRCC Admin</strong>
    <span>Management Panel</span>
  </div>
  <nav class="sidebar-nav">
    <div class="sidebar-section">Main</div>
    <?= adminNav('/admin/', 'DB', 'Dashboard', $adminActivePage ?? '') ?>
    <?= adminNav('/admin/applications.php', 'APP', 'Applications', $adminActivePage ?? '') ?>
    <?= adminNav('/admin/job-offers.php', 'JOB', 'Job Offers', $adminActivePage ?? '') ?>
    <?= adminNav('/admin/visas.php', 'LST', 'Visa Programs', $adminActivePage ?? '') ?>
    <?= adminNav('/admin/visa-records.php', 'VISA', 'Visa Records', $adminActivePage ?? '') ?>
    <?= adminNav('/admin/lmia-records.php', 'LMIA', 'LMIA Records', $adminActivePage ?? '') ?>
    <?= adminNav('/admin/work-permit-records.php', 'WP', 'Work Permits', $adminActivePage ?? '') ?>
    <?= adminNav('/admin/biometric-records.php', 'BIO', 'Biometrics', $adminActivePage ?? '') ?>
    <?= adminNav('/admin/recruitment-records.php', 'REC', 'Recruitment', $adminActivePage ?? '') ?>

    <div class="sidebar-section">Management</div>
    <?= adminNav('/admin/companies.php', 'CORP', 'Companies', $adminActivePage ?? '') ?>
    <?= adminNav('/admin/user-list.php', 'USER', 'User List', $adminActivePage ?? '') ?>
    <?= adminNav('/admin/user-add.php', 'ADD', 'Add User', $adminActivePage ?? '') ?>
    <?= adminNav('/admin/documents.php', 'FILE', 'Documents', $adminActivePage ?? '') ?>

    <div class="sidebar-section">Config</div>
    <?= adminNav('/admin/settings.php', 'SET', 'Settings', $adminActivePage ?? '') ?>
  </nav>
  <div class="sidebar-bottom">
    <a href="../" style="display:flex;align-items:center;gap:10px;padding:9px 16px;border-radius:8px;color:#64748b;font-size:0.83rem;margin-bottom:4px;">View Site</a>
    <a href="../logout.php" style="display:flex;align-items:center;gap:10px;padding:9px 16px;border-radius:8px;color:#f87171;font-size:0.83rem;">Sign Out</a>
  </div>
</aside>

<!-- Main -->
<div class="main">
  <div class="topbar">
    <div class="topbar-title"><?= htmlspecialchars($adminTitle) ?></div>
    <div class="topbar-user">
      <span style="font-size:0.83rem;"><?= htmlspecialchars($adminSession['user_id'] ?? 'Admin') ?></span>
      <div class="avatar">A</div>
    </div>
  </div>
  <div class="content">
