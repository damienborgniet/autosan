<?php
declare(strict_types=1);

/**
 * Génère les champs d'un formulaire d'administration à partir des définitions de content.php.
 * Les noms suivent la notation PHP : content[hero][title], content[expertise][items][0][title]…
 */
function render_fields(array $fields, array $values, string $prefix, array $media): string
{
    $html = '';
    foreach ($fields as $fd) {
        $name = $prefix . '[' . $fd['name'] . ']';
        $id = 'f-' . trim(preg_replace('/[^a-z0-9_]+/i', '-', $name), '-'); // « __i__ » remplacé par le JS dans les listes
        $v = $values[$fd['name']] ?? null;
        $help = !empty($fd['help']) ? '<small>' . e($fd['help']) . '</small>' : '';
        $start = strlen($html);
        switch ($fd['type']) {
            case 'choice':
                $html .= '<div class="adm-field" role="radiogroup" aria-label="' . e($fd['label']) . '"><span>' . e($fd['label']) . '</span><div class="adm-choice">';
                foreach ($fd['options'] as $value => $label) {
                    $html .= '<label><input type="radio" name="' . e($name) . '" value="' . e($value) . '"' . ($v === $value ? ' checked' : '') . '> ' . e($label) . '</label>';
                }
                $html .= '</div>' . $help . '</div>';
                break;

            case 'group':
                $html .= '<fieldset class="adm-group"><legend>' . e($fd['label']) . '</legend>'
                    . render_fields($fd['fields'], is_array($v) ? $v : [], $name, $media) . '</fieldset>';
                break;

            case 'list':
                $items = is_array($v) ? array_values($v) : [];
                $html .= '<fieldset class="adm-group" data-list data-max="' . (int)($fd['max'] ?? 100) . '"><legend>' . e($fd['label']) . '</legend><div class="adm-list-items">';
                foreach ($items as $i => $it) $html .= render_list_item($fd, $name, (string)$i, $i + 1, $it, $media);
                $html .= '</div><template>' . render_list_item($fd, $name, '__i__', 0, [], $media) . '</template>'
                    . '<button type="button" class="adm-btn small" data-list-add>+ Ajouter : ' . e(mb_strtolower($fd['itemLabel'])) . '</button></fieldset>';
                break;

            case 'richtext':
                $html .= '<div class="adm-field"><span>' . e($fd['label']) . '</span>' . rich_editor($name, (string)$v, $fd['label']) . $help . '</div>';
                break;

            case 'image':
                $html .= '<div class="adm-field"><span>' . e($fd['label']) . '</span>' . image_field($name, (string)$v) . $help . '</div>';
                break;

            case 'images':
                $html .= '<div class="adm-field"><span>' . e($fd['label']) . '</span>' . images_field($name, is_array($v) ? $v : []) . $help . '</div>';
                break;

            case 'video':
                $html .= '<div class="adm-field"><span>' . e($fd['label']) . '</span>' . video_field($name, (string)$v) . $help . '</div>';
                break;

            case 'textarea':
                $html .= '<label class="adm-field" for="' . $id . '"><span>' . e($fd['label']) . '</span><textarea id="' . $id . '" name="' . e($name) . '" rows="4">' . e($v) . '</textarea>' . $help . '</label>';
                break;

            default:
                $type = ['number' => 'number', 'email' => 'email', 'date' => 'date'][$fd['type']] ?? 'text';
                $ph = $fd['type'] === 'url' ? ' placeholder="/page/ ou https://…" inputmode="url"' : '';
                $html .= '<label class="adm-field" for="' . $id . '"><span>' . e($fd['label']) . '</span><input id="' . $id . '" type="' . $type . '" name="' . e($name) . '" value="' . e($v) . '"' . $ph . '>' . $help . '</label>';
        }
        if (!empty($fd['showIf'])) {
            [$other, $value] = $fd['showIf'];
            $html = substr($html, 0, $start) . '<div data-show-name="' . e($prefix . '[' . $other . ']') . '" data-show-value="' . e($value) . '"'
                . (($values[$other] ?? null) === $value ? '' : ' hidden') . '>' . substr($html, $start) . '</div>';
        }
    }
    return $html;
}

function render_list_item(array $fd, string $name, string $index, int $num, array $item, array $media): string
{
    return '<div class="adm-list-item" data-list-item><div class="adm-list-head"><strong>' . e($fd['itemLabel']) . ' <span data-num>' . ($num ?: '') . '</span></strong><span>'
        . '<button type="button" class="adm-link" data-list-up aria-label="Monter">↑</button>'
        . '<button type="button" class="adm-link" data-list-down aria-label="Descendre">↓</button>'
        . '<button type="button" class="adm-link danger" data-list-remove>Supprimer</button></span></div>'
        . render_fields($fd['fields'], $item, $name . '[' . $index . ']', $media) . '</div>';
}

