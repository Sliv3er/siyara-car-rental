# Siyara Car Rental

Website of a car rental agency, built with Symfony. Project of the module
**Secure Application Development** (2026 / 2027).

A client searches for a car that is free on the dates they want, books it online and
follows the booking in a personal account. The administrators manage the cars, the
branches, the bookings, the clients and the reviews from a dashboard with statistics.

**Team:** Ghodhbane Ayoub, Benalaya Yousri

**Specifications (cahier des charges):**

- English: [docs/Ghodhbane_Benalaya_Project_Specifications_EN.pdf](docs/Ghodhbane_Benalaya_Project_Specifications_EN.pdf)
- Français : [docs/Ghodhbane_Benalaya_Cahier_des_charges_FR.pdf](docs/Ghodhbane_Benalaya_Cahier_des_charges_FR.pdf)

**UML diagrams (use case, class, sequence), in French:**
[docs/Ghodhbane_Benalaya_Diagrammes_UML_FR.pdf](docs/Ghodhbane_Benalaya_Diagrammes_UML_FR.pdf)

## Status

The work follows the six phases of the specifications.

| Phase | Content | State |
| --- | --- | --- |
| 1 | Repository, Symfony project, layout, home page, error pages | Done |
| 2 | User entity, registration, login, roles, account | Done |
| 3 | Category, Agency and Car with upload, catalogue, search | To do |
| 4 | Reservation and Review, booking steps, my reservations | To do |
| 5 | Dashboard, statistics | To do |
| 6 | Security tests on the whole site, production mode, hosting | To do |

What works today:

- Home page, responsive from 360 px
- Create an account, log in, log out
- See the account, edit name and phone, change the password
- Custom pages for the errors 403, 404 and 500
- Console command that creates an administrator

## Security

| Threat | Measure | Where |
| --- | --- | --- |
| XSS | Twig auto-escaping, no `raw` filter, validation of every field, Content-Security-Policy with a nonce per request, `textContent` in JavaScript | `src/EventSubscriber/SecurityHeadersSubscriber.php`, `src/Entity/User.php`, `assets/js/` |
| SQL injection | Doctrine ORM with bound parameters only, no SQL written by hand | `src/Repository/` |
| CSRF | Token in every form, in the login form and in the logout form. Logout is a POST request. Session cookie with `SameSite=Lax` | `config/packages/security.yaml`, `templates/base.html.twig` |
| Broken access control | `/account` needs `ROLE_USER`, `/admin` needs `ROLE_ADMIN`. The account pages work on the user of the session, never on an id of the address | `config/packages/security.yaml`, `src/Controller/AccountController.php` |
| Weak authentication | Hashed passwords, password rule, 5 login attempts per minute, same message for a wrong e-mail and a wrong password, disabled accounts are logged out at once | `src/Validator/PasswordRules.php`, `src/Security/UserChecker.php`, `src/Entity/User.php` |
| Data tampering | The forms list the fields they accept. A request with an extra field (`roles`, `isActive`) is refused | `src/Form/` |
| Information leak | Custom error pages, no `X-Powered-By` header, secrets in `.env.local` only | `templates/bundles/TwigBundle/Exception/` |

Each measure has an automated test in `tests/Functional/`.

In development the Symfony toolbar adds its own values to the Content-Security-Policy
header. The policy written in the code is the one sent in production.

## Stack

Symfony 6.4 LTS, PHP 8.1+, MySQL 8, Doctrine ORM, Twig, Bootstrap 5 with AssetMapper.

## Installation

You need PHP 8.1 or later, Composer and MySQL 8 (Laragon gives the three).

```bash
git clone https://github.com/Sliv3er/siyara-car-rental.git
cd siyara-car-rental
composer install
```

Create the file `.env.local` (it is never committed) with your own values:

```dotenv
APP_SECRET=put-32-random-characters-here
DATABASE_URL="mysql://root:@127.0.0.1:3306/siyara?serverVersion=8.0.30&charset=utf8mb4"
```

Then create the database and its tables:

```bash
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate
```

## Run the site

With PHP's built-in server:

```bash
php -S 127.0.0.1:8000 -t public bin/dev-router.php
```

Then open http://127.0.0.1:8000.

With Laragon: put the project in `C:\laragon\www`, start Apache and MySQL, and open
http://siyara-car-rental.test.

Create an administrator (the password is asked hidden):

```bash
php bin/console app:create-admin
```

## Tests

The tests use the database `siyara_test`. Create the file `.env.test.local` with the
same `DATABASE_URL` as above (Symfony adds `_test` to the name), then:

```bash
php bin/console --env=test doctrine:database:create
php bin/console --env=test doctrine:migrations:migrate --no-interaction
php bin/phpunit
```

## Production

```bash
composer install --no-dev --optimize-autoloader
APP_ENV=prod php bin/console asset-map:compile
APP_ENV=prod php bin/console doctrine:migrations:migrate --no-interaction
```

`APP_ENV=prod`, `APP_SECRET` and `DATABASE_URL` are set in the variables of the host.

## Git workflow

- `main` always holds a version that works.
- One branch per feature (`feature/car-crud`, `feature/booking`), merged into `main`.
- Each member commits with a personal GitHub account.
- `.env.local`, `vendor/`, `var/` and the uploaded photos are never committed.
