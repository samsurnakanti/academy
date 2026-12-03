# Elldy Academy

Professional PHP/MySQL website for Elldy's data analytics and BI learning platform.

## Setup

1. Start Apache and MySQL in XAMPP.
2. Open phpMyAdmin: `http://localhost/phpmyadmin`
3. Import `database.sql`.
4. Open the website: `http://localhost/academy/`
5. Open admin: `http://localhost/academy/admin/login.php`

## Default Admin

- Username: `admin`
- Password: `admin123`

Change the admin password after first login for production use.

## Admin dashboard analytics

The secure Elldy embed appears only on `admin/index.php`. Set the server environment
variable `ELLDY_EMBED_SERVER_CREDENTIAL` to your Elldy server credential (without
the `Bearer ` prefix), then restart Apache. For XAMPP, you can set it with
`SetEnv ELLDY_EMBED_SERVER_CREDENTIAL "your-credential"` in the Apache virtual-host
configuration outside this repository. PHP cURL with working HTTPS certificates
is required.

The browser calls `admin/elldy_token.php`, which requires an authenticated admin
and a valid session CSRF token. It sends `subject: admin:<admin id>` with empty
attributes for admin-wide reporting, without a `user_id` row-filter attribute.
The Elldy-side policy for this admin embed must permit all rows; omitting an
attribute does not override a policy that requires it. Never put the server
credential in JavaScript or commit it to this repository.

For production Nginx with PHP-FPM, set
`env[ELLDY_EMBED_SERVER_CREDENTIAL] = "your-credential"` in the PHP-FPM pool
configuration serving this site, outside the repository. Test the FPM configuration
and restart that PHP-FPM service after changing the credential.

## Database connection

The database connection is in `config/database.php`.

Default values:

- Database: `elldy_academy`
- User: `root`
- Password: empty

## WhatsApp OTP Login

Trainee login uses WhatsApp OTP instead of passwords.

Configure WhatsApp from the admin panel:

- Open `http://localhost/academy/admin/whatsapp.php`
- Save WhatsApp Business Account ID
- Save Phone Number ID
- Save Access Token
- Save approved OTP template name, for example `elldy_academy_otp`
- Save template language code exactly as approved in Meta, for example `en`

`config/whatsapp.php` only keeps default fallback IDs. The live OTP sender reads settings from the database.

## Main Features

- Home page for Elldy Academy
- Free first-session registration without trainee signup or login
- Active analytics program listing and program detail pages
- Backend-managed program learning plan and completion benefits
- Trainee contact details saved for admin follow-up
- First session free enrollment status
- Trainee dashboard with session access and payment request
- Admin dashboard
- Analytics program create/update/deactivate
- Material update publishing
- Enrollment status management: first session free, payment pending, paid, cancelled

## Enrollment page video

In **Admin > Analytics Programs > Edit Program**, use **Video to play on program details and enrollment pages** to choose the uploaded/linked promo video, a course video from Materials, or no video. Save with **Update Program**. Both public pages use this selection, with the preview shown before the form or program information on mobile. Selected course videos become public previews available before login or payment. Add course videos in Materials before selecting them. Existing databases receive the setting automatically through the course schema updater.
