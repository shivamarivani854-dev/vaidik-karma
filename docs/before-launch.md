# Before launch

## Connect real services

| Service | Now | To do |
|---|---|---|
| Payments | Simulated | Set `VKK_PAYMENT_DRIVER=razorpay` and the three `RAZORPAY_*` values. The server code is written but has never run against Razorpay. The phone app also needs the `react-native-razorpay` package and a development build; the web version uses Razorpay's own page. |
| OTP, WhatsApp, SMS | Recorded in the database, not sent | Write a class that implements `MessageChannel` for your provider and register it in `AppServiceProvider`. Templates need Meta and DLT approval first. **Nobody can log in to production until this is done.** |
| Push notifications | Not sent | The `POST /devices` endpoint stores tokens. The app does not ask for one yet. |
| Map | "Use my location" and PIN codes | Zones are rough boxes. Redraw them. A map to drag a pin on needs a Google Maps key. |
| Photos and documents | Saved on the server's disk | Move to private object storage, and add virus scanning for PDFs. |

## Replace sample content

- Products, prices, HSN codes and GST rates are placeholders. A CA must confirm the tax columns.
- Festival dates must be checked against a panchang.
- Company name, address, GSTIN, FSSAI number and grievance officer go in `.env`.
- The terms and privacy pages are short drafts. A lawyer must approve full versions.

## Server

- Use PostgreSQL. Set `APP_ENV=production` and `APP_DEBUG=false`.
- `php artisan migrate --force --seed` creates roles, rules and the sample catalog, but no sample people, in production.
- Create the first login with `php artisan vkk:make-admin you@example.com "Your Name"`. Two-step login is then required.
- Run the cron line from `how-it-works.md` and take daily backups.
- Set `TRUSTED_PROXIES` if you use Cloudflare.

## Planned but not built

Everything marked v1.1 or later in the plan, plus these parts of the MVP:

- Meilisearch. Search tries the exact spelling, then what the word sounds like. That is enough for a few hundred products.
- Horizon, PostGIS, Sentry and PostHog.
- Invoices open as a web page to print or save as PDF. They are not PDF files yet.
- UPI QR codes made for each order in the rider panel. The rider records "UPI QR" by hand.
- Moving an order to another slot, and the delivery fee refund when an order arrives after the puja began.
- The rest of the admin panel in Hindi. Only the packing and rider screens have it.
- Automatic alerts for orders at risk. The dashboard shows them, but nobody is messaged.
- Requests to delete an account are recorded and the person is logged out. Staff must still erase the data.

## Not tested yet

- Real customers, Pandits and staff. Watch three of each do their main task before launch.
- A real phone. The app was tested in a phone-sized browser, and its Android bundle builds.
- Many people ordering at once.
- An outside security review.
