import { Camera, House, Package, Store, User } from 'lucide-react-native';
import { AppTabs } from '@/ui/tabs';

export default function CustomerTabs() {
  return <AppTabs items={[
    { name: 'home', en: 'Home', hi: 'होम', icon: House }, { name: 'shop', en: 'Shop', hi: 'दुकान', icon: Store }, { name: 'lists', en: 'My lists', hi: 'मेरी सूची', icon: Camera },
    { name: 'orders', en: 'Orders', hi: 'ऑर्डर', icon: Package }, { name: 'account', en: 'Account', hi: 'खाता', icon: User },
  ]} />;
}
