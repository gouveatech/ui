<?php

declare(strict_types=1);

namespace GouveaTech\Ui\Component;

use GouveaTech\Ui\Exception\InvalidSlotException;
use GouveaTech\Ui\Html\TrustedHtml;

/**
 * Named slot contents for one render. A string is escaped as text; TrustedHtml (usually the output of
 * other components) is inserted as is.
 */
final class Slots
{
    /** @param array<string, TrustedHtml> $slots */
    private function __construct(private readonly array $slots)
    {
    }

    /** @param array<mixed> $slots */
    public static function validate(ComponentSchema $schema, array $slots): self
    {
        $checked = [];
        foreach ($slots as $name => $content) {
            if (!is_string($name) || !in_array($name, $schema->slots, true)) {
                throw new InvalidSlotException('The component does not declare the slot "' . self::describe($name) . '".');
            }
            if ($content === null) {
                continue;
            }
            if (is_string($content)) {
                if (preg_match('//u', $content) !== 1) {
                    throw new InvalidSlotException('Slot text must be valid UTF-8.');
                }
                $content = TrustedHtml::text($content);
            }
            if (!$content instanceof TrustedHtml) {
                throw new InvalidSlotException('Slot content must be a string (escaped) or TrustedHtml.');
            }
            $checked[$name] = $content;
        }

        return new self($checked);
    }

    public function has(string $name): bool
    {
        return isset($this->slots[$name]) && !$this->slots[$name]->isEmpty();
    }

    public function get(string $name): ?TrustedHtml
    {
        return $this->slots[$name] ?? null;
    }

    private static function describe(mixed $name): string
    {
        return is_string($name) && preg_match('/\A[A-Za-z0-9_-]{1,64}\z/D', $name) === 1 ? $name : '(invalid name)';
    }
}
