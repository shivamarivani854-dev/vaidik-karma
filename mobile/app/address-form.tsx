import { useQueryClient } from '@tanstack/react-query';
import * as Location from 'expo-location';
import { router, useLocalSearchParams } from 'expo-router';
import { LocateFixed } from 'lucide-react-native';
import { useEffect, useState } from 'react';
import { View } from 'react-native';
import { api } from '@/lib/api';
import { useGet, useRun, useT, useToast } from '@/lib/hooks';
import { useSession } from '@/lib/session';
import type { Address, Zone } from '@/lib/types';
import { Button, Chip, Field, Note, Screen, Toggle } from '@/ui/kit';

const BLANK = { label: 'Home', contact_name: '', contact_phone: '', house: '', street_area: '', landmark: '', pincode: '', lat: null as number | null, lng: null as number | null, is_default: false };

export default function AddressForm() {
  const { id } = useLocalSearchParams<{ id?: string }>();
  const { t, n } = useT();
  const user = useSession((s) => s.user);
  const old = useGet<Address[]>('/addresses', { priv: true }).data?.find((a) => a.id === id);
  const [f, setF] = useState({ ...BLANK, contact_name: user?.name ?? '', contact_phone: user?.phone.slice(-10) ?? '' });
  const [zone, setZone] = useState<Zone | null | undefined>();
  const [tried, setTried] = useState(false);
  const { busy, run } = useRun();
  const find = useRun();
  const show = useToast((s) => s.show);
  const qc = useQueryClient();
  const put = (p: Partial<typeof f>) => setF((x) => ({ ...x, ...p }));

  useEffect(() => { if (old) setF({ ...BLANK, ...old, contact_phone: old.contact_phone.slice(-10) }); }, [old]);
  useEffect(() => {
    if (f.pincode.length !== 6) return setZone(undefined);
    api<{ zone: Zone | null }>('/serviceability', { method: 'POST', body: { pincode: f.pincode, lat: f.lat, lng: f.lng } }).then((r) => setZone(r.zone)).catch(() => setZone(undefined));
  }, [f.pincode, f.lat, f.lng]);

  const locate = () => find.run(async () => {
    const p = await Location.requestForegroundPermissionsAsync();
    if (!p.granted) return show(t('Location is off. You can still type the address.', 'लोकेशन बंद है। पता लिखकर भी दे सकते हैं।'), true);
    const { coords } = await Location.getCurrentPositionAsync({ accuracy: Location.Accuracy.High });
    put({ lat: coords.latitude, lng: coords.longitude });
    const [g] = await Location.reverseGeocodeAsync(coords).catch(() => []);
    if (g) put({ pincode: f.pincode || (g.postalCode ?? ''), street_area: f.street_area || [g.street, g.district].filter(Boolean).join(', ') });
  }, () => { show(t('We could not find your location. Type the address instead.', 'लोकेशन नहीं मिली। पता लिख दें।'), true); return true; });

  const bad = (k: 'contact_name' | 'house' | 'street_area' | 'landmark') => (tried && !f[k].trim() ? t('Fill this in', 'यह भरें') : null);
  const ok = f.contact_name.trim() && f.house.trim() && f.street_area.trim() && f.landmark.trim() && f.pincode.length === 6 && f.contact_phone.length === 10;
  const save = () => {
    setTried(true);
    if (!ok) return show(t('Some details are missing.', 'कुछ जानकारी बाकी है।'), true);
    return run(async () => { await api(id ? `/addresses/${id}` : '/addresses', { method: id ? 'PATCH' : 'POST', body: f }); await qc.invalidateQueries(); router.back(); });
  };
  return (
    <Screen title={id ? t('Edit address', 'पता बदलें') : t('New address', 'नया पता')} footer={<Button label={t('Save address', 'पता सहेजें')} busy={busy} onPress={save} />}>
      <Button v="soft" icon={LocateFixed} busy={find.busy} label={f.lat ? t('Location saved, update it', 'लोकेशन मिली, फिर से लें') : t('I am here now, use my location', 'मैं यहीं हूँ, मेरी लोकेशन लें')} onPress={locate} />
      <Field label={t('PIN code', 'पिन कोड')} value={f.pincode} keyboardType="number-pad" maxLength={6} onChangeText={(v) => put({ pincode: v.replace(/\D/g, '') })} error={tried && f.pincode.length !== 6 ? t('Enter 6 digits', '6 अंक डालें') : null} />
      {zone ? <Note>{t(`We deliver here: ${n(zone)}.`, `यहाँ डिलीवरी है: ${n(zone)}।`)}</Note> : zone === null ? <Note tone="warn">{t('We do not deliver to this PIN code yet. You can still save it.', 'इस पिन कोड पर अभी डिलीवरी नहीं है। पता फिर भी सहेज सकते हैं।')}</Note> : null}
      <Field label={t('House, flat or hall', 'मकान, फ्लैट या हॉल')} value={f.house} onChangeText={(house) => put({ house })} error={bad('house')} />
      <Field label={t('Street and area', 'गली और मोहल्ला')} value={f.street_area} onChangeText={(street_area) => put({ street_area })} error={bad('street_area')} />
      <Field label={t('Landmark', 'पहचान का स्थान')} value={f.landmark} onChangeText={(landmark) => put({ landmark })} placeholder={t('Near the Hanuman Mandir', 'हनुमान मंदिर के पास')} error={bad('landmark')} hint={t('This helps the rider most.', 'राइडर को इससे सबसे ज़्यादा मदद मिलती है।')} />
      <Field label={t('Who will receive it?', 'कौन लेगा?')} value={f.contact_name} onChangeText={(contact_name) => put({ contact_name })} error={bad('contact_name')} />
      <Field label={t('Their mobile number', 'उनका मोबाइल नंबर')} value={f.contact_phone} keyboardType="phone-pad" maxLength={10} onChangeText={(v) => put({ contact_phone: v.replace(/\D/g, '') })} error={tried && f.contact_phone.length !== 10 ? t('Enter 10 digits', '10 अंक डालें') : null} />
      <View className="flex-row flex-wrap gap-2">{([['Home', 'घर'], ['Temple', 'मंदिर'], ['Hall', 'हॉल'], ['Work', 'दफ़्तर']] as const).map(([en, hi]) => <Chip key={en} label={t(en, hi)} on={f.label === en} onPress={() => put({ label: en })} />)}</View>
      <Toggle label={t('Use as my main address', 'इसे मुख्य पता बनाएं')} on={f.is_default} onPress={() => put({ is_default: !f.is_default })} />
    </Screen>
  );
}
