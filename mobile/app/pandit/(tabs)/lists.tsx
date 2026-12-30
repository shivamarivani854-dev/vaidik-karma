import { router } from 'expo-router';
import { Copy, Share2 } from 'lucide-react-native';
import { Pressable, View } from 'react-native';
import { lineTotal } from '@/features/parcha';
import { useListMessage, whatsapp } from '@/features/share';
import { day, money } from '@/lib/format';
import { useGet, useT } from '@/lib/hooks';
import type { OwnList } from '@/lib/types';
import { Art } from '@/ui/art';
import { Button, Empty, Load, Screen, T, Tag } from '@/ui/kit';

export default function PanditLists() {
  const { t, lang } = useT();
  const q = useGet<OwnList[]>('/pandit/lists', { priv: true });
  const message = useListMessage();
  const make = () => router.push('/pandit/list/new');
  return (
    <Screen title={t('My lists', 'मेरी सूची')} back={false} refresh={{ busy: q.isRefetching, go: q.refetch }}>
      <Load q={q}>{(d) => d.length ? (
        <View className="gap-3">
          <Button label={t('Make a new list', 'नई सूची बनाएं')} onPress={make} />
          {d.map((l) => (
            <View key={l.id} className="rounded-lg border border-line bg-paper">
              <Pressable accessibilityRole="button" onPress={() => router.push(`/pandit/list/${l.id}`)} className="flex-row items-center gap-3 p-4 active:bg-haldi-soft">
                <Art name={l.puja?.art ?? 'list'} size={48} />
                <View className="flex-1"><T v="title" className="text-[20px] leading-[29px]">{l.title}</T><T v="small">{t(`${l.items.length} items, ${money(l.items.reduce((s, i) => s + lineTotal(i), 0))}`, `${l.items.length} सामग्री, ${money(l.items.reduce((s, i) => s + lineTotal(i), 0))}`)}</T><T v="small">{t(`Opened ${l.views} times`, `${l.views} बार खोली गई`)}, {day(l.created_at, lang)}</T></View>
                {!l.open ? <Tag label={t('Closed', 'बंद')} /> : l.orders ? <Tag tone="good" label={t(`${l.orders} orders`, `${l.orders} ऑर्डर`)} /> : null}
              </Pressable>
              <View className="flex-row gap-2 border-t border-line p-2.5">
                {l.open ? <Button small className="flex-1" icon={Share2} label="WhatsApp" onPress={() => whatsapp(message(l))} /> : null}
                <Button small v="soft" className="flex-1" icon={Copy} label={t('Make a copy', 'इसकी कॉपी बनाएं')} onPress={() => router.push(`/pandit/list/new?copy=${l.id}`)} />
              </View>
            </View>
          ))}
        </View>
      ) : <Empty art="list" title={t('No lists yet', 'अभी कोई सूची नहीं')} body={t('Pick a puja. Its samagri is already filled in, so you only change what you need.', 'पूजा चुनें। सामग्री पहले से भरी है, जो बदलना हो वही बदलें।')} action={{ label: t('Make a samagri list', 'सामग्री सूची बनाएं'), go: make }} />}</Load>
    </Screen>
  );
}
