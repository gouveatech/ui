<?php

declare(strict_types=1);

namespace GouveaTech\Ui\Component;

use GouveaTech\Ui\Exception\InvalidPropertyException;
use GouveaTech\Ui\Exception\UnsafeUrlException;
use GouveaTech\Ui\Html\Attributes;
use GouveaTech\Ui\Html\TrustedHtml;
use GouveaTech\Ui\Html\UrlPolicy;
use LogicException;

/** Validated, immutable property values for one render. Values are checked, never coerced. */
final class Props
{
    /** @param array<string, mixed> $values */
    private function __construct(private readonly ComponentSchema $schema, private readonly array $values)
    {
    }

    /** @param array<mixed> $values */
    public static function validate(ComponentSchema $schema, array $values): self
    {
        foreach ($values as $name => $_value) {
            if (!is_string($name) || !isset($schema->props[$name])) {
                throw new InvalidPropertyException('Unknown component property "' . self::describe($name) . '".');
            }
        }

        $checked = [];
        foreach ($schema->props as $name => $prop) {
            $value = $values[$name] ?? null;
            if ($value === null) {
                if ($prop->required) {
                    throw new InvalidPropertyException('The component property "' . $name . '" is required.');
                }
                $checked[$name] = $prop->type === PropType::Attributes ? Attributes::none() : $prop->default;
                continue;
            }
            $checked[$name] = self::check($prop, $value);
        }

        return new self($schema, $checked);
    }

    public function has(string $name): bool
    {
        $this->assertDeclared($name);
        return $this->values[$name] !== null;
    }

    public function string(string $name): string
    {
        $value = $this->nullableString($name);
        return $value ?? '';
    }

    public function nullableString(string $name): ?string
    {
        $value = $this->value($name, [PropType::String, PropType::Enum, PropType::Url, PropType::Id]);
        if ($value !== null && !is_string($value)) {
            throw new LogicException('Unexpected property value type.');
        }

        return $value;
    }

    public function bool(string $name): bool
    {
        $value = $this->value($name, [PropType::Bool]);
        return $value === true;
    }

    public function int(string $name): int
    {
        $value = $this->nullableInt($name);
        if ($value === null) {
            throw new LogicException('The integer property has no value and no default.');
        }

        return $value;
    }

    public function nullableInt(string $name): ?int
    {
        $value = $this->value($name, [PropType::Int]);
        if ($value !== null && !is_int($value)) {
            throw new LogicException('Unexpected property value type.');
        }

        return $value;
    }

    public function content(string $name): ?TrustedHtml
    {
        $value = $this->value($name, [PropType::Content]);
        if ($value === null) {
            return null;
        }
        if (is_string($value)) {
            return TrustedHtml::text($value);
        }
        if (!$value instanceof TrustedHtml) {
            throw new LogicException('Unexpected property value type.');
        }

        return $value;
    }

    /** @return list<Props> */
    public function items(string $name): array
    {
        $value = $this->value($name, [PropType::Items]);
        if ($value === null) {
            return [];
        }
        if (!is_array($value)) {
            throw new LogicException('Unexpected property value type.');
        }
        $items = [];
        foreach ($value as $item) {
            if (!$item instanceof self) {
                throw new LogicException('Unexpected item value type.');
            }
            $items[] = $item;
        }

        return $items;
    }

    public function attributes(string $name = 'attributes'): Attributes
    {
        $value = $this->value($name, [PropType::Attributes]);
        if (!$value instanceof Attributes) {
            throw new LogicException('Unexpected property value type.');
        }

        return $value;
    }

    /** @return list<string> every explicit element id in these properties and their items */
    public function explicitIds(): array
    {
        $ids = [];
        foreach ($this->schema->props as $name => $prop) {
            $value = $this->values[$name];
            if ($prop->type === PropType::Id && is_string($value)) {
                $ids[] = $value;
            }
            if ($prop->type === PropType::Items && is_array($value)) {
                foreach ($value as $item) {
                    if ($item instanceof self) {
                        array_push($ids, ...$item->explicitIds());
                    }
                }
            }
        }

        return $ids;
    }

