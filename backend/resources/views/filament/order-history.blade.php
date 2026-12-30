<table style="width:100%">
@foreach ($rows as $h)
    <tr><td style="padding:4px 0">{{ $h->created_at->timezone('Asia/Kolkata')->format('d M, g:i A') }}</td><td><strong>{{ ucfirst(str_replace('_', ' ', $h->to)) }}</strong></td><td>{{ ucfirst($h->actor_type) }}</td><td>{{ $h->reason }}</td></tr>
@endforeach
</table>
