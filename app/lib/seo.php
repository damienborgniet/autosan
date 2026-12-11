<?php
declare(strict_types=1);

function abs_url(string $path): string
{
    if (preg_match('#^https?://#', $path)) return $path;
    $base = SITE_URL ?: ((is_https() ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'localhost'));
    return $base . '/' . ltrim($path, '/');
}

/** Données d'en-tête (title, description, canonical, Open Graph…) pour le gabarit. */
function page_meta(string $title, string $description, string $path, string $imageId = '', string $type = 'article', bool $noindex = false): array
{
    $s = get_settings();
    $siteName = $s['identity']['siteName'] ?: 'Autosan';
    $img = get_media($imageId ?: $s['identity']['defaultOgImage']) ?: null;
    return [
        'title' => $title . ' - ' . $siteName,
        'description' => $description,
        'canonical' => abs_url($path),
        'siteName' => $siteName,
        'type' => $type,
        'noindex' => $noindex,
        'image' => $img ? ['url' => abs_url(media_url($img['id'])), 'width' => (int)$img['width'], 'height' => (int)$img['height']] : null,
    ];
}

function ld_organization(array $s): array
{
    $logo = $s['identity']['logo'] ? get_media($s['identity']['logo']) : null;
    $days = ['lun' => 'Monday', 'mar' => 'Tuesday', 'mer' => 'Wednesday', 'jeu' => 'Thursday', 'ven' => 'Friday', 'sam' => 'Saturday', 'dim' => 'Sunday'];
    $opening = [];
    foreach ($s['hours'] as $h) {
        $day = $days[mb_strtolower(mb_substr($h['day'], 0, 3))] ?? null;
        if (!$day) continue;
        foreach (preg_split('/\n+/', $h['slots']) as $slot) {
            if (preg_match('/(\d{1,2}:\d{2})\s*-\s*(\d{1,2}:\d{2})/', $slot, $m)) {
                $opening[] = ['@type' => 'OpeningHoursSpecification', 'dayOfWeek' => "https://schema.org/$day", 'opens' => $m[1], 'closes' => $m[2]];
            }
        }
    }
    $phone = fn($p) => preg_replace('/[^\d+]/', '', str_replace('(0)', '', $p));
    $site = abs_url('/');
    return array_filter([
        '@type' => ['AutoDealer', 'Organization'],
        '@id' => $site . '#organization',
        'name' => $s['identity']['siteName'] ?: 'Autosan',
        'legalName' => $s['company']['name'] ?: null,
        'url' => $site,
        'logo' => $logo ? ['@type' => 'ImageObject', '@id' => $site . '#/schema/logo/image/', 'url' => abs_url(media_url($logo['id'])), 'width' => (int)$logo['width'], 'height' => (int)$logo['height'], 'caption' => $s['identity']['siteName']] : null,
        'image' => $logo ? ['@id' => $site . '#/schema/logo/image/'] : null,
        'email' => $s['company']['email'] ?: null,
        'telephone' => $s['company']['phone'] ? $phone($s['company']['phone']) : null,
        'vatID' => $s['company']['vatNumber'] ?: null,
        'address' => [
            '@type' => 'PostalAddress',
            'streetAddress' => $s['company']['street'],
            'postalCode' => $s['company']['postalCode'],
            'addressLocality' => $s['company']['city'],
            'addressCountry' => $s['company']['countryCode'] ?: 'BE',
        ],
        'openingHoursSpecification' => $opening ?: null,
        'sameAs' => array_values(array_filter([$s['social']['facebook'], $s['social']['instagram']])),
    ], fn($v) => $v !== null);
}

