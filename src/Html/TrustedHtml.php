<?php

declare(strict_types=1);

namespace GouveaTech\Ui\Html;

use Stringable;

/**
 * Markup that is inserted without escaping. Components return it; anything else that is not
 * TrustedHtml is escaped as text. This type is a promise made by the caller, not a sanitizer:
 * fromTrustedSource() does not inspect, clean or filter its argument.
 */
final class TrustedHtml implements Stringable
{
    private function __construct(private readonly string $html)
    {
    }

    /**
     * Declare markup produced by the application itself (a template, a constant, another library's
     * escaped output). Never pass user input, database content or third-party HTML here: this method
     * performs no sanitization.
     */
    public static function fromTrustedSource(string $html): self
    {
        return new self($html);
    }

    /** Escape plain text and wrap the result. */
    public static function text(string $text): self
    {
        return new self(Escaper::text($text));
    }

    public static function empty(): self
    {
        return new self('');
    }

    /** Concatenate fragments; strings are escaped as text. */
    public static function join(self|string ...$parts): self
    {
        $html = '';
        foreach ($parts as $part) {
            $html .= $part instanceof self ? $part->html : Escaper::text($part);
        }

        return new self($html);
    }

    public function isEmpty(): bool
    {
        return $this->html === '';
    }

    public function toString(): string
    {
        return $this->html;
    }

    public function __toString(): string
    {
        return $this->html;
    }
}
