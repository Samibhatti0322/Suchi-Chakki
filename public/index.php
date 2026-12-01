<?php
// Dynamic SEO Proxy for React SPA
// Intercepts crawler/SSR requests, fetches dynamic store settings from API,
// injects Open Graph, Twitter, Google/Bing verification, and JSON-LD tags, and serves index.html.

$request_uri = $_SERVER['REQUEST_URI'] ?? '/';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['SERVER_PORT'] ?? '') == 443) ? 'https' : 'http';
$base_url = $protocol . '://' . $host;
$clean_path = strtok($request_uri, '?') ?: '/';
$full_url = $base_url . $request_uri;
$canonical_url = $base_url . $clean_path;

// API Base URL
$is_local = ($host === 'localhost' || $host === '127.0.0.1' || strpos($host, 'localhost') !== false);
$api_base = $is_local
    ? 'http://localhost/atta_chakki_api'
    : $base_url . '/Atta_Chakki_API';

// Dynamic Defaults (overridden by store_settings from DB)
$storeName = 'Atta Chakki';
$storePhone = '';
$storeAddress = '';
$storeEmail = '';
$storeLogo = $base_url . '/logo.png';
$googleVerification = '';
$bingVerification = '';

$slider_images = [
    'https://images.unsplash.com/photo-1731082300550-8093311708ef?w=1200&auto=format&fit=crop&q=80',
    'https://images.unsplash.com/photo-1509486851159-4311b3e30f44?w=1200&auto=format&fit=crop&q=80',
    'https://images.unsplash.com/photo-1595856417539-7f37478d1fb5?w=1200&auto=format&fit=crop&q=80',
];

// Fetch dynamic store settings from API
$ctx = stream_context_create(['http' => ['timeout' => 3]]);
$settings_json = @file_get_contents($api_base . '/get_store_settings.php', false, $ctx);
if ($settings_json) {
    $settings_data = json_decode($settings_json, true);
    if (!empty($settings_data['success']) && !empty($settings_data['settings']) && is_array($settings_data['settings'])) {
        $s = $settings_data['settings'];
        $rawName = trim($s['storeName'] ?? $s['organizationName'] ?? '');
        if ($rawName !== '') {
            $storeName = $rawName;
        }
        if (!empty($s['phone'])) $storePhone = trim($s['phone']);
        if (!empty($s['address'])) $storeAddress = trim($s['address']);
        if (!empty($s['email'])) $storeEmail = trim($s['email']);
        if (!empty($s['logo'])) {
            $storeLogo = strpos($s['logo'], 'http') === 0 ? $s['logo'] : $base_url . '/' . ltrim($s['logo'], '/');
        }
        if (!empty($s['googleSiteVerification'])) $googleVerification = trim($s['googleSiteVerification']);
        if (!empty($s['bingSiteVerification'])) $bingVerification = trim($s['bingSiteVerification']);

        if (!empty($s['heroSlides'])) {
            $heroSlides = json_decode($s['heroSlides'], true);
            if (is_array($heroSlides) && count($heroSlides) > 0) {
                $dynamic_images = [];
                foreach ($heroSlides as $slide) {
                    if (!empty($slide['image'])) {
                        $dynamic_images[] = $slide['image'];
                    }
                }
                if (count($dynamic_images) > 0) {
                    $slider_images = $dynamic_images;
                }
            }
        }
    }
}

$image = $slider_images[array_rand($slider_images)];
$escStore = htmlspecialchars($storeName, ENT_QUOTES, 'UTF-8');

$title = "$escStore | Fresh Wheat Grinding & Premium Atta";
$description = "$escStore offers 100% pure, freshly ground wheat, chakki fresh atta, and custom grain mixes delivered straight to your doorstep.";
$keywords = strtolower($escStore) . ", chakki atta, fresh flour, pure wheat grinding, custom flour mix, whole wheat flour, organic wheat, online chakki";
$robots = "index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1";

