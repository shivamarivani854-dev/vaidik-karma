import { useQueryClient } from '@tanstack/react-query';
import { router } from 'expo-router';
import { useState } from 'react';
import { Share, View } from 'react-native';
import { api } from '@/lib/api';
import { useGet, useRun, useT, useToast } from '@/lib/hooks';
import { useSession } from '@/lib/session';
import { Button, Load, Panel, Screen, Section, Sheet, T, Toggle } from '@/ui/kit';

type Consent = { purpose: string; granted: boolean; required: boolean };
export default function Privacy() {
  const { t } = useT();
  const q = useGet<Consent[]>('/me/consents', { priv: true });
  const { user, signOut } = useSession();
  const qc = useQueryClient();
  const show = useToast((s) => s.show);
  const { busy, run } = useRun();
  const [ask, setAsk] = useState(false);
  const names: Record<string, [string, string]> = { order_updates: [t('Order updates on WhatsApp', 'ऑर्डर की सूचना WhatsApp पर'), t('Delivery times, codes and refunds', 'डिलीवरी का समय, कोड और रिफ़ंड')], marketing: [t('Offers and festival reminders', 'ऑफ़र और पर्व की याद'), t('Off unless you turn it on', 'आपके चालू करने पर ही')] };
  const flip = (c: Consent) => run(async () => { await api('/me/consents', { method: 'PUT', body: { purpose: c.purpose, granted: !c.granted } }); await qc.invalidateQueries({ queryKey: ['/me/consents'] }); });
  const data = () => run(async () => { await Share.share({ message: JSON.stringify(await api('/me/export'), null, 2) }); });
  const remove = () => run(async () => { await api('/me', { method: 'DELETE' }); setAsk(false); await signOut(); qc.clear(); show(t('Your account will be deleted.', 'आपका खाता हटा दिया जाएगा।')); router.replace('/home'); }, (e) => { setAsk(false); show(e.message, true); return true; });
  return (
    <Screen title={t('Privacy and my data', 'गोपनीयता और मेरा डेटा')}>
      <Section title={t('Messages', 'संदेश')}><Load q={q}>{(d) => <Panel className="py-1">{d.filter((c) => !c.required).map((c) => <Toggle key={c.purpose} label={names[c.purpose]?.[0] ?? c.purpose} sub={names[c.purpose]?.[1]} on={c.granted} onPress={() => flip(c)} />)}</Panel>}</Load></Section>
      <Section title={t('What we keep', 'हम क्या रखते हैं')}>
        <Panel className="gap-2">
          <T>{t('Your name, number, addresses and orders, so we can deliver.', 'आपका नाम, नंबर, पते और ऑर्डर, ताकि सामग्री पहुँचा सकें।')}</T>
          <T>{t('Your Pandit sees only your first name, area and order value.', 'पंडित जी को केवल आपका पहला नाम, इलाका और ऑर्डर की राशि दिखती है।')}</T>
          <T>{t('Photos of lists are deleted 90 days after the quote closes. Birth details are locked and deleted after 12 months.', 'सूची की फोटो 90 दिन बाद हटती है। जन्म विवरण सुरक्षित रहता है और 12 महीने बाद हटता है।')}</T>
        </Panel>
      </Section>
      <View className="gap-2"><Button v="line" busy={busy} label={t('Get a copy of my data', 'मेरे डेटा की प्रति लें')} onPress={data} /><Button v="danger" label={t('Delete my account', 'मेरा खाता हटाएं')} onPress={() => setAsk(true)} /></View>
      <Sheet open={ask} onClose={() => setAsk(false)} title={t('Delete your account?', 'खाता हटाएं?')}>
        <T>{t('Your name, addresses and lists are removed. Tax law makes us keep invoices.', 'आपका नाम, पते और सूचियाँ हट जाएंगी। कर नियम के कारण बिल रखने होते हैं।')}</T>
        {user?.pandit?.wallet.available ? <T className="font-semi text-kumkum">{t(`Your ${user.pandit.wallet.available} points will be lost.`, `आपके ${user.pandit.wallet.available} अंक खत्म हो जाएंगे।`)}</T> : null}
        <Button v="danger" busy={busy} label={t('Delete account', 'खाता हटाएं')} onPress={remove} /><Button v="soft" label={t('Keep it', 'रहने दें')} onPress={() => setAsk(false)} />
      </Sheet>
    </Screen>
  );
}
