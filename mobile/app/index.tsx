import { Redirect } from 'expo-router';
import { useSession } from '@/lib/session';

export default function Index() {
  const { welcomed, mode, user } = useSession();
  if (!welcomed) return <Redirect href="/welcome" />;
  return <Redirect href={mode === 'pandit' && user?.pandit ? '/pandit' : '/home'} />;
}
