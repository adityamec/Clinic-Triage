# Clinic Patient Triage & Appointment Tracker

A small PHP 8.4 app in pure OOP (no frameworks, no Composer) with SQLite.

## Run
Requires PHP 8.4 with `pdo_sqlite` enabled. From the project folder:

    php -S localhost:8000 -t public

Open http://localhost:8000. The database is created and seeded on first run.
To reset it, stop the server and delete `database/clinic.sqlite`.

## Architecture
    Browser -> public/index.php (routing, validation)
                 -> src/AppointmentRepository.php (SQL) -> src/Database.php (PDO)
                 -> views/dashboard.php inside views/layout.php (HTML)
`src/Enums.php` holds the allowed departments, priorities and statuses.

## Security practices
- Prepared statements for all user values
- Output escaping with `htmlspecialchars`
- CSRF token on every POST, compared with `hash_equals`
- Server-side validation and enum whitelisting
- HttpOnly, SameSite=Strict session cookie and a Content Security Policy
- Only `public/` is served, so source and database files are not downloadable

## Limitations
Learning project: no login, roles, pagination or audit log. Do not store real patient data.
Money is handled as a float for simplicity; production code should use integer paise or a decimal type.

## Schema (SQLite)
```sql
CREATE TABLE appointments (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  patient_name VARCHAR(100) NOT NULL,
  age INTEGER NOT NULL CHECK (age BETWEEN 0 AND 120),
  department VARCHAR(30) NOT NULL,
  priority VARCHAR(10) NOT NULL,
  consultation_fee DECIMAL(10,2) NOT NULL CHECK (consultation_fee >= 0),
  visit_date DATE NOT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'Waiting'
);
```
For MySQL, replace the id line with `id INT AUTO_INCREMENT PRIMARY KEY`.

## Screenshot
![Clinic triage dashboard](clinic-triage-webpage.png)
