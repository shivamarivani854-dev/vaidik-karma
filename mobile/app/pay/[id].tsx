import { useQueryClient } from '@tanstack/react-query';
import { router, useLocalSearchParams } from 'expo-router';
import { Platform, View } from 'react-native';
import { api, ApiError } from '@/lib/api';
import { money } from '@/lib/format';
import { useGet, useRun, useT, useToast } from '@/lib/hooks';
import { useSession } from '@/lib/session';
import type { Order, PaymentInfo } from '@/lib/types';
import { Button, Empty, Load, Note, Panel, Screen, T } from '@/ui/kit';

type Proof = { provider_order_id: string; payment_id: string; signature: string };

/** Razorpay's own page, in the browser. The phone app needs Razorpay's native SDK, added with the live keys. */
function razorpayWeb(p: PaymentInfo, phone?: string): Promise<Proof> {
  return new Promise((ok, no) => {
    const start = () => new (window as never as { Razorpay: new (o: object) => { open: () => void } }).Razorpay({
      key: p.key_id, order_id: p.provider_order_id, amount: p.amount_paise, currency: 'INR', name: 'Vaidik Karma', prefill: { contact: phone }, theme: { color: '#0E4A38' },
      handler: (r: Record<string, string>) => ok({ provider_order_id: r.razorpay_order_id, payment_id: r.razorpay_payment_id, signature: r.razorpay_signature }), modal: { ondismiss: () => no(new ApiError('CLOSED', '', 1)) },
    }).open();
    if ('Razorpay' in window) return start();
    const s = document.createElement('script');
    s.src = 'https://checkout.razorpay.com/v1/checkout.js'; s.onload = start; s.onerror = () => no(new ApiError('OFFLINE', 'Payment page did not load.', 0));
    document.body.appendChild(s);
  });
}

export default function Pay() {
  const { id } = useLocalSearchParams<{ id: string }>();
  const { t } = useT();
  const q = useGet<Order>(`/orders/${id}`, { priv: true, every: 8000 });
  const { busy, run } = useRun();
  const show = useToast((s) => s.show);
  const qc = useQueryClient();
  const phone = useSession((s) => s.user?.phone);
  const pay = (o: Order) => run(async () => {
    const proof = o.payment!.provider === 'test' ? await api<Proof>('/payments/test/pay', { method: 'POST', body: { order_id: o.id } }) : await razorpayWeb(o.payment!, phone);
    await api('/payments/razorpay/verify', { method: 'POST', body: proof });
    qc.invalidateQueries();
    router.replace(`/order/${o.id}?fresh=1`);
  }, (e) => { if (e.code === 'CLOSED') { show(t('Payment was not finished. Your items are still held.', 'भुगतान पूरा नहीं हुआ। सामग्री अभी आपके लिए रखी है।'), true); return true; } });
  return (
    <Screen title={t('Payment', 'भुगतान')}>
      <Load q={q}>
        {(o) => o.status === 'pending_payment' && o.payment ? (
          <View className="gap-5">
            <Panel className="items-center gap-1 py-8"><T v="small">{t(`Order ${o.number}`, `ऑर्डर ${o.number}`)}</T><T v="hero" className="text-[40px] leading-[56px]">{money(o.payment.amount_paise)}</T><T v="small" className="text-center">{t('Your items and delivery time are held for 30 minutes.', 'सामग्री और डिलीवरी का समय 30 मिनट तक आपके लिए रखा है।')}</T></Panel>
            {o.payment.provider === 'test' ? <Note tone="warn">{t('Test mode: no money moves. Choose how the payment should end.', 'टेस्ट मोड: कोई पैसा नहीं कटेगा। चुनें भुगतान कैसे पूरा हो।')}</Note> : null}
            {o.payment.provider === 'razorpay' && Platform.OS !== 'web' ? <Note tone="bad">{t('Online payment is not set up in this build.', 'इस ऐप में ऑनलाइन भुगतान अभी चालू नहीं है।')}</Note> : <Button busy={busy} label={o.payment.provider === 'test' ? t('Payment succeeds', 'भुगतान सफल') : t('Pay with UPI or card', 'UPI या कार्ड से भुगतान')} onPress={() => pay(o)} />}
            {o.payment.provider === 'test' ? <Button v="line" label={t('Payment fails', 'भुगतान असफल')} onPress={() => show(t('Payment failed. No money was taken. Try again.', 'भुगतान नहीं हुआ। पैसा नहीं कटा। फिर कोशिश करें।'), true)} /> : null}
          </View>
        ) : <Empty title={o.status === 'cancelled' ? t('This order was cancelled', 'यह ऑर्डर रद्द हो गया') : t('This order is paid', 'इस ऑर्डर का भुगतान हो चुका है')} action={{ label: t('Open the order', 'ऑर्डर देखें'), go: () => router.replace(`/order/${o.id}`) }} />}
      </Load>
    </Screen>
  );
}
