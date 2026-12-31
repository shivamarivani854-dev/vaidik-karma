const { withAndroidManifest } = require('expo/config-plugins');

/**
 * The test APK talks to a backend on someone's own computer over plain http on the home network.
 * Only that build allows it. The real app keeps Android's default, which is https only.
 */
const allowLocalServer = (config) =>
  withAndroidManifest(config, (c) => {
    c.modResults.manifest.application[0].$['android:usesCleartextTraffic'] = 'true';
    return c;
  });

module.exports = ({ config }) => {
  if (process.env.EXPO_PUBLIC_TEST_BUILD !== '1') return config;
  // Its own name and id, so it can sit on a phone next to the real app.
  return allowLocalServer({ ...config, name: 'Vaidik Karma Test', android: { ...config.android, package: 'in.vaidikkarma.app.test' } });
};
