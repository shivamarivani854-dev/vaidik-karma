# Vaidik Karma

Puja samagri, delivered before the puja begins. Yajman order kits or send a Pandit's list; Pandits share lists and earn points.

| Folder | What it is |
|---|---|
| `mobile/` | One Expo (React Native) app with a customer mode and a Pandit mode, in Hindi and English. Runs on Android, iOS and the web. |
| `backend/` | Laravel 13: the API, the admin panel at `/admin` and the rider panel at `/rider`. |
| `docs/` | How the parts work, and what is left before launch. |

## Run it on your computer

You need PHP 8.3 or newer (with the `gd`, `intl`, `zip` and `pdo_sqlite` extensions), Composer, and Node 20 or newer.

**1. Backend**

```bash
cd backend
composer setup
php artisan vkk:serve
```

**2. App on an Android phone, with the test APK**

Download `vaidik-karma-test` from the latest "Test APK" run under Actions, and install it. Then start the backend with:

```bash
php artisan vkk:serve
```

It shows the address to type into the app. The phone and computer must be on the same Wi-Fi.

**Or run the app from source**, in a second terminal

```bash
cd mobile
npm install
npx expo start
```

Press `w` for the browser, or scan the QR code with Expo Go on a phone that is on the same Wi-Fi.

If the phone cannot reach the backend, start the app with your computer's address:

```bash
EXPO_PUBLIC_API_URL=http://192.168.1.10:8000 npx expo start
```

## Sample logins

These exist only in development. `composer setup` creates them, and running it again resets all data.

| Who | Where | Login |
|---|---|---|
| Any customer | App | Any 10-digit number, code `123456` |
| Customer with orders | App | `9999900001` |
| Verified Pandit (Gold) | App, "I am a Pandit" | `9839000001` |
| Pandit waiting for approval | App | `9839000004` |
| Owner | `localhost:8000/admin` | `admin@vaidikkarma.test` / `password` |
| Quote desk, finance and others | `localhost:8000/admin` | `quote@`, `ops@`, `finance@`, `packer@`, `support@`, `pandit@…` / `password` |
| Rider | `localhost:8000/rider` | `rider@vaidikkarma.test` / `password` |

## Tests

```bash
cd backend && vendor/bin/pest
cd mobile && npm test && npm run typecheck
```

To run the backend tests on PostgreSQL, create a `vkk_test` database, then:

```bash
DB_HOST=127.0.0.1 DB_USERNAME=... DB_PASSWORD=... vendor/bin/pest -c phpunit.pgsql.xml
```

Read [docs/before-launch.md](docs/before-launch.md) before putting this in front of customers.
