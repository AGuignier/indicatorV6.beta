<?php
declare(strict_types=1);

function analyseHtmlHasBlockContent(string $html): bool
{
    return preg_match('/<\/?(?:h[1-6]|p|hr|ul|ol|li|blockquote|pre|table|thead|tbody|tfoot|tr|th|td)\b/i', $html) === 1;
}

function analyseMarkupInline(string $text): string
{
    $parts = preg_split('/(<\/?(?:strong|b|em|i|s|br|code|a)(?:\s[^>]*)?\/?>)/i', $text, -1, PREG_SPLIT_DELIM_CAPTURE);
    if ($parts === false) {
        $parts = [$text];
    }

    $result = '';
    foreach ($parts as $part) {
        if (preg_match('/^<\/?(?:strong|b|em|i|s|br|code|a)\b/i', $part) === 1) {
            $result .= $part;
            continue;
        }

        $formatted = htmlspecialchars($part, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
        $formatted = preg_replace('/`([^`\r\n]+)`/', '<code>$1</code>', $formatted) ?? $formatted;
        $formatted = preg_replace('/\*\*([^*\r\n]+)\*\*/', '<strong>$1</strong>', $formatted) ?? $formatted;
        $formatted = preg_replace('/__([^_\r\n]+)__/', '<strong>$1</strong>', $formatted) ?? $formatted;
        $formatted = preg_replace('/~~([^~\r\n]+)~~/', '<s>$1</s>', $formatted) ?? $formatted;
        $formatted = preg_replace('/(?<!\*)\*([^*\r\n]+)\*(?!\*)/', '<em>$1</em>', $formatted) ?? $formatted;
        $formatted = preg_replace('/(?<![A-Za-z0-9])_([^_\r\n]+)_(?![A-Za-z0-9])/', '<em>$1</em>', $formatted) ?? $formatted;
        $formatted = preg_replace('/\[([^\]]+)\]\((https?:\/\/[^\s)]+|mailto:[^\s)]+)\)/i', '<a href="$2">$1</a>', $formatted) ?? $formatted;
        $result .= $formatted;
    }

    return $result;
}

function analyseMarkupTableCells(string $line): array
{
    $line = trim($line);
    $line = preg_replace('/^\||\|$/', '', $line) ?? $line;
    $cells = preg_split('/(?<!\\\\)\|/', $line);
    if ($cells === false) {
        return [];
    }

    return array_map(
        static fn(string $cell): string => str_replace('\\|', '|', trim($cell)),
        $cells
    );
}

function analyseMarkupIsTableSeparator(string $line): bool
{
    $cells = analyseMarkupTableCells($line);
    if ($cells === []) {
        return false;
    }
    foreach ($cells as $cell) {
        if (preg_match('/^:?-+:?$/', str_replace(' ', '', $cell)) !== 1) {
            return false;
        }
    }

    return true;
}

function analyseMarkupIsTableStart(array $lines, int $index): bool
{
    if (!isset($lines[$index + 1]) || !str_contains($lines[$index], '|') || !str_contains($lines[$index + 1], '|')) {
        return false;
    }
    if (!analyseMarkupIsTableSeparator($lines[$index + 1])) {
        return false;
    }

    return count(analyseMarkupTableCells($lines[$index])) === count(analyseMarkupTableCells($lines[$index + 1]));
}

function analyseMarkupIsBlockStart(array $lines, int $index): bool
{
    $line = $lines[$index];
    if (analyseMarkupIsTableStart($lines, $index)) {
        return true;
    }

    return preg_match('/^\s*(?:#{1,6}\s+|[-+*]\s+|\d+[.)]\s+|>\s?|(?:-{3,}|\*{3,}|_{3,})\s*$)/', $line) === 1;
}

function analyseMarkupToHtml(string $markup): string
{
    $markup = trim($markup);
    if (preg_match('/^```(?:html|markdown|md)?\s*\R?(.*?)\R?```$/si', $markup, $matches) === 1) {
        $markup = trim($matches[1]);
    }
    $markup = preg_replace('/^(\s*)&gt;/m', '$1>', $markup) ?? $markup;
    $lines = preg_split('/\R/u', $markup) ?: [];
    $count = count($lines);
    $output = [];
    $index = 0;

    while ($index < $count) {
        $line = $lines[$index];
        if (trim($line) === '') {
            $index++;
            continue;
        }

        if (analyseMarkupIsTableStart($lines, $index)) {
            $headers = analyseMarkupTableCells($line);
            $columnCount = count($headers);
            $html = '<table><thead><tr>';
            foreach ($headers as $header) {
                $html .= '<th>' . analyseMarkupInline($header) . '</th>';
            }
            $html .= '</tr></thead><tbody>';
            $index += 2;
            while ($index < $count && trim($lines[$index]) !== '' && str_contains($lines[$index], '|')) {
                $cells = array_slice(analyseMarkupTableCells($lines[$index]), 0, $columnCount);
                while (count($cells) < $columnCount) {
                    $cells[] = '';
                }
                $html .= '<tr>';
                foreach ($cells as $cell) {
                    $html .= '<td>' . analyseMarkupInline($cell) . '</td>';
                }
                $html .= '</tr>';
                $index++;
            }
            $output[] = $html . '</tbody></table>';
            continue;
        }

        if (preg_match('/^\s*(#{1,6})\s+(.+?)\s*#*\s*$/', $line, $matches) === 1) {
            $level = strlen($matches[1]);
            $output[] = '<h' . $level . '>' . analyseMarkupInline($matches[2]) . '</h' . $level . '>';
            $index++;
            continue;
        }

        if (preg_match('/^\s*(?:-{3,}|\*{3,}|_{3,})\s*$/', $line) === 1) {
            $output[] = '<hr>';
            $index++;
            continue;
        }

        if (preg_match('/^\s*[-+*]\s+(.+)$/', $line, $matches) === 1) {
            $items = [];
            while ($index < $count && preg_match('/^\s*[-+*]\s+(.+)$/', $lines[$index], $matches) === 1) {
                $items[] = $matches[1];
                $index++;
            }
            $output[] = '<ul><li>' . implode('</li><li>', array_map('analyseMarkupInline', $items)) . '</li></ul>';
            continue;
        }

        if (preg_match('/^\s*\d+[.)]\s+(.+)$/', $line, $matches) === 1) {
            $items = [];
            while ($index < $count && preg_match('/^\s*\d+[.)]\s+(.+)$/', $lines[$index], $matches) === 1) {
                $items[] = $matches[1];
                $index++;
            }
            $output[] = '<ol><li>' . implode('</li><li>', array_map('analyseMarkupInline', $items)) . '</li></ol>';
            continue;
        }

        if (preg_match('/^\s*>\s?(.*)$/', $line, $matches) === 1) {
            $quoted = [];
            while ($index < $count && preg_match('/^\s*>\s?(.*)$/', $lines[$index], $matches) === 1) {
                $quoted[] = $matches[1];
                $index++;
            }
            $output[] = '<blockquote><p>' . implode('<br>', array_map('analyseMarkupInline', $quoted)) . '</p></blockquote>';
            continue;
        }

        $paragraph = [];
        while ($index < $count && trim($lines[$index]) !== '') {
            if ($paragraph !== [] && analyseMarkupIsBlockStart($lines, $index)) {
                break;
            }
            $paragraph[] = trim($lines[$index]);
            $index++;
        }
        if ($paragraph !== []) {
            $output[] = '<p>' . implode('<br>', array_map('analyseMarkupInline', $paragraph)) . '</p>';
        }
    }

    return implode("\n", $output);
}

function analyseRemoveRequestBlocks(DOMElement $body): void
{
    for ($node = $body->firstChild; $node !== null;) {
        $next = $node->nextSibling;
        if (!$node instanceof DOMElement) {
            $node = $next;
            continue;
        }

        $tag = strtolower($node->nodeName);
        $text = trim(preg_replace('/\s+/u', ' ', $node->textContent) ?? $node->textContent);
        $isHeading = in_array($tag, ['h1', 'h2', 'h3', 'h4', 'h5', 'h6'], true);
        $isRequestHeading = $isHeading && preg_match('/^(?:demande|question)(?:\s+initiale)?\s*:?$/iu', $text) === 1;
        $isRequestLine = $tag === 'p' && preg_match('/^(?:demande|question)(?:\s+initiale)?\s*:/iu', $text) === 1;
        if (!$isRequestHeading && !$isRequestLine) {
            $node = $next;
            continue;
        }

        if ($isRequestHeading) {
            $following = $next;
            while ($following !== null && !$following instanceof DOMElement) {
                $following = $following->nextSibling;
            }
            $after = $following ?? $next;
            if ($following instanceof DOMElement && strtolower($following->nodeName) === 'p') {
                $after = $following->nextSibling;
                $body->removeChild($following);
            }
            $body->removeChild($node);
            $node = $after;
            continue;
        }

        $body->removeChild($node);
        $node = $next;
    }
}

function analyseSanitizeHtml(string $html): string
{
    $html = trim($html);
    if (preg_match('/^```(?:html|markdown|md)?\s*\R?(.*?)\R?```$/si', $html, $matches) === 1) {
        $html = trim($matches[1]);
    }
    $sanitized = analyseSanitizeHtmlFragment($html);
    if (analyseHtmlHasBlockContent($sanitized)) {
        return $sanitized;
    }

    return analyseSanitizeHtmlFragment(analyseMarkupToHtml($sanitized));
}

function analyseSanitizeHtmlFragment(string $html): string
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
    analyseRemoveRequestBlocks($body);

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
