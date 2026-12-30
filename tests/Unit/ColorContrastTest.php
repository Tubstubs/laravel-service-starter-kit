<?php

use App\Enums\ThemeColor;

/**
 * The color tokens app.css gives <html> for one combination of settings, with later rules winning.
 *
 * @return array<string, string>
 */
function colorTokens(string $theme, bool $dark, bool $high): array
{
    $css = file_get_contents(dirname(__DIR__, 2).'/resources/css/app.css');
    $selectors = [
        ':root' => true,
        '.dark' => $dark,
        "[data-theme-color='{$theme}']" => true,
        ".dark[data-theme-color='{$theme}']" => $dark,
        '.high-contrast:not(.dark)' => $high && ! $dark,
        '.dark.high-contrast' => $high && $dark,
        ".dark.high-contrast[data-theme-color='{$theme}']" => $high && $dark,
    ];
    $tokens = [];

    foreach (array_keys(array_filter($selectors)) as $selector) {
        preg_match_all('/^'.preg_quote($selector, '/').'(?:,\n[^{]+)? \{(.*?)^\}/ms', $css, $blocks);

        foreach ($blocks[1] as $block) {
            preg_match_all('/--([\w-]+): (#[0-9a-f]{6});/', $block, $found);
            $tokens = [...$tokens, ...array_combine($found[1], $found[2])];
        }
    }

    return $tokens;
}

function contrastRatio(string $one, string $two): float
{
    $luminance = function (string $hex): float {
        [$r, $g, $b] = array_map(function (string $part): float {
            $value = hexdec($part) / 255;

            return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }, str_split(substr($hex, 1), 2));

        return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
    };

    $values = [$luminance($one), $luminance($two)];

    return (max($values) + 0.05) / (min($values) + 0.05);
}

test('text is readable in every theme color, light or dark, standard or high contrast', function (string $theme, bool $dark, bool $high) {
    $tokens = colorTokens($theme, $dark, $high);
    $minimum = $high ? 7.0 : 4.5;

    $pairs = [
        ['primary-foreground', 'primary'],
        ['primary', 'card'],
        ['foreground', 'background'],
        ['foreground', 'card'],
        ['foreground', 'muted'],
        ['muted-foreground', 'background'],
        ['muted-foreground', 'card'],
        ['muted-foreground', 'muted'],
        ['destructive', 'card'],
        ['success', 'card'],
        ['warning', 'card'],
        ['ai-foreground', 'ai'],
    ];

    foreach ($pairs as [$text, $background]) {
        $ratio = contrastRatio($tokens[$text], $tokens[$background]);

        expect($ratio)->toBeGreaterThanOrEqual($minimum, sprintf('%s on %s is %.2f:1', $text, $background, $ratio));
    }
})->with(array_column(ThemeColor::cases(), 'value'))->with(['light' => false, 'dark' => true])->with(['standard' => false, 'high' => true]);

test('form fields stand out from what they sit on and keep readable text, in every mode', function (bool $dark, bool $high) {
    $tokens = colorTokens('blue', $dark, $high);
    $text = $high ? 7.0 : 4.5;

    // Light: white on the page and on every panel. Dark: the panel color on the page, a lighter gray inside panels.
    $fields = $dark ? ['field' => 'background', 'field-panel' => 'card'] : ['field' => 'card'];

    foreach ($fields as $field => $behind) {
        foreach (['foreground', 'muted-foreground'] as $color) {
            $ratio = contrastRatio($tokens[$color], $tokens[$field]);
            expect($ratio)->toBeGreaterThanOrEqual($text, sprintf('%s on %s is %.2f:1', $color, $field, $ratio));
        }

        // The visible outline, against the field and against what is behind it (WCAG 1.4.11).
        foreach ([$field, $behind, 'background'] as $surface) {
            $outline = contrastRatio($tokens['input'], $tokens[$surface]);
            expect($outline)->toBeGreaterThanOrEqual(3.0, sprintf('input border on %s is %.2f:1', $surface, $outline));
        }
    }

    expect($tokens['field'])->toBe($dark ? '#1c1c1e' : '#ffffff');

    if ($dark) {
        expect($tokens['field'])->not->toBe($tokens['background']);
        expect($tokens['field-panel'])->not->toBe($tokens['card']);
    }
})->with(['light' => false, 'dark' => true])->with(['standard' => false, 'high' => true]);
