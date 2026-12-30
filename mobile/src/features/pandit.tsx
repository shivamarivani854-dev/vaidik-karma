import { router } from 'expo-router';
import { View } from 'react-native';
import { money } from '@/lib/format';
import { useT } from '@/lib/hooks';
import type { PanditSelf, Referral } from '@/lib/types';
import { Note, T, Tag } from '@/ui/kit';

export const TIER = { silver: ['Silver', 'सिल्वर'], gold: ['Gold', 'गोल्ड'], platinum: ['Platinum', 'प्लैटिनम'] } as const;

export function StatusNote({ p }: { p: PanditSelf }) {
  const { t } = useT();
  if (p.status === 'verified') return null;
  if (p.status === 'applied') return <Note tone="warn" action={{ label: t('Send ID proof', 'पहचान पत्र भेजें'), go: () => router.push('/pandit/kyc') }}>{t('Send one ID proof to get verified. You can share lists now, and your points wait safely until then.', 'सत्यापन के लिए एक पहचान पत्र भेजें। सूची अभी भेज सकते हैं, अंक तब तक सुरक्षित रहेंगे।')}</Note>;
  if (p.status === 'under_review') return <Note>{t('We are checking your details and will call you. Points you earn now are added once you are verified.', 'हम आपकी जानकारी जाँच रहे हैं और फोन करेंगे। अभी कमाए अंक सत्यापन के बाद जुड़ेंगे।')}</Note>;
  return <Note tone="bad" action={{ label: t('Write to us', 'हमें लिखें'), go: () => router.push('/help/new') }}>{t('Your Pandit profile is paused: ', 'आपकी पंडित प्रोफ़ाइल रोकी गई है: ')}{p.status_reason}</Note>;
}

export function ReferralRow({ r, last }: { r: Referral; last?: boolean }) {
  const { t, n, lang } = useT();
  const off = ['cancelled', 'refunded'].includes(r.status);
  const done = r.status === 'completed';
  return (
    <View className={`flex-row items-center gap-3 py-3.5 ${last ? '' : 'border-b border-line'}`}>
      <View className="flex-1 gap-0.5">
        <T v="strong">{r.puja ? n(r.puja) : t('Samagri order', 'सामग्री ऑर्डर')}</T>
        <T v="small">{t(`${r.customer} ji, ${r.area}`, `${r.customer} जी, ${lang === 'hi' ? r.area_hi : r.area}`)}</T>
        <T v="small">{t('Order value', 'ऑर्डर राशि')} {money(r.value_paise)}</T>
        {r.under_review ? <Tag tone="warn" label={t('Being checked', 'जाँच में')} /> : null}
      </View>
      <View className="items-end"><T v="price" className={off ? 'text-ink-faint line-through' : done ? 'text-paan' : ''}>+{r.points}</T><T v="small">{off ? t('Cancelled', 'रद्द') : done ? t('Added', 'जुड़ गए') : t('After delivery', 'डिलीवरी के बाद')}</T></View>
    </View>
  );
}
