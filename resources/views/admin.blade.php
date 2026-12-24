<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8"/>
        <meta name="viewport" content="width=device-width, initial-scale=1"/>
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ $title }} - tw2 stats</title>
        <link rel="icon" type="image/x-icon" href="/favicon.ico"/>
        @vite('resources/js/admin.ts')
    </head>
    <body>
        <!-- The page is laid out as a child of the body -->
        <div id="app" data-page="{{ $page }}" @isset($form) data-form="{{ json_encode($form) }}" @endisset style="display: contents"></div>
    </body>
</html>
