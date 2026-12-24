<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8"/>
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <!-- Meta data for discord links -->
        <meta name="og:type" content="website" key="og_type"/>
        <meta name="og:title" content="{{ $title }}" key="title"/>
        <meta name="og:site_name" content="tw2-stats.com" key="site_name"/>
        <meta name="og:image" content="/images/logo_big.png" key="image"/>
        <meta name="twitter:card" content="summary_large_image" key="misc-card"/>
        <!-- Other meta tag(s) to be added later
        <meta name="theme-color" content="" key="theme-color"/>
        -->
        <meta name="og:description" content="{{ $description }}" key="description"/>
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="author" content=""/>
        <title>{{ $title }}</title>
        <!-- Favicon-->
        <link rel="icon" type="image/x-icon" href="/favicon.ico"/>
        @vite('resources/js/app.ts')
    </head>
    <body>
        <!-- The sidebar and the page are laid out as children of the body -->
        <div id="app" style="display: contents"></div>
    </body>
</html>
