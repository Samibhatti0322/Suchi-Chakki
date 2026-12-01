<?php
// Dynamic XML Sitemap Generator for Production
// Includes static pages, category/rack pages, and active products from the API/DB.

header('Content-Type: application/xml; charset=utf-8');
header('Cache-Control: public, max-age=3600');

$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['SERVER_PORT'] ?? '') == 443) ? 'https' : 'http';
$base_url = $protocol . '://' . $host;

$is_local = ($host === 'localhost' || $host === '127.0.0.1' || strpos($host, 'localhost') !== false);
$api_base = $is_local
    ? 'http://localhost/atta_chakki_api'
    : $base_url . '/Atta_Chakki_API';

$today = date('Y-m-d');

$static_routes = [
    ['loc' => '/',               'changefreq' => 'daily',   'priority' => '1.0'],
    ['loc' => '/contact',        'changefreq' => 'monthly', 'priority' => '0.8'],
    ['loc' => '/reviews',        'changefreq' => 'weekly',  'priority' => '0.8'],
    ['loc' => '/track-order',    'changefreq' => 'monthly', 'priority' => '0.7'],
    ['loc' => '/login/customer', 'changefreq' => 'monthly', 'priority' => '0.6'],
    ['loc' => '/signup/customer','changefreq' => 'monthly', 'priority' => '0.6'],
];

$ctx = stream_context_create(['http' => ['timeout' => 4]]);

// Fetch active categories (rack sections)
$categories = [];
$cat_json = @file_get_contents($api_base . '/get_categories.php', false, $ctx);
if ($cat_json) {
    $cat_data = json_decode($cat_json, true);
    if (!empty($cat_data['categories']) && is_array($cat_data['categories'])) {
        $categories = $cat_data['categories'];
    } elseif (is_array($cat_data) && isset($cat_data[0]['name'])) {
        $categories = $cat_data;
    }
}

// Fetch active products
$products = [];
$prod_json = @file_get_contents($api_base . '/get_products.php', false, $ctx);
if ($prod_json) {
    $prod_data = json_decode($prod_json, true);
    if (!empty($prod_data['products']) && is_array($prod_data['products'])) {
        $products = $prod_data['products'];
    } elseif (is_array($prod_data) && isset($prod_data[0]['name'])) {
        $products = $prod_data;
    }
}

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"' . "\n";
echo '        xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";

// 1. Static Public Routes
foreach ($static_routes as $route) {
    $loc = htmlspecialchars($base_url . $route['loc'], ENT_XML1, 'UTF-8');
    echo "  <url>\n";
    echo "    <loc>{$loc}</loc>\n";
    echo "    <lastmod>{$today}</lastmod>\n";
    echo "    <changefreq>{$route['changefreq']}</changefreq>\n";
    echo "    <priority>{$route['priority']}</priority>\n";
    echo "  </url>\n";
}

// 2. Dynamic Category / Rack Pages
foreach ($categories as $cat) {
    if (empty($cat['name'])) continue;
    $cat_url = $base_url . '/?category=' . rawurlencode(trim($cat['name']));
    $loc = htmlspecialchars($cat_url, ENT_XML1, 'UTF-8');
    echo "  <url>\n";
    echo "    <loc>{$loc}</loc>\n";
    echo "    <lastmod>{$today}</lastmod>\n";
    echo "    <changefreq>weekly</changefreq>\n";
    echo "    <priority>0.85</priority>\n";
    if (!empty($cat['image_url'])) {
        $img = htmlspecialchars($cat['image_url'], ENT_XML1, 'UTF-8');
        $title = htmlspecialchars($cat['name'], ENT_XML1, 'UTF-8');
        echo "    <image:image>\n";
        echo "      <image:loc>{$img}</image:loc>\n";
        echo "      <image:title>{$title}</image:title>\n";
        echo "    </image:image>\n";
    }
    echo "  </url>\n";
}

// 3. Dynamic Product Pages
foreach ($products as $prod) {
    if (empty($prod['name'])) continue;
    $prod_url = $base_url . '/?product=' . rawurlencode(trim($prod['name']));
    $loc = htmlspecialchars($prod_url, ENT_XML1, 'UTF-8');
    echo "  <url>\n";
    echo "    <loc>{$loc}</loc>\n";
    echo "    <lastmod>{$today}</lastmod>\n";
    echo "    <changefreq>weekly</changefreq>\n";
    echo "    <priority>0.9</priority>\n";
    if (!empty($prod['image_url'])) {
        $img = htmlspecialchars($prod['image_url'], ENT_XML1, 'UTF-8');
        $title = htmlspecialchars($prod['name'], ENT_XML1, 'UTF-8');
        echo "    <image:image>\n";
        echo "      <image:loc>{$img}</image:loc>\n";
        echo "      <image:title>{$title}</image:title>\n";
        echo "    </image:image>\n";
    }
    echo "  </url>\n";
}

echo "</urlset>\n";
?>