function rich_editor(string $name, string $html, string $label): string
{
    return '<div class="adm-rte" data-rte><div class="adm-rte-bar" role="toolbar" aria-label="Mise en forme">'
        . '<button type="button" data-cmd="bold" title="Gras"><b>G</b></button>'
        . '<button type="button" data-cmd="italic" title="Italique"><i>I</i></button>'
        . '<button type="button" data-cmd="underline" title="Souligné"><u>S</u></button><span class="sep"></span>'
        . '<button type="button" data-cmd="formatBlock" data-arg="h2" title="Titre">T2</button>'
        . '<button type="button" data-cmd="formatBlock" data-arg="h3" title="Sous-titre">T3</button>'
        . '<button type="button" data-cmd="formatBlock" data-arg="p" title="Paragraphe">¶</button><span class="sep"></span>'
        . '<button type="button" data-cmd="insertUnorderedList" title="Liste à puces">• Liste</button>'
        . '<button type="button" data-cmd="insertOrderedList" title="Liste numérotée">1. Liste</button><span class="sep"></span>'
        . '<button type="button" data-cmd="link" title="Lien">Lien</button>'
        . '<button type="button" data-cmd="unlink" title="Retirer le lien">⨯ Lien</button><span class="sep"></span>'
        . '<button type="button" data-cmd="undo" title="Annuler">↶</button>'
        . '<button type="button" data-cmd="redo" title="Rétablir">↷</button></div>'
        . '<div class="adm-rte-content" contenteditable="true" role="textbox" aria-multiline="true" aria-label="' . e($label) . '">' . $html . '</div>'
        . '<textarea name="' . e($name) . '" hidden>' . e($html) . '</textarea></div>';
}

function image_field(string $name, string $id): string
{
    $img = $id ? '<img src="' . e(media_url($id, 'sm')) . '" alt="">' : '<div class="adm-image-empty">Aucune image</div>';
    return '<div class="adm-image-field" data-image-field>'
        . '<input type="hidden" name="' . e($name) . '" value="' . e($id) . '">'
        . '<div class="adm-image-preview">' . $img . '</div>'
        . '<div class="adm-image-actions"><button type="button" class="adm-btn small" data-pick>' . ($id ? 'Changer' : 'Choisir une image') . '</button>'
        . '<button type="button" class="adm-link danger" data-clear' . ($id ? '' : ' hidden') . '>Retirer</button></div></div>';
}

function video_field(string $name, string $file): string
{
    $preview = $file
        ? '<video src="' . e(video_url($file)) . '" muted loop playsinline autoplay preload="metadata"></video>'
        : '<div class="adm-image-empty">Aucune vidéo</div>';
    return '<div class="adm-video-field" data-video-field>'
        . '<input type="hidden" name="' . e($name) . '" value="' . e($file) . '">'
        . '<div class="adm-video-preview">' . $preview . '</div>'
        . '<div class="adm-image-actions"><button type="button" class="adm-btn small" data-video-pick>' . ($file ? 'Remplacer la vidéo' : 'Envoyer une vidéo') . '</button>'
        . '<button type="button" class="adm-link danger" data-video-clear' . ($file ? '' : ' hidden') . '>Retirer</button>'
        . '<input type="file" accept="video/mp4" hidden data-video-input></div>'
        . '<div class="adm-progress" hidden><div></div></div>'
        . '<p class="adm-flash err" hidden data-video-error></p></div>';
}

function images_field(string $name, array $ids): string
{
    $html = '<div data-images-field data-name="' . e($name) . '[]"><div class="adm-thumbs">';
    foreach ($ids as $id) $html .= images_field_thumb($name . '[]', $id);
    return $html . '</div><button type="button" class="adm-btn small" data-pick-multi>Ajouter des images</button></div>';
}

function images_field_thumb(string $name, string $id): string
{
    return '<div class="adm-thumb" data-thumb><input type="hidden" name="' . e($name) . '" value="' . e($id) . '"><img src="' . e(media_url($id, 'sm')) . '" alt="">'
        . '<div class="adm-thumb-actions"><button type="button" data-move="-1" aria-label="Avancer">←</button><button type="button" data-move="1" aria-label="Reculer">→</button>'
        . '<button type="button" class="danger" data-remove aria-label="Retirer">✕</button></div></div>';
}

/** Options d'une liste déroulante */
function options(array $list, ?string $current, string $emptyLabel = ''): string
{
    $h = '';
    foreach ($list as $o) {
        $label = $o === '' ? ($emptyLabel ?: '—') : $o;
        $h .= '<option value="' . e($o) . '"' . ((string)$current === $o ? ' selected' : '') . '>' . e($label) . '</option>';
    }
    return $h;
}
