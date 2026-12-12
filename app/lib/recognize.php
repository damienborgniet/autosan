<?php
declare(strict_types=1);

/**
 * Reconnaissance de la marque et du modèle à partir d'une photo (facultatif).
 * Utilise l'API de Claude (Anthropic) si une clé est renseignée dans config.php
 * (« anthropic_api_key »). Sans clé, la fonction est simplement désactivée.
 * Coût indicatif : une fraction de centime par photo. La photo envoyée est la petite
 * version (640 px) déjà ré-encodée par le site, sans métadonnées.
 */

const RECOGNIZE_MODEL = 'claude-haiku-5-5';

function recognize_enabled(): bool
{
    return strlen((string)config('anthropic_api_key', '')) > 20 && function_exists('curl_init');
}

/** @return array{make:string, model:string, confidence:float}|null */
function recognize_car(string $mediaId): ?array
{
    if (!recognize_enabled() || !is_media_id($mediaId)) return null;
    $file = MEDIA_DIR . "/$mediaId-sm.webp";
    if (!is_file($file)) return null;

    $makes = implode(', ', array_keys(CAR_MAKES_MODELS));
    $prompt = "Identifie la voiture sur cette photo. Réponds uniquement avec un objet JSON, sans texte autour : "
        . '{"make": "...", "model": "...", "confidence": 0.0}. '
        . "make = marque officielle (si possible parmi : $makes) ; model = modèle commercial court, sans motorisation ni finition (ex. « A3 », « Golf », « Classe C », « 2008 ») ; "
        . 'confidence entre 0 et 1. Si aucune voiture n\'est clairement visible : {"make": null, "model": null, "confidence": 0}.';

    $payload = [
        'model' => RECOGNIZE_MODEL,
        'max_tokens' => 120,
        'messages' => [[
            'role' => 'user',
            'content' => [
                ['type' => 'image', 'source' => ['type' => 'base64', 'media_type' => 'image/webp', 'data' => base64_encode((string)file_get_contents($file))]],
                ['type' => 'text', 'text' => $prompt],
            ],
        ]],
    ];
    $ch = curl_init('https://api.anthropic.com/v1/messages');
    curl_setopt_array($ch, [
        CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30, CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_HTTPHEADER => ['content-type: application/json', 'anthropic-version: 2023-06-01', 'x-api-key: ' . config('anthropic_api_key')],
        CURLOPT_POSTFIELDS => json_encode($payload),
    ]);
    $res = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    if ($res === false || $code !== 200) {
        error_log("Reconnaissance véhicule : échec de l'API (HTTP $code)");
        return null;
    }
    $text = '';
    foreach ((json_decode((string)$res, true)['content'] ?? []) as $block) if (($block['type'] ?? '') === 'text') $text .= $block['text'];
    if (!preg_match('/\{.*\}/s', $text, $m)) return null;
    $d = json_decode($m[0], true);
    $make = clean_text((string)($d['make'] ?? ''), 80);
    $model = clean_text((string)($d['model'] ?? ''), 80);
    if ($make === '') return null;
    // Orthographe alignée sur la liste du formulaire (« mercedes » → « Mercedes-Benz »)
    foreach (array_keys(CAR_MAKES_MODELS) as $known) {
        if (mb_strtolower($known) === mb_strtolower($make) || str_starts_with(mb_strtolower($known), mb_strtolower($make) . '-')) { $make = $known; break; }
    }
    foreach (CAR_MAKES_MODELS[$make] ?? [] as $known) {
        if (mb_strtolower($known) === mb_strtolower($model)) { $model = $known; break; }
    }
    return ['make' => $make, 'model' => $model, 'confidence' => max(0.0, min(1.0, (float)($d['confidence'] ?? 0)))];
}
