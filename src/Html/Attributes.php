<?php

declare(strict_types=1);

namespace GouveaTech\Ui\Html;

use GouveaTech\Ui\Exception\InvalidAttributeException;

/**
 * An immutable, ordered set of HTML attributes. Every value is escaped when rendered. Regardless of who
 * builds the set, event-handler attributes (on*), style, srcdoc and other script- or style-bearing
 * attributes are refused, and URL-bearing attributes must pass UrlPolicy.
 *
 * Attributes supplied by application code through a component's "attributes" property go through
 * fromUser(), which accepts only a small presentational allowlist (see USER_* constants); semantics,
 * ids, URLs and focus behaviour stay under the component's control.
 */
final class Attributes
{
    /** Attributes whose value is a URL. */
    public const URL_ATTRIBUTES = ['href', 'src', 'action', 'formaction', 'cite', 'poster', 'data', 'ping', 'background', 'xlink:href'];

    /** Attributes never emitted, whoever asks. */
    public const FORBIDDEN = ['style', 'srcdoc', 'srcset', 'imagesrcset', 'is', 'nonce', 'http-equiv', 'xmlns', 'autofocus', 'popover', 'popovertarget', 'commandfor', 'command'];

    /** Token-list attributes merged (instead of conflicting) when combined. */
    public const TOKEN_LISTS = ['class', 'rel', 'aria-describedby', 'aria-labelledby'];

    /** Plain attributes application code may add through the "attributes" property. */
    public const USER_ATTRIBUTES = ['class', 'title', 'lang', 'dir', 'translate', 'hidden'];

    /** WAI-ARIA 1.2 properties and states application code may add; roles stay component-owned. */
    public const USER_ARIA = [
        'aria-atomic', 'aria-braillelabel', 'aria-brailleroledescription', 'aria-busy', 'aria-description',
        'aria-describedby', 'aria-details', 'aria-keyshortcuts', 'aria-label', 'aria-labelledby', 'aria-live',
        'aria-relevant', 'aria-roledescription',
    ];

    private const ID_REFERENCE_ATTRIBUTES = ['id', 'for', 'form', 'list', 'aria-controls', 'aria-describedby', 'aria-labelledby', 'aria-details', 'aria-owns', 'aria-activedescendant', 'aria-errormessage'];

    private const NAME_PATTERN = '/\A[a-z][a-z0-9]*(?:-[a-z0-9]+)*\z/D';
    private const ID_PATTERN = '/\A[A-Za-z][A-Za-z0-9_-]{0,127}\z/D';
    private const CLASS_PATTERN = '/\A[A-Za-z_][A-Za-z0-9_-]{0,63}\z/D';
    private const MAX_VALUE_LENGTH = 4096;

    /** @param array<string, string|true> $values */
    private function __construct(private readonly array $values)
    {
    }

    public static function none(): self
    {
        return new self([]);
    }

    /**
     * Build component-controlled attributes. False and null values are skipped; true renders a boolean
     * attribute; integers are rendered as decimal strings.
     *
     * @param array<string, string|int|bool|null> $attributes
     */
    public static function of(array $attributes): self
    {
        $set = self::none();
        foreach ($attributes as $name => $value) {
            $set = $set->with($name, $value);
        }

        return $set;
    }

    /**
     * Validate attributes supplied by application code. Allowed: class, title, lang, dir, translate,
     * hidden, data-* (except the reserved data-gt-* namespace) and the aria-* properties in USER_ARIA.
     *
     * @param array<mixed> $attributes
     */
    public static function fromUser(array $attributes): self
    {
        $set = self::none();
        foreach ($attributes as $name => $value) {
            if (!is_string($name)) {
                throw new InvalidAttributeException('Attribute names must be strings.');
            }
            $normalized = strtolower($name);
            if ($normalized !== $name) {
                throw new InvalidAttributeException('Attribute names must be lowercase.');
            }
            $isData = preg_match('/\Adata-[a-z0-9]+(?:-[a-z0-9]+)*\z/D', $name) === 1;
            if ($isData && str_starts_with($name, 'data-gt-')) {
                throw new InvalidAttributeException('The data-gt-* attribute namespace is reserved for gouveatech/ui and the design system.');
            }
            if (!$isData && !in_array($name, self::USER_ATTRIBUTES, true) && !in_array($name, self::USER_ARIA, true)) {
                throw new InvalidAttributeException('The attribute "' . self::describe($name) . '" cannot be supplied by application code.');
            }
            if (!is_string($value) && !is_int($value) && !is_bool($value) && $value !== null) {
                throw new InvalidAttributeException('Attribute values must be strings, integers, booleans or null.');
            }
            self::assertUserValue($name, $value);
            if (($name === 'class' || in_array($name, self::TOKEN_LISTS, true)) && is_string($value)) {
                $value = trim((string) preg_replace('/\s+/', ' ', $value));
                $value = $value === '' ? null : $value;
            }
            $set = $set->with($name, $value);
        }

        return $set;
    }

    public function with(string $name, string|int|bool|null $value): self
    {
        self::assertName($name);
        if ($value === null || $value === false) {
            $values = $this->values;
            unset($values[$name]);
            return new self($values);
        }
        $value = $value === true ? true : (string) $value;
        if (is_string($value)) {
            self::assertValue($name, $value);
        }
        $values = $this->values;
        $values[$name] = $value;

        return new self($values);
    }

