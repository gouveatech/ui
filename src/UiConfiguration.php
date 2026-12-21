<?php

declare(strict_types=1);

namespace GouveaTech\Ui;

use GouveaTech\Ui\Component\ComponentInterface;
use GouveaTech\Ui\Exception\InvalidConfigurationException;
use GouveaTech\Ui\Theme\TenantThemes;
use GouveaTech\Ui\Theme\ThemeMode;

/** Immutable configuration shared by every scope; each with*() returns a new instance. */
final class UiConfiguration
{
    public const ID_PREFIX_PATTERN = '/\A[a-z][a-z0-9]{0,15}\z/D';

    private function __construct(
        public readonly ComponentRegistry $components,
        public readonly TenantThemes $tenantThemes,
        public readonly ThemeMode $defaultTheme,
        public readonly string $idPrefix,
        public readonly int $maxDepth,
        public readonly int $maxIdsPerScope,
    ) {
        if (preg_match(self::ID_PREFIX_PATTERN, $idPrefix) !== 1) {
            throw new InvalidConfigurationException('The id prefix must be 1-16 lowercase letters and digits, starting with a letter.');
        }
        if ($maxDepth < 1 || $maxDepth > 256) {
            throw new InvalidConfigurationException('The maximum component depth must be between 1 and 256.');
        }
        if ($maxIdsPerScope < 1 || $maxIdsPerScope > 1_000_000) {
            throw new InvalidConfigurationException('The id budget per scope must be between 1 and 1000000.');
        }
    }

    public static function defaults(): self
    {
        return new self(ComponentRegistry::builtIn(), TenantThemes::none(), ThemeMode::Auto, 'gtui', 32, 100_000);
    }

    public function withComponent(string $name, ComponentInterface $component): self
    {
        return $this->copy(components: $this->components->with($name, $component));
    }

    public function withComponents(ComponentRegistry $components): self
    {
        return $this->copy(components: $components);
    }

    public function withTenantThemes(TenantThemes $themes): self
    {
        return $this->copy(tenantThemes: $themes);
    }

    public function withDefaultTheme(ThemeMode $theme): self
    {
        return $this->copy(defaultTheme: $theme);
    }

    public function withIdPrefix(string $prefix): self
    {
        return $this->copy(idPrefix: $prefix);
    }

    public function withLimits(int $maxDepth, int $maxIdsPerScope): self
    {
        return $this->copy(maxDepth: $maxDepth, maxIdsPerScope: $maxIdsPerScope);
    }

    private function copy(
        ?ComponentRegistry $components = null,
        ?TenantThemes $tenantThemes = null,
        ?ThemeMode $defaultTheme = null,
        ?string $idPrefix = null,
        ?int $maxDepth = null,
        ?int $maxIdsPerScope = null,
    ): self {
        return new self(
            $components ?? $this->components,
            $tenantThemes ?? $this->tenantThemes,
            $defaultTheme ?? $this->defaultTheme,
            $idPrefix ?? $this->idPrefix,
            $maxDepth ?? $this->maxDepth,
            $maxIdsPerScope ?? $this->maxIdsPerScope,
        );
    }
}
