import { router } from 'expo-router';
import { Bell, CalendarDays, QrCode, ScrollText, ShoppingBag } from 'lucide-react-native';
import { Pressable, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { ReferralRow, StatusNote, TIER } from '@/features/pandit';
import { day, percent } from '@/lib/format';
import { useGet, useT } from '@/lib/hooks';
import { useSession } from '@/lib/session';
import type { Dashboard, Notice } from '@/lib/types';
import { colors } from '@/theme/tokens';
import { Art } from '@/ui/art';
import { Button, Load, Note, Panel, Screen, Section, T } from '@/ui/kit';
import { Thread } from '@/ui/thread';

export default function PanditHome() {
  const { t, lang } = useT();
  const { top } = useSafeAreaInsets();
  const me = useSession((s) => s.user?.pandit);
  const q = useGet<Dashboard>('/pandit/dashboard', { priv: true });
  const unread = useGet<{ unread: number; items: Notice[] }>('/notifications', { priv: true }).data?.unread ?? 0;
  const w = q.data?.pandit.wallet;
  const quick = (I: typeof Bell, label: string, to: string, count = 0) => (
    <Pressable accessibilityRole="button" accessibilityLabel={count ? `${label}, ${count}` : label} onPress={() => router.push(to as never)} className="min-h-[88px] flex-1 items-center justify-center gap-1.5 rounded-lg border border-line bg-paper px-1 py-3 active:bg-haldi-soft">
      <I size={26} color={colors.paan.DEFAULT} /><T className="text-center font-semi text-[14px] leading-[20px]">{label}</T>
      {count ? <View className="absolute right-2 top-2 h-6 min-w-[24px] items-center justify-center rounded-full bg-kumkum px-1.5"><T className="font-bold text-[13px] leading-[18px] text-white">{count}</T></View> : null}
    </Pressable>
  );
  const header = (
    <View>
      <View className="bg-haldi px-4 pb-5" style={{ paddingTop: top + 8 }}>
        <View className="w-full max-w-[608px] self-center">
          <View className="flex-row items-center"><View className="flex-1"><T>{t('Pranam', 'प्रणाम')}</T><T v="title" className="text-[25px] leading-[35px]">{me?.name}</T></View>
            <Pressable accessibilityRole="button" accessibilityLabel={t(`Notifications, ${unread} new`, `सूचनाएं, ${unread} नई`)} onPress={() => router.push('/notifications')} className="h-12 w-12 items-center justify-center"><Bell size={24} color={colors.ink.DEFAULT} />{unread ? <View className="absolute right-2 top-2 h-3 w-3 rounded-full bg-kumkum" /> : null}</Pressable></View>
          <Pressable accessibilityRole="button" onPress={() => router.push('/pandit/points')} className="mt-3 flex-row items-end justify-between active:opacity-70">
            <View><T className="font-bold text-[46px] leading-[58px]">{w?.available ?? me?.wallet.available ?? 0}</T><T>{t('points to spend', 'अंक खर्च के लिए')}</T></View>
            <View className="items-end"><T className="font-bold text-[22px] leading-[31px]">{(w?.pending ?? 0) + (w?.held ?? 0)}</T><T>{t('on the way', 'आने वाले')}</T></View>
          </Pressable>
        </View>
      </View>
      <Thread />
    </View>
  );
  return (
    <Screen header={header} refresh={{ busy: q.isRefetching, go: q.refetch }}>
      <Button icon={ScrollText} label={t('Make a samagri list', 'सामग्री सूची बनाएं')} onPress={() => router.push('/pandit/list/new')} />
      <View className="flex-row gap-3">{quick(QrCode, t('My code', 'मेरा कोड'), '/pandit/code')}{quick(CalendarDays, t('Requests', 'अनुरोध'), '/pandit/bookings', q.data?.new_bookings)}{quick(ShoppingBag, t('Spend points', 'अंक खर्च करें'), '/pandit/shop')}</View>
      <Load q={q}>
        {(d) => (
          <View className="gap-6">
            <StatusNote p={d.pandit} />
            {d.expiring ? <Note tone="warn" action={{ label: t('Spend them', 'खर्च करें'), go: () => router.push('/pandit/shop') }}>{t(`${d.expiring.points} points expire from ${day(d.expiring.at, lang)}.`, `${d.expiring.points} अंक ${day(d.expiring.at, lang)} से समाप्त होंगे।`)}</Note> : null}
            <Panel className="gap-2">
              <View className="flex-row items-baseline justify-between gap-3"><T v="title">{t(`${TIER[d.pandit.tier][0]} level`, `${TIER[d.pandit.tier][1]} स्तर`)}</T><T v="strong">{t(`${percent(d.rate_bp)} points per order`, `हर ऑर्डर पर ${percent(d.rate_bp)} अंक`)}</T></View>
              {d.next_tier ? (
                <>
                  <View className="h-3 overflow-hidden rounded-full bg-paan-soft" accessibilityLabel={t(`${d.orders_90_days} of ${d.next_tier.need} orders`, `${d.next_tier.need} में से ${d.orders_90_days} ऑर्डर`)}><View className="h-3 rounded-full bg-paan" style={{ width: `${Math.min(100, (d.orders_90_days / d.next_tier.need) * 100)}%` }} /></View>
                  <T>{t(`${d.orders_90_days} of ${d.next_tier.need} delivered orders in 90 days. ${TIER[d.next_tier.tier as 'gold'][0]} earns ${percent(d.next_tier.rate_bp)}.`, `90 दिन में ${d.next_tier.need} में से ${d.orders_90_days} ऑर्डर पहुँचे। ${TIER[d.next_tier.tier as 'gold'][1]} पर ${percent(d.next_tier.rate_bp)} मिलता है।`)}</T>
                </>
              ) : <T>{t('You are at the highest level.', 'आप सबसे ऊँचे स्तर पर हैं।')}</T>}
            </Panel>
            <Section title={t('Orders from your yajman', 'आपके यजमानों के ऑर्डर')} action={d.recent.length ? { label: t('See all', 'सभी देखें'), go: () => router.push('/pandit/referrals') } : undefined}>
              {d.recent.length ? <Panel className="py-1">{d.recent.map((r, i) => <ReferralRow key={r.number} r={r} last={i === d.recent.length - 1} />)}</Panel>
                : <Panel className="items-center gap-2 py-8"><Art name="list" size={64} /><T className="text-center">{t('Send your first list on WhatsApp. When a yajman orders from it, you see it here.', 'पहली सूची WhatsApp पर भेजें। यजमान ऑर्डर करेंगे तो यहाँ दिखेगा।')}</T></Panel>}
            </Section>
          </View>
        )}
      </Load>
    </Screen>
  );
}
