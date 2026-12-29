<?php
declare(strict_types=1);

/**
 * Pays et région d'un visiteur d'après son adresse IP, sans service extérieur et sans rien enregistrer
 * de l'adresse. Données : DB-IP Lite (CC BY 4.0), fabriquées par scripts/build-geo.php dans app/geo/.
 */

const GEO_DIR = APP_DIR . '/geo';

/** « BE-VAN », « US », ou '' si inconnu. */
function geo_zone(string $ip): string
{
    $bin = @inet_pton($ip);
    if ($bin === false) return '';
    if (strlen($bin) === 16 && str_starts_with($bin, str_repeat("\0", 10) . "\xff\xff")) $bin = substr($bin, 12); // IPv4 en notation IPv6
    [$file, $len] = strlen($bin) === 4 ? ['ip4.bin', 4] : ['ip6.bin', 8];
    $h = @fopen(GEO_DIR . "/$file", 'rb');
    if (!$h) return '';
    $key = substr($bin, 0, $len);
    $rec = $len + 2;
    $lo = 0; $hi = intdiv((int)fstat($h)['size'], $rec) - 1; $code = 0;
    while ($lo <= $hi) {
        $mid = intdiv($lo + $hi, 2);
        fseek($h, $mid * $rec);
        $r = (string)fread($h, $rec);
        if (strcmp(substr($r, 0, $len), $key) <= 0) { $code = unpack('n', substr($r, $len))[1]; $lo = $mid + 1; }
        else $hi = $mid - 1;
    }
    fclose($h);
    return (string)(geo_json('zones')[$code] ?? '');
}

function geo_json(string $name): array
{
    static $cache = [];
    return $cache[$name] ??= (array)json_decode((string)@file_get_contents(GEO_DIR . "/$name.json"), true);
}

/** Carte SVG colorée selon le nombre de visites par code de pays ou de région. */
function geo_map(string $which, array $visits, array $names, string $label): string
{
    $map = geo_json('maps')[$which] ?? null;
    if (!$map) return '';
    $max = max([1, ...array_values($visits)]);
    $near = $which === 'near';
    $svg = '<svg class="st-map" viewBox="0 0 ' . $map['size'][0] . ' ' . $map['size'][1] . '" role="img" aria-label="' . e($label) . '">';
    if ($near) $svg .= '<path class="st-land" d="' . $map['background'] . '"/>';
    foreach ($map['shapes'] as $s) {
        [$code, $d] = $s;
        $n = (int)($visits[$code] ?? 0);
        // Racine carrée : les petites valeurs restent visibles à côté d'une zone très fréquentée
        $style = $n ? ' style="fill:#bb071c;fill-opacity:' . round(.18 + .82 * sqrt($n / $max), 2) . '"' : '';
        $title = '<title>' . e(($names[$code] ?? $code) . ' : ' . $n . ' visite' . ($n > 1 ? 's' : '')) . '</title>';
        $svg .= '<path class="st-zone' . (isset($s[2]) ? ' st-fill' : '') . '" d="' . $d . '"' . $style . '>' . $title . '</path>';
        if (isset($s[2])) $svg .= '<path class="st-line" d="' . $s[2] . '"/>';
    }
    if ($near) $svg .= '<path class="st-border" d="' . $map['borders'] . '"/>';
    return $svg . '</svg>';
}
