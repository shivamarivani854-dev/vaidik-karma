<?php

namespace App\Domain\Quotes;

use App\Domain\Notifications\Notifier;
use App\Domain\Shared\Problem;
use App\Domain\Shared\Rules;
use App\Models\ListUpload;
use App\Models\Quote;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class Quotes
{
    /** 30 minutes between 7 am and 9 pm. Later uploads are quoted by 8 am. */
    public static function dueAt(): CarbonInterface
    {
        $now = now(config('vkk.timezone'));
        if ($now->hour >= 21) {
            return $now->copy()->addDay()->setTime(8, 0)->utc();
        }
        if ($now->hour < 7) {
            return $now->copy()->setTime(8, 0)->utc();
        }

        return $now->copy()->addMinutes(Rules::get('quote_minutes'))->utc();
    }

    /** @param array<int, array> $items raw_text, variant_id, qty, unit_price_paise, availability, note */
    public static function send(ListUpload $upload, array $items, ?string $note): Quote
    {
        $priced = array_filter($items, fn ($i) => ($i['availability'] ?? 'available') !== 'unavailable');
        if (! $priced) {
            throw new Problem('QUOTE_EMPTY', 'Add at least one available item before sending.', '', 422);
        }
        $quote = DB::transaction(function () use ($upload, $items, $note) {
            $upload->quotes()->whereIn('status', ['draft', 'sent'])->update(['status' => 'replaced']);
            $until = now()->addHours(Rules::get('quote_valid_hours'));
            if ($upload->puja_at) {
                $until = $until->min($upload->puja_at->copy()->subHours(Rules::get('quote_puja_gap_hours')));
            }
            $quote = $upload->quotes()->create(['version' => (int) $upload->quotes()->max('version') + 1, 'status' => 'sent', 'note' => $note, 'sent_at' => now(), 'valid_until' => $until]);
            foreach (array_values($items) as $n => $i) {
                $quote->items()->create(['raw_text' => $i['raw_text'] ?? null, 'variant_id' => $i['variant_id'] ?? null, 'qty' => $i['qty'] ?? 1, 'unit_price_paise' => $i['unit_price_paise'] ?? 0, 'availability' => $i['availability'] ?? 'available', 'note' => $i['note'] ?? null, 'sort' => $n]);
            }
            $upload->update(['status' => 'quoted']);

            return $quote;
        });
        Notifier::quoteReady($upload);

        return $quote;
    }

    public static function askAgain(ListUpload $upload, string $reason): void
    {
        $upload->update(['status' => 'needs_reupload', 'status_reason' => $reason]);
        Notifier::reuploadNeeded($upload);
    }

    public static function reject(Quote $quote): void
    {
        $quote->update(['status' => 'rejected']);
        $quote->upload->update(['status' => 'rejected']);
    }

    public static function expire(): int
    {
        $due = Quote::where('status', 'sent')->where('valid_until', '<=', now())->with('upload')->get();
        foreach ($due as $q) {
            $q->update(['status' => 'expired']);
            $q->upload->update(['status' => 'expired']);
        }

        return $due->count();
    }
}
