import { Redirect } from 'expo-router';
import { CalendarDays, Coins, House, ScrollText, User } from 'lucide-react-native';
import { useEffect } from 'react';
import { useSession } from '@/lib/session';
import { AppTabs } from '@/ui/tabs';

export default function PanditTabs() {
  const { user, mode, set } = useSession();
  useEffect(() => { if (user?.pandit && mode !== 'pandit') set({ mode: 'pandit' }); }, [user, mode, set]);
  if (!user?.pandit) return <Redirect href="/pandit/join" />;
  return <AppTabs items={[
    { name: 'index', en: 'Home', hi: 'होम', icon: House }, { name: 'lists', en: 'My lists', hi: 'मेरी सूची', icon: ScrollText }, { name: 'points', en: 'Points', hi: 'अंक', icon: Coins },
    { name: 'bookings', en: 'Bookings', hi: 'बुकिंग', icon: CalendarDays }, { name: 'account', en: 'Account', hi: 'खाता', icon: User },
  ]} />;
}
