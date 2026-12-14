<?php
declare(strict_types=1);

/* Partage d'une annonce sur les réseaux : image-collage (aperçu Open Graph), texte de publication, photos en JPEG. */

const SHARE_W = 1200;   // format conseillé par Facebook : 1200 × 630 (ratio 1,91:1)
const SHARE_H = 630;

/** Empreinte de l'image de partage : change dès qu'une photo, le prix ou le logo change (l'URL change, donc Facebook recharge l'aperçu). */
function share_hash(array $car): string
{
    $logo = (string)(get_settings()['identity']['logo'] ?? '');
    return substr(md5(implode('|', array_column($car['images'], 'id')) . '|' . $logo . '|v2'), 0, 8);
}

/** Les photos servent au collage dès qu'il y en a au moins 2 (sinon l'aperçu garde la photo unique). */
function share_has_collage(array $car): bool
{
    return count($car['images']) >= 2;
}

function share_image_path(array $car): string
{
    return MEDIA_DIR . '/share/' . $car['slug'] . '-' . share_hash($car) . '.jpg';
}

function share_image_url(array $car): string
{
    return abs_url('/media/share/' . $car['slug'] . '-' . share_hash($car) . '.jpg');
}

/** Copie une photo « en couverture » dans le rectangle (x, y, w, h) de $dst, centrée sur le milieu de l'image. */
function share_cover(GdImage $dst, GdImage $src, int $x, int $y, int $w, int $h): void
{
    $sw = imagesx($src);
    $sh = imagesy($src);
    $scale = max($w / $sw, $h / $sh);
    $cw = (int)round($w / $scale);
    $ch = (int)round($h / $scale);
    imagecopyresampled($dst, $src, $x, $y, (int)(($sw - $cw) / 2), (int)(($sh - $ch) / 2), $w, $h, $cw, $ch);
}

function share_load_photo(string $id, bool $large): ?GdImage
{
    $file = MEDIA_DIR . '/' . $id . ($large ? '' : '-sm') . '.webp';
    if (!is_file($file)) $file = MEDIA_DIR . '/' . $id . '.webp';
    if (!is_file($file)) return null;
    $im = @imagecreatefromwebp($file);
    return $im ?: null;
}

/** Fabrique le collage 1200×630 (grande photo + 1 à 3 vignettes + logo) et l'écrit sur le disque. */
function share_build(array $car): ?string
{
    $ids = array_column($car['images'], 'id');
    if (count($ids) < 2) return null;
    @ini_set('memory_limit', '384M');

    $canvas = imagecreatetruecolor(SHARE_W, SHARE_H);
    imagefill($canvas, 0, 0, imagecolorallocate($canvas, 19, 21, 29));
    $gap = 4;
    $side = 436;
    $mainW = SHARE_W - $side - $gap;
    $thumbs = min(3, count($ids) - 1);

    $main = share_load_photo($ids[0], true);
    if (!$main) return null;
    share_cover($canvas, $main, 0, 0, $mainW, SHARE_H);
    imagedestroy($main);

    $th = (int)floor((SHARE_H - $gap * ($thumbs - 1)) / $thumbs);
    for ($i = 0; $i < $thumbs; $i++) {
        $im = share_load_photo($ids[$i + 1], false);
        if (!$im) continue;
        $y = $i * ($th + $gap);
        $h = $i === $thumbs - 1 ? SHARE_H - $y : $th;
        share_cover($canvas, $im, $mainW + $gap, $y, $side, $h);
        imagedestroy($im);
    }

    // Dégradé sombre en bas de la grande photo, pour poser le logo
    imagealphablending($canvas, true);
    for ($i = 0; $i < 150; $i++) {
        $alpha = (int)(127 - 90 * ($i / 149) ** 1.4);
        imagefilledrectangle($canvas, 0, SHARE_H - 150 + $i, $mainW - 1, SHARE_H - 150 + $i, imagecolorallocatealpha($canvas, 12, 13, 18, $alpha));
    }
    $logoId = (string)(get_settings()['identity']['logo'] ?? '');
    if ($logoId && ($logo = share_load_photo($logoId, true))) {
        imagealphablending($logo, true);
        $lw = imagesx($logo);
        $lh = imagesy($logo);
        $h = 64;
        $w = (int)round($lw * $h / $lh);
        imagecopyresampled($canvas, $logo, 36, SHARE_H - $h - 34, 0, 0, $w, $h, $lw, $lh);
        imagedestroy($logo);
    }
    // Filet rouge Autosan sur toute la largeur
    imagefilledrectangle($canvas, 0, SHARE_H - 8, SHARE_W, SHARE_H, imagecolorallocate($canvas, 235, 34, 58));

    $path = share_image_path($car);
    if (!is_dir(dirname($path))) @mkdir(dirname($path), 0755, true);
    $ok = @imagejpeg($canvas, $path, 86);
    imagedestroy($canvas);
    return $ok ? $path : null;
}

