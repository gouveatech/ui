<?php

declare(strict_types=1);

namespace GouveaTech\Ui\Render;

use GouveaTech\Ui\Component\Props;
use GouveaTech\Ui\Component\Slots;
use GouveaTech\Ui\Exception\DuplicateIdException;
use GouveaTech\Ui\Exception\InvalidConfigurationException;
use GouveaTech\Ui\Exception\RenderDepthException;
use GouveaTech\Ui\Html\Attributes;
use GouveaTech\Ui\Html\Element;
use GouveaTech\Ui\Html\TrustedHtml;
use GouveaTech\Ui\Theme\ThemeMode;
use GouveaTech\Ui\UiConfiguration;

/**
 * The state of one page or response: generated ids, explicitly claimed ids, the theme and the tenant.
 * Open one per render through Ui::scope(); a scope is deliberately not shareable, so nothing rendered
 * for one request, tenant or work unit can leak into another.
 */
final class RenderScope
{
    /** @var array<string, true> */
    private array $ids = [];
    private int $counter = 0;
    private int $depth = 0;

    /** @internal use Ui::scope() */
    public function __construct(
        private readonly UiConfiguration $configuration,
        private readonly ThemeMode $theme,
        private readonly ?string $tenant,
        private readonly string $idPrefix,
    ) {
        if (preg_match(UiConfiguration::ID_PREFIX_PATTERN, $idPrefix) !== 1) {
            throw new InvalidConfigurationException('The id prefix must be 1-16 lowercase letters and digits, starting with a letter.');
        }
    }

    /**
     * Render a registered component. Properties are validated against the component's schema, slots
     * against its declared slot names, and every explicit id is claimed in this scope.
     *
     * @param array<mixed> $properties
     * @param array<mixed> $slots strings are escaped; TrustedHtml is inserted as is
     */
    public function render(string $name, array $properties = [], array $slots = []): TrustedHtml
    {
        $component = $this->configuration->components->get($name);
        $schema = $component->schema();
        $props = Props::validate($schema, $properties);
        $checkedSlots = Slots::validate($schema, $slots);
        foreach ($props->explicitIds() as $id) {
            $this->claimId($id);
        }
        if ($this->depth >= $this->configuration->maxDepth) {
            throw new RenderDepthException('Component composition is nested too deeply.');
        }
        $this->depth++;
        try {
            return $component->render($props, $checkedSlots, $this);
        } finally {
            $this->depth--;
        }
    }

    /** Generate an id unique in this scope: "<prefix>-<hint>-<n>". */
    public function id(string $hint = 'el'): string
    {
        if (preg_match('/\A[a-z][a-z0-9]*(?:-[a-z0-9]+)*\z/D', $hint) !== 1 || strlen($hint) > 32) {
            throw new InvalidConfigurationException('Id hints must be short lowercase words separated by hyphens.');
        }
        do {
            $this->counter++;
            $id = $this->idPrefix . '-' . $hint . '-' . $this->counter;
        } while (isset($this->ids[$id]));
        $this->remember($id);

        return $id;
    }

    /** Use the explicit id when given (claiming it), otherwise generate one. */
    public function idOr(?string $explicit, string $hint): string
    {
        if ($explicit === null) {
            return $this->id($hint);
        }
        if (!isset($this->ids[$explicit])) {
            $this->claimId($explicit);
        }

        return $explicit;
    }

    /** Reserve an explicit id; a second claim of the same id in this scope is refused. */
    public function claimId(string $id): void
    {
        if (!Attributes::isValidId($id)) {
            throw new DuplicateIdException('Element ids must start with a letter and contain only letters, digits, "-" and "_".');
        }
        if (isset($this->ids[$id])) {
            throw new DuplicateIdException('The element id "' . $id . '" is already used in this render scope.');
        }
        $this->remember($id);
    }

    public function hasId(string $id): bool
    {
        return isset($this->ids[$id]);
    }

    public function theme(): ThemeMode
    {
        return $this->theme;
    }

    public function tenant(): ?string
    {
        return $this->tenant;
    }

    /** data-gt-theme (Light/Dark only) and data-gt-tenant for the <html> element (or any wrapper). */
    public function rootAttributes(): Attributes
    {
        return Attributes::of([
            'data-gt-theme' => $this->theme->attributeValue(),
            'data-gt-tenant' => $this->tenant,
        ]);
    }

    /** <meta name="color-scheme"> matching the theme, so native controls follow it before CSS loads. */
    public function colorSchemeMeta(): TrustedHtml
    {
        return TrustedHtml::fromTrustedSource('<meta name="color-scheme" content="' . $this->theme->colorScheme() . '">');
    }

    /** Wrap content in an element carrying this scope's theme and tenant attributes. */
    public function themed(TrustedHtml $content, string $tag = 'div'): TrustedHtml
    {
        return Element::render($tag, $this->rootAttributes()->withClass('gt-ui-themed'), $content);
    }

    private function remember(string $id): void
    {
        if (count($this->ids) >= $this->configuration->maxIdsPerScope) {
            throw new RenderDepthException('The render scope exceeded its id budget; open a new scope per page.');
        }
        $this->ids[$id] = true;
    }
}
