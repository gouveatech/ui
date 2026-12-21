<?php

declare(strict_types=1);

namespace GouveaTech\Ui\Component;

use GouveaTech\Ui\Exception\InvalidConfigurationException;

/** The declaration of one typed component property. */
final class Prop
{
    public const MAX_TEXT_LENGTH = 10_000;

    /**
     * @param list<string> $options
     * @param list<Prop> $itemProps
     */
    private function __construct(
        public readonly string $name,
        public readonly PropType $type,
        public readonly bool $required = false,
        public readonly string|int|bool|null $default = null,
        public readonly array $options = [],
        public readonly int $min = PHP_INT_MIN,
        public readonly int $max = PHP_INT_MAX,
        public readonly array $itemProps = [],
    ) {
        if (preg_match('/\A[a-z][A-Za-z0-9]{0,63}\z/D', $name) !== 1) {
            throw new InvalidConfigurationException('Property names must be camelCase ASCII identifiers.');
        }
        if ($min > $max) {
            throw new InvalidConfigurationException('A property minimum cannot exceed its maximum.');
        }
    }

    public static function string(string $name, ?string $default = null, bool $required = false, int $maxLength = self::MAX_TEXT_LENGTH): self
    {
        return new self($name, PropType::String, $required, $default, max: $maxLength, min: 0);
    }

    public static function bool(string $name, bool $default = false): self
    {
        return new self($name, PropType::Bool, false, $default);
    }

    public static function int(string $name, ?int $default = null, int $min = PHP_INT_MIN, int $max = PHP_INT_MAX, bool $required = false): self
    {
        return new self($name, PropType::Int, $required, $default, min: $min, max: $max);
    }

    /** @param list<string> $options */
    public static function enum(string $name, array $options, ?string $default = null, bool $required = false): self
    {
        if ($options === [] || ($default !== null && !in_array($default, $options, true))) {
            throw new InvalidConfigurationException('An enum property needs options that include its default.');
        }

        return new self($name, PropType::Enum, $required, $default, $options);
    }

    public static function url(string $name, bool $required = false): self
    {
        return new self($name, PropType::Url, $required);
    }

    public static function id(string $name = 'id'): self
    {
        return new self($name, PropType::Id);
    }

    public static function content(string $name, bool $required = false): self
    {
        return new self($name, PropType::Content, $required, max: self::MAX_TEXT_LENGTH * 10, min: 0);
    }

    /** @param list<Prop> $itemProps */
    public static function items(string $name, array $itemProps, bool $required = false, int $minItems = 0, int $maxItems = 500): self
    {
        return new self($name, PropType::Items, $required, null, [], $minItems, $maxItems, $itemProps);
    }

    public static function attributes(string $name = 'attributes'): self
    {
        return new self($name, PropType::Attributes);
    }
}
