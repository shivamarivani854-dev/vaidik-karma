import { useLocalSearchParams } from 'expo-router';
import { Shopfront } from '@/features/shopfront';

export default function Shop() {
  const { category } = useLocalSearchParams<{ category?: string }>();
  return <Shopfront start={category} />;
}
