import { router } from 'expo-router';
import { View } from 'react-native';
import { day, money } from '@/lib/format';
import { useConfig, useGet, useT } from '@/lib/hooks';
import type { Wallet } from '@/lib/types';
import { Button, Load, Note, Panel, Screen, Section, T } from '@/ui/kit';

export default function Points() {
  const { t, lang } = useT();
  const q = useGet<Wallet>('/pandit/wallet', { priv: true });
  const r = useConfig()?.rules;
  const what: Record<string, [string, string]> = { earn: ['Yajman ordered', 'यजमान का ऑर्डर'], release: ['Ready to spend', 'खर्च के लिए तैयार'], reverse: ['Order cancelled or refunded', 'ऑर्डर रद्द या रिफ़ंड'], redeem: ['Spent on samagri', 'सामग्री पर खर्च'], redeem_reversal: ['Points returned', 'अंक वापस'], expire: ['Expired', 'समाप्त'], adjustment: ['Changed by Vaidik Karma', 'वैदिक कर्म द्वारा बदलाव'] };
  return (
    <Screen title={t('Points', 'अंक')} back={false} refresh={{ busy: q.isRefetching, go: q.refetch }}>
      <Load q={q}>{(w) => (
        <View className="gap-6">
          <View className="rounded-lg bg-haldi p-5">
            <T className="font-bold text-[52px] leading-[66px]">{w.available}</T><T className="text-[18px] leading-[26px]">{t(`points, worth ${money(Math.max(0, w.available) * 100)} of samagri`, `अंक, यानी ${money(Math.max(0, w.available) * 100)} की सामग्री`)}</T>
            <Button className="mt-4" label={t('Spend in the shop', 'दुकान में खर्च करें')} disabled={w.available <= 0} onPress={() => router.push('/pandit/shop')} />
          </View>
          {w.available < 0 ? <Note tone="warn">{t('Your points are below zero because an order was refunded after you spent its points. Your next points clear this first.', 'अंक शून्य से नीचे हैं, क्योंकि खर्च के बाद एक ऑर्डर का रिफ़ंड हुआ। अगले अंक पहले इसे पूरा करेंगे।')}</Note> : null}
          <View className="flex-row gap-3">
            <Panel className="flex-1"><T v="price" className="text-[22px]">{w.pending}</T><T v="small">{t('Coming after delivery', 'डिलीवरी के बाद मिलेंगे')}</T></Panel>
            <Panel className="flex-1"><T v="price" className="text-[22px]">{w.held}</T><T v="small">{t('Waiting for a check', 'जाँच की प्रतीक्षा में')}</T></Panel>
          </View>
          <Section title={t('History', 'इतिहास')}>
            {w.entries.length ? <Panel className="py-1">{w.entries.map((e, i) => { const wait = e.type === 'earn'; return (
              <View key={e.id} className={`flex-row items-center gap-3 py-3 ${i < w.entries.length - 1 ? 'border-b border-line' : ''}`}><View className="flex-1"><T v="strong">{t(...(what[e.type] ?? [e.type, e.type]))}</T><T v="small">{[e.order, e.reason, day(e.at, lang)].filter(Boolean).join(', ')}</T></View><View className="items-end"><T v="price" className={e.points < 0 ? 'text-kumkum' : wait ? 'text-ink-mid' : 'text-paan'}>{e.points > 0 ? '+' : ''}{e.points}</T>{wait ? <T v="small">{t('waiting', 'प्रतीक्षा')}</T> : null}</View></View>); })}</Panel> : <T className="text-ink-mid">{t('Your points will be listed here.', 'आपके अंक यहाँ दिखेंगे।')}</T>}
          </Section>
          <Section title={t('How points work', 'अंक कैसे काम करते हैं')}>
            <Panel className="gap-2">
              <T>{t('1 point buys ₹1 of samagri in this app. Points are never paid as cash.', '1 अंक से इस ऐप में ₹1 की सामग्री मिलती है। अंक नकद नहीं मिलते।')}</T>
              <T>{t(`They are ready ${r?.points_release_hours ?? 48} hours after delivery and last ${r?.points_expiry_months ?? 12} months.`, `डिलीवरी के ${r?.points_release_hours ?? 48} घंटे बाद तैयार होते हैं और ${r?.points_expiry_months ?? 12} महीने चलते हैं।`)}</T>
              <T>{t(`Spent this tax year: ${money(w.benefit_year_paise)}. Above ${money(w.benefit_limit_paise)} we need your PAN, because tax may apply.`, `इस कर वर्ष में खर्च: ${money(w.benefit_year_paise)}। ${money(w.benefit_limit_paise)} से ऊपर PAN चाहिए, क्योंकि कर लग सकता है।`)}</T>
            </Panel>
          </Section>
        </View>)}</Load>
    </Screen>
  );
}
