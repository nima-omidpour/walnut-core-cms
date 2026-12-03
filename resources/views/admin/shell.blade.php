<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ config('app.name') }}</title>
    {{-- React Fast Refresh preamble for the Vite dev server; outputs nothing for built assets. --}}
    @viteReactRefresh
    @vite('resources/admin/main.tsx')
</head>
<body>
    <div id="admin-root"></div>
    <noscript>برای استفاده از پنل مدیریت، جاوااسکریپت را فعال کنید.</noscript>
</body>
</html>
