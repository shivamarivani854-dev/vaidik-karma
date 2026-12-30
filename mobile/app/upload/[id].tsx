import { useQueryClient } from '@tanstack/react-query';
import { router, useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { Image, ScrollView, View } from 'react-native';
import { TotalBar } from '@/features/editor';
import { Parcha, ParchaRow } from '@/features/parcha';
import { useQuoteDraft } from '@/features/quote-draft';
import { api } from '@/lib/api';
import { mid, money, when } from '@/lib/format';
import { useGet, useRun, useT } from '@/lib/hooks';
import type { Upload } from '@/lib/types';
import { Button, Empty, LinkText, Load, Note, Screen, Stepper, T, Tag } from '@/ui/kit';

export default function UploadPage() {
  const { id } = useLocalSearchParams<{ id: string }>();
  const { t, n, lang } = useT();
  const q = useGet<Upload>(`/uploads/${id}`, { priv: true, every: 15_000 });
  const draft = useQuoteDraft((s) => s.set);
  const { busy, run } = useRun();
  const qc = useQueryClient();
  const [qty, setQty] = useState<Record<number, number>>({});
  const quote = q.data?.quote;
  const lines = quote?.items.map((i) => ({ ...i, now: i.availability === 'unavailable' ? 0 : (qty[i.id] ?? i.qty) })) ?? [];
  const total = lines.reduce((s, l) => s + l.now * l.unit_price_paise, 0);
  const accept = () => { draft(quote!.id, lines.map((l) => ({ id: l.id, qty: l.now }))); router.push(`/checkout?quote=${quote!.id}&upload=${id}`); };
  const reject = () => run(async () => { await api(`/quotes/${quote!.id}/reject`, { method: 'POST' }); await qc.invalidateQueries(); });
  return (
    <Screen title={t('Your list', 'आपकी सूची')} refresh={{ busy: q.isRefetching, go: q.refetch }} footer={quote?.open ? <TotalBar paise={total} label={t('before discount', 'छूट से पहले')} action={t('Accept and choose delivery', 'स्वीकारें और डिलीवरी चुनें')} disabled={total === 0} onPress={accept} /> : undefined}>
      <Load q={q}>
        {(u) => (
          <View className="gap-5">
            {['submitted', 'in_review'].includes(u.status) ? <Empty art="list" title={t('We are pricing your list', 'हम आपकी सूची के दाम लगा रहे हैं')} body={u.due_at ? t(`You will hear from us by ${mid(when(u.due_at, lang))}, on WhatsApp and here.`, `${when(u.due_at, lang)} तक WhatsApp और यहाँ बताएंगे।`) : undefined} /> : null}
            {u.status === 'needs_reupload' ? <Note tone="warn" action={{ label: t('Send a new photo', 'नई फोटो भेजें'), go: () => router.replace('/upload/new') }}>{u.status_reason}</Note> : null}
            {u.status === 'accepted' ? <Note action={{ label: t('See my orders', 'मेरे ऑर्डर देखें'), go: () => router.push('/orders') }}>{t('You have ordered from this list.', 'इस सूची से ऑर्डर हो चुका है।')}</Note> : null}
            {quote && !quote.open && ['expired', 'quoted'].includes(u.status) ? <Note tone="warn" action={{ label: t('Send the list again', 'सूची फिर भेजें'), go: () => router.replace('/upload/new') }}>{t('This price has expired, because flower and fruit prices change daily.', 'यह दाम अब मान्य नहीं, क्योंकि फूल और फल के दाम रोज़ बदलते हैं।')}</Note> : null}
            {quote?.open && quote.valid_until ? <Note>{t(`This price is held until ${mid(when(quote.valid_until, lang))}.`, `यह दाम ${when(quote.valid_until, lang)} तक पक्का है।`)}{quote.note ? `\n${quote.note}` : ''}</Note> : null}
            {quote ? (
              <Parcha title={u.puja ? n(u.puja) : t('Priced list', 'दाम वाली सूची')} sub={u.pandit ? t(`List from ${u.pandit.name}`, `${u.pandit.name} की सूची`) : undefined}>
                {lines.map((l) => <ParchaRow key={l.id} art={l.art ?? 'list'} name={n(l)} dim={l.now === 0}
                  sub={<View className="gap-0.5">{l.raw_text && l.raw_text !== n(l) ? <T v="small">{t('On your list: ', 'सूची में: ')}{l.raw_text}</T> : null}<View className="flex-row flex-wrap items-center gap-2">{l.availability === 'unavailable' ? <Tag tone="bad" label={t('Not available', 'उपलब्ध नहीं')} /> : <><T v="small">{n(l, 'label')}</T><T v="small" className="font-semi text-ink">{money(l.unit_price_paise)}</T></>}{l.availability === 'substitute' ? <Tag tone="warn" label={t('Similar item', 'मिलती-जुलती सामग्री')} /> : null}</View>{l.note ? <T v="small">{l.note}</T> : null}</View>}
                  right={l.availability === 'unavailable' ? null : quote.open ? (l.now ? <Stepper qty={l.now} label={n(l)} onChange={(x) => setQty({ ...qty, [l.id]: x })} /> : <Button small v="line" label={t('Add', 'जोड़ें')} onPress={() => setQty({ ...qty, [l.id]: 1 })} />) : <T>× {l.qty}</T>} />)}
              </Parcha>
            ) : null}
            {u.file_urls?.length ? <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: 10 }}>{u.file_urls.map((f) => f.includes('.pdf') ? <View key={f} className="h-[220px] w-[165px] items-center justify-center rounded border border-line bg-paper"><T>PDF</T></View> : <Image key={f} source={{ uri: f }} accessibilityLabel={t('Your list photo', 'आपकी सूची की फोटो')} style={{ width: 165, height: 220, borderRadius: 4 }} />)}</ScrollView> : null}
            {quote?.open ? <LinkText label={busy ? '…' : t('No, thank you', 'नहीं चाहिए')} onPress={reject} /> : null}
          </View>
        )}
      </Load>
    </Screen>
  );
}
