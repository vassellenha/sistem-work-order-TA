<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    @include('partials.theme-boot')
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('partials.favicon')
    {{--
     | apiFetch membaca token dari sini untuk setiap
     | POST. Layout ini sebelumnya tidak punya baris ini karena halamannya
     | murni baca-saja — tanpa token, setiap pertanyaan dibalas 419 dan
     | pesannya tidak menyebut CSRF sama sekali.
    --}}
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name'))</title>
    @viteReactRefresh
    @include('partials.translations')
    @vite(['resources/css/app.css', 'resources/js/app.jsx'])
    @include('partials.priority-registry')
</head>
<body class="app-backdrop min-h-screen bg-gray-50 dark:bg-panel-0 font-sans text-gray-900 dark:text-ink-1 antialiased">
    @yield('content')

</body>
</html>
