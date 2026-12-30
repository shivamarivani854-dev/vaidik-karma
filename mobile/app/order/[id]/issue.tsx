import { useQueryClient } from '@tanstack/react-query';
import { router, useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { PhotoPick } from '@/features/photos';
import { api, Picked, toForm } from '@/lib/api';
import { useRun, useT, useToast } from '@/lib/hooks';
import { Button, Choice, Field, Screen, Section } from '@/ui/kit';

export default function Issue() {
  const { id } = useLocalSearchParams<{ id: string }>();
  const { t } = useT();
  const { busy, run } = useRun();
  const qc = useQueryClient();
  const show = useToast((s) => s.show);
  const [type, setType] = useState<string | null>(null);
  const [note, setNote] = useState('');
  const [files, setFiles] = useState<Picked[]>([]);
  const send = () => run(async () => {
    await api(`/orders/${id}/issues`, { method: 'POST', form: await toForm({ type, note }, { 'photos[]': files }) });
    await qc.invalidateQueries();
    show(t('We have your report and will call you.', 'आपकी बात मिल गई, हम फोन करेंगे।'));
    router.back();
  });
  const need = ['damaged', 'wrong'].includes(type ?? '') && !files.length;
  return (
    <Screen title={t('What went wrong?', 'क्या गड़बड़ हुई?')} footer={<Button label={need ? t('Add a photo', 'फोटो जोड़ें') : t('Send report', 'समस्या भेजें')} disabled={!type || need} busy={busy} onPress={send} />}>
      <Section title={t('The problem', 'समस्या')}>
        {([['damaged', 'Broken, wilted or spoiled', 'टूटा, मुरझाया या खराब'], ['missing', 'Something is missing', 'कुछ कम है'], ['wrong', 'I got the wrong item', 'गलत सामग्री आई'], ['late', 'It came too late', 'देर से आया']] as const).map(([k, en, hi]) => <Choice key={k} on={type === k} onPress={() => setType(k)} label={t(en, hi)} />)}
      </Section>
      <Field label={t('Which item, and what happened?', 'कौन सी सामग्री, और क्या हुआ?')} value={note} onChangeText={setNote} multiline maxLength={500} />
      <Section title={t('Photo', 'फोटो')}><PhotoPick files={files} onChange={setFiles} /></Section>
    </Screen>
  );
}
