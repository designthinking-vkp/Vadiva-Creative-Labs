<?php
/**
 * Vadiva Creative Labs - A-to-Z Admin API
 * Manages Events, Workshops, Registration Fees/Status, Live Registrations,
 * and Admin Authentication.
 */

header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit(0);
}

require_once __DIR__ . '/admin-auth.php';

$rawInput = file_get_contents('php://input');
$jsonInput = json_decode($rawInput, true);
if (!is_array($jsonInput)) {
    $jsonInput = array();
}
$action = $_GET['action'] ?? $_POST['action'] ?? $jsonInput['action'] ?? 'status';

function slugifyEventName($text) {
    $slug = strtolower(trim((string)$text));
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
    $slug = trim($slug, '-');
    return $slug ?: ('event-' . time());
}

function generateEventPrefix($title) {
    $words = preg_split('/\s+/', strtoupper(preg_replace('/[^A-Za-z0-9\s]/', '', (string)$title)));
    $letters = '';
    foreach ($words as $w) {
        if ($w !== '') $letters .= $w[0];
        if (strlen($letters) >= 3) break;
    }
    if (strlen($letters) < 2) $letters = 'VCL';
    return $letters . date('y');
}

function loadBackupRegistrations() {
    $backupFile = __DIR__ . '/event_registrations_backup.json';
    if (!file_exists($backupFile)) return array();
    $data = json_decode(@file_get_contents($backupFile), true);
    return is_array($data) ? $data : array();
}

function saveCatalogOverrides($eventsMap) {
    $payload = array(
        'updatedAt' => date('c'),
        'events' => $eventsMap
    );
    $ok = @file_put_contents(EVENTS_CATALOG_FILE, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), LOCK_EX);
    return $ok !== false;
}

