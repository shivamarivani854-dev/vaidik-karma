import { router } from 'expo-router';
import { View } from 'react-native';
import { Guest } from '@/features/guest';
import { isOpen, OrderRow } from '@/features/order';
import { useGet, useT } from '@/lib/hooks';
import { useSession } from '@/lib/session';
import type { OrderCard } from '@/lib/types';
import { Empty, Load, Screen, Section } from '@/ui/kit';

export function OrdersPage({ back = false }: { back?: boolean }) {
  const { t } = useT();
  const { token, mode } = useSession();
  const q = useGet<{ items: OrderCard[] }>('/orders', { priv: true });
  return (
    <Screen title={t('Orders', 'ऑर्डर')} back={back} refresh={{ busy: q.isRefetching, go: q.refetch }}>
      {!token ? <Guest art="thali" title={t('See your orders', 'अपने ऑर्डर देखें')} next="/orders" /> : (
        <Load q={q}>{(d) => {
          const open = d.items.filter((o) => isOpen(o.status));
          const old = d.items.filter((o) => !isOpen(o.status));
          return d.items.length ? <View className="gap-6">{open.length ? <Section title={t('On the way', 'आने वाले')}>{open.map((o) => <OrderRow key={o.id} o={o} />)}</Section> : null}{old.length ? <Section title={t('Before', 'पुराने')}>{old.map((o) => <OrderRow key={o.id} o={o} />)}</Section> : null}</View>
            : <Empty art="thali" title={t('No orders yet', 'अभी कोई ऑर्डर नहीं')} body={t('Your puja orders will show up here.', 'आपके पूजा के ऑर्डर यहाँ दिखेंगे।')} action={{ label: mode === 'pandit' ? t('Open the shop', 'दुकान खोलें') : t('See puja kits', 'पूजा किट देखें'), go: () => router.push(mode === 'pandit' ? '/pandit/shop' : '/puja') }} />;
        }}</Load>
      )}
    </Screen>
  );
}
