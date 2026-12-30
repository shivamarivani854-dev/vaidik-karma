# How it works

## Where to find things

| To change | Look in |
|---|---|
| Colours and fonts of the app | `mobile/src/theme/tokens.js` |
| Buttons, fields, cards | `mobile/src/ui/kit.tsx` |
| Drawings of samagri | `mobile/src/ui/art.tsx` |
| A screen | `mobile/app/`, one file per screen; the path is the address |
| Discount, points, COD and delivery numbers | Admin, Business rules. Defaults are in `backend/app/Domain/Shared/Rules.php` |
| Price arithmetic | `backend/app/Domain/Pricing/PriceCalculator.php` |
| What stops an order | `backend/app/Domain/Orders/Checkout.php` |
| Order steps and their effects | `backend/app/Domain/Orders/OrderFlow.php` |
| Points | `backend/app/Domain/Points/Points.php` |
| Which Pandit gets credit | `backend/app/Domain/Referral/Attribution.php` |
| What the app is allowed to see | `backend/app/Http/Present.php` |
| Which staff role sees what | `backend/app/Domain/Identity/Staff.php` |
| How search forgives spelling | `backend/app/Domain/Catalog/Finder.php` |
| Reading a typed samagri list into a quote | `backend/app/Domain/Quotes/ListReader.php` |
| What staff see under "To do now" | `backend/app/Filament/Admin/Widgets/ToDo.php` |
| Every message customers receive | `backend/app/Domain/Notifications/Notifier.php` |

API documentation is generated from the code at `localhost:8000/docs/api`.

## Rules that must not break

- Money is whole paise and points are whole numbers. There are no decimals anywhere.
- An order changes status only through `OrderFlow::move`.
- The points ledger is append-only, and the database itself refuses edits. A correction is a new row.
- The preview and the final order use the same `Checkout` class, so the price shown is the price charged.
- Every new text in the app is written as `t('English', 'हिंदी')`.
- A Pandit never sees a yajman's phone number or address.

## Scheduled jobs

They need `php artisan schedule:work` in development, or this line in the server's cron:

```
* * * * * cd /path/to/backend && php artisan schedule:run
```

Without it, unpaid orders are not cancelled, points are not released and quotes do not expire.
