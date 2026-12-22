<?php
/**
 * Vadiva Creative Labs - 2026 Flagship Events Configuration
 * Handles Razorpay credentials, Google Sheets integration and event pricing.
 */

// Target Google Spreadsheet ID
if (!defined('EVENT_SPREADSHEET_ID')) {
    define('EVENT_SPREADSHEET_ID', getenv('EVENT_SPREADSHEET_ID') ?: '1U3I2U_xMa0ChSSxCbYTrzlAV2f2wjBWZ3P6sF4RufF0');
}

// Google Apps Script Web App URL for Event Registrations
if (!defined('EVENT_GAS_URL')) {
    define('EVENT_GAS_URL', getenv('EVENT_GAS_URL') ?: 'https://script.google.com/macros/s/AKfycbxK6vANPdnlY8k0c0y7XZFLFzVjBuwX3d3niWDKg1sSfvPSN78k1qMImEBhSLK-uSp35Q/exec');
}

// Google Cloud Service Account Key Path (optional, for direct Google Sheets API v4 access)
if (!defined('GOOGLE_SERVICE_ACCOUNT_KEY')) {
    define('GOOGLE_SERVICE_ACCOUNT_KEY', getenv('GOOGLE_SERVICE_ACCOUNT_KEY') ?: (__DIR__ . '/google-service-account.json'));
}

// Razorpay Live API Credentials
if (!defined('EVENT_RAZORPAY_KEY_ID')) {
    define('EVENT_RAZORPAY_KEY_ID', getenv('RAZORPAY_KEY_ID') ?: 'rzp_live_TJc8h2vN8fM4Nx');
}

if (!defined('EVENT_RAZORPAY_KEY_SECRET')) {
    define('EVENT_RAZORPAY_KEY_SECRET', getenv('RAZORPAY_KEY_SECRET') ?: 'Hwk3yDWs5Q6BBrSToRfaASd7');
}

// Dynamic Events Catalog JSON (persisted by A-to-Z Admin Panel, gitignored so live edits survive deploys)
if (!defined('EVENTS_CATALOG_FILE')) {
    define('EVENTS_CATALOG_FILE', __DIR__ . '/events_catalog.json');
}

