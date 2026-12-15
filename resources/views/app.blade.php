<!DOCTYPE html>
<html
    lang="{{ str_replace('_', '-', app()->getLocale()) }}"
    data-text-size="{{ $display['text_size'] }}"
    data-theme-color="{{ $themeColor }}"
    @class([
        'dark' => $display['appearance'] === 'dark',
        'high-contrast' => $display['contrast'] === 'high',
        'reduce-motion' => $display['motion'] === 'reduced',
    ])
>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        {{-- Settings on "System" follow the device. Done here, before the first paint, so nothing flashes --}}
        <script>
            (function() {
                const follow = (setting, query, className) => {
                    if (setting === 'system' && window.matchMedia(query).matches) {
                        document.documentElement.classList.add(className);
                    }
                };

                follow('{{ $display['appearance'] }}', '(prefers-color-scheme: dark)', 'dark');
                follow('{{ $display['contrast'] }}', '(prefers-contrast: more)', 'high-contrast');
                follow('{{ $display['motion'] }}', '(prefers-reduced-motion: reduce)', 'reduce-motion');
            })();
        </script>

        {{-- Inline style to set the HTML background color based on our theme in app.css --}}
        <style>
            html {
                background-color: #f5f5f7;
            }

            html.dark {
                background-color: #000000;
            }
        </style>

        <title inertia>{{ config('app.name', 'Laravel') }}</title>

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        @vite(['resources/js/app.ts', "resources/js/pages/{$page['component']}.vue"])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        @inertia
    </body>
</html>
