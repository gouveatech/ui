<?php

declare(strict_types=1);

namespace GouveaTech\Ui\Html;

use LogicException;

/** Renders one element from a fixed tag name, an attribute set and trusted or escaped content. */
final class Element
{
    private const VOID = ['area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input', 'link', 'meta', 'source', 'track', 'wbr'];

    /** Tags whose content would be parsed as script, style or raw text; components never emit them. */
    private const REFUSED = ['script', 'style', 'iframe', 'object', 'embed', 'template', 'noscript', 'xmp', 'plaintext', 'title', 'base', 'meta', 'link', 'frame', 'frameset'];

    private function __construct()
    {
    }

    public static function render(string $tag, Attributes $attributes, TrustedHtml|string|null $content = null): TrustedHtml
    {
        if (preg_match('/\A[a-z][a-z0-9]*\z/D', $tag) !== 1 || in_array($tag, self::REFUSED, true)) {
            throw new LogicException('The element tag is not renderable by gouveatech/ui.');
        }
        $open = '<' . $tag . $attributes->render() . '>';
        if (in_array($tag, self::VOID, true)) {
            if ($content !== null) {
                throw new LogicException('A void element cannot have content.');
            }
            return TrustedHtml::fromTrustedSource($open);
        }
        $inner = match (true) {
            $content === null => '',
            $content instanceof TrustedHtml => $content->toString(),
            default => Escaper::text($content),
        };

        return TrustedHtml::fromTrustedSource($open . $inner . '</' . $tag . '>');
    }
}
