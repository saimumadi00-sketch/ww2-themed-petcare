# Tierpflege – Vintage Pet Care Portal

A veterinary clinic management website with a WW2-era vintage theme, built with PHP, MySQL and Tailwind CSS, with optional MongoDB support.

Pet owners register their pets and book visits, veterinarians manage appointments and write prescriptions, and an admin runs the clinic.

## Features

### Pet owners
- Register a pet (name, species, breed, owner email and contact) and log in
- Book an appointment with a veterinarian by specialization, date and time
- View and cancel appointments
- Download a bill as a PDF

### Veterinarians
- Dashboard of their appointments, with search by owner contact
- Cancel appointments
- Write prescriptions (diagnosis, allergies, treatment plan)
- Prescription list

### Admin: full CRUD
Every table can be created, viewed, edited and deleted from the admin dashboard (`admin-panel1.php` + `admin-edit.php`):

| Record | Create | Read | Update | Delete |
|---|---|---|---|---|
| Veterinarians | ✅ | ✅ | ✅ | ✅ |
| Pets | ✅ | ✅ | ✅ | ✅ (also removes their appointments & prescriptions) |
| Appointments | ✅ | ✅ | ✅ (reschedule, change status) | ✅ (also removes its prescription) |
| Prescriptions | ✅ | ✅ | ✅ | ✅ |
| Contact messages | ✅ | ✅ | ✅ | ✅ |
| Admin accounts | ✅ | ✅ | ✅ (rename, change password) | ✅ (not your own account) |

- Search pages for vets, pets, appointments and messages

### Security
- Password hashing with `password_verify`; old plain-text passwords still work
- CSRF tokens on forms
- Escaped output (`e()` helper)
- Security and no-cache headers
- Hardened login sessions
- Delays after repeated failed logins (`common.php`)

## Tech stack

| Part | Used |
|---|---|
| Backend | PHP 8 (plain PHP, `mysqli`) |
| Database | MySQL / MariaDB; MongoDB optional for vet appointments and prescriptions |
| Frontend | Tailwind CSS (CDN), custom `css/vintage-theme.css`, Google Fonts, Font Awesome 4 |
| PDF | TCPDF |
| Extra | `VeterinarianDashboard.jsx`: a standalone React version of the vet dashboard (not wired into the PHP site) |

## Project structure

```
index.php / home.html          Landing page
registration.php, index1.php   Login & registration
admin-panel.php                Pet owner dashboard
veterinarian-panel.php         Veterinarian dashboard
prescribe.php                  Write a prescription
admin-panel1.php               Admin dashboard
admin-edit.php                 Admin add / edit / delete for every table
upgrade-crud.sql               One-time upgrade for older databases
*search.php                    Admin / vet search pages
func*.php, newfunc.php         Login and form handlers
common.php                     DB connection, security helpers
mongo-common.php               Optional MongoDB data layer
css/vintage-theme.css          Site theme
myhmsdb.sql                    Database schema + sample data
```

## Running it locally

1. Install [XAMPP](https://www.apachefriends.org/) (PHP 8+) and start **Apache** and **MySQL**.
2. Copy this folder into XAMPP's `htdocs` folder.
3. Open `http://localhost/phpmyadmin`, create a database called **`hitlerpetcare`**, and import `myhmsdb.sql` into it.
4. Open `http://localhost/<folder-name>` in your browser.
5. Log in as admin with `admin` / `admin123`, then change the password under **Admins**.

Already imported an older `myhmsdb.sql`? Import `upgrade-crud.sql` once. It widens the password columns, which were too short for hashed passwords, and adds the keys that editing needs.

The database connection is set with environment variables. These are the defaults:

| Variable | Default |
|---|---|
| `DB_HOST` | `localhost` |
| `DB_USER` | `root` |
| `DB_PASS` | *(empty)* |
| `DB_NAME` | `hitlerpetcare` |

### Optional: MongoDB
1. Enable the PHP `mongodb` extension.
2. Run `composer install`.
3. Set `MONGODB_URI` (default `mongodb://127.0.0.1:27017`) and `MONGODB_DB` (default `hitlerpetcare`).

Without MongoDB the site runs on MySQL only.

## Credits

This project began as a fork of **[Hospital Management System](https://github.com/kishan0725/Hospital-Management-System)** by **Kishan Lal**. The original project's structure (patient, doctor and admin modules) was the starting point. Since then the code has been rewritten and turned into a pet care portal with a new theme, new security, MongoDB support and a React dashboard.

Third-party libraries included or loaded:
- [TCPDF](https://tcpdf.org/): LGPL-3.0, see `TCPDF/LICENSE.TXT`
- [Font Awesome 4](https://fontawesome.com/v4/): SIL OFL 1.1 (fonts), MIT (CSS)
- [Tailwind CSS](https://tailwindcss.com/): MIT, loaded from CDN
- [mongodb/mongodb](https://github.com/mongodb/mongo-php-library): Apache-2.0, installed with Composer
- Fonts from [Google Fonts](https://fonts.google.com/): SIL OFL
