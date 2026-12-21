<?php

declare(strict_types=1);

namespace GouveaTech\Ui\Components\Support;

use GouveaTech\Ui\Component\Prop;
use GouveaTech\Ui\Component\Props;
use GouveaTech\Ui\Html\Attributes;
use GouveaTech\Ui\Html\Element;
use GouveaTech\Ui\Html\TrustedHtml;
use GouveaTech\Ui\Render\RenderScope;

/**
 * Shared markup for labelled form controls: a programmatically associated label, an optional hint and
 * error referenced by aria-describedby, aria-invalid, and a grid span for .gt-ui-form-grid.
 *
 * @internal
 */
final class Field
{
    private function __construct()
    {
    }

    /** @return list<Prop> */
    public static function commonProps(): array
    {
        return [
            Prop::id(),
            Prop::string('name', required: true, maxLength: 256),
            Prop::string('label', required: true, maxLength: 500),
            Prop::bool('hideLabel'),
            Prop::string('hint', maxLength: 1000),
            Prop::string('error', maxLength: 1000),
            Prop::string('errorPrefix', 'Error:', maxLength: 100),
            Prop::bool('required'),
            Prop::bool('disabled'),
            Prop::string('requiredMark', '*', maxLength: 10),
            Prop::int('span', 12, 1, 12),
        ];
    }

    /** @return array{id: string, describedBy: ?string, hint: TrustedHtml, error: TrustedHtml, invalid: bool} */
    public static function parts(Props $props, RenderScope $scope, string $hint): array
    {
        $id = $scope->idOr($props->nullableString('id'), $hint);
        $describedBy = [];
        $hintHtml = TrustedHtml::empty();
        if ($props->has('hint') && $props->string('hint') !== '') {
            $hintId = $scope->id('hint');
            $describedBy[] = $hintId;
            $hintHtml = Element::render('p', Attributes::of(['class' => 'gt-field__hint', 'id' => $hintId]), $props->string('hint'));
        }
        $errorHtml = TrustedHtml::empty();
        $invalid = $props->has('error') && $props->string('error') !== '';
        if ($invalid) {
            $errorId = $scope->id('error');
            $describedBy[] = $errorId;
            $errorHtml = self::error($errorId, $props->string('errorPrefix'), $props->string('error'));
        }

        return [
            'id' => $id,
            'describedBy' => $describedBy === [] ? null : implode(' ', $describedBy),
            'hint' => $hintHtml,
            'error' => $errorHtml,
            'invalid' => $invalid,
        ];
    }

    public static function label(Props $props, string $for, string $class = 'gt-field__label'): TrustedHtml
    {
        $content = [$props->string('label')];
        if ($props->bool('required') && $props->string('requiredMark') !== '') {
            $content[] = TrustedHtml::fromTrustedSource(' ');
            $content[] = Element::render('span', Attributes::of(['class' => 'gt-ui-required', 'aria-hidden' => 'true']), $props->string('requiredMark'));
        }
        $attributes = Attributes::of(['for' => $for])->withClass($class);
        if ($props->bool('hideLabel')) {
            $attributes = $attributes->withClass('gt-visually-hidden');
        }

        return Element::render('label', $attributes, TrustedHtml::join(...$content));
    }

    public static function error(string $id, string $prefix, string $message): TrustedHtml
    {
        $content = [];
        if ($prefix !== '') {
            $content[] = Element::render('span', Attributes::of(['class' => 'gt-visually-hidden']), $prefix . ' ');
        }
        $content[] = $message;

        return Element::render('p', Attributes::of(['class' => 'gt-ui-field-error', 'id' => $id]), TrustedHtml::join(...$content));
    }

    public static function wrapper(Props $props, TrustedHtml $content, string ...$classes): TrustedHtml
    {
        return Element::render(
            'div',
            Attributes::none()->withClass('gt-field', 'gt-ui-field', 'gt-ui-col-' . $props->int('span'), ...$classes),
            $content,
        );
    }

    /** Validate a whitespace-separated autocomplete token list (escaping alone would allow junk). */
    public static function autocomplete(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }
        if (preg_match('/\A[a-z0-9-]{1,40}(?: [a-z0-9-]{1,40}){0,5}\z/D', $value) !== 1) {
            throw new \GouveaTech\Ui\Exception\InvalidPropertyException('autocomplete must be a list of autofill tokens.');
        }

        return $value;
    }
}
