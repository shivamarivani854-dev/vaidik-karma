<!DOCTYPE html>
<html lang="hi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $list->title }}</title>
<meta property="og:type" content="website">
<meta property="og:site_name" content="Vaidik Karma">
<meta property="og:title" content="{{ $list->title }} – {{ $list->pandit->title }} {{ $list->pandit->display_name }}">
<meta property="og:description" content="{{ $list->items->count() }} सामग्री, {{ $total }}. पंडित जी की छूट के साथ घर मंगाएं।">
<meta property="og:url" content="{{ route('share', $list->code) }}">
@if ($web)<meta http-equiv="refresh" content="0;url={{ $web }}">@endif
<style>body{font-family:system-ui,sans-serif;background:#F1F6F3;color:#17251F;display:grid;place-items:center;min-height:100vh;margin:0;text-align:center}a{display:inline-block;background:#0E4A38;color:#fff;padding:14px 24px;border-radius:8px;text-decoration:none;font-weight:600}</style>
</head>
<body><main><h1>{{ $list->title }}</h1><p>{{ $list->pandit->title }} {{ $list->pandit->display_name }}</p><a href="{{ $open }}">सूची खोलें / Open list</a></main></body>
</html>
