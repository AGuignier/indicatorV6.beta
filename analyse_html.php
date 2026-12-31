<?php
declare(strict_types=1);

function analyseSanitizeHtml(string $html): string
{
    $html = trim($html);
    if ($html === '') {
        throw new InvalidArgumentException('La réponse HTML de l’analyse est vide.');
    }
    if (strlen($html) > 5 * 1024 * 1024) {
        throw new InvalidArgumentException('La réponse HTML de l’analyse est trop volumineuse.');
    }
    if (!class_exists('DOMDocument')) {
        throw new RuntimeException('L’extension PHP DOM est requise pour analyser le HTML.');
    }

    if (preg_match('/```(?:html)?\s*(.*?)```/si', $html, $matches)) {
        $html = trim($matches[1]);
    }

    $document = new DOMDocument();
    $previousErrors = libxml_use_internal_errors(true);
    $loaded = $document->loadHTML(
        '<?xml encoding="UTF-8"><!DOCTYPE html><html><body>' . $html . '</body></html>',
        LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING
    );
    libxml_clear_errors();
    libxml_use_internal_errors($previousErrors);
    if (!$loaded) {
        throw new InvalidArgumentException('La réponse HTML de l’analyse est invalide.');
    }

    $allowedTags = [
        'h1', 'h2', 'h3', 'p', 'br', 'hr', 'strong', 'b', 'em', 'i', 's',
        'ul', 'ol', 'li', 'blockquote', 'pre', 'code', 'table', 'thead',
        'tbody', 'tfoot', 'tr', 'th', 'td', 'a',
    ];
    $dangerousTags = [
        'script', 'style', 'iframe', 'object', 'embed', 'form', 'input',
        'button', 'textarea', 'select', 'option', 'link', 'meta', 'base',
        'svg', 'math', 'img', 'video', 'audio', 'source', 'canvas', 'template',
    ];
    $body = $document->getElementsByTagName('body')->item(0);
    if (!$body) {
        throw new InvalidArgumentException('La réponse HTML de l’analyse est invalide.');
    }

    $sanitizeNode = static function (DOMNode $parent) use (&$sanitizeNode, $allowedTags, $dangerousTags): void {
        for ($node = $parent->firstChild; $node !== null;) {
            $next = $node->nextSibling;
            if ($node instanceof DOMComment || $node instanceof DOMProcessingInstruction) {
                $parent->removeChild($node);
                $node = $next;
                continue;
            }
            if (!$node instanceof DOMElement) {
                $node = $next;
                continue;
            }

            $tag = strtolower($node->nodeName);
            if (in_array($tag, $dangerousTags, true)) {
                $parent->removeChild($node);
                $node = $next;
                continue;
            }

            $sanitizeNode($node);
            $attributes = [];
            foreach ($node->attributes as $attribute) {
                $attributes[] = $attribute;
            }
            foreach ($attributes as $attribute) {
                $name = strtolower($attribute->name);
                $value = trim($attribute->value);
                $allowed = in_array($name, ['colspan', 'rowspan'], true)
                    && in_array($tag, ['th', 'td'], true)
                    && ctype_digit($value)
                    && (int) $value > 0
                    && (int) $value <= 100;
                $allowed = $allowed || ($tag === 'th' && $name === 'scope' && in_array($value, ['row', 'col', 'rowgroup', 'colgroup'], true));
                $allowed = $allowed || ($tag === 'a' && $name === 'href' && preg_match('/^(https?:\/\/|mailto:)/i', $value));
                if (!$allowed) {
                    $node->removeAttribute($attribute->name);
                } elseif ($tag === 'a' && $name === 'href') {
                    $node->setAttribute('rel', 'noopener noreferrer');
                }
            }

            if (!in_array($tag, $allowedTags, true)) {
                while ($node->firstChild) {
                    $parent->insertBefore($node->firstChild, $node);
                }
                $parent->removeChild($node);
            }
            $node = $next;
        }
    };
    $sanitizeNode($body);

    $result = '';
    foreach ($body->childNodes as $child) {
        $result .= $document->saveHTML($child);
    }
    $result = trim($result);
    if ($result === '' || trim(html_entity_decode(strip_tags($result), ENT_QUOTES | ENT_HTML5, 'UTF-8')) === '') {
        throw new InvalidArgumentException('La réponse HTML de l’analyse ne contient aucun texte exploitable.');
    }

    return $result;
}

function analyseHtmlToText(string $html): string
{
    $html = preg_replace('/<br\s*\/?\s*>/i', "\n", $html) ?? $html;
    $html = preg_replace('/<\/(?:p|h[1-6]|li|tr|blockquote|pre)>/i', "\n", $html) ?? $html;
    $html = preg_replace('/<\/t[dh]>/i', ' | ', $html) ?? $html;
    $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $lines = preg_split('/\r\n|\r|\n/', $text) ?: [];
    $lines = array_values(array_filter(array_map(static fn(string $line): string => trim($line), $lines), static fn(string $line): bool => $line !== ''));

    return implode("\n", $lines);
}
