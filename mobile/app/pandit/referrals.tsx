import { ReferralRow } from '@/features/pandit';
import { useGet, useT } from '@/lib/hooks';
import type { Referral } from '@/lib/types';
import { Empty, Load, Panel, Screen, T } from '@/ui/kit';

export default function Referrals() {
  const { t } = useT();
  const q = useGet<{ items: Referral[] }>('/pandit/referrals', { priv: true });
  return (
    <Screen title={t('Orders from your yajman', 'आपके यजमानों के ऑर्डर')} refresh={{ busy: q.isRefetching, go: q.refetch }}>
      <Load q={q}>{(d) => d.items.length ? <Panel className="py-1">{d.items.map((r, i) => <ReferralRow key={r.number} r={r} last={i === d.items.length - 1} />)}</Panel> : <Empty art="list" title={t('No orders yet', 'अभी कोई ऑर्डर नहीं')} />}</Load>
      <T v="small">{t('To protect the yajman, we show only a first name and area.', 'यजमान की गोपनीयता के लिए केवल पहला नाम और इलाका दिखाते हैं।')}</T>
    </Screen>
  );
}
