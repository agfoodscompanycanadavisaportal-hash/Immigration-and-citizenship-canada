<?php
/**
 * IRCC - Universal Search API
 * Searches directly in all JSON record tables for the given identifier.
 * No dependency on gov_datastore client sync - works directly with db.json.
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// Error handler - return JSON on errors
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    echo json_encode(['error' => 'Server Error: ' . $errstr]);
    exit;
});

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => 'Invalid request method']);
    exit;
}

$context        = trim($_POST['context'] ?? '');         // 'lmia', 'visa', 'job_offer', 'work_permit', 'biometric', 'recruitment'
$identifier_raw = trim($_POST['application_number'] ?? trim($_POST['uci_number'] ?? trim($_POST['passport_number'] ?? '')));
$dob_year       = trim($_POST['dob_year']  ?? '');
$dob_month      = trim($_POST['dob_month'] ?? '');
$dob_day        = trim($_POST['dob_day']   ?? '');

if (empty($identifier_raw)) {
    echo json_encode(['error' => 'Missing identifier. Please enter a valid number.']);
    exit;
}

$identifier = strtolower(trim($identifier_raw));

// Build DOB string if provided
$dob_provided = !empty($dob_year) && !empty($dob_month) && !empty($dob_day);
$dob_str = '';
if ($dob_provided) {
    $dob_str = $dob_year . '-' . str_pad($dob_month, 2, '0', STR_PAD_LEFT) . '-' . str_pad($dob_day, 2, '0', STR_PAD_LEFT);
}

/**
 * Universal identifier match function.
 * Checks all ID fields in a record.
 */
function matches_identifier(array $record, string $identifier): bool {
    $fields = [
        'app_number', 'application_number', 'uci', 'uci_number',
        'lmia_number', 'sponsorship_number', 'passport_number',
        'tracking_id', 'id'
    ];
    foreach ($fields as $f) {
        if (!empty($record[$f]) && strtolower(trim($record[$f])) === $identifier) {
            return true;
        }
    }
    return false;
}

/**
 * Check if record DOB matches supplied DOB.
 * Returns true if DOB check passes (either not provided, or matches).
 */
function dob_matches(array $record, string $dob_str): bool {
    if (empty($dob_str)) return true; // DOB not required
    $record_dob = trim($record['dob'] ?? '');
    if (empty($record_dob)) return true; // No DOB stored = pass
    return $record_dob === $dob_str;
}

/**
 * Format documents array for output.
 */
function format_documents(array $docs): array {
    $out = [];
    foreach ($docs as $d) {
        $out[] = [
            'label'    => $d['label'] ?? 'Document',
            'url'      => $d['url'] ?? '',
            'filename' => $d['filename'] ?? ''
        ];
    }
    return $out;
}

// ─── Route to the correct table based on context ─────────────────────────────

$result = null;

