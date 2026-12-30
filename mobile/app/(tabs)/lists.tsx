import { router } from 'expo-router';
import { Camera } from 'lucide-react-native';
import { Pressable, View } from 'react-native';
import { day, money } from '@/lib/format';
import { useGet, useT } from '@/lib/hooks';
import { useSession } from '@/lib/session';
import type { Upload } from '@/lib/types';
import { Art } from '@/ui/art';
import { Button, Load, Screen, Section, T, Tag } from '@/ui/kit';

const STATE: Record<string, [string, string, 'plain' | 'good' | 'warn' | 'bad']> = { submitted: ['Being priced', 'दाम लग रहे हैं', 'warn'], in_review: ['Being priced', 'दाम लग रहे हैं', 'warn'], quoted: ['Price ready', 'दाम तैयार', 'good'], accepted: ['Ordered', 'ऑर्डर हुआ', 'plain'], rejected: ['Closed', 'बंद', 'plain'], expired: ['Price expired', 'दाम की अवधि खत्म', 'plain'], needs_reupload: ['Send photo again', 'फोटो फिर भेजें', 'bad'] };

export default function Lists() {
  const { t, n, lang } = useT();
  const token = useSession((s) => s.token);
  const q = useGet<Upload[]>('/uploads', { priv: true, every: 30_000 });
  return (
    <Screen title={t('My lists', 'मेरी सूची')} back={false}>
      <View className="items-center gap-3 rounded-lg bg-haldi p-5">
        <Art name="list" size={96} /><T v="title" className="text-center">{t('Pandit ji wrote a list?', 'पंडित जी ने सूची लिखी है?')}</T>
        <T className="text-center">{t('Take a photo. We read it, price it and bring everything.', 'फोटो खींचें। हम पढ़कर दाम बताएंगे और सब पहुँचाएंगे।')}</T>
        <Button className="self-stretch" icon={Camera} label={t('Send a list', 'सूची भेजें')} onPress={() => router.push('/upload/new')} />
      </View>
      {token ? <Load q={q}>{(d) => d.length ? (
        <Section title={t('Sent before', 'पहले भेजी सूचियाँ')}>
          {d.map((u) => { const [en, hi, tone] = STATE[u.status] ?? [u.status, u.status, 'plain']; return (
            <Pressable key={u.id} accessibilityRole="button" onPress={() => router.push(`/upload/${u.id}`)} className="flex-row items-center gap-3 rounded-lg border border-line bg-paper p-4 active:bg-paan-soft">
              <Art name={u.puja?.art ?? 'list'} size={44} /><View className="flex-1 gap-1"><T v="strong">{u.puja ? n(u.puja) : t('Samagri list', 'सामग्री सूची')}</T><T v="small">{t('Sent', 'भेजी')}: {day(u.created_at, lang)}</T><Tag label={t(en, hi)} tone={tone} /></View>{u.quote_total_paise ? <T v="price">{money(u.quote_total_paise)}</T> : null}
            </Pressable>); })}
        </Section>) : null}</Load> : null}
    </Screen>
  );
}
