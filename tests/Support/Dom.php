<?php

declare(strict_types=1);

namespace GouveaTech\Ui\Tests\Support;

use DOMDocument;
use DOMElement;
use DOMXPath;
use RuntimeException;

/** Parses rendered fragments with the HTML parser a browser-like consumer would use. */
final class Dom
{
    public static function parse(string $html): DOMXPath
    {
        $document = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $loaded = $document->loadHTML('<!DOCTYPE html><html><head><meta charset="utf-8"></head><body>' . $html . '</body></html>', LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        if (!$loaded) {
            throw new RuntimeException('The fragment could not be parsed.');
        }

        return new DOMXPath($document);
    }

    /** @return list<DOMElement> */
    public static function elements(DOMXPath $xpath, string $query): array
    {
        $result = [];
        $nodes = $xpath->query($query);
        if ($nodes === false) {
            throw new RuntimeException('Invalid XPath query.');
        }
        foreach ($nodes as $node) {
            if ($node instanceof DOMElement) {
                $result[] = $node;
            }
        }

        return $result;
    }

    /** @return list<string> problems that would let markup execute script or inject styles */
    public static function dangers(DOMXPath $xpath): array
    {
        $problems = [];
        foreach (self::elements($xpath, '//body//*') as $element) {
            $tag = strtolower($element->tagName);
            if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'base', 'meta', 'link', 'template', 'svg', 'math'], true)) {
                $problems[] = 'element ' . $tag;
            }
            foreach ($element->attributes ?? [] as $attribute) {
                $name = strtolower($attribute->nodeName);
                $value = strtolower(preg_replace('/[\x00-\x20]+/', '', $attribute->nodeValue ?? '') ?? '');
                if (str_starts_with($name, 'on') || in_array($name, ['style', 'srcdoc', 'formaction'], true)) {
                    $problems[] = 'attribute ' . $name . ' on ' . $tag;
                }
                if (in_array($name, ['href', 'src', 'action', 'xlink:href'], true)
                    && preg_match('/\A(?:javascript|data|vbscript|file|blob):/', $value) === 1
                ) {
                    $problems[] = 'unsafe URL in ' . $name;
                }
            }
        }

        return $problems;
    }
}
