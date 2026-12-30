import { useQueryClient } from '@tanstack/react-query';
import { router, useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { View } from 'react-native';
import { DatePick, TimePick } from '@/features/dates';
import { api } from '@/lib/api';
import { istIso } from '@/lib/format';
import { useConfig, useGet, useRun, useT, useToast } from '@/lib/hooks';
import { useSession } from '@/lib/session';
import type { PanditPublic, Puja } from '@/lib/types';
import { Button, Chip, Field, Note, Screen, Section, T } from '@/ui/kit';

export default function Book() {
  const { pandit } = useLocalSearchParams<{ pandit?: string }>();
  const { t, n } = useT();
  const token = useSession((s) => s.token);
  const p = useGet<PanditPublic>(pandit ? `/pandits/${pandit}` : null).data;
  const all = useGet<Puja[]>('/pujas', { stale: 60_000 }).data ?? [];
  const zones = useConfig()?.zones ?? [];
  const [puja, setPuja] = useState<string | null>(null);
  const [day, setDay] = useState<string | null>(null);
  const [time, setTime] = useState<string | null>(null);
  const [area, setArea] = useState<string | null>(null);
  const [note, setNote] = useState('');
  const { busy, run } = useRun();
  const qc = useQueryClient();
  const show = useToast((s) => s.show);
  const send = () => {
    if (!token) return router.push(`/login?next=${encodeURIComponent(pandit ? `/book?pandit=${pandit}` : '/book')}`);
    return run(async () => {
      await api('/leads', { method: 'POST', body: { type: 'booking', puja, pandit_id: pandit, preferred_at: istIso(day!, time ?? '09:00'), area, details: { note } } });
      await qc.invalidateQueries();
      show(t('Request sent. We will call you.', 'अनुरोध भेजा गया। हम फोन करेंगे।'));
      router.replace('/requests');
    });
  };
  const list = p ? p.pujas : all;
  return (
    <Screen title={t('Book a puja', 'पूजा बुक करें')} footer={<Button label={!puja ? t('Choose the puja', 'पूजा चुनें') : !day ? t('Choose the day', 'दिन चुनें') : token ? t('Send request', 'अनुरोध भेजें') : t('Log in and send', 'लॉग इन करके भेजें')} disabled={!puja || !day} busy={busy} onPress={send} />}>
      {p ? <Note>{t(`Your request goes to ${p.name}. We call you within 24 hours.`, `आपका अनुरोध ${p.name} को जाएगा। हम 24 घंटे में फोन करेंगे।`)}</Note> : <T>{t('Tell us what and when. We find a verified Pandit and call you within 24 hours.', 'बताएं कौन सी पूजा और कब। हम सत्यापित पंडित जी खोजकर 24 घंटे में फोन करेंगे।')}</T>}
      <Section title={t('Which puja?', 'कौन सी पूजा?')}><View className="flex-row flex-wrap gap-2">{list.map((x) => <Chip key={x.slug} label={n(x)} on={puja === x.slug} onPress={() => setPuja(x.slug)} />)}</View></Section>
      <Section title={t('When?', 'कब?')}><DatePick value={day} onChange={setDay} from={1} days={90} />{day ? <TimePick value={time} onChange={setTime} /> : null}</Section>
      <Section title={t('Which area?', 'किस इलाके में?')}><View className="flex-row flex-wrap gap-2">{zones.map((z) => <Chip key={z.id} label={n(z)} on={area === z.name_en} onPress={() => setArea(z.name_en)} />)}</View></Section>
      <Field label={t('Anything else? (optional)', 'और कुछ? (ज़रूरी नहीं)')} value={note} onChangeText={setNote} multiline maxLength={500} placeholder={t('Number of guests, muhurat, special wishes', 'मेहमानों की संख्या, मुहूर्त, विशेष इच्छा')} />
    </Screen>
  );
}
