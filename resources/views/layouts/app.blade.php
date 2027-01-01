@php
    use App\Support\SitePages;
    $locale = app()->getLocale();
    // Yalnızca Türkçe olan sayfalarda $alternates gelmez; İngilizce bağlantısı ana sayfaya gider.
    $seoPaths = $alternates ?? ['tr' => '/'.ltrim(request()->path(), '/')];
    $canonical = SitePages::absolute($seoPaths[$locale] ?? $seoPaths['tr']);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="@yield('meta_description', __('messages.meta_description_default'))">
    <meta name="theme-color" content="#0f766e">
    <meta name="robots" content="index, follow">
    
    <title>@yield('title', __('messages.site_title'))</title>
    
    <link rel="canonical" href="{{ $canonical }}">
    @if(count($seoPaths) > 1)
        @foreach($seoPaths as $lang => $path)
            <link rel="alternate" hreflang="{{ $lang }}" href="{{ SitePages::absolute($path) }}">
        @endforeach
        <link rel="alternate" hreflang="x-default" href="{{ SitePages::absolute($seoPaths['tr']) }}">
    @endif
    <meta property="og:type" content="website">
    <meta property="og:title" content="@yield('title', __('messages.site_title'))">
    <meta property="og:description" content="@yield('meta_description', __('messages.meta_description_default'))">
    <meta property="og:url" content="{{ $canonical }}">
    <meta property="og:site_name" content="cumayanekadarkaldi.com">
    <meta property="og:locale" content="{{ $locale === 'en' ? 'en_US' : 'tr_TR' }}">
    <meta property="og:image" content="{{ SitePages::absolute('/og.png') }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta name="twitter:card" content="summary_large_image">

    <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-2221381624853619"
         crossorigin="anonymous"></script>
    
    @stack('schema')
    
    <style>
        :root {
            --primary: #0f766e;
            --primary-dark: #115e59;
            --bg: #f0fdfa;
            --text: #134e4a;
            --card: #ffffff;
            --accent: #f59e0b;
        }
        
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: var(--bg);
            color: var(--text);
            line-height: 1.6;
            min-height: 100vh;
        }
        
        .container {
            max-width: 800px;
            margin: 0 auto;
            padding: 1.5rem;
        }
        
        header {
            text-align: center;
            padding: 2rem 0;
        }
        
        header .site-name {
            font-weight: 700;
            text-decoration: none;
            font-size: 1.75rem;
            color: var(--primary-dark);
        }
        
        .site-nav {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 0.25rem 1rem;
            margin-top: 1rem;
        }

        .site-nav a {
            padding: 0.5rem 0.25rem;
            color: var(--primary);
            font-weight: 500;
            text-decoration: none;
            border-bottom: 2px solid transparent;
        }

        .site-nav a:hover,
        .site-nav a[aria-current] {
            border-color: var(--accent);
        }

        .times-grid {
            display: grid;
            grid-template-columns: repeat(6, 1fr);
            gap: 0.5rem;
            margin-top: 1.5rem;
        }

        .times-grid div {
            padding: 0.625rem 0.25rem;
            border-radius: 0.5rem;
            background: #f0fdfa;
            font-size: 0.8125rem;
        }

        .times-grid strong {
            display: block;
            font-size: 1.125rem;
            font-variant-numeric: tabular-nums;
        }

        .times-grid .active {
            background: var(--primary);
            color: white;
        }

        .text-card {
            text-align: left;
        }

        .text-card h1 { font-size: 1.75rem; line-height: 1.25; margin-bottom: 0.75rem; color: var(--primary-dark); }
        .text-card h2 { font-size: 1.25rem; margin: 1.5rem 0 0.5rem; }
        .text-card p, .text-card ul, .text-card ol { margin-bottom: 0.75rem; }
        .text-card ul, .text-card ol { padding-left: 1.5rem; }
        .text-card a { color: var(--primary); }
        .text-card pre { overflow-x: auto; padding: 1rem; background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 0.5rem; font-size: 0.8125rem; margin-bottom: 0.75rem; }
        .text-card label { display: block; margin-bottom: 0.75rem; }
        .text-card input { display: block; width: 100%; max-width: 260px; padding: 0.625rem; font-size: 1rem; border: 2px solid #ccfbf1; border-radius: 0.5rem; }

        header p {
            color: #5c706e;
            margin-top: 0.5rem;
        }
        
        .lang-switcher {
            display: flex;
            justify-content: center;
            gap: 0.5rem;
            margin-top: 1rem;
        }
        
        .lang-switcher a {
            padding: 0.375rem 0.75rem;
            border-radius: 0.375rem;
            text-decoration: none;
            font-size: 0.875rem;
            font-weight: 500;
            color: var(--primary);
            background: white;
            border: 1px solid #ccfbf1;
            transition: all 0.15s;
        }
        
        .lang-switcher a:hover,
        .lang-switcher a.active {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }
        
        .card {
            background: var(--card);
            border-radius: 1rem;
            padding: 2rem;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
            margin-bottom: 1.5rem;
            text-align: center;
        }
        
        .time-display {
            font-size: 4rem;
            font-weight: 700;
            color: var(--primary);
            letter-spacing: -0.02em;
        }
        
        .time-label {
            font-size: 1.125rem;
            color: #5c706e;
            margin-top: 0.5rem;
        }
        
        .countdown {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--accent);
            font-variant-numeric: tabular-nums;
            margin-top: 1rem;
        }
        
        .countdown-label {
            font-size: 1rem;
            color: #5c706e;
        }
        
        .city-picker {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 0.5rem;
            margin-top: 1rem;
        }

        .city-picker select,
        .city-picker button {
            min-height: 2.75rem;
            padding: 0 1rem;
            border: 1px solid #99d5cd;
            border-radius: 0.5rem;
            background: white;
            color: var(--primary-dark);
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
        }

        .city-picker button { font-size: 0.875rem; }
        .city-picker-status { color: #5c706e; }
        .city-picker-status:not(:empty) { margin-top: 0.5rem; }

        .cities-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
            gap: 0.75rem;
            margin-top: 1.5rem;
        }
        
        .cities-grid a {
            display: block;
            padding: 0.625rem 0.75rem;
            background: white;
            border: 1px solid #ccfbf1;
            border-radius: 0.5rem;
            text-align: center;
            text-decoration: none;
            color: var(--primary);
            font-size: 0.875rem;
            font-weight: 500;
            transition: all 0.15s;
        }
        
        .cities-grid a:hover {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }
        
        .prayer-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
            font-size: 0.875rem;
        }
        
        .prayer-table th,
        .prayer-table td {
            padding: 0.625rem 0.5rem;
            border-bottom: 1px solid #e5e7eb;
            text-align: center;
        }
        
        .prayer-table th {
            background: #f9fafb;
            font-weight: 600;
            color: #374151;
        }
        
        .prayer-table tr:hover td {
            background: #f9fafb;
        }
        
        .prayer-table .highlight {
            background: #fef3c7 !important;
            font-weight: 600;
        }
        
        footer {
            text-align: center;
            padding: 2rem 0;
            color: #5c706e;
            font-size: 0.875rem;
        }
        
        .friday-badge {
            display: inline-block;
            background: var(--accent);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 9999px;
            font-weight: 600;
            font-size: 0.875rem;
            margin-bottom: 1rem;
        }
        
        .widget-preview {
            border: 2px dashed #ccfbf1;
            border-radius: 0.75rem;
            padding: 1.5rem;
            margin-top: 1rem;
            background: #f9fafb;
        }
        
        .embed-code {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #e5e7eb;
            border-radius: 0.5rem;
            font-family: monospace;
            font-size: 0.8rem;
            resize: none;
            margin-top: 0.75rem;
        }
        
        .copy-btn {
            margin-top: 0.5rem;
            padding: 0.5rem 1rem;
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 0.375rem;
            font-size: 0.875rem;
            cursor: pointer;
        }
        
        @media (max-width: 640px) {
            .container { padding: 1rem; }
            header { padding: 0.5rem 0 1.25rem; }
            header .site-name { font-size: 1.25rem; }
            .time-display { font-size: 3rem; }
            .times-grid { grid-template-columns: repeat(3, 1fr); }
            .card { padding: 1.5rem 1rem; }
            .countdown { font-size: 1.75rem; }
            .cities-grid { grid-template-columns: repeat(auto-fill, minmax(100px, 1fr)); }
            .prayer-table { font-size: 0.75rem; }
            .prayer-table th, .prayer-table td { padding: 0.5rem 0.25rem; }
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <a class="site-name" href="{{ SitePages::home() }}">🕌 {{ __('messages.site_title') }}</a>
            <p>{{ __('messages.site_tagline') }}</p>
            @php
                // Bir ilin sayfasındayken sekmeler aynı ilde kalır.
                $tab = fn (string $type) => ($cityPage ?? false)
                    ? SitePages::city($type, $normalizedCity)
                    : SitePages::hub($type);
                $menu = [
                    $tab('namaz') => __('messages.menu_namaz'),
                    $tab('iftar') => __('messages.menu_iftar'),
                    $tab('cuma') => __('messages.menu_cuma'),
                ];
                if ($locale === 'tr') {
                    $menu += [
                        '/dini-gunler' => __('messages.menu_holy_days'),
                        '/kible-yonu' => __('messages.menu_qibla'),
                        '/rehber' => __('messages.menu_guides'),
                    ];
                }
            @endphp
            <nav class="site-nav" aria-label="{{ __('messages.menu') }}">
                @foreach($menu as $path => $label)
                    <a href="{{ $path }}" @if('/'.request()->path() === $path) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>
            @isset($pickerAction)
                @include('partials.city-picker')
            @endisset
            <div class="lang-switcher">
                <a href="{{ $seoPaths['tr'] }}" hreflang="tr" class="{{ $locale === 'tr' ? 'active' : '' }}">{{ __('messages.lang_tr') }}</a>
                <a href="{{ $seoPaths['en'] ?? '/en' }}" hreflang="en" class="{{ $locale === 'en' ? 'active' : '' }}">{{ __('messages.lang_en') }}</a>
            </div>
        </header>
        
        <main>
            @yield('content')
        </main>
        
        <footer>
            <p>{!! __('messages.data_source') !!}</p>
            @if($locale === 'tr')
                <p><a href="/ucretsiz-api" style="color: var(--primary);">{{ __('messages.menu_api') }}</a></p>
            @endif
            <p>{!! __('messages.copyright', ['year' => date('Y')]) !!}</p>
        </footer>
    </div>
    
    @stack('scripts')
</body>
</html>
