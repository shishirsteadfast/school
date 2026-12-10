<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <link rel="icon" type="image/jpeg" href="/images/school-logo.jpg">
        <title>বর্ণমালা মডেল স্কুল | Barnomala Model School</title>
        @vite(['resources/css/app.css', 'resources/ts/main.ts'])
    </head>
    <body class="bg-slate-50 text-slate-900 antialiased selection:bg-primary-100 selection:text-primary-900">
        <div id="app"></div>
    </body>
</html>
