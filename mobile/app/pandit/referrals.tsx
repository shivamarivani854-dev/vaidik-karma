import { ReferralRow } from '@/features/pandit';
import { usePages, useT } from '@/lib/hooks';
import type { Referral } from '@/lib/types';
import { Empty, Load, More, Panel, Screen, T } from '@/ui/kit';

export default function Referrals() {
  const { t } = useT();
  const q = usePages<Referral>('/pandit/referrals', { priv: true });
  return (
    <Screen title={t('Orders from your yajman', 'आपके यजमानों के ऑर्डर')} refresh={{ busy: q.isRefetching, go: q.refetch }}>
      <Load q={q}>{(d) => d.length ? <><Panel className="py-1">{d.map((r, i) => <ReferralRow key={r.number} r={r} last={i === d.length - 1} />)}</Panel><More q={q} /></> : <Empty art="list" title={t('No orders yet', 'अभी कोई ऑर्डर नहीं')} />}</Load>
      <T v="small">{t('To protect the yajman, we show only a first name and area.', 'यजमान की गोपनीयता के लिए केवल पहला नाम और इलाका दिखाते हैं।')}</T>
    </Screen>
  );
}
