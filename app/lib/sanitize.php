<?php
declare(strict_types=1);

const RICH_ALLOWED = ['p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'ul', 'ol', 'li', 'a', 'h2', 'h3', 'h4', 'h5', 'blockquote', 'hr'];
const RICH_DROP = ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'select', 'textarea', 'svg', 'math', 'template', 'noscript', 'link', 'meta', 'base', 'img', 'video', 'audio'];

/**
 * Nettoie le HTML produit par l'éditeur du CMS (liste blanche de balises).
 * Les balises inconnues sont « déballées » (leur texte est conservé),
 * les balises dangereuses sont supprimées avec leur contenu.
 */
function clean_rich_text(string $html): string
{
    $html = trim($html);
    if ($html === '') return '';
    // Conversions courantes des éditeurs navigateur
    $html = preg_replace(['#<div(\s[^>]*)?>#i', '#</div>#i'], ['<p>', '</p>'], $html);

    $doc = new DOMDocument('1.0', 'UTF-8');
    libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="UTF-8"><body><div id="root">' . $html . '</div></body>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
    libxml_clear_errors();
    $root = $doc->getElementById('root');
    if (!$root) return '';
    rich_clean_node($root);

    $out = '';
    foreach (iterator_to_array($root->childNodes) as $child) $out .= $doc->saveHTML($child);
    // paragraphes vides
    $out = preg_replace('#<p>(\s|&nbsp;|<br>)*</p>#i', '', $out);
    return trim($out);
}

function rich_clean_node(DOMNode $node): void
{
    foreach (iterator_to_array($node->childNodes) as $child) {
        if ($child instanceof DOMComment || $child instanceof DOMProcessingInstruction) {
            $node->removeChild($child);
            continue;
        }
        if (!$child instanceof DOMElement) continue;
        $tag = strtolower($child->tagName);
        if (in_array($tag, RICH_DROP, true)) {
            $node->removeChild($child);
            continue;
        }
        rich_clean_node($child);
        if (!in_array($tag, RICH_ALLOWED, true)) {
            while ($child->firstChild) $node->insertBefore($child->firstChild, $child);
            $node->removeChild($child);
            continue;
        }
        $href = $tag === 'a' ? trim($child->getAttribute('href')) : '';
        foreach (iterator_to_array($child->attributes) as $attr) $child->removeAttribute($attr->name);
        if ($tag === 'a') {
            $href = clean_url($href);
            if ($href === '') {
                while ($child->firstChild) $node->insertBefore($child->firstChild, $child);
                $node->removeChild($child);
                continue;
            }
            $child->setAttribute('href', $href);
            if (is_external_url($href)) {
                $child->setAttribute('target', '_blank');
                $child->setAttribute('rel', 'noopener noreferrer');
            }
        }
    }
}

function clean_text($v, int $max = 2000): string
{
    if (!is_string($v) && !is_numeric($v)) return '';
    $v = (string)$v;
    if (!mb_check_encoding($v, 'UTF-8')) $v = mb_convert_encoding($v, 'UTF-8', 'UTF-8');
    $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $v) ?? '';
    $v = str_replace("\r\n", "\n", $v);
    return trim(mb_substr($v, 0, $max));
}

function clean_url($v): string
{
    $s = clean_text($v, 1000);
    if ($s === '') return '';
    if (str_starts_with($s, '/') && !str_starts_with($s, '//')) return $s;
    if (preg_match('#^(https?:|mailto:|tel:)#i', $s)) return $s;
    return '';
}

function plain_text(string $html): string
{
    return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
}