switch ($action) {
    // ── Public Endpoints (No Auth) ─────────────────────────────────────────
    case 'public-events':
        $events = array_values(loadDynamicEventCatalog());
        echo json_encode(array(
            'success' => true,
            'events' => $events,
            'count' => count($events)
        ));
        break;

    case 'public-event':
        $slug = $_GET['slug'] ?? '';
        $event = getEventInfo($slug);
        if (!$event) {
            http_response_code(404);
            echo json_encode(array('success' => false, 'error' => 'Event or workshop not found.'));
            exit;
        }
        echo json_encode(array('success' => true, 'event' => $event));
        break;

    // ── Auth Endpoints ─────────────────────────────────────────────────────
    case 'login':
        $username = $jsonInput['username'] ?? $_POST['username'] ?? '';
        $password = $jsonInput['password'] ?? $_POST['password'] ?? '';
        if (!vadivaVerifyAdminLogin($username, $password)) {
            http_response_code(401);
            echo json_encode(array('success' => false, 'error' => 'Invalid username or password.'));
            exit;
        }
        $issued = vadivaIssueAdminToken($username ?: 'admin');
        echo json_encode(array(
            'success' => true,
            'token' => $issued['token'],
            'expiresAt' => $issued['expiresAt'],
            'user' => array('username' => $username ?: 'admin', 'role' => 'admin')
        ));
        break;

    case 'verify':
        $payload = vadivaVerifyAdminToken();
        if (!$payload) {
            http_response_code(401);
            echo json_encode(array('success' => false, 'authenticated' => false));
            exit;
        }
        echo json_encode(array('success' => true, 'authenticated' => true, 'user' => $payload['sub']));
        break;

    case 'change-password':
        vadivaRequireAdminAuth();
        $currentPassword = (string)($jsonInput['currentPassword'] ?? '');
        $newPassword = (string)($jsonInput['newPassword'] ?? '');
        $store = vadivaGetAdminAuthStore();
        if (!vadivaVerifyAdminLogin($store['username'] ?? 'admin', $currentPassword)) {
            http_response_code(400);
            echo json_encode(array('success' => false, 'error' => 'Current password is incorrect.'));
            exit;
        }
        if (strlen($newPassword) < 6) {
            http_response_code(400);
            echo json_encode(array('success' => false, 'error' => 'New password must be at least 6 characters.'));
            exit;
        }
        $store['passwordHash'] = password_hash($newPassword, PASSWORD_BCRYPT);
        $store['passwordChanged'] = true;
        $store['updatedAt'] = date('c');
        @file_put_contents(VADIVA_ADMIN_AUTH_FILE, json_encode($store, JSON_PRETTY_PRINT), LOCK_EX);
        echo json_encode(array('success' => true, 'message' => 'Admin password updated successfully.'));
        break;

    // ── Admin Dashboard & Events CRUD ──────────────────────────────────────
    case 'dashboard':
        vadivaRequireAdminAuth();
        $events = array_values(loadDynamicEventCatalog());
        $regs = loadBackupRegistrations();
        $paidRegs = 0;
        $totalRevenue = 0;
        foreach ($regs as $r) {
            $statusStr = strtolower($r['paymentStatus'] ?? $r['registrationStatus'] ?? $r['status'] ?? '');
            if (strpos($statusStr, 'paid') !== false || strpos($statusStr, 'confirmed') !== false || strpos($statusStr, 'free') !== false) {
                $paidRegs++;
                $totalRevenue += (int)($r['amountINR'] ?? $r['amountPaid'] ?? $r['feeINR'] ?? 0);
            }
        }
        $galleryFile = __DIR__ . '/gallery_data.json';
        $galleryData = file_exists($galleryFile) ? (json_decode(@file_get_contents($galleryFile), true) ?: array()) : array();

        echo json_encode(array(
            'success' => true,
            'stats' => array(
                'totalEvents' => count($events),
                'openEvents' => count(array_filter($events, function ($e) { return ($e['status'] ?? 'open') === 'open'; })),
                'totalRegistrations' => count($regs),
                'paidRegistrations' => $paidRegs,
                'totalRevenueINR' => $totalRevenue,
                'mediaCount' => count($galleryData['media'] ?? array()),
                'albumCount' => count($galleryData['albums'] ?? array()),
                'flipbookCount' => count($galleryData['flipbooks'] ?? array())
            ),
            'recentRegistrations' => array_slice(array_reverse($regs), 0, 8)
        ));
        break;

    case 'events':
        vadivaRequireAdminAuth();
        $events = array_values(loadDynamicEventCatalog());
        $regs = loadBackupRegistrations();
        $counts = array();
        $revenues = array();
        foreach ($regs as $r) {
            $evKey = $r['eventSlug'] ?? $r['event'] ?? '';
            $ev = getEventInfo($evKey ?: ($r['eventName'] ?? ''));
            $id = $ev['id'] ?? $evKey;
            if (!$id) continue;
            $counts[$id] = ($counts[$id] ?? 0) + 1;
            $statusStr = strtolower($r['paymentStatus'] ?? $r['registrationStatus'] ?? $r['status'] ?? '');
            if (strpos($statusStr, 'paid') !== false || strpos($statusStr, 'confirmed') !== false || strpos($statusStr, 'free') !== false) {
                $revenues[$id] = ($revenues[$id] ?? 0) + (int)($r['amountINR'] ?? $r['amountPaid'] ?? $r['feeINR'] ?? 0);
            }
        }
        foreach ($events as &$ev) {
            $id = $ev['id'];
            $ev['registrationCount'] = $counts[$id] ?? 0;
            $ev['revenueINR'] = $revenues[$id] ?? 0;
        }
        echo json_encode(array('success' => true, 'events' => $events));
        break;

    case 'save-event':
        vadivaRequireAdminAuth();
        $input = !empty($jsonInput) ? $jsonInput : $_POST;
        $title = trim(strip_tags($input['title'] ?? ''));
        if ($title === '') {
            http_response_code(400);
            echo json_encode(array('success' => false, 'error' => 'Event or Workshop title is required.'));
            exit;
        }

        $catalog = loadDynamicEventCatalog();
        $slug = trim($input['slug'] ?? $input['id'] ?? '');
        if ($slug === '') {
            $slug = slugifyEventName($title);
            $baseSlug = $slug;
            $idx = 2;
            while (isset($catalog[$slug])) {
                $slug = $baseSlug . '-' . $idx++;
            }
        } else {
            $slug = slugifyEventName($slug);
        }

        $existing = $catalog[$slug] ?? array();
        $feeINR = max(0, (int)($input['feeINR'] ?? $existing['feeINR'] ?? 0));
        $status = in_array($input['status'] ?? '', array('open', 'opening_soon', 'closed'), true)
            ? $input['status']
            : ($existing['status'] ?? 'open');
        $type = in_array($input['type'] ?? '', array('event', 'workshop'), true)
            ? $input['type']
            : ($existing['type'] ?? 'workshop');

        $highlights = $input['highlights'] ?? ($existing['highlights'] ?? array());
        if (is_string($highlights)) {
            $highlights = array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', $highlights))));
        }

        $locations = $input['locations'] ?? ($existing['locations'] ?? array());
        if (is_string($locations)) {
            $locations = array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', $locations))));
        }
        $venue = trim(strip_tags($input['venue'] ?? $existing['venue'] ?? 'Vadiva Creative Labs, Chennai'));
        if (empty($locations) && $venue !== '') {
            $locations = array($venue);
        }

        $isBuiltIn = !empty($existing['builtIn']);
        $defaultUrl = $isBuiltIn ? ($existing['url'] ?? ('/' . $slug . '.html')) : ('/event.html?slug=' . urlencode($slug));
        $customUrl = trim($input['url'] ?? '');
        $finalUrl = $customUrl !== '' ? $customUrl : $defaultUrl;

        $rawPrefix = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)($input['prefix'] ?? '')));
        $finalPrefix = $rawPrefix !== '' ? $rawPrefix : (!empty($existing['prefix']) ? $existing['prefix'] : generateEventPrefix($title));

        $savedEvent = array_merge($existing, array(
            'id' => $slug,
            'slug' => $slug,
            'type' => $type,
            'tabName' => trim(strip_tags($input['tabName'] ?? $existing['tabName'] ?? $title)),
            'title' => $title,
            'tagline' => trim(strip_tags($input['tagline'] ?? $existing['tagline'] ?? '')),
            'badge' => trim(strip_tags($input['badge'] ?? $existing['badge'] ?? ($type === 'workshop' ? 'Hands-on Workshop' : 'Flagship Event'))),
            'date' => trim(strip_tags($input['date'] ?? $existing['date'] ?? 'TBA')),
            'time' => trim(strip_tags($input['time'] ?? $existing['time'] ?? 'TBA')),
            'venue' => $venue,
            'ageGroup' => trim(strip_tags($input['ageGroup'] ?? $existing['ageGroup'] ?? 'All Ages')),
            'feeINR' => $feeINR,
            'amountPaise' => $feeINR * 100,
            'prefix' => $finalPrefix,
            'status' => $status,
            'description' => trim(strip_tags($input['description'] ?? $existing['description'] ?? '')),
            'poster' => trim($input['poster'] ?? $existing['poster'] ?? '/assets/logo.png'),
            'url' => $finalUrl,
            'highlights' => $highlights,
            'locations' => $locations,
            'featured' => !empty($input['featured']),
            'builtIn' => $isBuiltIn,
            'sortOrder' => isset($input['sortOrder']) ? (int)$input['sortOrder'] : ($existing['sortOrder'] ?? (count($catalog) + 1)),
            'createdAt' => $existing['createdAt'] ?? date('c'),
            'updatedAt' => date('c')
        ));

        // Load existing raw overrides file and update this slug
        $overrides = array();
        if (file_exists(EVENTS_CATALOG_FILE)) {
            $raw = json_decode(@file_get_contents(EVENTS_CATALOG_FILE), true);
            $overrides = $raw['events'] ?? $raw ?? array();
            if (!is_array($overrides)) $overrides = array();
        }
        $overrides[$slug] = $savedEvent;

        if (!saveCatalogOverrides($overrides)) {
            http_response_code(500);
            echo json_encode(array('success' => false, 'error' => 'Failed to save event catalog to disk. Check api/ directory permissions.'));
            exit;
        }

        echo json_encode(array('success' => true, 'event' => $savedEvent));
        break;

    case 'delete-event':
        vadivaRequireAdminAuth();
        $slug = trim($jsonInput['slug'] ?? $_POST['slug'] ?? $_GET['slug'] ?? '');
        if ($slug === '') {
            http_response_code(400);
            echo json_encode(array('success' => false, 'error' => 'Event slug is required.'));
            exit;
        }
        global $DEFAULT_EVENT_CATALOG;
        if (isset($DEFAULT_EVENT_CATALOG[$slug])) {
            http_response_code(400);
            echo json_encode(array('success' => false, 'error' => 'Built-in flagship events cannot be deleted, but you can close or edit them.'));
            exit;
        }
        $overrides = array();
        if (file_exists(EVENTS_CATALOG_FILE)) {
            $raw = json_decode(@file_get_contents(EVENTS_CATALOG_FILE), true);
            $overrides = $raw['events'] ?? $raw ?? array();
        }
        unset($overrides[$slug]);
        saveCatalogOverrides($overrides);
        echo json_encode(array('success' => true, 'deleted' => $slug));
        break;

    case 'registrations':
        vadivaRequireAdminAuth();
        $regs = array_reverse(loadBackupRegistrations());
        $filterEvent = trim($_GET['event'] ?? '');
        $search = strtolower(trim($_GET['q'] ?? ''));

        $filtered = array_values(array_filter($regs, function ($r) use ($filterEvent, $search) {
            if ($filterEvent !== '' && $filterEvent !== 'all') {
                $ev = getEventInfo($r['eventSlug'] ?? $r['event'] ?? $r['eventName'] ?? '');
                $id = $ev['id'] ?? ($r['eventSlug'] ?? $r['event'] ?? '');
                if ($id !== $filterEvent) return false;
            }
            if ($search !== '') {
                $hay = strtolower(implode(' ', array(
                    $r['uid'] ?? $r['participantUID'] ?? '',
                    $r['studentName'] ?? '',
                    $r['parentName'] ?? '',
                    $r['schoolName'] ?? '',
                    $r['email'] ?? '',
                    $r['razorpayPaymentId'] ?? $r['paymentId'] ?? '',
                    $r['eventName'] ?? ''
                )));
                if (strpos($hay, $search) === false) return false;
            }
            return true;
        }));

        echo json_encode(array(
            'success' => true,
            'registrations' => $filtered,
            'total' => count($filtered)
        ));
        break;

    case 'status':
    default:
        echo json_encode(array(
            'status' => 'online',
            'service' => 'Vadiva A-to-Z Admin API',
            'version' => '3.0.0',
            'timestamp' => date('c')
        ));
        break;
}
