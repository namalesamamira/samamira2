<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <x-blog-seo :post="$seoPost ?? null" :title="trim($__env->yieldContent('title', config('app.name')))" />
        <link rel="alternate" type="application/rss+xml" title="{{ config('app.name') }} RSS" href="{{ route('blog.feed') }}">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased text-gray-900">
        <header class="border-b">
            <div class="max-w-3xl mx-auto px-4 py-4">
                <x-nav handle="main" />
            </div>
        </header>

        <main class="max-w-3xl mx-auto px-4 py-8">
            @yield('content')
        </main>

        <footer class="border-t mt-12">
            <div class="max-w-3xl mx-auto px-4 py-6 text-sm text-gray-500">
                <x-nav handle="footer" />
                <a href="{{ route('blog.feed') }}" class="mr-4">RSS feed</a>
                <a href="{{ route('blog.sitemap') }}">Sitemap</a>
            </div>
        </footer>
    </body>
</html>
