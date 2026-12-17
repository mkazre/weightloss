# Weightloss store

CodeIgniter 4.7 / PHP 8.2 online store, originally based on the Versatile Products store (separate repo: mkazre/versatile).
White, blue and red theme. Products are supplied by NovaNAD+ (novanad.co.za).

## Run locally

```bash
composer install
cp env.production.example .env    # then set CI_ENVIRONMENT = development, the base URL and a database
php spark key:generate
php spark migrate --all
php spark db:seed StoreSeeder     # prints the admin password once
php spark serve --host 127.0.0.1 --port 8097
```

Store: http://localhost:8097 · Admin: http://localhost:8097/admin (`admin@example.co.za`)

## Catalogue

`app/Database/Seeds/catalogue.json` holds all 34 supplier products (title, description, price, images),
copied on 17 December 2026. Images are in `public/assets/img/products/`.

* 13 are live: L-Carnitine, MICC, vitamin B12, the Lean & Lit bundle and injection supplies.
* 21 are hidden because they are not weight-related (NAD+, glutathione, biotin and so on). To sell them,
  activate the product **and** its category in the admin.
* The supplier has no size or strength options: each one is its own product, as on their site.
* Prices are the supplier's public retail prices. Stock is not tracked.

## Switched off until wholesale margins are known

Bulk discounts, the bundle builder, the WELCOME10 and FREESHIP coupons, pay on account and pay on collection.
All can be turned on in the admin.

## Before launch

* Confirm with the supplier and a regulatory adviser that these injectables may be sold to consumers.
* Replace `public/assets/img/logo.png`, and the store name, contact, bank and PayFast details in Admin > Settings.
* Confirm the delivery rates (placeholders) and cold-chain delivery. Have the terms and privacy text reviewed.
* Set the live domain in `.env` and in the commented rule in `public/.htaccess`.

## Deploy to DirectAdmin

1. `powershell -ExecutionPolicy Bypass -File build-release.ps1` creates `release\weightloss-release-<date>.zip`.
2. Upload it to `/domains/<domain>/` and extract it.
3. First time only: copy `weightloss/env.production.example` to `weightloss/.env` and fill it in, including `installer.key`.
4. Open `https://<domain>/install`, enter the key and save the admin password it shows once.
5. Blank `installer.key` again.
