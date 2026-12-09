<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use Illuminate\Support\HtmlString;

/**
 * Texte mis en forme (gras, italique, souligné, listes, intertitres) saisi dans le tableau de bord.
 * Seules quelques balises sans attribut sont gardées : aucun script, lien ou style ne passe.
 */
class RichText
{
    /** Balises autorisées => balise enregistrée (b devient strong, div devient p…). */
    private const TAGS = [
        'p' => 'p', 'div' => 'p', 'br' => 'br', 'h3' => 'h3', 'h2' => 'h3', 'h4' => 'h3',
        'strong' => 'strong', 'b' => 'strong', 'em' => 'em', 'i' => 'em', 'u' => 'u',
        'ul' => 'ul', 'ol' => 'ol', 'li' => 'li',
    ];

    /** Balises supprimées avec tout leur contenu. */
    private const DROP = ['script', 'style', 'iframe', 'object', 'embed', 'template', 'noscript', 'head', 'title', 'meta', 'link', 'svg', 'math', 'button', 'select', 'textarea', 'input', 'img', 'video', 'audio'];

    /** Nettoie le HTML envoyé par l'éditeur. Renvoie null si le texte est vide. */
    public static function clean(?string $html): ?string
    {
        $html = trim((string) $html);
        if ($html === '') {
            return null;
        }
        if (! self::isHtml($html)) {
            return $html; // texte simple : affiché tel quel, avec ses retours à la ligne
        }

        $doc = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8"?><div id="rt-root">'.$html.'</div>', LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $doc->getElementById('rt-root');
        if (! $root) {
            return null;
        }
        $out = self::children($root);

        // Paragraphes vides en trop (souvent laissés par l'éditeur)
        $out = preg_replace('~<p>(?:\s|&nbsp;|<br>)*</p>~u', '', $out);
        $out = trim(preg_replace('~(<br>\s*)+(</(p|li|h3)>)~u', '$2', $out));

        return trim(strip_tags($out)) === '' ? null : $out;
    }

    /** HTML sûr à afficher sur le site (accepte aussi les anciens textes simples). */
    public static function render(?string $value): HtmlString
    {
        $value = trim((string) $value);
        if ($value === '') {
            return new HtmlString('');
        }
        if (! self::isHtml($value)) {
            $paragraphs = preg_split('/\R{2,}/u', $value);

            return new HtmlString(implode('', array_map(fn ($p) => '<p>'.preg_replace('/\R/u', '<br>', e(trim($p))).'</p>', $paragraphs)));
        }

        return new HtmlString(self::clean($value) ?? '');
    }

    /** Version sans balises (pour les aperçus). */
    public static function plain(?string $value): string
    {
        $text = preg_replace('~<(br|/p|/li|/h3)>~i', ' ', (string) $value);

        return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    }

    public static function isHtml(string $value): bool
    {
        return (bool) preg_match('~<\s*/?\s*(p|div|br|strong|b|em|i|u|ul|ol|li|h[1-6]|span)\b~i', $value);
    }

    private static function children(DOMNode $node): string
    {
        $out = '';
        foreach ($node->childNodes as $child) {
            $out .= self::node($child);
        }

        return $out;
    }

    private static function node(DOMNode $node): string
    {
        if ($node->nodeType === XML_TEXT_NODE) {
            return htmlspecialchars($node->nodeValue, ENT_NOQUOTES | ENT_HTML5, 'UTF-8', false);
        }
        if (! $node instanceof DOMElement) {
            return ''; // commentaires, instructions…
        }

        $name = strtolower($node->tagName);
        if (in_array($name, self::DROP, true)) {
            return '';
        }
        $inner = self::children($node);
        $tag = self::TAGS[$name] ?? null;

        if ($tag === null) {
            return $inner; // balise inconnue (span, font, a…) : on garde seulement le texte
        }
        if ($tag === 'br') {
            return '<br>';
        }
        if ($tag === 'li' && ! in_array(strtolower($node->parentNode?->nodeName ?? ''), ['ul', 'ol'], true)) {
            return '<p>'.$inner.'</p>';
        }
        if (in_array($tag, ['ul', 'ol'], true)) {
            // Dans une liste, seuls les <li> sont gardés
            $items = '';
            foreach ($node->childNodes as $child) {
                if ($child instanceof DOMElement && strtolower($child->tagName) === 'li') {
                    $items .= self::node($child);
                } elseif (trim($child->textContent) !== '') {
                    $items .= '<li>'.self::node($child).'</li>';
                }
            }

            return $items === '' ? '' : "<$tag>$items</$tag>";
        }
        if (in_array($tag, ['strong', 'em', 'u'], true) && trim(html_entity_decode(strip_tags($inner))) === '') {
            return $inner;
        }

        return "<$tag>$inner</$tag>";
    }
}
