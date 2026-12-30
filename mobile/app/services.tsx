import { useQueryClient } from '@tanstack/react-query';
import { router } from 'expo-router';
import { useState } from 'react';
import { View } from 'react-native';
import { api } from '@/lib/api';
import { useConfig, useRun, useT, useToast } from '@/lib/hooks';
import { useSession } from '@/lib/session';
import { Button, Choice, Field, Note, Screen, Section, T } from '@/ui/kit';

const mask = (v: string, parts: number[], sep: string) => { const d = v.replace(/\D/g, ''); const out: string[] = []; let i = 0; for (const p of parts) { if (i < d.length) out.push(d.slice(i, i + p)); i += p; } return out.join(sep); };

export default function Services() {
  const { t } = useT();
  const token = useSession((s) => s.token);
  const limit = useConfig()?.rules.free_service_limit ?? 2;
  const [type, setType] = useState<string | null>(null);
  const [f, setF] = useState({ name: '', birth_date: '', birth_time: '', birth_place: '', gotra: '', note: '' });
  const [err, setErr] = useState<string | null>(null);
  const { busy, run } = useRun();
  const qc = useQueryClient();
  const show = useToast((s) => s.show);
  const put = (p: Partial<typeof f>) => setF((x) => ({ ...x, ...p }));
  const birth = type === 'kundali' || type === 'lagn';
  const [d, m, y] = f.birth_date.split('/').map(Number);
  const dateOk = f.birth_date.length === 10 && y > 1900 && new Date(Date.UTC(y, m - 1, d)).getUTCDate() === d && m <= 12;
  const ready = type && f.name.trim() && (!birth || (dateOk && f.birth_place.trim()));
  const send = () => {
    if (!token) return router.push('/login?next=/services');
    return run(async () => {
      await api('/leads', { method: 'POST', body: { type, details: { ...f, birth_date: birth ? `${y}-${String(m).padStart(2, '0')}-${String(d).padStart(2, '0')}` : undefined } } });
      await qc.invalidateQueries();
      show(t('Request sent. We will call within 24 hours.', 'अनुरोध भेजा गया। 24 घंटे में फोन करेंगे।'));
      router.replace('/requests');
    }, (e) => { if (e.code === 'FREE_LIMIT') { setErr(e.message); return true; } });
  };
  return (
    <Screen title={t('Free services', 'निःशुल्क सेवाएं')} footer={type ? <Button label={token ? t('Ask for a call', 'फोन के लिए अनुरोध करें') : t('Log in and ask', 'लॉग इन करके अनुरोध करें')} disabled={!ready} busy={busy} onPress={send} /> : undefined}>
      <T>{t(`A jyotishi calls you within 24 hours. You can ask ${limit} times in 30 days.`, `ज्योतिषी 24 घंटे में फोन करेंगे। 30 दिन में ${limit} बार पूछ सकते हैं।`)}</T>
      {err ? <Note tone="bad">{err}</Note> : null}
      <View className="gap-2">
        <Choice on={type === 'lagn'} onPress={() => setType('lagn')} label={t('Lagn Vichar', 'लग्न विचार')} sub={t('A good time for a wedding or a new start', 'विवाह या नए काम का शुभ समय')} />
        <Choice on={type === 'dosh'} onPress={() => setType('dosh')} label={t('Dosh Nivaran', 'दोष निवारण')} sub={t('Which puja tradition suggests', 'परंपरा के अनुसार कौन सी पूजा')} />
        <Choice on={type === 'kundali'} onPress={() => setType('kundali')} label={t('Kundali', 'कुंडली')} sub={t('A birth chart, explained on the call', 'जन्म कुंडली, फोन पर समझाई जाएगी')} />
      </View>
      {type ? (
        <Section title={t('Details', 'विवरण')}>
          <Field label={t('Name', 'नाम')} value={f.name} onChangeText={(name) => put({ name })} />
          {birth ? <>
            <Field label={t('Date of birth', 'जन्म तिथि')} value={f.birth_date} keyboardType="number-pad" maxLength={10} placeholder="DD/MM/YYYY" onChangeText={(v) => put({ birth_date: mask(v, [2, 2, 4], '/') })} error={f.birth_date.length === 10 && !dateOk ? t('Check this date', 'तारीख जाँचें') : null} />
            <Field label={t('Time of birth, if you know it', 'जन्म का समय, यदि पता हो')} value={f.birth_time} placeholder="06:42" keyboardType="number-pad" maxLength={5} onChangeText={(v) => put({ birth_time: mask(v, [2, 2], ':') })} hint={t('24-hour clock', '24 घंटे की घड़ी')} />
            <Field label={t('Place of birth', 'जन्म स्थान')} value={f.birth_place} onChangeText={(birth_place) => put({ birth_place })} />
          </> : null}
          <Field label={t('Gotra (optional)', 'गोत्र (ज़रूरी नहीं)')} value={f.gotra} onChangeText={(gotra) => put({ gotra })} />
          <Field label={t('Your question', 'आपका प्रश्न')} value={f.note} onChangeText={(note) => put({ note })} multiline maxLength={500} />
          <T v="small">{t('Birth details are locked, seen only by the jyotishi, and deleted after 12 months. This is traditional guidance and promises no result.', 'जन्म विवरण सुरक्षित रहता है, केवल ज्योतिषी देखते हैं और 12 महीने बाद हट जाता है। यह पारंपरिक मार्गदर्शन है, किसी परिणाम का वादा नहीं।')}</T>
        </Section>
      ) : null}
    </Screen>
  );
}
