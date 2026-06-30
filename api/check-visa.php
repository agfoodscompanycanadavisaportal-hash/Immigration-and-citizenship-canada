<?php
/**
 * IRCC - Optimized Universal Search API
 * Query Engine built on indexed SQLite database with format-agnostic matching.
 */

// Force clear output buffers and set strict JSON headers
while (ob_get_level()) {
    ob_end_clean();
}
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// ─── Standardized Exception & Error Responses ──────────────────────────────
function send_json_error(string $message, string $code = 'SERVER_ERROR', string $type = 'RuntimeException', int $status = 500) {
    http_response_code($status);
    echo json_encode([
        'error' => true,
        'error_code' => $code,
        'error_type' => $type,
        'user_friendly_message' => $message
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

set_error_handler(function($errno, $errstr, $errfile, $errline) {
    if (!(error_reporting() & $errno)) {
        return false;
    }
    // Convert warnings/errors into exceptions caught by the main try-catch block
    throw new ErrorException($errstr, 0, $errno, $errfile, $errline);
});

try {
    require_once __DIR__ . '/../includes/config.php';
    require_once __DIR__ . '/../includes/db.php';
    require_once __DIR__ . '/../includes/proxy_manager.php';

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        send_json_error('অনুরোধের মাধ্যমটি সঠিক নয়। শুধুমাত্র POST অনুরোধ গ্রহণযোগ্য।', 'INVALID_METHOD', 'HttpRequestException', 405);
    }

    // ─── Normalization Helpers ─────────────────────────────────────────────────
    
    // String Normalizer: Trim, lowercase, Unicode Form C normalization
    function normalize_text(?string $text): string {
        if ($text === null) return '';
        $text = trim($text);
        $text = preg_replace('/\s+/', ' ', $text); // collapse whitespace
        if (class_exists('Normalizer')) {
            $norm = Normalizer::normalize($text, Normalizer::FORM_C);
            if ($norm !== false) {
                $text = $norm;
            }
        }
        return mb_strtolower($text, 'UTF-8');
    }

    // Date Normalizer: Converts input string into standard YYYYMMDD string or returns null
    function normalize_date_to_internal(?string $dateStr): ?string {
        if ($dateStr === null) return null;
        $dateStr = trim($dateStr);
        if (empty($dateStr)) return null;

        // Try stripping delimiters to check digit patterns
        $clean = preg_replace('/\D/', '', $dateStr);
        if (strlen($clean) === 8) {
            // YYYYMMDD check
            $year = (int)substr($clean, 0, 4);
            $month = (int)substr($clean, 4, 2);
            $day = (int)substr($clean, 6, 2);
            if ($year >= 1900 && $year <= date('Y') + 10 && $month >= 1 && $month <= 12 && $day >= 1 && $day <= 31) {
                return $clean;
            }
            // DDMMYYYY check
            $day = (int)substr($clean, 0, 2);
            $month = (int)substr($clean, 2, 2);
            $year = (int)substr($clean, 4, 4);
            if ($year >= 1900 && $year <= date('Y') + 10 && $month >= 1 && $month <= 12 && $day >= 1 && $day <= 31) {
                return sprintf('%04d%02d%02d', $year, $month, $day);
            }
        }

        // Try PHP standard string-to-timestamp conversions
        $time = strtotime($dateStr);
        if ($time !== false) {
            return date('Ymd', $time);
        }

        // Apply multiple parsing formats manually
        $formats = [
            'd/m/Y', 'd-m-Y', 'd.m.Y',
            'm/d/Y', 'm-d-Y', 'm.d.Y',
            'Y/m/d', 'Y-m-d', 'Y.m.d',
            'd M Y', 'd F Y', 'M d, Y', 'F d, Y', 'Y M d'
        ];
        foreach ($formats as $fmt) {
            $d = DateTime::createFromFormat($fmt, $dateStr);
            if ($d !== false) {
                $errors = DateTime::getLastErrors();
                if (empty($errors['warning_count']) && empty($errors['error_count'])) {
                    return $d->format('Ymd');
                }
            }
        }
        return null;
    }

    // ─── Extract Inputs & Parameter Normalizations ────────────────────────────
    $context = trim($_POST['context'] ?? '');
    if (empty($context)) {
        send_json_error('সার্চ কনটেক্সট দেওয়া হয়নি।', 'MISSING_CONTEXT', 'InputValidationException', 400);
    }

    // Parse identifier (handles application_number, uci_number, or passport_number fields)
    $raw_identifier = trim($_POST['application_number'] ?? trim($_POST['uci_number'] ?? trim($_POST['passport_number'] ?? '')));
    $identifier = normalize_text($raw_identifier);

    // Parse DOB input (handles single 'dob' field or separate Year/Month/Day inputs)
    $dob_input = trim($_POST['dob'] ?? '');
    if (empty($dob_input)) {
        $dob_year = trim($_POST['dob_year'] ?? '');
        $dob_month = trim($_POST['dob_month'] ?? '');
        $dob_day = trim($_POST['dob_day'] ?? '');
        if (!empty($dob_year) && !empty($dob_month) && !empty($dob_day)) {
            $dob_input = $dob_year . '-' . $dob_month . '-' . $dob_day;
        }
    }
    $normalized_dob = normalize_date_to_internal($dob_input);

    // Optional fields for advanced multi-criteria matching
    $passport_input = normalize_text($_POST['passport_number'] ?? '');
    $issue_date_input = normalize_date_to_internal($_POST['issue_date'] ?? '');
    $name_input = normalize_text($_POST['full_name'] ?? $_POST['client_name'] ?? '');

    if (empty($identifier) && empty($passport_input) && empty($name_input)) {
        send_json_error('অনুগ্রহ করে সার্চ করার জন্য একটি সঠিক নাম্বার বা নাম ইনপুট দিন।', 'MISSING_IDENTIFIER', 'InputValidationException', 400);
    }

    // Helper to structure output documents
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

    // Connect to SQLite backend
    $pdo = get_sqlite_connection();
    $result = null;

    // ─── Query Builder & Execution Phase ──────────────────────────────────────
    switch ($context) {

        case 'lmia':
            $sql = "SELECT * FROM lmia_records WHERE 1=1";
            $params = [];

            if (!empty($identifier)) {
                $sql .= " AND (lmia_number = :id COLLATE NOCASE OR app_number = :id COLLATE NOCASE OR uci = :id COLLATE NOCASE OR passport_number = :id COLLATE NOCASE)";
                $params[':id'] = $identifier;
            }

            if (!empty($name_input)) {
                $sql .= " AND full_name LIKE :name COLLATE NOCASE";
                $params[':name'] = '%' . $name_input . '%';
            }

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $records = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Filter by DOB in PHP for format-agnostic checks
            foreach ($records as $r) {
                $record_dob = normalize_date_to_internal($r['dob'] ?? '');
                
                // If input DOB is provided, check matching. If not provided or record lacks DOB, pass.
                if (!empty($normalized_dob) && !empty($record_dob) && $record_dob !== $normalized_dob) {
                    continue;
                }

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
                    'documents'     => format_documents(json_decode($r['documents'] ?? '[]', true) ?: []),
                ];
                break;
            }
            break;

        case 'visa':
            $sql = "SELECT * FROM visa_records WHERE 1=1";
            $params = [];

            if (!empty($identifier)) {
                $sql .= " AND (app_number = :id COLLATE NOCASE OR uci = :id COLLATE NOCASE OR passport_number = :id COLLATE NOCASE)";
                $params[':id'] = $identifier;
            }

            if (!empty($passport_input)) {
                $sql .= " AND passport_number = :passport COLLATE NOCASE";
                $params[':passport'] = $passport_input;
            }

            if (!empty($name_input)) {
                $sql .= " AND full_name LIKE :name COLLATE NOCASE";
                $params[':name'] = '%' . $name_input . '%';
            }

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $records = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Format-agnostic filtering for DOB and Application Issue Date in PHP
            foreach ($records as $r) {
                $record_dob = normalize_date_to_internal($r['dob'] ?? '');
                if (!empty($normalized_dob) && !empty($record_dob) && $record_dob !== $normalized_dob) {
                    continue;
                }

                $record_issue = normalize_date_to_internal($r['issue_date'] ?? '');
                if (!empty($issue_date_input) && !empty($record_issue) && $record_issue !== $issue_date_input) {
                    continue;
                }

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
                    'documents'     => format_documents(json_decode($r['documents'] ?? '[]', true) ?: []),
                ];
                break;
            }
            break;

        case 'job_offer':
            $sql = "SELECT j.*, c.name as company_name 
                    FROM job_offer_letters j
                    LEFT JOIN companies c ON j.company_id = c.id
                    WHERE 1=1";
            $params = [];

            if (!empty($identifier)) {
                $sql .= " AND (j.sponsorship_number = :id COLLATE NOCASE OR j.passport_number = :id COLLATE NOCASE OR j.company_sponsorship_number = :id COLLATE NOCASE)";
                $params[':id'] = $identifier;
            }

            if (!empty($name_input)) {
                $sql .= " AND (j.client_name LIKE :name COLLATE NOCASE OR j.full_name LIKE :name COLLATE NOCASE)";
                $params[':name'] = '%' . $name_input . '%';
            }

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $records = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($records as $r) {
                $record_dob = normalize_date_to_internal($r['dob'] ?? '');
                if (!empty($normalized_dob) && !empty($record_dob) && $record_dob !== $normalized_dob) {
                    continue;
                }

                $person_name = $r['full_name'] ?? $r['client_name'] ?? '';
                $result = [
                    'found'               => true,
                    'type'                => 'Job Offer',
                    'full_name'           => $person_name,
                    'sponsorship_number'  => $r['sponsorship_number'] ?? '',
                    'app_number'          => $r['sponsorship_number'] ?? '',
                    'employer_name'       => $r['company_name'] ?: ($r['company_sponsorship_number'] ?? 'Authorized Canadian Employer'),
                    'company_name'        => $r['company_name'] ?? '',
                    'position_title'      => $r['position_title'] ?? '',
                    'visa_type'           => $r['visa_type'] ?? '',
                    'status'              => $r['status'] ?? 'Verified',
                    'issue_date'          => $r['issue_date'] ?? '',
                    'expiry_date'         => $r['expiry_date'] ?? '',
                    'confirmation_text'   => $r['confirmation_text'] ?? '',
                    'documents'           => format_documents(json_decode($r['documents'] ?? '[]', true) ?: []),
                ];
                break;
            }
            break;

        case 'work_permit':
            $sql = "SELECT * FROM work_permit_records WHERE 1=1";
            $params = [];
            if (!empty($identifier)) {
                $sql .= " AND (app_number = :id COLLATE NOCASE OR uci = :id COLLATE NOCASE OR passport_number = :id COLLATE NOCASE)";
                $params[':id'] = $identifier;
            }
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $records = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($records as $r) {
                $record_dob = normalize_date_to_internal($r['dob'] ?? '');
                if (!empty($normalized_dob) && !empty($record_dob) && $record_dob !== $normalized_dob) {
                    continue;
                }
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
                    'documents'   => format_documents(json_decode($r['documents'] ?? '[]', true) ?: []),
                ];
                break;
            }
            break;

        case 'biometric':
            $sql = "SELECT * FROM biometric_records WHERE 1=1";
            $params = [];
            if (!empty($identifier)) {
                $sql .= " AND (app_number = :id COLLATE NOCASE OR uci = :id COLLATE NOCASE OR passport_number = :id COLLATE NOCASE)";
                $params[':id'] = $identifier;
            }
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $records = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($records as $r) {
                $record_dob = normalize_date_to_internal($r['dob'] ?? '');
                if (!empty($normalized_dob) && !empty($record_dob) && $record_dob !== $normalized_dob) {
                    continue;
                }
                $result = [
                    'found'       => true,
                    'type'        => 'Biometric',
                    'full_name'   => $r['full_name'] ?? '',
                    'uci'         => $r['uci'] ?? '',
                    'app_number'  => $r['app_number'] ?? '',
                    'status'      => $r['status'] ?? 'Valid',
                    'expiry_date' => $r['expiry_date'] ?? '',
                    'remarks'     => $r['remarks'] ?? '',
                    'documents'   => format_documents(json_decode($r['documents'] ?? '[]', true) ?: []),
                ];
                break;
            }
            break;

        case 'recruitment':
            $sql = "SELECT * FROM recruitment_records WHERE 1=1";
            $params = [];
            if (!empty($identifier)) {
                $sql .= " AND (app_number = :id COLLATE NOCASE OR uci = :id COLLATE NOCASE OR passport_number = :id COLLATE NOCASE)";
                $params[':id'] = $identifier;
            }
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $records = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($records as $r) {
                $record_dob = normalize_date_to_internal($r['dob'] ?? '');
                if (!empty($normalized_dob) && !empty($record_dob) && $record_dob !== $normalized_dob) {
                    continue;
                }
                $person_name = $r['full_name'] ?? $r['employee_name'] ?? '';
                $result = [
                    'found'         => true,
                    'type'          => 'Recruitment',
                    'full_name'     => $person_name,
                    'app_number'    => $r['app_number'] ?? '',
                    'employer_name' => $r['employer_name'] ?? '',
                    'status'        => $r['status'] ?? 'In Progress',
                    'remarks'       => $r['remarks'] ?? '',
                    'documents'     => format_documents(json_decode($r['documents'] ?? '[]', true) ?: []),
                ];
                break;
            }
            break;

        default:
            send_json_error('অজানা সার্চ কনটেক্সট: ' . htmlspecialchars($context), 'UNKNOWN_CONTEXT', 'InputValidationException', 400);
    }

    // Return structured matching records array or empty array if none found
    if ($result) {
        echo json_encode([$result], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    } else {
        echo json_encode([], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }

} catch (Exception $e) {
    // Log complete stack trace inside system error logs
    @file_put_contents(__DIR__ . '/api_error.log', date('[Y-m-d H:i:s] ') . 'Exception: ' . $e->getMessage() . "\n" . $e->getTraceAsString() . "\n", FILE_APPEND);
    
    send_json_error(
        'সার্ভারে একটি অভ্যন্তরীণ ত্রুটি ঘটেছে। অনুগ্রহ করে পুনরায় চেষ্টা করুন।',
        'INTERNAL_DATABASE_ERROR',
        get_class($e),
        500
    );
}
