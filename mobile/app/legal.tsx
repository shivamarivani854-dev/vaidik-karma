import { View } from 'react-native';
import { useConfig, useT } from '@/lib/hooks';
import { Note, Panel, Screen, Section, T } from '@/ui/kit';

export default function Legal() {
  const { t } = useT();
  const c = useConfig()?.company;
  const missing = t('To be added', 'जोड़ा जाना बाकी');
  const row = (a: string, b?: string | null) => <View key={a} className="border-b border-line py-2"><T v="small">{a}</T><T>{b || missing}</T></View>;
  return (
    <Screen title={t('Terms and company details', 'नियम और कंपनी की जानकारी')}>
      <Note tone="warn">{t('Draft summary. A lawyer must approve the full terms and privacy notice before launch.', 'यह प्रारूप है। शुरू करने से पहले पूरे नियम और गोपनीयता सूचना वकील से स्वीकृत करानी होगी।')}</Note>
      <Section title={t('In short', 'संक्षेप में')}>
        <Panel className="gap-2">
          <T>{t('You can cancel free until packing starts.', 'पैकिंग शुरू होने तक मुफ़्त में रद्द कर सकते हैं।')}</T>
          <T>{t('Puja items cannot be returned. Damaged, wrong or missing items are replaced or refunded if you tell us within 24 hours.', 'पूजा सामग्री वापस नहीं होती। टूटी, गलत या कम सामग्री 24 घंटे में बताने पर बदली या पैसे लौटाए जाते हैं।')}</T>
          <T>{t('Pandits earn points on orders they refer. Points are spent in this app, expire after 12 months and are never paid as cash.', 'पंडित जी को उनके भेजे ऑर्डर पर अंक मिलते हैं। अंक इसी ऐप में खर्च होते हैं, 12 महीने में समाप्त होते हैं और नकद नहीं मिलते।')}</T>
          <T>{t('Lagn Vichar, Dosh Nivaran and Kundali are traditional guidance. We promise no result.', 'लग्न विचार, दोष निवारण और कुंडली पारंपरिक मार्गदर्शन हैं। हम किसी परिणाम का वादा नहीं करते।')}</T>
        </Panel>
      </Section>
      <Section title={t('Who we are', 'हम कौन हैं')}><Panel>{row(t('Legal name', 'कानूनी नाम'), c?.legal_name)}{row(t('Address', 'पता'), c?.address)}{row('GSTIN', c?.gstin)}{row('FSSAI', c?.fssai)}{row(t('Customer care', 'ग्राहक सेवा'), c?.support_phone ?? c?.support_email)}{row(t('Grievance officer', 'शिकायत अधिकारी'), c?.grievance_officer)}</Panel></Section>
    </Screen>
  );
}