/** Supprime les anciens collages d'une annonce (appelé avant d'en fabriquer un nouveau). */
function share_cleanup(array $car, string $keep): void
{
    foreach (glob(MEDIA_DIR . '/share/' . $car['slug'] . '-*.jpg') ?: [] as $f) {
        if ($f !== $keep && preg_match('/-[a-f0-9]{8}\.jpg$/', $f)) @unlink($f);
    }
}

/** Photo d'une annonce convertie en JPEG (Facebook accepte le JPEG partout). Renvoie les octets, ou null. */
function share_photo_jpeg(string $mediaId): ?string
{
    $im = share_load_photo($mediaId, true);
    if (!$im) return null;
    $bg = imagecreatetruecolor(imagesx($im), imagesy($im));
    imagefill($bg, 0, 0, imagecolorallocate($bg, 255, 255, 255));
    imagecopy($bg, $im, 0, 0, 0, 0, imagesx($im), imagesy($im));
    ob_start();
    imagejpeg($bg, null, 90);
    $bytes = (string)ob_get_clean();
    imagedestroy($im);
    imagedestroy($bg);
    return $bytes;
}

/** Texte prêt à coller dans une publication Facebook. */
function share_text(array $car, array $s, string $url): string
{
    $title = car_full_title($car);
    $first = [$title];
    if ($car['status'] === 'sold') $first[] = 'VENDU';
    elseif ($car['price'] !== null) $first[] = format_price($car['price']);
    $lines = ['🚗 ' . implode(' — ', $first)];
    $details = array_filter([
        $car['first_registration'] ? '📅 ' . $car['first_registration'] : '',
        $car['mileage'] !== null ? '🛣️ ' . nf($car['mileage']) . ' km' : '',
        $car['fuel'] ? '⛽ ' . $car['fuel'] : '',
        $car['transmission'] ? '⚙️ ' . $car['transmission'] : '',
    ]);
    if ($details) $lines[] = implode('  ', $details);
    $lines[] = '✅ Contrôlé et garanti 12 mois (vendeur agréé Traxio)';
    $lines[] = '';
    $co = $s['company'];
    $addr = trim(($co['street'] ?? '') . ', ' . trim(($co['postalCode'] ?? '') . ' ' . ($co['city'] ?? '')), ' ,');
    $lines[] = '📍 ' . ($s['identity']['siteName'] ?: 'Autosan') . ($addr ? ', ' . $addr : '');
    if (!empty($co['phone'])) $lines[] = '📞 ' . $co['phone'];
    $lines[] = '👉 Toutes les photos et détails : ' . $url;
    $lines[] = '';
    $tag = fn(string $t) => '#' . preg_replace('/[^A-Za-z0-9]/', '', ucwords(slugify($t), '-'));
    $tags = array_unique(array_filter(['#Autosan', '#VoitureDOccasion', '#BraineLAlleud', $car['make'] ? $tag($car['make']) : '', $car['model'] ? $tag($car['make'] . ' ' . $car['model']) : '']));
    $lines[] = implode(' ', $tags);
    return implode("\n", $lines);
}
