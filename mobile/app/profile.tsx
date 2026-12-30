import { router } from 'expo-router';
import { useState } from 'react';
import { api } from '@/lib/api';
import { phone } from '@/lib/format';
import { useRun, useT, useToast } from '@/lib/hooks';
import { useSession } from '@/lib/session';
import type { User } from '@/lib/types';
import { Button, Field, Screen } from '@/ui/kit';

export default function Profile() {
  const { t } = useT();
  const { user, set } = useSession();
  const [name, setName] = useState(user?.name ?? '');
  const { busy, run } = useRun();
  const show = useToast((s) => s.show);
  const save = () => run(async () => { set({ user: await api<User>('/me', { method: 'PATCH', body: { name: name.trim() } }) }); show(t('Name saved', 'नाम सहेजा गया')); router.back(); });
  return (
    <Screen title={t('My name', 'मेरा नाम')} footer={<Button label={t('Save name', 'नाम सहेजें')} disabled={name.trim().length < 2} busy={busy} onPress={save} />}>
      <Field label={t('Name', 'नाम')} value={name} onChangeText={setName} autoComplete="name" />
      <Field label={t('Mobile number', 'मोबाइल नंबर')} value={phone(user?.phone ?? '')} editable={false} hint={t('To change your number, write to us from Help.', 'नंबर बदलने के लिए मदद से हमें लिखें।')} />
    </Screen>
  );
}
