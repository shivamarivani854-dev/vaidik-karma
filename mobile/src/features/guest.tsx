import { router } from 'expo-router';
import { useT } from '@/lib/hooks';
import { Empty } from '@/ui/kit';

export function Guest({ art, title, next }: { art: string; title: string; next: string }) {
  const { t } = useT();
  return <Empty art={art} title={title} body={t('Log in with your mobile number.', 'अपने मोबाइल नंबर से लॉग इन करें।')} action={{ label: t('Log in', 'लॉग इन करें'), go: () => router.push(`/login?next=${encodeURIComponent(next)}`) }} />;
}