switch ($context) {

    // ── LMIA ─────────────────────────────────────────────────────────────────
    case 'lmia':
        $records = db_read('lmia_records');
        foreach ($records as $r) {
            if (matches_identifier($r, $identifier) && dob_matches($r, $dob_str)) {
                $result = [
                    'found'         => true,
                    'type'          => 'LMIA',
                    'full_name'     => $r['full_name'] ?? '',
                    'lmia_number'   => $r['lmia_number'] ?? '',
                    'app_number'    => $r['app_number'] ?? '',
                    'employer_name' => $r['employer_name'] ?? '',
                    'status'        => $r['status'] ?? 'In Progress',
                    'issue_date'    => $r['issue_date'] ?? '',
                    'expiry_date'   => $r['expiry_date'] ?? '',
                    'dob'           => $r['dob'] ?? '',
                    'remarks'       => $r['remarks'] ?? '',
                    'documents'     => format_documents($r['documents'] ?? []),
                ];
                break;
            }
        }
        break;

    // ── VISA ──────────────────────────────────────────────────────────────────
    case 'visa':
        $records = db_read('visa_records');
        foreach ($records as $r) {
            if (matches_identifier($r, $identifier) && dob_matches($r, $dob_str)) {
                $result = [
                    'found'         => true,
                    'type'          => 'Visa',
                    'full_name'     => $r['full_name'] ?? '',
                    'app_number'    => $r['app_number'] ?? '',
                    'uci'           => $r['uci'] ?? '',
                    'visa_type'     => $r['visa_type'] ?? '',
                    'employer_name' => $r['employer_name'] ?? '',
                    'status'        => $r['status'] ?? 'In Progress',
                    'issue_date'    => $r['issue_date'] ?? '',
                    'expiry_date'   => $r['expiry_date'] ?? '',
                    'dob'           => $r['dob'] ?? '',
                    'remarks'       => $r['remarks'] ?? '',
                    'documents'     => format_documents($r['documents'] ?? []),
                ];
                break;
            }
        }
        break;

    // ── JOB OFFER ─────────────────────────────────────────────────────────────
    case 'job_offer':
        $records = db_read('job_offer_letters');
        foreach ($records as $r) {
            if (matches_identifier($r, $identifier) && dob_matches($r, $dob_str)) {
                // Look up company name
                $companies = db_read('companies');
                $company_name = '';
                foreach ($companies as $c) {
                    if ($c['id'] === ($r['company_id'] ?? '')) {
                        $company_name = $c['name'];
                        break;
                    }
                }
                // Support both old (client_name) and new (full_name) field
                $person_name = $r['full_name'] ?? $r['client_name'] ?? '';
                $result = [
                    'found'               => true,
                    'type'                => 'Job Offer',
                    'full_name'           => $person_name,
                    'sponsorship_number'  => $r['sponsorship_number'] ?? '',
                    'app_number'          => $r['sponsorship_number'] ?? '',
                    'employer_name'       => $company_name ?: ($r['company_sponsorship_number'] ?? ''),
                    'company_name'        => $company_name,
                    'position_title'      => $r['position_title'] ?? '',
                    'visa_type'           => $r['visa_type'] ?? '',
                    'status'              => $r['status'] ?? 'Verified',
                    'issue_date'          => $r['issue_date'] ?? '',
                    'expiry_date'         => $r['expiry_date'] ?? '',
                    'confirmation_text'   => $r['confirmation_text'] ?? '',
                    'documents'           => format_documents($r['documents'] ?? []),
                ];
                break;
            }
        }
        break;

    // ── WORK PERMIT ───────────────────────────────────────────────────────────
    case 'work_permit':
        $records = db_read('work_permit_records');
        foreach ($records as $r) {
            if (matches_identifier($r, $identifier) && dob_matches($r, $dob_str)) {
                $result = [
                    'found'       => true,
                    'type'        => 'Work Permit',
                    'full_name'   => $r['full_name'] ?? '',
                    'app_number'  => $r['app_number'] ?? '',
                    'uci'         => $r['uci'] ?? '',
                    'status'      => $r['status'] ?? 'In Progress',
                    'issue_date'  => $r['issue_date'] ?? '',
                    'expiry_date' => $r['expiry_date'] ?? '',
                    'dob'         => $r['dob'] ?? '',
                    'remarks'     => $r['remarks'] ?? '',
                    'documents'   => format_documents($r['documents'] ?? []),
                ];
                break;
            }
        }
        break;

    // ── BIOMETRIC ─────────────────────────────────────────────────────────────
    case 'biometric':
        $records = db_read('biometric_records');
        foreach ($records as $r) {
            if (matches_identifier($r, $identifier) && dob_matches($r, $dob_str)) {
                $result = [
                    'found'       => true,
                    'type'        => 'Biometric',
                    'full_name'   => $r['full_name'] ?? '',
                    'uci'         => $r['uci'] ?? '',
                    'app_number'  => $r['app_number'] ?? '',
                    'status'      => $r['status'] ?? 'Valid',
                    'expiry_date' => $r['expiry_date'] ?? '',
                    'remarks'     => $r['remarks'] ?? '',
                    'documents'   => format_documents($r['documents'] ?? []),
                ];
                break;
            }
        }
        break;

    // ── RECRUITMENT ───────────────────────────────────────────────────────────
    case 'recruitment':
        $records = db_read('recruitment_records');
        foreach ($records as $r) {
            if (matches_identifier($r, $identifier) && dob_matches($r, $dob_str)) {
                // Support both old (employee_name) and new (full_name) field
                $person_name = $r['full_name'] ?? $r['employee_name'] ?? '';
                $result = [
                    'found'         => true,
                    'type'          => 'Recruitment',
                    'full_name'     => $person_name,
                    'app_number'    => $r['app_number'] ?? '',
                    'employer_name' => $r['employer_name'] ?? '',
                    'status'        => $r['status'] ?? 'In Progress',
                    'remarks'       => $r['remarks'] ?? '',
                    'documents'     => format_documents($r['documents'] ?? []),
                ];
                break;
            }
        }
        break;

    default:
        echo json_encode(['error' => 'Unknown portal context: ' . htmlspecialchars($context)]);
        exit;
}

if ($result) {
    echo json_encode([$result]);
} else {
    echo json_encode([]);
}