function ld_webpage(string $path, string $title, string $description, array $crumbs, string $modified = ''): array
{
    $url = abs_url($path);
    $items = [];
    foreach ($crumbs as $i => [$name, $p]) {
        $item = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $name];
        if ($i < count($crumbs) - 1) $item['item'] = abs_url($p);
        $items[] = $item;
    }
    return [
        array_filter([
            '@type' => 'WebPage',
            '@id' => $url,
            'url' => $url,
            'name' => $title,
            'description' => $description ?: null,
            'isPartOf' => ['@id' => abs_url('/') . '#website'],
            'about' => ['@id' => abs_url('/') . '#organization'],
            'breadcrumb' => ['@id' => $url . '#breadcrumb'],
            'inLanguage' => 'fr-BE',
            'dateModified' => $modified ? str_replace(' ', 'T', $modified) . '+00:00' : null,
        ], fn($v) => $v !== null),
        ['@type' => 'BreadcrumbList', '@id' => $url . '#breadcrumb', 'itemListElement' => $items],
    ];
}

function ld_car(array $c, array $s): array
{
    $url = abs_url('/occasions/' . $c['slug'] . '/');
    [$m, $y] = array_pad(explode('/', $c['first_registration']), 2, '');
    return array_filter([
        '@type' => 'Car',
        '@id' => $url . '#vehicle',
        'name' => car_full_title($c),
        'url' => $url,
        'brand' => ['@type' => 'Brand', 'name' => $c['make']],
        'model' => $c['model'],
        'vehicleConfiguration' => $c['version'] ?: null,
        'image' => array_map(fn($i) => abs_url(media_url($i['id'])), array_slice($c['images'], 0, 10)),
        'description' => plain_text($c['description']) ?: null,
        'itemCondition' => $c['vehicle_type'] === 'Neuf' ? 'https://schema.org/NewCondition' : 'https://schema.org/UsedCondition',
        'mileageFromOdometer' => $c['mileage'] !== null ? ['@type' => 'QuantitativeValue', 'value' => $c['mileage'], 'unitCode' => 'KMT'] : null,
        'dateVehicleFirstRegistered' => $y && $m ? "$y-$m" : null,
        'vehicleModelDate' => $y ?: null,
        'fuelType' => $c['fuel'] ?: null,
        'vehicleTransmission' => $c['transmission'] ?: null,
        'bodyType' => $c['body_type'] ?: null,
        'color' => $c['color'] ?: null,
        'numberOfDoors' => $c['doors'],
        'seatingCapacity' => $c['seats'],
        'numberOfPreviousOwners' => $c['previous_owners'],
        'vehicleEngine' => $c['power_kw'] !== null ? ['@type' => 'EngineSpecification', 'enginePower' => [
            ['@type' => 'QuantitativeValue', 'value' => $c['power_kw'], 'unitCode' => 'KWT'],
            ['@type' => 'QuantitativeValue', 'value' => horse_power($c['power_kw']), 'unitCode' => 'BHP'],
        ]] : null,
        'emissionsCO2' => $c['co2'],
        'offers' => $c['price'] !== null ? [
            '@type' => 'Offer',
            'price' => $c['price'],
            'priceCurrency' => 'EUR',
            'availability' => $c['status'] === 'sold' ? 'https://schema.org/SoldOut' : 'https://schema.org/InStock',
            'url' => $url,
            'seller' => ['@id' => abs_url('/') . '#organization'],
            'areaServed' => $s['company']['countryCode'] ?: 'BE',
        ] : null,
    ], fn($v) => $v !== null);
}

/** Balise <script type="application/ld+json"> complète */
function json_ld(array $items): string
{
    $s = get_settings();
    $graph = ['@context' => 'https://schema.org', '@graph' => array_merge([
        ld_organization($s),
        ['@type' => 'WebSite', '@id' => abs_url('/') . '#website', 'url' => abs_url('/'), 'name' => $s['identity']['siteName'] ?: 'Autosan', 'publisher' => ['@id' => abs_url('/') . '#organization'], 'inLanguage' => 'fr-BE'],
    ], $items)];
    $json = json_encode($graph, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG);
    return '<script type="application/ld+json">' . $json . '</script>';
}
