<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    {{-- The site name, for the editor's search result preview (task 1.16). --}}
    <meta name="walnut-site-name" content="{{ $siteName }}">
    {{-- The look of the sign-in pages (task 4.7), escaped like any attribute. --}}
    <meta name="walnut-login" content="{{ json_encode($loginPage, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) }}">
    <title>{{ $siteName }}</title>
    {{-- React Fast Refresh preamble for the Vite dev server; outputs nothing for built assets. --}}
    @viteReactRefresh
    @vite('resources/admin/main.tsx')
</head>
<body>
    <div id="admin-root"></div>
    <noscript>برای استفاده از پنل مدیریت، جاوااسکریپت را فعال کنید.</noscript>
</body>
</html>
