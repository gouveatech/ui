<?php

declare(strict_types=1);

namespace GouveaTech\Ui\Component;

use GouveaTech\Ui\Exception\InvalidConfigurationException;

/** The typed properties and named slots a component accepts. Anything undeclared is refused. */
final class ComponentSchema
{
    /** @var array<string, Prop> */
    public readonly array $props;

    /** @var list<string> */
    public readonly array $slots;

    /**
     * An "attributes" property (Attributes::fromUser) is added unless the schema declares one.
     *
     * @param list<Prop> $props
     * @param list<string> $slots
     */
    public function __construct(array $props, array $slots = [], bool $withAttributes = true)
    {
        $indexed = [];
        foreach ($props as $prop) {
            if (isset($indexed[$prop->name])) {
                throw new InvalidConfigurationException('A component schema declares the same property twice.');
            }
            $indexed[$prop->name] = $prop;
        }
        if ($withAttributes && !isset($indexed['attributes'])) {
            $indexed['attributes'] = Prop::attributes();
        }
        foreach ($slots as $slot) {
            if (preg_match('/\A[a-z][A-Za-z0-9]{0,63}\z/D', $slot) !== 1) {
                throw new InvalidConfigurationException('Slot names must be camelCase ASCII identifiers.');
            }
        }
        if (count(array_unique($slots)) !== count($slots)) {
            throw new InvalidConfigurationException('A component schema declares the same slot twice.');
        }
        $this->props = $indexed;
        $this->slots = $slots;
    }

    /** @param list<Prop> $props */
    public static function forItems(array $props): self
    {
        return new self($props, [], false);
    }
}
