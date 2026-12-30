import { BadgeCheck } from 'lucide-react-native';
import { Image, View } from 'react-native';
import { useT } from '@/lib/hooks';
import type { PanditPublic } from '@/lib/types';
import { colors } from '@/theme/tokens';
import { T } from '@/ui/kit';

const LANGS: Record<string, string> = { Hindi: 'हिंदी', Sanskrit: 'संस्कृत', English: 'अंग्रेज़ी', Awadhi: 'अवधी', Bhojpuri: 'भोजपुरी', Maithili: 'मैथिली' };
export const useLangName = () => { const { t } = useT(); return (l: string) => t(l, LANGS[l] ?? l); };
export const LANGUAGES = Object.keys(LANGS);

export function Face({ p, size = 64 }: { p: { photo?: string | null; name: string }; size?: number }) {
  if (p.photo) return <Image source={{ uri: p.photo }} accessibilityLabel={p.name} style={{ width: size, height: size, borderRadius: size / 2 }} />;
  const letters = p.name.split(' ').slice(-2).map((w) => w[0]).join('');
  return <View style={{ width: size, height: size, borderRadius: size / 2 }} className="items-center justify-center bg-haldi"><T className="font-bold" style={{ fontSize: size * 0.36, lineHeight: size * 0.54 }}>{letters}</T></View>;
}

export function PanditHead({ p, big }: { p: PanditPublic; big?: boolean }) {
  const { t } = useT();
  const name = useLangName();
  return (
    <View className="flex-row items-center gap-4">
      <Face p={p} size={big ? 88 : 60} />
      <View className="flex-1">
        <View className="flex-row items-center gap-1.5"><T v="title" className={`shrink ${big ? 'text-[26px] leading-[36px]' : 'text-[20px] leading-[29px]'}`}>{p.name}</T>{p.verified ? <BadgeCheck size={20} color={colors.paan.DEFAULT} accessibilityLabel={t('Verified', 'सत्यापित')} /> : null}</View>
        <T v="small">{t(`${p.experience_years} years, ${p.area}`, `${p.experience_years} वर्ष का अनुभव, ${p.area}`)}</T><T v="small">{p.languages.map(name).join(', ')}</T>
      </View>
    </View>
  );
}
