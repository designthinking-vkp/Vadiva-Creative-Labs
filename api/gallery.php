<?php
/**
 * Vadiva Creative Labs - Gallery & Media API (v3.0)
 * Server-persisted Gallery Media, Event Albums, Interactive Flipbooks, and Uploads.
 * Reads/writes api/gallery_data.json (auto-seeded on first run).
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

$dataFile = __DIR__ . '/gallery_data.json';
$uploadsDir = __DIR__ . '/../assets/uploads/';

if (!file_exists($uploadsDir)) {
    @mkdir($uploadsDir, 0755, true);
}

$rawInput = file_get_contents('php://input');
$jsonInput = json_decode($rawInput, true);
if (!is_array($jsonInput)) {
    $jsonInput = array();
}
$action = $_GET['action'] ?? $_POST['action'] ?? $jsonInput['action'] ?? 'list';

function getDefaultGalleryData() {
    return array(
        'updatedAt' => date('c'),
        'categories' => array(
            'Tech Events',
            'Workshops',
            'Competitions',
            'Student Activities',
            'Achievements'
        ),
        'flipbooks' => array(
            array(
                'id' => 'fb_malaysia_painted',
                'title' => "Protospark Malaysia — Painted Collector's Edition",
                'subtitle' => 'Interactive 16-Page Illustrated Flipbook',
                'description' => 'Hand-crafted painted edition documenting student innovators, robotics prototypes, cultural exchange, and international finals in Kuala Lumpur.',
                'badge' => 'Collector Edition',
                'coverUrl' => '/assets/flipbooks/cover-painted.jpg',
                'flipbookUrl' => '/assets/flipbooks/protospark-malaysia-painted.html',
                'year' => '2026',
                'featured' => true
            ),
            array(
                'id' => 'fb_malaysia_photobook',
                'title' => 'Protospark Malaysia — Photo Book Flipbook',
                'subtitle' => 'Official Event Photography Journal',
                'description' => 'High-resolution photography book capturing jury pitches, hardware demos, team collaboration, and award ceremony moments in Malaysia.',
                'badge' => 'Photo Journal',
                'coverUrl' => '/assets/flipbooks/cover-photobook.png',
                'flipbookUrl' => '/assets/flipbooks/protospark-malaysia-photobook.html',
                'year' => '2026',
                'featured' => true
            )
        ),
        'albums' => array(
            array(
                'id' => 'alb_techfest26',
                'title' => 'Vadiva Tech & Design Fest 2026',
                'category' => 'Tech Events',
                'year' => '2026',
                'location' => 'Chennai',
                'description' => '3 electrifying days of robotics arenas, RC flight lines, hardware builds, and student exhibitions.',
                'coverUrl' => '/assets/techfest/Vadiva Tech&Design Fest.jpeg'
            ),
            array(
                'id' => 'alb_protospark26',
                'title' => 'Protospark 2026 Grand Finale',
                'category' => 'Competitions',
                'year' => '2026',
                'location' => 'Chennai & Kuala Lumpur',
                'description' => 'Student founders defending physical prototypes before industry jury panels for innovation grants.',
                'coverUrl' => '/assets/protospark/Vadiva tech&design Fest 2.jpeg'
            ),
            array(
                'id' => 'alb_maayavanam',
                'title' => 'Camp Maayavanam Eco-Tech Immersions',
                'category' => 'Student Activities',
                'year' => '2026',
                'location' => 'Maayavanam Campus',
                'description' => 'Outdoor aerial robotics, telemetry labs, and sustainable engineering under open skies.',
                'coverUrl' => '/assets/maayvanam/Drone.jpeg'
            )
        ),
        'media' => array(
            array(
                'id' => 'med_01',
                'type' => 'photo',
                'title' => 'Robotics Arena Live Matches - Tech Fest 2026',
                'description' => 'High-velocity soccer robotics and maze obstacle navigation challenge during day 2 of Vadiva Tech Fest.',
                'fileUrl' => '/assets/techfest/Vadiva Tech&Design Fest.jpeg',
                'thumbnailUrl' => '/assets/techfest/Vadiva Tech&Design Fest.jpeg',
                'albumId' => 'alb_techfest26',
                'albumName' => 'Vadiva Tech & Design Fest 2026',
                'categoryName' => 'Tech Events',
                'year' => '2026',
                'featured' => true,
                'uploadDate' => '2026-10-24'
            ),
            array(
                'id' => 'med_02',
                'type' => 'photo',
                'title' => 'Protospark Pitch Arena Jury Defense',
                'description' => 'Student founders defending physical thermodynamic prototypes before industry jury panel for startup grant funding.',
                'fileUrl' => '/assets/protospark/Vadiva tech&design Fest 2.jpeg',
                'thumbnailUrl' => '/assets/protospark/Vadiva tech&design Fest 2.jpeg',
                'albumId' => 'alb_protospark26',
                'albumName' => 'Protospark 2026 Grand Finale',
                'categoryName' => 'Competitions',
                'year' => '2026',
                'featured' => true,
                'uploadDate' => '2026-10-31'
            ),
            array(
                'id' => 'med_03',
                'type' => 'photo',
                'title' => 'Custom RC Aeroplane Flight Line Demonstration',
                'description' => 'Aviation flight dynamics line showing custom built lightweight RC planes engineered by high-school students.',
                'fileUrl' => '/assets/techfest/Vadiva Tech&design 3.jpeg',
                'thumbnailUrl' => '/assets/techfest/Vadiva Tech&design 3.jpeg',
                'albumId' => 'alb_techfest26',
                'albumName' => 'Vadiva Tech & Design Fest 2026',
                'categoryName' => 'Tech Events',
                'year' => '2026',
                'featured' => true,
                'uploadDate' => '2026-10-25'
            ),
            array(
                'id' => 'med_04',
                'type' => 'photo',
                'title' => 'Camp Maayavanam Quadcopter Telemetry Lab',
                'description' => 'Outdoor aerial robotics and sensor telemetry calibration under open skies during Camp Maayavanam.',
                'fileUrl' => '/assets/maayvanam/Drone.jpeg',
                'thumbnailUrl' => '/assets/maayvanam/Drone.jpeg',
                'albumId' => 'alb_maayavanam',
                'albumName' => 'Camp Maayavanam Eco-Tech Immersions',
                'categoryName' => 'Student Activities',
                'year' => '2026',
                'featured' => true,
                'uploadDate' => '2026-06-12'
            ),
            array(
                'id' => 'med_05',
                'type' => 'video',
                'title' => 'Vadiva Tech Fest 2026 Official Highlight Reel',
                'description' => 'Cinematic recap of 3 electrifying days of innovation, 5000+ student delegates, and 17 hands-on competitive arenas.',
                'fileUrl' => 'https://assets.mixkit.co/videos/preview/mixkit-drone-flying-over-a-green-field-42416-large.mp4',
                'thumbnailUrl' => '/assets/techfest/national level.jpeg',
                'albumId' => 'alb_techfest26',
                'albumName' => 'Vadiva Tech & Design Fest 2026',
                'categoryName' => 'Tech Events',
                'year' => '2026',
                'featured' => true,
                'uploadDate' => '2026-11-02'
            )
        )
    );
}

function loadGalleryData($dataFile) {
    if (file_exists($dataFile)) {
        $decoded = json_decode(@file_get_contents($dataFile), true);
        if (is_array($decoded) && isset($decoded['media'])) {
            return $decoded;
        }
    }
    $seed = getDefaultGalleryData();
    @file_put_contents($dataFile, json_encode($seed, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), LOCK_EX);
    return $seed;
}

function saveGalleryData($dataFile, $data) {
    $data['updatedAt'] = date('c');
    $ok = @file_put_contents($dataFile, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), LOCK_EX);
    return $ok !== false;
}

function handleUpload($uploadsDir) {
    vadivaRequireAdminAuth();

    if (!isset($_FILES['file'])) {
        http_response_code(400);
        echo json_encode(array('success' => false, 'error' => 'No file uploaded.'));
        return;
    }

    $file = $_FILES['file'];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        http_response_code(400);
        echo json_encode(array('success' => false, 'error' => 'Upload error code: ' . $file['error']));
        return;
    }

    $allowedMime = array(
        'image/jpeg' => 'jpg',
        'image/jpg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
        'video/mp4' => 'mp4',
        'video/webm' => 'webm'
    );

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!isset($allowedMime[$mime])) {
        http_response_code(415);
        echo json_encode(array('success' => false, 'error' => 'Unsupported file type: ' . $mime . '. Allowed: JPG, PNG, WebP, GIF, MP4, WebM.'));
        return;
    }

    $ext = $allowedMime[$mime];
    $safeBase = preg_replace('/[^a-zA-Z0-9_-]/', '_', pathinfo($file['name'], PATHINFO_FILENAME));
    $safeName = 'vadiva_' . date('Ymd_His') . '_' . substr(md5(uniqid('', true)), 0, 6) . '_' . substr($safeBase, 0, 24) . '.' . $ext;
    $targetPath = $uploadsDir . $safeName;

    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        echo json_encode(array(
            'success' => true,
            'url' => '/assets/uploads/' . $safeName,
            'filename' => $safeName,
            'mime' => $mime,
            'type' => strpos($mime, 'video/') === 0 ? 'video' : 'photo',
            'size' => $file['size']
        ));
    } else {
        http_response_code(500);
        echo json_encode(array('success' => false, 'error' => 'Failed to move uploaded file. Check assets/uploads permissions.'));
    }
}

switch ($action) {
    case 'list':
        $data = loadGalleryData($dataFile);
        echo json_encode(array(
            'success' => true,
            'categories' => $data['categories'] ?? array(),
            'flipbooks' => $data['flipbooks'] ?? array(),
            'albums' => $data['albums'] ?? array(),
            'media' => $data['media'] ?? array(),
            'updatedAt' => $data['updatedAt'] ?? date('c')
        ));
        break;

    case 'upload':
        handleUpload($uploadsDir);
        break;

    case 'save-media':
        vadivaRequireAdminAuth();
        $data = loadGalleryData($dataFile);
        $input = !empty($jsonInput) ? $jsonInput : $_POST;
        $title = trim(strip_tags($input['title'] ?? ''));
        $fileUrl = trim($input['fileUrl'] ?? '');
        if ($title === '' || $fileUrl === '') {
            http_response_code(400);
            echo json_encode(array('success' => false, 'error' => 'Title and Media File/URL are required.'));
            exit;
        }

        $id = trim($input['id'] ?? '');
        if ($id === '') {
            $id = 'med_' . substr(md5(uniqid('', true)), 0, 8);
        }

        $albumId = trim($input['albumId'] ?? '');
        $albumName = trim(strip_tags($input['albumName'] ?? 'General Gallery'));
        if ($albumId !== '') {
            foreach ($data['albums'] as $alb) {
                if (($alb['id'] ?? '') === $albumId) {
                    $albumName = $alb['title'];
                    break;
                }
            }
        }

        $item = array(
            'id' => $id,
            'type' => ($input['type'] ?? 'photo') === 'video' ? 'video' : 'photo',
            'title' => $title,
            'description' => trim(strip_tags($input['description'] ?? '')),
            'fileUrl' => $fileUrl,
            'thumbnailUrl' => trim($input['thumbnailUrl'] ?? '') ?: $fileUrl,
            'albumId' => $albumId,
            'albumName' => $albumName,
            'categoryName' => trim(strip_tags($input['categoryName'] ?? 'Tech Events')),
            'year' => trim(strip_tags($input['year'] ?? date('Y'))),
            'featured' => !empty($input['featured']),
            'uploadDate' => trim($input['uploadDate'] ?? '') ?: date('Y-m-d')
        );

        $found = false;
        foreach ($data['media'] as $idx => $existing) {
            if (($existing['id'] ?? '') === $id) {
                $data['media'][$idx] = array_merge($existing, $item);
                $found = true;
                break;
            }
        }
        if (!$found) {
            array_unshift($data['media'], $item);
        }

        if (!saveGalleryData($dataFile, $data)) {
            http_response_code(500);
            echo json_encode(array('success' => false, 'error' => 'Failed to save gallery data.'));
            exit;
        }
        echo json_encode(array('success' => true, 'item' => $item, 'media' => $data['media']));
        break;

    case 'delete-media':
        vadivaRequireAdminAuth();
        $id = trim($jsonInput['id'] ?? $_POST['id'] ?? $_GET['id'] ?? '');
        $data = loadGalleryData($dataFile);
        $data['media'] = array_values(array_filter($data['media'], function ($m) use ($id) {
            return ($m['id'] ?? '') !== $id;
        }));
        saveGalleryData($dataFile, $data);
        echo json_encode(array('success' => true, 'deleted' => $id, 'media' => $data['media']));
        break;

    case 'save-album':
        vadivaRequireAdminAuth();
        $data = loadGalleryData($dataFile);
        $input = !empty($jsonInput) ? $jsonInput : $_POST;
        $title = trim(strip_tags($input['title'] ?? ''));
        if ($title === '') {
            http_response_code(400);
            echo json_encode(array('success' => false, 'error' => 'Album title is required.'));
            exit;
        }
        $id = trim($input['id'] ?? '') ?: ('alb_' . substr(md5(uniqid('', true)), 0, 8));
        $album = array(
            'id' => $id,
            'title' => $title,
            'category' => trim(strip_tags($input['category'] ?? 'Tech Events')),
            'year' => trim(strip_tags($input['year'] ?? date('Y'))),
            'location' => trim(strip_tags($input['location'] ?? 'Chennai')),
            'description' => trim(strip_tags($input['description'] ?? '')),
            'coverUrl' => trim($input['coverUrl'] ?? '/assets/techfest/Vadiva Tech&Design Fest.jpeg')
        );
        $found = false;
        foreach ($data['albums'] as $idx => $existing) {
            if (($existing['id'] ?? '') === $id) {
                $data['albums'][$idx] = $album;
                $found = true;
                break;
            }
        }
        if (!$found) {
            array_unshift($data['albums'], $album);
        }
        saveGalleryData($dataFile, $data);
        echo json_encode(array('success' => true, 'album' => $album, 'albums' => $data['albums']));
        break;

    case 'delete-album':
        vadivaRequireAdminAuth();
        $id = trim($jsonInput['id'] ?? $_POST['id'] ?? $_GET['id'] ?? '');
        $data = loadGalleryData($dataFile);
        $data['albums'] = array_values(array_filter($data['albums'], function ($a) use ($id) {
            return ($a['id'] ?? '') !== $id;
        }));
        saveGalleryData($dataFile, $data);
        echo json_encode(array('success' => true, 'deleted' => $id, 'albums' => $data['albums']));
        break;

    case 'save-flipbook':
        vadivaRequireAdminAuth();
        $data = loadGalleryData($dataFile);
        $input = !empty($jsonInput) ? $jsonInput : $_POST;
        $title = trim(strip_tags($input['title'] ?? ''));
        $flipbookUrl = trim($input['flipbookUrl'] ?? '');
        if ($title === '' || $flipbookUrl === '') {
            http_response_code(400);
            echo json_encode(array('success' => false, 'error' => 'Flipbook title and URL are required.'));
            exit;
        }
        $id = trim($input['id'] ?? '') ?: ('fb_' . substr(md5(uniqid('', true)), 0, 8));
        $fb = array(
            'id' => $id,
            'title' => $title,
            'subtitle' => trim(strip_tags($input['subtitle'] ?? 'Interactive Flipbook')),
            'description' => trim(strip_tags($input['description'] ?? '')),
            'badge' => trim(strip_tags($input['badge'] ?? 'Edition')),
            'coverUrl' => trim($input['coverUrl'] ?? '/assets/flipbooks/cover-painted.jpg'),
            'flipbookUrl' => $flipbookUrl,
            'year' => trim(strip_tags($input['year'] ?? date('Y'))),
            'featured' => !empty($input['featured'])
        );
        $found = false;
        foreach ($data['flipbooks'] as $idx => $existing) {
            if (($existing['id'] ?? '') === $id) {
                $data['flipbooks'][$idx] = $fb;
                $found = true;
                break;
            }
        }
        if (!$found) {
            $data['flipbooks'][] = $fb;
        }
        saveGalleryData($dataFile, $data);
        echo json_encode(array('success' => true, 'flipbook' => $fb, 'flipbooks' => $data['flipbooks']));
        break;

    case 'delete-flipbook':
        vadivaRequireAdminAuth();
        $id = trim($jsonInput['id'] ?? $_POST['id'] ?? $_GET['id'] ?? '');
        $data = loadGalleryData($dataFile);
        $data['flipbooks'] = array_values(array_filter($data['flipbooks'], function ($f) use ($id) {
            return ($f['id'] ?? '') !== $id;
        }));
        saveGalleryData($dataFile, $data);
        echo json_encode(array('success' => true, 'deleted' => $id, 'flipbooks' => $data['flipbooks']));
        break;

    case 'status':
    default:
        echo json_encode(array(
            'status' => 'online',
            'service' => 'Vadiva Gallery API',
            'version' => '3.0.0',
            'timestamp' => date('c'),
            'upload_directory_writable' => is_writable($uploadsDir)
        ));
        break;
}
