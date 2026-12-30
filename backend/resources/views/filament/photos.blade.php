<div style="display:grid;gap:12px">
@foreach ($urls as $u)
    @if (str_contains(parse_url($u, PHP_URL_PATH), '.pdf'))
        <a href="{{ $u }}" target="_blank" style="text-decoration:underline">Open PDF</a>
    @else
        <a href="{{ $u }}" target="_blank"><img src="{{ $u }}" alt="Uploaded photo" style="width:100%;border-radius:8px"></a>
    @endif
@endforeach
</div>
