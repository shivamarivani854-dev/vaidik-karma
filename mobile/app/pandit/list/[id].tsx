import { useQueryClient } from '@tanstack/react-query';
import * as Clipboard from 'expo-clipboard';
import { router, useLocalSearchParams } from 'expo-router';
import { Copy, Pencil, Share2 } from 'lucide-react-native';
import { View } from 'react-native';
import { lineTotal, Parcha, ParchaRow, variantOf } from '@/features/parcha';
import { shareText, whatsapp } from '@/features/share';
import { api } from '@/lib/api';
import { money, when } from '@/lib/format';
import { useGet, useRun, useT, useToast } from '@/lib/hooks';
import type { OwnList } from '@/lib/types';
import { Button, LinkText, Load, Note, Panel, Screen, T } from '@/ui/kit';

export default function ListPage() {
  const { id } = useLocalSearchParams<{ id: string }>();
  const { t, n, lang } = useT();
  const q = useGet<OwnList>(`/pandit/lists/${id}`, { priv: true });
  const show = useToast((s) => s.show);
  const { run } = useRun();
  const qc = useQueryClient();
  const text = (l: OwnList) => t(`${l.title}\n${l.items.length} items for the puja. Check the list and order it to your home, with my discount:\n${l.url}`, `${l.title}\nपूजा की ${l.items.length} सामग्री। सूची देखें और मेरी छूट के साथ घर मंगाएं:\n${l.url}`);
  const close = () => run(async () => { await api(`/pandit/lists/${id}`, { method: 'DELETE' }); await qc.invalidateQueries(); show(t('List closed. The link no longer takes orders.', 'सूची बंद हुई। लिंक से अब ऑर्डर नहीं होंगे।')); });
  return (
    <Screen title={q.data?.title ?? ''} footer={q.data?.open ? <Button icon={Share2} label={t('Send on WhatsApp', 'WhatsApp पर भेजें')} onPress={() => whatsapp(text(q.data!))} /> : undefined}>
      <Load q={q}>{(l) => (
        <View className="gap-5">
          {l.open ? (
            <Panel className="gap-2"><T v="strong">{t('Link for your yajman', 'यजमान के लिए लिंक')}</T><T selectable className="text-paan">{l.url}</T>
              <View className="flex-row gap-2"><Button small v="soft" className="flex-1" icon={Copy} label={t('Copy link', 'लिंक कॉपी करें')} onPress={async () => { await Clipboard.setStringAsync(l.url); show(t('Link copied', 'लिंक कॉपी हुआ')); }} /><Button small v="soft" className="flex-1" icon={Share2} label={t('Other apps', 'दूसरे ऐप')} onPress={() => shareText(text(l))} /></View></Panel>
          ) : <Note tone="warn">{t('This list is closed.', 'यह सूची बंद है।')}</Note>}
          <View className="flex-row gap-3">{([[l.views, t('times opened', 'बार खोली')], [l.orders, t('orders', 'ऑर्डर')], [money(l.items.reduce((s, i) => s + lineTotal(i), 0)), t('price today', 'आज का दाम')]] as const).map(([a, b]) => <View key={b} className="flex-1 rounded-lg bg-haldi-soft p-3"><T v="price" className="text-[20px]">{a}</T><T v="small">{b}</T></View>)}</View>
          <Parcha title={l.puja ? n(l.puja) : l.title} sub={l.puja_at ? when(l.puja_at, lang) : undefined}>{l.items.map((i) => <ParchaRow key={i.variant_id} art={i.product.art} image={i.product.image} name={n(i.product)} sub={`${n(variantOf(i), 'label')} × ${i.qty}`} right={<T>{money(lineTotal(i))}</T>} />)}</Parcha>
          {l.note ? <T>{l.note}</T> : null}
          {l.open ? <View><Button v="line" icon={Pencil} label={t('Change this list', 'सूची बदलें')} onPress={() => router.push(`/pandit/list/new?id=${id}`)} /><LinkText className="self-center" label={t('Close this list', 'सूची बंद करें')} onPress={close} /></View> : null}
        </View>)}</Load>
    </Screen>
  );
}
