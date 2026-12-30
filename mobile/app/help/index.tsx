import { router } from 'expo-router';
import { MessageCircle, Phone } from 'lucide-react-native';
import { Linking, Pressable, View } from 'react-native';
import { day } from '@/lib/format';
import { useConfig, useGet, useT } from '@/lib/hooks';
import { useSession } from '@/lib/session';
import type { Ticket } from '@/lib/types';
import { Button, Panel, Screen, Section, T, Tag } from '@/ui/kit';

export default function Help() {
  const { t, lang } = useT();
  const token = useSession((s) => s.token);
  const c = useConfig()?.company;
  const q = useGet<Ticket[]>('/tickets', { priv: true });
  const faq: [string, string][] = [
    [t('My order has not come yet', 'मेरा ऑर्डर अभी नहीं आया'), t('Open the order to see its step and delivery time. If the time has passed, call or write to us from there.', 'ऑर्डर खोलकर देखें वह कहाँ है। समय निकल गया हो तो वहीं से हमें लिखें या फोन करें।')],
    [t('Something is broken or missing', 'कुछ टूटा या कम है'), t('Open the order and report it with a photo within 24 hours. If the puja is close, we try to replace it in time.', 'ऑर्डर खोलकर 24 घंटे में फोटो के साथ बताएं। पूजा पास हो तो समय पर बदलने की कोशिश करते हैं।')],
    [t('When does my refund come?', 'रिफ़ंड कब आएगा?'), t('We send it the same day. Your bank takes 5 to 7 days.', 'हम उसी दिन भेजते हैं। बैंक 5 से 7 दिन लेता है।')],
  ];
  return (
    <Screen title={t('Help', 'मदद')}>
      <View className="gap-2">
        {c?.support_phone ? <><Button icon={MessageCircle} label={t('Chat on WhatsApp', 'WhatsApp पर बात करें')} onPress={() => Linking.openURL(`https://wa.me/${c.support_phone!.replace(/\D/g, '')}`)} /><Button v="line" icon={Phone} label={t('Call us', 'फोन करें')} onPress={() => Linking.openURL(`tel:${c.support_phone}`)} /></> : null}
        <Button v={c?.support_phone ? 'soft' : 'main'} label={t('Write to us', 'हमें लिखें')} onPress={() => router.push(token ? '/help/new' : '/login?next=/help/new')} />
      </View>
      {token && q.data?.length ? <Section title={t('Your messages', 'आपके संदेश')}>{q.data.map((x) => (
        <Pressable key={x.id} accessibilityRole="button" onPress={() => router.push(`/help/${x.id}`)} className="gap-1 rounded-lg border border-line bg-paper p-4 active:bg-paan-soft"><T v="strong" numberOfLines={2}>{x.subject}</T><View className="flex-row items-center justify-between"><T v="small">{x.number}, {day(x.created_at, lang)}</T><Tag tone={['resolved', 'closed'].includes(x.status) ? 'plain' : 'warn'} label={['resolved', 'closed'].includes(x.status) ? t('Solved', 'हल हुआ') : t('Open', 'जारी')} /></View></Pressable>))}</Section> : null}
      <Section title={t('Common questions', 'आम सवाल')}><Panel className="gap-4">{faq.map(([a, b]) => <View key={a}><T v="strong">{a}</T><T className="text-ink-mid">{b}</T></View>)}</Panel></Section>
      <Section title={t('Grievance officer', 'शिकायत अधिकारी')}><Panel><T v="strong">{c?.grievance_officer}</T><T>{c?.support_email ?? c?.address}</T><T v="small" className="mt-1">{t('Complaints are acknowledged within 48 hours and settled within one month.', 'शिकायत 48 घंटे में स्वीकार और एक महीने में हल की जाती है।')}</T></Panel></Section>
    </Screen>
  );
}
