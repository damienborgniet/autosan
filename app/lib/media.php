<?php
declare(strict_types=1);

const MEDIA_MAX_BYTES = 20 * 1024 * 1024;
const MEDIA_MAX_PIXELS = 60_000_000;
const MEDIA_LARGE = 2000;
const MEDIA_SMALL = 640;

function media_url(?string $id, string $size = 'lg'): string
{
    if (!$id) return '';
    return '/media/' . $id . ($size === 'sm' ? '-sm' : '') . '.webp';
}

function media_srcset(string $id, int $width): string
{
    return media_url($id, 'sm') . ' ' . min(MEDIA_SMALL, $width) . 'w, ' . media_url($id) . ' ' . $width . 'w';
}

/**
 * Enregistre une image envoyée : vérifie que c'est réellement une image (décodage GD),
 * la ré-encode en WebP en deux tailles (ce qui supprime les métadonnées EXIF/GPS).
 */
function save_image(string $tmpPath, string $originalName, string $alt = ''): array
{
    if (!is_file($tmpPath) || filesize($tmpPath) > MEDIA_MAX_BYTES) throw new RuntimeException('Image trop lourde (20 Mo maximum).');
    $info = @getimagesize($tmpPath);
    if (!$info) throw new RuntimeException("Ce fichier n'est pas une image valide.");
    [$w, $h, $type] = $info;
    if (!in_array($type, [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP, IMAGETYPE_GIF], true)) {
        throw new RuntimeException('Format non supporté (JPEG, PNG, WebP ou GIF). Les photos HEIC d\'iPhone doivent être exportées en JPEG.');
    }
    if ($w * $h > MEDIA_MAX_PIXELS) throw new RuntimeException('Image trop grande (60 mégapixels maximum).');

    @ini_set('memory_limit', '512M');
    @set_time_limit(120);
    $src = match ($type) {
        IMAGETYPE_JPEG => @imagecreatefromjpeg($tmpPath),
        IMAGETYPE_PNG => @imagecreatefrompng($tmpPath),
        IMAGETYPE_WEBP => @imagecreatefromwebp($tmpPath),
        IMAGETYPE_GIF => @imagecreatefromgif($tmpPath),
    };
    if (!$src) throw new RuntimeException("Impossible de lire cette image.");

    // Orientation des photos de téléphone
    if ($type === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
        $exif = @exif_read_data($tmpPath);
        $o = (int)($exif['Orientation'] ?? 1);
        $rot = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0;
        if ($rot) {
            $r = imagerotate($src, $rot, 0);
            if ($r) { imagedestroy($src); $src = $r; }
        }
    }
    if (!imageistruecolor($src)) imagepalettetotruecolor($src);

    $id = uuid4();
    if (!is_dir(MEDIA_DIR)) mkdir(MEDIA_DIR, 0755, true);
    [$lw, $lh] = media_write_variant($src, MEDIA_LARGE, 82, MEDIA_DIR . "/$id.webp");
    media_write_variant($src, MEDIA_SMALL, 78, MEDIA_DIR . "/$id-sm.webp");
    imagedestroy($src);

    $size = (int)filesize(MEDIA_DIR . "/$id.webp");
    $name = mb_substr(preg_replace('/[^\w.\- ]+/u', '', $originalName) ?? '', 0, 200);
    db_exec('INSERT INTO media (id, original_name, alt, width, height, size, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
        [$id, $name, mb_substr($alt, 0, 300), $lw, $lh, $size, now()]);
    return ['id' => $id, 'alt' => $alt, 'width' => $lw, 'height' => $lh, 'originalName' => $name, 'size' => $size];
}

function media_write_variant(GdImage $src, int $max, int $quality, string $path): array
{
    $w = imagesx($src);
    $h = imagesy($src);
    $scale = min(1, $max / max($w, $h));
    $nw = max(1, (int)round($w * $scale));
    $nh = max(1, (int)round($h * $scale));
    $dst = imagecreatetruecolor($nw, $nh);
    imagealphablending($dst, false);
    imagesavealpha($dst, true);
    imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127));
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
    if (!imagewebp($dst, $path, $quality)) throw new RuntimeException("Échec de l'enregistrement de l'image.");
    imagedestroy($dst);
    return [$nw, $nh];
}

function get_media(string $id): ?array
{
    return db_one('SELECT * FROM media WHERE id = ?', [$id]);
}

function get_media_map(array $ids): array
{
    $ids = array_values(array_unique(array_filter($ids, 'is_media_id')));
    if (!$ids) return [];
    $map = [];
    foreach (db_all('SELECT * FROM media WHERE id IN (' . db_in($ids) . ')', $ids) as $r) $map[$r['id']] = $r;
    return $map;
}

/** Images de la bibliothèque (hors photos de véhicules, gérées dans chaque fiche) */
function list_media(int $limit = 500): array
{
    return db_all('SELECT * FROM media WHERE id NOT IN (SELECT media_id FROM car_images) ORDER BY created_at DESC LIMIT ' . (int)$limit);
}

