<?php

namespace App\Http\Controllers\Api;

use App\Domain\Notifications\Notifier;
use App\Domain\Quotes\Quotes;
use App\Domain\Referral\Attribution;
use App\Domain\Shared\Problem;
use App\Domain\Shared\Rules;
use App\Http\Present;
use App\Http\Uploads;
use App\Models\Lead;
use App\Models\ListUpload;
use App\Models\Pandit;
use App\Models\Puja;
use App\Models\Quote;
use App\Models\Ticket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** List uploads and quotes, bookings, free services and support. */
class ServiceController extends ApiController
{
    public function uploads(Request $r): JsonResponse
    {
        return response()->json(ListUpload::where('user_id', $this->user($r)->id)->with('puja', 'pandit', 'quotes.items')->latest('id')->limit(30)->get()->map(fn ($u) => Present::upload($u)));
    }

    public function storeUpload(Request $r): JsonResponse
    {
        $d = $r->validate(['files' => 'required|array|min:1|max:3', 'files.*' => 'file|max:10240|mimes:jpg,jpeg,png,webp,pdf', 'puja' => 'nullable|string', 'puja_at' => 'nullable|date|after:now', 'pandit_code' => 'nullable|string|max:20', 'note' => 'nullable|string|max:500']);
        $u = $this->user($r);
        $pandit = ! empty($d['pandit_code']) ? Attribution::check($d['pandit_code'], $u, $this->device($r)) : null;
        $hash = hash('sha256', implode('', array_map(fn ($f) => hash_file('sha256', $f->getRealPath()), $r->file('files'))));
        // The same photo sent twice within a day is one request.
        $same = ListUpload::where('user_id', $u->id)->where('file_hash', $hash)->where('created_at', '>=', now()->subDay())->whereIn('status', ['submitted', 'in_review', 'quoted'])->first();
        $up = $same ?? ListUpload::create([
            'user_id' => $u->id, 'files' => array_map(fn ($f) => Uploads::store($f, 'lists'), $r->file('files')), 'file_hash' => $hash,
            'puja_id' => Puja::where('slug', $d['puja'] ?? '')->value('id'), 'puja_at' => $d['puja_at'] ?? null, 'pandit_id' => $pandit?->id, 'note' => $d['note'] ?? null, 'sla_due_at' => Quotes::dueAt(),
        ]);

        return response()->json(Present::upload($up, true), $same ? 200 : 201);
    }

    public function showUpload(Request $r, string $id): JsonResponse
    {
        return response()->json(Present::upload(ListUpload::where('user_id', $this->user($r)->id)->where('public_id', $id)->first() ?? $this->missing(), true));
    }

    public function rejectQuote(Request $r, string $id): JsonResponse
    {
        $q = Quote::where('public_id', $id)->whereHas('upload', fn ($x) => $x->where('user_id', $this->user($r)->id))->first() ?? $this->missing();
        if ($q->status === 'sent') {
            Quotes::reject($q);
        }

        return response()->json(Present::upload($q->upload->fresh(), true));
    }

    public function leads(Request $r): JsonResponse
    {
        return response()->json(Lead::where('user_id', $this->user($r)->id)->with('puja', 'pandit')->latest('id')->limit(30)->get()->map(fn ($l) => Present::lead($l)));
    }

    public function storeLead(Request $r): JsonResponse
    {
        $d = $r->validate([
            'type' => 'required|in:lagn,dosh,kundali,booking,callback,expansion', 'puja' => 'nullable|string', 'pandit_id' => 'nullable|string', 'preferred_at' => 'nullable|date',
            'area' => 'nullable|string|max:120', 'details' => 'nullable|array', 'details.name' => 'nullable|string|max:80', 'details.birth_date' => 'nullable|string|max:20', 'details.birth_time' => 'nullable|string|max:20',
            'details.birth_place' => 'nullable|string|max:120', 'details.gotra' => 'nullable|string|max:60', 'details.note' => 'nullable|string|max:500',
        ]);
        $u = $this->user($r);
        if (in_array($d['type'], ['lagn', 'dosh', 'kundali'], true)) {
            $used = Lead::where('user_id', $u->id)->whereIn('type', ['lagn', 'dosh', 'kundali'])->where('status', '!=', 'spam')->where('created_at', '>=', now()->subDays(30))->count();
            if ($used >= ($max = Rules::get('free_service_limit'))) {
                throw new Problem('FREE_LIMIT', "You can make {$max} free requests in 30 days.", "30 दिन में {$max} निःशुल्क अनुरोध कर सकते हैं।", 429);
            }
        }
        $lead = Lead::create([
            'user_id' => $u->id, 'type' => $d['type'], 'puja_id' => Puja::where('slug', $d['puja'] ?? '')->value('id'), 'pandit_id' => Pandit::where('public_id', $d['pandit_id'] ?? '')->where('status', 'verified')->value('id'),
            'preferred_at' => $d['preferred_at'] ?? null, 'area' => $d['area'] ?? null, 'details' => $d['details'] ?? [], 'sla_due_at' => now()->addDay(),
        ]);
        if ($lead->type === 'booking') {
            Notifier::bookingFor($lead);
        }

        return response()->json(Present::lead($lead->refresh()), 201);
    }

    public function tickets(Request $r): JsonResponse
    {
        return response()->json(Ticket::where('user_id', $this->user($r)->id)->latest('id')->get()->map(fn ($t) => Present::ticket($t)));
    }

    public function storeTicket(Request $r): JsonResponse
    {
        $d = $r->validate(['category' => 'required|in:order,payment,points,account,grievance,other', 'message' => 'required|string|max:2000', 'order_id' => 'nullable|string']);
        $u = $this->user($r);
        $t = DB::transaction(function () use ($d, $u) {
            $t = Ticket::create(['user_id' => $u->id, 'number' => 'T-'.strtoupper(substr(bin2hex(random_bytes(4)), 0, 7)), 'category' => $d['category'], 'subject' => mb_substr($d['message'], 0, 80), 'order_id' => $u->orders()->where('public_id', $d['order_id'] ?? '')->value('id')]);
            $t->messages()->create(['author' => 'user', 'body' => $d['message']]);

            return $t;
        });

        return response()->json(Present::ticket($t->refresh()->load('messages'), true), 201);
    }

    private function ticket(Request $r, string $id): Ticket
    {
        return Ticket::where('user_id', $this->user($r)->id)->where('public_id', $id)->with('messages')->first() ?? $this->missing();
    }

    public function showTicket(Request $r, string $id): JsonResponse
    {
        return response()->json(Present::ticket($this->ticket($r, $id), true));
    }

    public function replyTicket(Request $r, string $id): JsonResponse
    {
        $d = $r->validate(['message' => 'required|string|max:2000']);
        $t = $this->ticket($r, $id);
        $t->messages()->create(['author' => 'user', 'body' => $d['message']]);
        if (in_array($t->status, ['resolved', 'closed'], true)) {
            $t->update(['status' => 'in_progress', 'resolved_at' => null]);
        }

        return response()->json(Present::ticket($t->fresh('messages'), true));
    }
}
