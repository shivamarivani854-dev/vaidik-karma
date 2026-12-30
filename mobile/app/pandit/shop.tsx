import { useEffect } from 'react';
import { Shopfront } from '@/features/shopfront';
import { useSession } from '@/lib/session';

export default function PanditShop() {
  const { user, mode, set } = useSession();
  useEffect(() => { if (user?.pandit && mode !== 'pandit') set({ mode: 'pandit' }); }, [user, mode, set]);
  return <Shopfront back />;
}
