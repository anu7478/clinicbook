<p align="center"><img src="assets/cover.svg" alt="ClinicBook" width="100%"></p>

# ClinicBook: Online Appointment Booking (PHP 8)

Most small clinics, dental practices and salons in India still take bookings over the phone and in a register, which means missed calls, double bookings and long waiting rooms. **ClinicBook lets patients book a free slot online in under a minute**, and gives staff a simple daily dashboard.

## Features

**For patients**
- 👩‍⚕️ Choose a doctor and see their specialty, fee and working days
- 🗓️ Pick a date; **only free slots are shown** (booked, past and off-day slots are hidden)
- ✅ Instant confirmation with a booking ID

**For staff**
- 🔐 Secure login (`password_hash`, session regeneration)
- 📋 Day view of all appointments, sorted by time
- 🔄 One-click status: booked → checked-in → done / cancelled
- 📊 KPIs: total, waiting, completed, fees collected

**Under the hood**
- 🚫 **No double booking**: a `UNIQUE(doctor_id, slot)` constraint plus a server-side re-check, so two people can't grab the same slot at the same time
- 🛡️ CSRF tokens on every form, prepared statements everywhere, output escaping
- ⚙️ Clinic hours and slot length are constants in `src/app.php` (10:00–18:00, 30 min)

## Run it locally

```bash
git clone https://github.com/anu7478/clinicbook.git
cd clinicbook
php -S localhost:8080 -t public
```

- Patient booking: http://localhost:8080
- Staff dashboard: http://localhost:8080/admin.php (demo login `admin@clinic.test` / `demo1234`)

The SQLite database and demo doctors are created automatically on first run. To use MySQL, change the DSN in `db()`.

## Project structure

```
src/app.php         database, slot calculation, booking logic, helpers
public/index.php    patient booking page + JSON slots endpoint
public/admin.php    staff login and daily dashboard
public/style.css    responsive styles
```

## How slot availability works

`free_slots()` builds every 30-minute slot between opening and closing time, then removes:
1. slots already booked (and not cancelled) for that doctor,
2. times already past if the date is today,
3. whole days the doctor doesn't work.

The booking page calls `?slots=YYYY-MM-DD&doctor=ID` with `fetch()` whenever the doctor or date changes.

## Tech stack

PHP 8.1+ · PDO (SQLite / MySQL) · Vanilla JavaScript (fetch) · CSS Grid · `:has()` selector

## Roadmap

- [ ] SMS / WhatsApp confirmation and reminders
- [ ] Online payment of consultation fee (UPI)
- [ ] Doctor leave calendar

---

Built by **Annapurna Kumari**, freelance PHP & Flutter developer. Need a booking system for your clinic, salon, gym or coaching centre? [Let's talk on LinkedIn](https://www.linkedin.com/in/annapurna-kumari-ba36a8297/).