    /** Append class tokens, skipping duplicates. */
    public function withClass(string ...$tokens): self
    {
        $current = isset($this->values['class']) && is_string($this->values['class'])
            ? explode(' ', $this->values['class'])
            : [];
        foreach ($tokens as $token) {
            foreach (preg_split('/\s+/', trim($token)) ?: [] as $part) {
                if ($part !== '' && !in_array($part, $current, true)) {
                    $current[] = $part;
                }
            }
        }

        return $current === [] ? $this : $this->with('class', implode(' ', $current));
    }

    /**
     * Combine application attributes into component attributes. Token lists are merged; any other
     * attribute the component already set is a conflict and is refused rather than silently overridden.
     */
    public function merge(self $other): self
    {
        $merged = $this;
        foreach ($other->values as $name => $value) {
            if (!array_key_exists($name, $this->values)) {
                $merged = $merged->with($name, $value);
                continue;
            }
            if (in_array($name, self::TOKEN_LISTS, true) && is_string($value) && is_string($this->values[$name])) {
                $tokens = array_values(array_unique(array_merge(
                    explode(' ', $this->values[$name]),
                    preg_split('/\s+/', trim($value)) ?: [],
                )));
                $merged = $merged->with($name, implode(' ', array_filter($tokens, static fn (string $t): bool => $t !== '')));
                continue;
            }
            throw new InvalidAttributeException('The attribute "' . self::describe($name) . '" is controlled by the component.');
        }

        return $merged;
    }

    public function has(string $name): bool
    {
        return array_key_exists($name, $this->values);
    }

    /** @return string|true|null */
    public function get(string $name): string|bool|null
    {
        return $this->values[$name] ?? null;
    }

    /** @return array<string, string|true> */
    public function all(): array
    {
        return $this->values;
    }

    /** Rendered with a leading space before each attribute, or '' for an empty set. */
    public function render(): string
    {
        $html = '';
        foreach ($this->values as $name => $value) {
            $html .= $value === true ? ' ' . $name : ' ' . $name . '="' . Escaper::attribute($value) . '"';
        }

        return $html;
    }

    public static function isValidId(string $id): bool
    {
        return preg_match(self::ID_PATTERN, $id) === 1;
    }

    private static function assertName(string $name): void
    {
        if (preg_match(self::NAME_PATTERN, $name) !== 1) {
            throw new InvalidAttributeException('Attribute names must be lowercase ASCII words separated by hyphens.');
        }
        if (str_starts_with($name, 'on')) {
            throw new InvalidAttributeException('Event-handler attributes are never rendered; use an external module instead.');
        }
        if (in_array($name, self::FORBIDDEN, true)) {
            throw new InvalidAttributeException('The attribute "' . $name . '" is never rendered.');
        }
    }

    private static function assertValue(string $name, string $value): void
    {
        if (strlen($value) > self::MAX_VALUE_LENGTH || preg_match('//u', $value) !== 1) {
            throw new InvalidAttributeException('Attribute values must be valid UTF-8 of at most 4096 bytes.');
        }
        if (preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/', $value) === 1) {
            throw new InvalidAttributeException('Attribute values cannot contain control characters.');
        }
        if (in_array($name, self::URL_ATTRIBUTES, true)) {
            UrlPolicy::assertAllowed($value);
        }
        if (in_array($name, self::ID_REFERENCE_ATTRIBUTES, true)) {
            foreach (explode(' ', $value) as $reference) {
                if (!self::isValidId($reference)) {
                    throw new InvalidAttributeException('Element ids and id references must start with a letter and contain only letters, digits, "-" and "_".');
                }
            }
        }
        if ($name === 'class') {
            foreach (explode(' ', $value) as $token) {
                if (preg_match(self::CLASS_PATTERN, $token) !== 1) {
                    throw new InvalidAttributeException('Class names must be single ASCII identifiers separated by one space.');
                }
            }
        }
    }

    private static function assertUserValue(string $name, string|int|bool|null $value): void
    {
        if ($name === 'hidden') {
            if (!is_bool($value) && $value !== null) {
                throw new InvalidAttributeException('The hidden attribute takes a boolean.');
            }
            return;
        }
        if (is_bool($value) && $value === true) {
            throw new InvalidAttributeException('Only the hidden attribute may be supplied as a bare boolean.');
        }
        if ($name === 'class' && is_string($value)) {
            $value = trim((string) preg_replace('/\s+/', ' ', $value));
            foreach ($value === '' ? [] : explode(' ', $value) as $token) {
                if (preg_match(self::CLASS_PATTERN, $token) !== 1) {
                    throw new InvalidAttributeException('Class names must be ASCII identifiers.');
                }
            }
        }
        if ($name === 'dir' && !in_array($value, ['ltr', 'rtl', 'auto', null], true)) {
            throw new InvalidAttributeException('dir must be ltr, rtl or auto.');
        }
        if ($name === 'translate' && !in_array($value, ['yes', 'no', null], true)) {
            throw new InvalidAttributeException('translate must be yes or no.');
        }
        if ($name === 'lang' && is_string($value) && preg_match('/\A[A-Za-z]{2,8}(?:-[A-Za-z0-9]{1,8})*\z/D', $value) !== 1) {
            throw new InvalidAttributeException('lang must be a BCP 47 language tag.');
        }
        if ($name === 'aria-live' && !in_array($value, ['off', 'polite', 'assertive', null], true)) {
            throw new InvalidAttributeException('aria-live must be off, polite or assertive.');
        }
    }

    private static function describe(string $name): string
    {
        return preg_match('/\A[A-Za-z0-9:_-]{1,64}\z/D', $name) === 1 ? $name : '(invalid name)';
    }
}
