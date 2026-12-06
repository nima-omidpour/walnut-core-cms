{{-- Web installer layout (task 2.1). Self-contained: no build step, no JavaScript, no remote
     files. Logical properties only, so it works right-to-left; light and dark follow the system. --}}
@use('App\Core\I18n\Digits')
@php
    $steps = [
        1 => __('Setup token'),
        2 => __('Requirements'),
        3 => __('Database'),
        4 => __('Site and admin'),
    ];
    $current = $step ?? 0;
@endphp
<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title') · {{ __('Install Walnut') }}</title>
    <style>
        :root {
            color-scheme: light dark;
            --bg: #f4f4f5;
            --card: #ffffff;
            --fg: #18181b;
            --muted: #71717a;
            --line: #e4e4e7;
            --accent: #0f766e;
            --accent-fg: #ffffff;
            --ok: #15803d;
            --bad: #b91c1c;
            --bad-bg: #fef2f2;
            --field: #ffffff;
        }

        @media (prefers-color-scheme: dark) {
            :root {
                --bg: #09090b;
                --card: #18181b;
                --fg: #fafafa;
                --muted: #a1a1aa;
                --line: #27272a;
                --accent: #2dd4bf;
                --accent-fg: #042f2e;
                --ok: #4ade80;
                --bad: #f87171;
                --bad-bg: #2a1215;
                --field: #09090b;
            }
        }

        *, *::before, *::after { box-sizing: border-box; }

        body {
            margin: 0;
            min-block-size: 100vh;
            background: var(--bg);
            color: var(--fg);
            font-family: 'Vazirmatn', Tahoma, ui-sans-serif, system-ui, sans-serif;
            line-height: 1.8;
        }

        main {
            max-inline-size: 40rem;
            margin-inline: auto;
            padding: 2rem 1rem 4rem;
        }

        header { margin-block-end: 1.5rem; }
        header p { margin: 0; color: var(--muted); font-size: .9rem; }
        h1 { margin: 0; font-size: 1.5rem; }
        h2 { margin-block: 0 .75rem; font-size: 1.1rem; }

        ol.steps {
            display: flex;
            flex-wrap: wrap;
            gap: .5rem;
            margin: 0 0 1.5rem;
            padding: 0;
            list-style: none;
            font-size: .85rem;
        }

        ol.steps li {
            padding-block: .25rem;
            padding-inline: .75rem;
            border: 1px solid var(--line);
            border-radius: 999px;
            color: var(--muted);
        }

        ol.steps li[aria-current="step"] {
            border-color: var(--accent);
            color: var(--fg);
            font-weight: 600;
        }

        ol.steps li.done { color: var(--ok); }

        .card {
            background: var(--card);
            border: 1px solid var(--line);
            border-radius: .75rem;
            padding: 1.5rem;
        }

        .card + .card { margin-block-start: 1rem; }

        p { margin-block: 0 1rem; }
        .muted { color: var(--muted); font-size: .9rem; }

        code, .ltr {
            direction: ltr;
            unicode-bidi: isolate;
        }

        code {
            padding-inline: .3rem;
            border-radius: .25rem;
            background: var(--bg);
            font-family: ui-monospace, Consolas, monospace;
            font-size: .85em;
        }

        label { display: block; margin-block-end: .25rem; font-weight: 600; }
        .field { margin-block-end: 1rem; }
        .field .muted { margin-block: .25rem 0; }

        input {
            inline-size: 100%;
            padding: .6rem .75rem;
            border: 1px solid var(--line);
            border-radius: .5rem;
            background: var(--field);
            color: var(--fg);
            font: inherit;
        }

        input.ltr { text-align: start; }

        input:focus-visible, button:focus-visible, a:focus-visible {
            outline: 2px solid var(--accent);
            outline-offset: 2px;
        }

        input[aria-invalid="true"] { border-color: var(--bad); }

        .row { display: grid; grid-template-columns: 1fr 8rem; gap: 1rem; }

        button, .button {
            display: inline-block;
            padding: .6rem 1.25rem;
            border: 0;
            border-radius: .5rem;
            background: var(--accent);
            color: var(--accent-fg);
            font: inherit;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
        }

        .actions { display: flex; gap: .75rem; align-items: center; margin-block-start: 1.5rem; }
        .actions a:not(.button) { color: var(--muted); }

        .error { margin-block: .25rem 0; color: var(--bad); font-size: .9rem; }

        .alert {
            margin-block-end: 1rem;
            padding: .75rem 1rem;
            border: 1px solid var(--bad);
            border-radius: .5rem;
            background: var(--bad-bg);
            color: var(--fg);
        }

        ul.checks { margin: 0; padding: 0; list-style: none; }

        ul.checks li {
            display: flex;
            justify-content: space-between;
            gap: 1rem;
            padding-block: .4rem;
            border-block-end: 1px solid var(--line);
        }

        ul.checks li:last-child { border-block-end: 0; }
        .ok { color: var(--ok); font-weight: 600; }
        .bad { color: var(--bad); font-weight: 600; }

        @media (max-width: 30rem) {
            .row { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<main>
    <header>
        <h1>{{ __('Install Walnut') }}</h1>
        <p>{{ __('A few steps to set up your site.') }}</p>
    </header>

    @if ($current > 0)
        <ol class="steps" aria-label="{{ __('Installation steps') }}">
            @foreach ($steps as $number => $label)
                <li @class(['done' => $number < $current]) @if ($number === $current) aria-current="step" @endif>
                    {{ Digits::toPersian($number) }}. {{ $label }}
                </li>
            @endforeach
        </ol>
    @endif

    @yield('content')
</main>
</body>
</html>