    private static function check(Prop $prop, mixed $value): mixed
    {
        $name = $prop->name;
        switch ($prop->type) {
            case PropType::String:
                if (!is_string($value)) {
                    throw new InvalidPropertyException('The property "' . $name . '" must be a string.');
                }
                self::assertText($name, $value, $prop->max);
                return $value;
            case PropType::Bool:
                if (!is_bool($value)) {
                    throw new InvalidPropertyException('The property "' . $name . '" must be a boolean.');
                }
                return $value;
            case PropType::Int:
                if (!is_int($value) || $value < $prop->min || $value > $prop->max) {
                    throw new InvalidPropertyException('The property "' . $name . '" must be an integer between ' . $prop->min . ' and ' . $prop->max . '.');
                }
                return $value;
            case PropType::Enum:
                if (!is_string($value) || !in_array($value, $prop->options, true)) {
                    throw new InvalidPropertyException('The property "' . $name . '" must be one of: ' . implode(', ', $prop->options) . '.');
                }
                return $value;
            case PropType::Url:
                if (!is_string($value)) {
                    throw new InvalidPropertyException('The property "' . $name . '" must be a URL string.');
                }
                try {
                    UrlPolicy::assertAllowed($value);
                } catch (UnsafeUrlException $failure) {
                    throw new UnsafeUrlException('The property "' . $name . '" holds a URL that is not allowed.', 0, $failure);
                }
                return $value;
            case PropType::Id:
                if (!is_string($value) || !Attributes::isValidId($value)) {
                    throw new InvalidPropertyException('The property "' . $name . '" must be an element id: a letter, then up to 127 letters, digits, "-" or "_".');
                }
                return $value;
            case PropType::Content:
                if ($value instanceof TrustedHtml) {
                    return $value;
                }
                if (!is_string($value)) {
                    throw new InvalidPropertyException('The property "' . $name . '" must be a string (escaped) or TrustedHtml.');
                }
                self::assertText($name, $value, $prop->max);
                return $value;
            case PropType::Items:
                if (!is_array($value) || !array_is_list($value)) {
                    throw new InvalidPropertyException('The property "' . $name . '" must be a list.');
                }
                if (count($value) < $prop->min || count($value) > $prop->max) {
                    throw new InvalidPropertyException('The property "' . $name . '" must hold between ' . $prop->min . ' and ' . $prop->max . ' entries.');
                }
                $schema = ComponentSchema::forItems($prop->itemProps);
                $items = [];
                foreach ($value as $entry) {
                    if (!is_array($entry)) {
                        throw new InvalidPropertyException('Each entry of "' . $name . '" must be an array.');
                    }
                    $items[] = self::validate($schema, $entry);
                }
                return $items;
            case PropType::Attributes:
                if (!is_array($value)) {
                    throw new InvalidPropertyException('The property "' . $name . '" must be an array of attributes.');
                }
                return Attributes::fromUser($value);
        }
    }

    private static function assertText(string $name, string $value, int $maxLength): void
    {
        if (preg_match('//u', $value) !== 1) {
            throw new InvalidPropertyException('The property "' . $name . '" must be valid UTF-8.');
        }
        if (strlen($value) > $maxLength) {
            throw new InvalidPropertyException('The property "' . $name . '" exceeds ' . $maxLength . ' bytes.');
        }
        if (preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/', $value) === 1) {
            throw new InvalidPropertyException('The property "' . $name . '" contains control characters.');
        }
    }

    /** @param list<PropType> $types */
    private function value(string $name, array $types): mixed
    {
        $this->assertDeclared($name);
        if (!in_array($this->schema->props[$name]->type, $types, true)) {
            throw new LogicException('The property "' . $name . '" is not of the requested type.');
        }

        return $this->values[$name];
    }

    private function assertDeclared(string $name): void
    {
        if (!isset($this->schema->props[$name])) {
            throw new LogicException('The component reads an undeclared property "' . self::describe($name) . '".');
        }
    }

    private static function describe(mixed $name): string
    {
        return is_string($name) && preg_match('/\A[A-Za-z0-9_-]{1,64}\z/D', $name) === 1 ? $name : '(invalid name)';
    }
}