/** Où une image est-elle utilisée ? */
function media_usage(string $id): array
{
    $uses = [];
    foreach (db_all('SELECT page_key FROM pages WHERE content LIKE ? OR og_image = ?', ['%' . $id . '%', $id]) as $p) {
        $uses[] = 'page « ' . (page_defs()[$p['page_key']]['label'] ?? $p['page_key']) . ' »';
    }
    if (db_val('SELECT COUNT(*) FROM settings WHERE data LIKE ?', ['%' . $id . '%'])) $uses[] = 'réglages';
    $car = db_one('SELECT c.make, c.model FROM car_images ci JOIN cars c ON c.id = ci.car_id WHERE ci.media_id = ?', [$id]);
    if ($car) $uses[] = 'véhicule ' . $car['make'] . ' ' . $car['model'];
    return $uses;
}

function delete_media(string $id): void
{
    db_exec('DELETE FROM media WHERE id = ?', [$id]);
    foreach (["$id.webp", "$id-sm.webp"] as $f) {
        if (is_file(MEDIA_DIR . '/' . $f)) @unlink(MEDIA_DIR . '/' . $f);
    }
}

/* ---------------- Vidéos ---------------- */

const VIDEO_MAX_BYTES = 60 * 1024 * 1024;

function video_dir(): string
{
    return MEDIA_DIR . '/videos';
}

function video_url(string $file): string
{
    return '/media/videos/' . $file;
}

/** Première image de la vidéo, enregistrée à côté d'elle en JPEG (chaîne vide si absente). */
function video_poster_url(string $file): string
{
    $jpg = preg_replace('/\.mp4$/', '.jpg', $file);
    return is_file(video_dir() . '/' . $jpg) ? video_url($jpg) : '';
}

/** Enregistre la première image d'une vidéo (extraite par le navigateur lors de l'envoi). */
function save_video_poster(string $tmpPath, string $video): void
{
    if (!is_video_file($video) || !is_file(video_dir() . '/' . $video)) throw new RuntimeException('Vidéo introuvable.');
    $info = @getimagesize($tmpPath);
    if (!$info || $info[2] !== IMAGETYPE_JPEG || (int)@filesize($tmpPath) > 3 * 1024 * 1024 || $info[0] > 1920 || $info[1] > 1920) {
        throw new RuntimeException('Image invalide.');
    }
    $img = @imagecreatefromjpeg($tmpPath);
    $jpg = preg_replace('/\.mp4$/', '.jpg', $video);
    if (!$img || !imagejpeg($img, video_dir() . '/' . $jpg, 82)) throw new RuntimeException("Échec de l'enregistrement de l'image.");
}

/** Enregistre une vidéo MP4 après vérification de son contenu (pas seulement de l'extension). */
function save_video(string $tmpPath, string $originalName): string
{
    $size = (int)@filesize($tmpPath);
    if ($size <= 0) throw new RuntimeException('Fichier vide.');
    if ($size > VIDEO_MAX_BYTES) throw new RuntimeException('Vidéo trop lourde (60 Mo maximum). Compressez-la avant de l\'envoyer.');
    $head = (string)file_get_contents($tmpPath, false, null, 0, 12);
    // Un MP4 commence par une boîte « ftyp » (octets 4 à 8)
    if (substr($head, 4, 4) !== 'ftyp') throw new RuntimeException("Ce fichier n'est pas une vidéo MP4.");
    $brand = substr($head, 8, 4);
    if (in_array($brand, ['qt  '], true)) throw new RuntimeException('Format QuickTime (.mov) non supporté : exportez la vidéo en MP4 (H.264).');
    if (!is_dir(video_dir())) mkdir(video_dir(), 0755, true);
    $file = uuid4() . '.mp4';
    if (!move_uploaded_file($tmpPath, video_dir() . '/' . $file) && !copy($tmpPath, video_dir() . '/' . $file)) {
        throw new RuntimeException("Échec de l'enregistrement de la vidéo.");
    }
    return $file;
}

/** Supprime les vidéos qui ne sont plus utilisées dans aucune page. */
function cleanup_unused_videos(): void
{
    if (!is_dir(video_dir())) return;
    $content = implode(' ', array_column(db_all('SELECT content FROM pages'), 'content'));
    foreach (glob(video_dir() . '/*.mp4') ?: [] as $path) {
        $file = basename($path);
        // On garde les vidéos envoyées depuis moins d'un jour (formulaire pas encore enregistré)
        if (!str_contains($content, $file) && filemtime($path) < time() - 86400) {
            @unlink($path);
            @unlink(preg_replace('/\.mp4$/', '.jpg', $path));
        }
    }
}

/** <img> responsive */
function img_tag(?array $m, array $opt = []): string
{
    if (!$m) return '';
    $small = !empty($opt['small']);
    $w = $small ? min(MEDIA_SMALL, (int)$m['width']) : (int)$m['width'];
    $h = (int)round($w * $m['height'] / max(1, $m['width']));
    $attrs = [
        'src' => media_url($m['id'], $small ? 'sm' : 'lg'),
        'width' => $w,
        'height' => $h,
        'alt' => $opt['alt'] ?? $m['alt'] ?? '',
        'loading' => !empty($opt['priority']) ? 'eager' : 'lazy',
        'decoding' => 'async',
    ];
    if (!$small) {
        $attrs['srcset'] = media_srcset($m['id'], (int)$m['width']);
        $attrs['sizes'] = $opt['sizes'] ?? '100vw';
    }
    if (!empty($opt['priority'])) $attrs['fetchpriority'] = 'high';
    if (!empty($opt['class'])) $attrs['class'] = $opt['class'];
    $html = '<img';
    foreach ($attrs as $k => $v) $html .= ' ' . $k . '="' . e($v) . '"';
    return $html . '>';
}