// Default Built-in Flagship Events & Workshops Catalog (in INR and paise)
$DEFAULT_EVENT_CATALOG = array(
    'forensic-science-2027' => array(
        'id' => 'forensic-science-2027',
        'slug' => 'forensic-science-2027',
        'type' => 'workshop',
        'tabName' => 'Forensic Science',
        'title' => 'Forensic Science Workshop',
        'tagline' => 'Every clue tells a story.',
        'badge' => 'International Workshop for Schools',
        'date' => '4–8 January 2027',
        'time' => 'International Workshop (Grades 9 & 11)',
        'venue' => 'Velammal Knowledge Park, Chennai',
        'ageGroup' => 'Grades 9 & 11',
        'feeINR' => 3000,
        'amountPaise' => 300000,
        'prefix' => 'FSW27',
        'status' => 'open',
        'description' => 'A Forensic Science Workshop for Grades 9 & 11, conducted by a renowned US research scientist, with students from the USA and a Pongal celebration.',
        'poster' => '/assets/events/forensic-science-poster-1.jpg',
        'url' => '/forensic-science-2027.html',
        'highlights' => array('Fingerprints & Crime Scene Analysis', 'Ink Evidence & Chromatography', 'DNA Profiling & Lab Verdict', 'Cultural Immersion & Pongal Celebration'),
        'locations' => array('Velammal Knowledge Park, Chennai'),
        'featured' => true,
        'builtIn' => true,
        'sortOrder' => 1
    ),
    'shipwreck-island-2026' => array(
        'id' => 'shipwreck-island-2026',
        'slug' => 'shipwreck-island-2026',
        'type' => 'event',
        'tabName' => 'Shipwreck Island',
        'title' => 'Shipwreck Island',
        'tagline' => '2 DAYS TO BUILD YOUR WAY HOME!',
        'badge' => 'Winter Camp 2026 • Day Workshop',
        'date' => '26–27 December 2026',
        'time' => '10:00 AM – 2:00 PM',
        'venue' => 'Vadiva Creative Labs - Santhome, Chennai',
        'ageGroup' => 'Grades 5–11',
        'feeINR' => 1699,
        'amountPaise' => 169900,
        'prefix' => 'SWI26',
        'status' => 'open',
        'description' => '2 days to build your way home! Grades 5–11 Winter Camp at Vadiva Santhome (26 & 27 Dec, 10 AM – 2 PM): Carpentry, Sewing, 3D Printing, Laser & CNC, Robotics, STEM Lab, Art & Mainland Expedition.',
        'poster' => '/assets/events/shipwreck-island-poster.jpg',
        'url' => '/shipwreck-island-2026.html',
        'highlights' => array('2-Day Survival Engineering Challenge', 'Carpentry, Sewing & 3D Printing', 'Laser & CNC, Robotics & STEM Lab', 'Art & Mainland Expedition'),
        'locations' => array('The Velammal International School - Ponneri', 'Vadiva Creative Labs - Santhome, Chennai'),
        'featured' => true,
        'builtIn' => true,
        'sortOrder' => 2
    ),
    'protospark-forge-2026' => array(
        'id' => 'protospark-forge-2026',
        'slug' => 'protospark-forge-2026',
        'type' => 'event',
        'tabName' => 'ProtoSpark Forge',
        'title' => 'ProtoSpark Forge',
        'tagline' => 'PROTOTYPE → PRODUCT',
        'badge' => '5-Day Residential Bootcamp',
        'date' => '26–30 December 2026',
        'time' => '5 Days, 4 Nights (Sleep Over)',
        'venue' => 'TVIS, Ponneri',
        'ageGroup' => 'Grades 8–12',
        'feeINR' => 6000,
        'amountPaise' => 600000,
        'prefix' => 'PSF26',
        'status' => 'closed',
        'description' => '5-day residential invention bootcamp taking student teams from raw problem discovery to working hardware/software prototypes and investor-style pitches.',
        'poster' => '/assets/events/protospark-forge-poster.jpg',
        'url' => '/protospark-forge-2026.html',
        'highlights' => array('Rapid Prototyping & Fabrication', 'Electronics, CAD & AI Integration', 'Entrepreneurship & Pitch Deck', 'Slots Full — Waitlist Closed'),
        'locations' => array('TVIS, Ponneri'),
        'featured' => false,
        'builtIn' => true,
        'sortOrder' => 3
    ),
    'kids-maker-fair-2026' => array(
        'id' => 'kids-maker-fair-2026',
        'slug' => 'kids-maker-fair-2026',
        'type' => 'event',
        'tabName' => 'Maker Fair',
        'title' => 'Kids Maker Fair & Repair Mela',
        'tagline' => 'Make it. Fix it. Reuse it!',
        'badge' => 'One-Day Maker Carnival',
        'date' => '29 November 2026',
        'time' => '10:30 AM – 3:30 PM',
        'venue' => 'Santhome, Vadiva Creative Labs',
        'ageGroup' => '6–16 years',
        'feeINR' => 99,
        'amountPaise' => 9900,
        'prefix' => 'KMF26',
        'status' => 'closed',
        'description' => 'A joyful community carnival where young makers showcase DIY inventions and learn hands-on repair skills.',
        'poster' => '/assets/events/maker-fair-poster.jpg',
        'url' => '/kids-maker-fair-2026.html',
        'highlights' => array('Hands-on Repair Cafes', 'Young Makers Expo', 'Upcycling Workshops'),
        'locations' => array('Santhome, Vadiva Creative Labs'),
        'featured' => false,
        'builtIn' => true,
        'sortOrder' => 4
    ),
    'ilsa-bio-fest-2027' => array(
        'id' => 'ilsa-bio-fest-2027',
        'slug' => 'ilsa-bio-fest-2027',
        'type' => 'workshop',
        'tabName' => 'ILSA Bio Fest',
        'title' => 'ILSA Bio Fest',
        'tagline' => 'Workshops led by doctors, scientists and forensic experts',
        'badge' => 'International Life Science Student Association',
        'date' => '30–31 January 2027',
        'time' => '2-Day Fest (Saturday & Sunday)',
        'venue' => 'TVIS, Ponneri',
        'ageGroup' => 'Grades 8, 9 & 11',
        'feeINR' => 1000,
        'amountPaise' => 100000,
        'prefix' => 'ILSA27',
        'status' => 'open',
        'description' => '2-day life science fest at TVIS, Ponneri for Grades 8, 9 & 11: hands-on workshops led by doctors, scientists and forensic experts, competitions, stage shows, MedTech & anatomy VR experience rooms, and career fair.',
        'poster' => '/assets/logo.png',
        'url' => '/ilsa-bio-fest-2027.html',
        'highlights' => array('Hands-on Workshops (Doctors & Forensic Experts)', 'Competitions with Prizes', 'Stage Shows & Live Mystery', 'Experience Rooms (MedTech & Anatomy VR)', 'Career Fair Beyond MBBS'),
        'locations' => array('TVIS, Ponneri'),
        'featured' => true,
        'builtIn' => true,
        'sortOrder' => 2
    )
);

