# Notes for coding agents

Read `docs/how-it-works.md` first: it says where things live and which rules must not break.

- Backend: `cd backend && vendor/bin/pest && vendor/bin/pint`. Money code (pricing, points, referral, slots, refunds) always gets a test.
- Mobile: `cd mobile && npm run typecheck && npm test`. Text is always `t('English', 'हिंदी')`; never add one language alone.
- Styling uses the classes and components in `mobile/src/ui`. Colours come from `mobile/src/theme/tokens.js`, never hex values in a screen.
- Business numbers live in `Rules`. Do not write a rate, limit or fee in code.
- This repository is public. Never commit keys, real customer data or business plans.
