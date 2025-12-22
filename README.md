# Enterwell Contest - Plugin

![PHP](https://img.shields.io/badge/PHP-7.4%2B-blue)
![WordPress](https://img.shields.io/badge/WordPress-Plugin-blue)
![AJAX](https://img.shields.io/badge/AJAX-Enabled-orange)
![Security](https://img.shields.io/badge/Security-Nonces%20%7C%20Validation-green)

Shortcode: `[ewc_form]`

## Install
1. Upload the `enterwell-contest` folder to `wp-content/plugins/`.
2. Activate **Enterwell Contest** in WP Admin → Plugins.
3. Create a page (npr. “Nagradna igra”) i u sadržaj ubaci: `[ewc_form]`.

## Features
- Drag & drop upload (JPG/PNG/PDF, 5 MB)
- Client + server validacija
- Unique checks (email + broj računa) + DB unique index
- AJAX submit, success/error states, pristupačnost (ARIA live)
- Admin panel: **Contest prijave** (pregled + CSV export)
- Emailovi: potvrda kandidatu + obavijest adminu

## Security
- Nonce zaštita
- MIME/size provjere
- Prepared queries (WPDB)
- Fajlovi idu kroz WordPress Media Library

## Notes
- Admin email se čita iz `Settings → General → Administration Email Address`.
- CSV export: WP Admin → Contest prijave → **Export CSV**.

## What could be added for production
- Server-side throttling po email/receipt
- REST endpoint + e2e testovi (Playwright) i PHP unit testovi
- i18n teksta (POT file)


## reCAPTCHA v3
1. Kreiraj site i secret key (Google reCAPTCHA v3).
2. U WP Admin → Contest prijave → **Postavke**, upiši **Site key** i **Secret key**.
3. Skripta se automatski uključuje, token se šalje i verifikuje server-side.

## Changelog

See [CHANGELOG.md](CHANGELOG.md) for version history and notable changes.


## Screenshots

### 1. Initial application form  
![Initial Form](public/images/screens/Initial%20application%20form.png)

### 2. Drag & drop file  
![Drag & Drop](public/images/screens/Drag%26drop%20file.png)

### 3. File upload – failed  
![Upload failed](public/images/screens/File%20upload%20-%20failed.png)

### 4. File upload – success  
![Upload success](public/images/screens/File%20upload%20-%20success.png)

### 5. Error screen  
![Error](public/images/screens/Error%20screen.png)

### 6. Success screen  
![Success screen](public/images/screens/Success%20screen.png)