// Route Specific SEO Logic
if (strpos($clean_path, '/contact') !== false) {
    $title = "Contact Us | $escStore";
    $description = "Get in touch with $escStore for pure and fresh chakki atta, custom grain grinding, and doorstep delivery.";
} elseif (strpos($clean_path, '/reviews') !== false) {
    $title = "Customer Reviews | $escStore";
    $description = "Read verified customer reviews and ratings for $escStore fresh chakki atta and flour delivery.";
} elseif (strpos($clean_path, '/track-order') !== false) {
    $title = "Track Order | $escStore";
    $description = "Track your $escStore order status and live delivery updates in real time.";
} elseif (strpos($clean_path, '/login/customer') !== false) {
    $title = "Customer Login | $escStore";
    $description = "Sign in to your $escStore account to place orders, manage addresses, and track deliveries.";
} elseif (strpos($clean_path, '/signup/customer') !== false) {
    $title = "Create Account | $escStore";
    $description = "Register a new customer account at $escStore for fast fresh atta and grain delivery.";
} elseif (strpos($clean_path, '/forgot-password') !== false) {
    $title = "Reset Password | $escStore";
    $description = "Reset your $escStore account password securely.";
    $robots = "noindex, nofollow";
} elseif (strpos($clean_path, '/checkout') !== false) {
    $title = "Checkout | $escStore";
    $description = "Complete your order at $escStore. Secure checkout for fresh flour and grinding services.";
    $robots = "noindex, nofollow";
} elseif (strpos($clean_path, '/account') !== false) {
    $title = "My Account | $escStore";
    $description = "Manage your $escStore orders, profile, and saved delivery addresses.";
    $robots = "noindex, nofollow";
} elseif (strpos($clean_path, '/admin') !== false || strpos($clean_path, '/delivery') !== false) {
    $title = "Portal | $escStore";
    $robots = "noindex, nofollow";
} elseif (!empty($_GET['category'])) {
    $cat = htmlspecialchars(trim($_GET['category']), ENT_QUOTES, 'UTF-8');
    $title = "$cat | $escStore";
    $description = "Shop fresh $cat from $escStore. 100% pure, hygienic, and delivered to your doorstep.";
    $canonical_url = $base_url . '/?category=' . rawurlencode(trim($_GET['category']));
} elseif (!empty($_GET['product'])) {
    $prod = htmlspecialchars(trim($_GET['product']), ENT_QUOTES, 'UTF-8');
    $title = "$prod | $escStore";
    $description = "Order $prod online from $escStore — freshly ground and delivered straight to your home.";
    $canonical_url = $base_url . '/?product=' . rawurlencode(trim($_GET['product']));
}

// Build Dynamic JSON-LD Schema
$schema = [
    '@context' => 'https://schema.org',
    '@type' => 'FoodStore',
    'name' => $storeName,
    'image' => $storeLogo,
    'description' => html_entity_decode($description, ENT_QUOTES, 'UTF-8'),
    'url' => $base_url . '/',
    'priceRange' => 'Rs.',
];
if ($storePhone !== '') {
    $schema['telephone'] = $storePhone;
}
if ($storeEmail !== '') {
    $schema['email'] = $storeEmail;
}
$schema['address'] = [
    '@type' => 'PostalAddress',
    'streetAddress' => $storeAddress !== '' ? $storeAddress : 'Lahore, Pakistan',
    'addressCountry' => 'PK',
];

$json_ld = json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

$html_file = __DIR__ . '/index.html';

if (file_exists($html_file)) {
    $html = file_get_contents($html_file);

    $escTitle = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
    $escDesc = htmlspecialchars($description, ENT_QUOTES, 'UTF-8');
    $escKeywords = htmlspecialchars($keywords, ENT_QUOTES, 'UTF-8');
    $escImage = htmlspecialchars($image, ENT_QUOTES, 'UTF-8');
    $escFullUrl = htmlspecialchars($full_url, ENT_QUOTES, 'UTF-8');
    $escCanonical = htmlspecialchars($canonical_url, ENT_QUOTES, 'UTF-8');

    $verification_tags = '';
    if ($googleVerification !== '') {
        $verification_tags .= "\n    <meta name=\"google-site-verification\" content=\"" . htmlspecialchars($googleVerification, ENT_QUOTES, 'UTF-8') . "\">";
    }
    if ($bingVerification !== '') {
        $verification_tags .= "\n    <meta name=\"msvalidate.01\" content=\"" . htmlspecialchars($bingVerification, ENT_QUOTES, 'UTF-8') . "\">";
    }

    $meta_tags = "
    <!-- Dynamic SEO Tags Injected by index.php -->
    <meta name=\"robots\" content=\"$robots\">
    <link rel=\"canonical\" href=\"$escCanonical\">
    <meta name=\"title\" content=\"$escTitle\">
    <meta name=\"description\" content=\"$escDesc\">
    <meta name=\"keywords\" content=\"$escKeywords\">
    <meta name=\"author\" content=\"$escStore\">$verification_tags

    <!-- Open Graph / Facebook / WhatsApp -->
    <meta property=\"og:type\" content=\"website\">
    <meta property=\"og:site_name\" content=\"$escStore\">
    <meta property=\"og:locale\" content=\"en_PK\">
    <meta property=\"og:url\" content=\"$escFullUrl\">
    <meta property=\"og:title\" content=\"$escTitle\">
    <meta property=\"og:description\" content=\"$escDesc\">
    <meta property=\"og:image\" content=\"$escImage\">

    <!-- Twitter -->
    <meta name=\"twitter:card\" content=\"summary_large_image\">
    <meta name=\"twitter:url\" content=\"$escFullUrl\">
    <meta name=\"twitter:title\" content=\"$escTitle\">
    <meta name=\"twitter:description\" content=\"$escDesc\">
    <meta name=\"twitter:image\" content=\"$escImage\">

    <!-- Dynamic Structured Data -->
    <script type=\"application/ld+json\">$json_ld</script>
    ";

    // Update <title> and inject dynamic tags before </head>
    $html = preg_replace('/<title>.*?<\/title>/is', "<title>$escTitle</title>", $html, 1);
    $html = str_replace('</head>', $meta_tags . "\n</head>", $html);

    echo $html;
} else {
    http_response_code(500);
    echo "<h1>Error: index.html not found!</h1><p>Please make sure index.html exists in the same directory.</p>";
}
?>
