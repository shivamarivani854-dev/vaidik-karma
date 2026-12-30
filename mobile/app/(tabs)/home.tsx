import { useQueryClient } from '@tanstack/react-query';
import { router } from 'expo-router';
import { Bell, ChevronRight, Search } from 'lucide-react-native';
import { useState } from 'react';
import { Pressable, ScrollView, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { isOpen, useStatus } from '@/features/order';
import { CartButton } from '@/features/shop';
import { day, dayParts, mid, slot } from '@/lib/format';
import { useGet, useT } from '@/lib/hooks';
import { useSession } from '@/lib/session';
import type { Address, Home, Notice, OrderCard } from '@/lib/types';
import { colors } from '@/theme/tokens';
import { Art } from '@/ui/art';
import { Load, Screen, Section, T } from '@/ui/kit';
import { Thread } from '@/ui/thread';

function Header() {
  const { t, n } = useT();
  const { top } = useSafeAreaInsets();
  const address = useGet<Address[]>('/addresses', { priv: true }).data?.[0];
  const unread = useGet<{ unread: number; items: Notice[] }>('/notifications', { priv: true }).data?.unread ?? 0;
  return (
    <View>
      <View className="bg-paan px-4 pb-4" style={{ paddingTop: top + 8 }}>
        <View className="w-full max-w-[608px] gap-3 self-center">
          <View className="flex-row items-center">
            <View className="flex-1"><T v="title" className="text-[25px] text-white">{t('Vaidik Karma', 'वैदिक कर्म')}</T>
              <T className="text-[14px] leading-[20px] text-white" numberOfLines={1}>{address?.zone ? t(`Delivering to ${n(address.zone)}`, `डिलीवरी: ${n(address.zone)}`) : t('Delivering in Lucknow', 'लखनऊ में डिलीवरी')}</T></View>
            <Pressable accessibilityRole="button" accessibilityLabel={t(`Notifications, ${unread} new`, `सूचनाएं, ${unread} नई`)} onPress={() => router.push('/notifications')} className="h-12 w-12 items-center justify-center active:opacity-60">
              <Bell size={24} color={colors.paper} />{unread ? <View className="absolute right-2 top-2 h-3 w-3 rounded-full bg-haldi" /> : null}
            </Pressable>
            <CartButton />
          </View>
          <Pressable accessibilityRole="search" accessibilityLabel={t('Search samagri', 'सामग्री खोजें')} onPress={() => router.push('/search')} className="min-h-[48px] flex-row items-center gap-3 rounded-lg bg-paper px-3.5">
            <Search size={20} color={colors.ink.mid} /><T className="text-ink-mid">{t('Search ghee, roli, नारियल', 'घी, roli, नारियल खोजें')}</T>
          </Pressable>
        </View>
      </View>
      <Thread />
    </View>
  );
}

export default function HomeScreen() {
  const { t, n, lang } = useT();
  const q = useGet<Home>('/home', { stale: 60_000 });
  const token = useSession((s) => s.token);
  const open = useGet<{ items: OrderCard[] }>('/orders', { priv: true }).data?.items.find((o) => isOpen(o.status));
  const status = useStatus();
  const qc = useQueryClient();
  const [busy, setBusy] = useState(false);
  return (
    <Screen header={<Header />} refresh={{ busy, go: async () => { setBusy(true); await qc.invalidateQueries(); setBusy(false); } }}>
      {token && open ? (
        <Pressable accessibilityRole="button" onPress={() => router.push(`/order/${open.id}`)} className="overflow-hidden rounded-lg border border-line bg-paper active:bg-paan-soft">
          <View className="flex-row items-center gap-3 p-3.5">
            <Art name={open.puja?.art ?? open.arts[0]} size={42} />
            <View className="flex-1"><T v="strong">{open.puja ? n(open.puja) : t('Your order', 'आपका ऑर्डर')}: {status(open.status).text}</T><T v="small">{t('Arrives', 'पहुँचेगा')} {mid(day(open.slot_starts_at, lang))}, {slot(open.slot_starts_at, open.slot_ends_at, lang)}</T></View>
            <ChevronRight size={22} color={colors.paan.DEFAULT} />
          </View>
          <Thread size={4} />
        </Pressable>
      ) : null}
      <Load q={q}>
        {(d) => (
          <View className="gap-7">
            <Section title={t('Which puja is it?', 'कौन सी पूजा है?')} action={{ label: t('See all', 'सभी देखें'), go: () => router.push('/puja') }}>
              <View className="flex-row flex-wrap" style={{ gap: 10 }}>
                {d.pujas.slice(0, 9).map((p) => (
                  <Pressable key={p.slug} accessibilityRole="button" onPress={() => router.push(`/puja/${p.slug}`)} style={{ flexBasis: '30%', flexGrow: 1 }} className="min-h-[124px] items-center gap-1.5 rounded-lg border border-line bg-paper px-1.5 pb-2 pt-3 active:bg-paan-soft">
                    <Art name={p.art} size={50} /><T className="text-center font-display text-[15px] leading-[22px]">{n(p)}</T>
                  </Pressable>
                ))}
              </View>
            </Section>

            {d.banners.map((b) => (
              <Pressable key={b.id} accessibilityRole="button" onPress={() => b.target && router.push(b.target as never)} className="flex-row items-center gap-4 rounded-lg bg-haldi p-4 active:bg-[#DDA00F]">
                <View className="flex-1 gap-1"><T v="title">{n(b, 'title')}</T><T>{n(b, 'body')}</T></View>
                <Art name={b.art} size={76} />
              </Pressable>
            ))}

            <Section title={t('Pandit ji and guidance', 'पंडित जी और मार्गदर्शन')}>
              <View className="rounded-lg border border-line bg-paper px-4">
                {([['idol', t('Find a Pandit', 'पंडित जी खोजें'), t('Verified, near your area', 'सत्यापित, आपके इलाके में'), '/pandits'], ['havan', t('Book a puja', 'पूजा बुक करें'), t('Tell us the date and we call you', 'तारीख बताएं, हम फोन करेंगे'), '/book'], ['book', t('Free services', 'निःशुल्क सेवाएं'), t('Lagn Vichar, Dosh Nivaran, Kundali', 'लग्न विचार, दोष निवारण, कुंडली'), '/services']] as const).map(([art, a, b, to], i) => (
                  <Pressable key={to} accessibilityRole="button" onPress={() => router.push(to)} className={`min-h-[68px] flex-row items-center gap-3 py-3 active:opacity-60 ${i < 2 ? 'border-b border-line' : ''}`}>
                    <Art name={art} size={42} /><View className="flex-1"><T v="strong">{a}</T><T v="small">{b}</T></View><ChevronRight size={20} color={colors.ink.faint} />
                  </Pressable>
                ))}
              </View>
            </Section>

            {d.festivals.length ? (
              <Section title={t('Coming up', 'आने वाले पर्व')}>
                <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: 10 }}>
                  {d.festivals.map((f) => {
                    const p = dayParts(f.date, lang);
                    return (
                      <Pressable key={f.date} accessibilityRole={f.puja ? 'button' : undefined} disabled={!f.puja} onPress={() => router.push(`/puja/${f.puja}`)} className="w-[132px] overflow-hidden rounded border border-line bg-paper">
                        <View className="items-center bg-kumkum py-0.5"><T className="font-semi text-[14px] leading-[20px] text-white">{p.month}</T></View>
                        <View className="items-center px-2 pb-3 pt-1"><T className="font-bold text-[30px] leading-[42px]">{p.num}</T><T v="small">{p.day}</T><T className="mt-1 text-center font-display text-[16px] leading-[23px]">{n(f)}</T></View>
                      </Pressable>
                    );
                  })}
                </ScrollView>
              </Section>
            ) : null}

            <Section title={t('For the daily mandir', 'रोज़ के मंदिर के लिए')}>
              <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: 10 }}>
                {d.categories.map((c) => (
                  <Pressable key={c.slug} accessibilityRole="button" onPress={() => router.push(`/shop?category=${c.slug}`)} className="w-[112px] items-center gap-1.5 active:opacity-60">
                    <View className="h-[84px] w-full items-center justify-center rounded-lg bg-paan-soft"><Art name={c.art} size={54} /></View><T v="small" className="text-center font-medium text-ink">{n(c)}</T>
                  </Pressable>
                ))}
              </ScrollView>
            </Section>
          </View>
        )}
      </Load>
    </Screen>
  );
}
