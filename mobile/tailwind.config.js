/** Design tokens live in src/theme/tokens.js so classes and SVG code share one source. */
const { colors, fonts } = require('./src/theme/tokens');
module.exports = {
  content: ['./app/**/*.{ts,tsx}', './src/**/*.{ts,tsx}'],
  presets: [require('nativewind/preset')],
  theme: { extend: { colors, fontFamily: Object.fromEntries(Object.entries(fonts).map(([k, v]) => [k, [v]])) } },
};
