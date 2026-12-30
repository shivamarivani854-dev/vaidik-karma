<div style="display:grid;gap:10px;max-height:320px;overflow:auto">
@foreach ($messages as $m)
    <div style="padding:10px 14px;border-radius:8px;{{ $m->author === 'staff' ? 'background:#DDEBE3;margin-left:40px' : 'background:#F1F6F3;margin-right:40px' }}">
        <div style="font-size:12px;color:#4C5C55">{{ $m->author === 'staff' ? ($m->admin?->name ?? 'Staff') : 'Customer' }}, {{ $m->created_at->timezone('Asia/Kolkata')->format('d M, g:i A') }}</div>
        <div style="white-space:pre-line">{{ $m->body }}</div>
    </div>
@endforeach
</div>