/**
 * Loads dynamic events from events_catalog.json and merges with built-in defaults.
 */
function loadDynamicEventCatalog() {
    global $DEFAULT_EVENT_CATALOG;
    $catalog = $DEFAULT_EVENT_CATALOG;

    if (file_exists(EVENTS_CATALOG_FILE)) {
        $raw = @file_get_contents(EVENTS_CATALOG_FILE);
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            $items = isset($decoded['events']) && is_array($decoded['events']) ? $decoded['events'] : $decoded;
            foreach ($items as $key => $item) {
                if (!is_array($item)) continue;
                $slug = $item['slug'] ?? $item['id'] ?? (is_string($key) ? $key : '');
                if (empty($slug)) continue;
                $base = isset($catalog[$slug]) ? $catalog[$slug] : array();
                $merged = array_merge($base, $item);
                $merged['id'] = $slug;
                $merged['slug'] = $slug;
                $fee = isset($merged['feeINR']) ? (int)$merged['feeINR'] : 0;
                $merged['feeINR'] = max(0, $fee);
                $merged['amountPaise'] = $merged['feeINR'] * 100;
                if (empty($merged['url'])) {
                    $merged['url'] = '/event.html?slug=' . urlencode($slug);
                }
                $catalog[$slug] = $merged;
            }
        }
    }

    uasort($catalog, function ($a, $b) {
        $oa = (int)($a['sortOrder'] ?? 999);
        $ob = (int)($b['sortOrder'] ?? 999);
        if ($oa === $ob) {
            return strcmp($b['updatedAt'] ?? '', $a['updatedAt'] ?? '');
        }
        return $oa <=> $ob;
    });

    return $catalog;
}

$EVENT_CATALOG = loadDynamicEventCatalog();

/**
 * Normalizes event slug or title to catalog item
 */
function getEventInfo($eventSlugOrName) {
    global $EVENT_CATALOG;
    if (empty($eventSlugOrName)) return null;
    $key = strtolower(trim($eventSlugOrName));

    if (isset($EVENT_CATALOG[$key])) {
        return $EVENT_CATALOG[$key];
    }

    foreach ($EVENT_CATALOG as $item) {
        if (
            strtolower($item['tabName'] ?? '') === $key ||
            strtolower($item['title'] ?? '') === $key ||
            strtolower($item['prefix'] ?? '') === $key
        ) {
            return $item;
        }
    }

    if (strpos($key, 'maker') !== false || strpos($key, 'repair') !== false || strpos($key, 'kmf') !== false) {
        return $EVENT_CATALOG['kids-maker-fair-2026'] ?? null;
    }
    if (strpos($key, 'forge') !== false || strpos($key, 'protospark') !== false || strpos($key, 'psf') !== false) {
        return $EVENT_CATALOG['protospark-forge-2026'] ?? null;
    }
    if (strpos($key, 'shipwreck') !== false || strpos($key, 'island') !== false || strpos($key, 'swi') !== false) {
        return $EVENT_CATALOG['shipwreck-island-2026'] ?? null;
    }
    if (strpos($key, 'forensic') !== false || strpos($key, 'clue') !== false || strpos($key, 'fsw') !== false) {
        return $EVENT_CATALOG['forensic-science-2027'] ?? null;
    }

    return null;
}
