import { useQueryClient } from '@tanstack/react-query';
import { router } from 'expo-router';
import { useEffect } from 'react';
import { Pressable, View } from 'react-native';
import { api } from '@/lib/api';
import { Guest } from '@/features/guest';
import { when } from '@/lib/format';
import { useGet, useT } from '@/lib/hooks';
import { useSession } from '@/lib/session';
import type { Notice } from '@/lib/types';
import { Empty, Load, Screen, T } from '@/ui/kit';

export default function Notifications() {
  const { t, n, lang } = useT();
  const { token, mode, user, set } = useSession();
  const q = useGet<{ unread: number; items: Notice[] }>('/notifications', { priv: true });
  const qc = useQueryClient();
  useEffect(() => () => { if (useSession.getState().token) api('/notifications/read', { method: 'POST' }).then(() => qc.invalidateQueries({ queryKey: ['/notifications'] })).catch(() => {}); }, [qc]);
  const open = (x: Notice) => {
    if (!x.target) return;
    // A message about Pandit work opens in Pandit mode, and the other way round.
    const want = x.target.startsWith('/pandit') && !x.target.startsWith('/pandits') ? 'pandit' : 'customer';
    if (want !== mode && (want === 'customer' || user?.pandit)) set({ mode: want });
    router.push(x.target as never);
  };
  return (
    <Screen title={t('Notifications', 'सूचनाएं')}>
      {!token ? <Guest art="bell" title={t('See your notifications', 'अपनी सूचनाएं देखें')} next="/notifications" /> : <Load q={q}>{(d) => d.items.length ? (
        <View className="overflow-hidden rounded-lg border border-line bg-paper">{d.items.map((x) => (
          <Pressable key={x.id} accessibilityRole="button" onPress={() => open(x)} className={`border-b border-line p-4 active:bg-paan-soft ${x.read ? '' : 'border-l-4 border-l-kumkum bg-paan-wash'}`}><T v="strong">{n(x, 'title')}</T><T>{n(x, 'body')}</T><T v="small">{when(x.at, lang)}</T></Pressable>
        ))}</View>
      ) : <Empty art="bell" title={t('Nothing new', 'कुछ नया नहीं')} body={t('Order and quote updates will show up here.', 'ऑर्डर और दाम की सूचना यहाँ दिखेगी।')} />}</Load>}
    </Screen>
  );
}
