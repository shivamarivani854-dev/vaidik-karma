import { router } from 'expo-router';
import { Pressable, View } from 'react-native';
import { money } from '@/lib/format';
import { useGet, useT } from '@/lib/hooks';
import type { PujaCard } from '@/lib/types';
import { Art } from '@/ui/art';
import { Load, Screen, T } from '@/ui/kit';

export default function Pujas() {
  const { t, n } = useT();
  const q = useGet<PujaCard[]>('/pujas', { stale: 60_000 });
  return (
    <Screen title={t('Puja kits', 'पूजा किट')}>
      <T>{t('Open a kit, take out what you already have, and we bring the rest.', 'किट खोलें, जो घर में है वह हटा दें, बाकी हम लाएंगे।')}</T>
      <Load q={q}>
        {(d) => (
          <View className="gap-3">
            {d.map((p) => (
              <Pressable key={p.slug} accessibilityRole="button" onPress={() => router.push(`/puja/${p.slug}`)} className="flex-row items-center gap-4 rounded-lg border border-line bg-paper p-4 active:bg-paan-soft">
                <Art name={p.art} size={58} />
                <View className="flex-1"><T v="title" className="text-[21px]">{n(p)}</T><T v="small">{n(p, 'description')}</T><T v="small" className="mt-1 font-semi text-ink">{t(`${p.items_count} items, about ${money(p.from_paise)}`, `${p.items_count} सामग्री, लगभग ${money(p.from_paise)}`)}</T></View>
              </Pressable>
            ))}
          </View>
        )}
      </Load>
    </Screen>
  );
}
