# JOMOKCINEMA

> 🌐 **English** | [Bahasa Indonesia](README.id.md)
> 🚀 **Live Demo:** https://jomokcinema-821070928982.asia-south1.run.app

A web-based cinema ticket booking system (**PHP + MySQL/MariaDB** for local XAMPP/Laragon, plus a cloud-hosted live edition) featuring two user roles: **admin** and **client**.

## Getting Started

**Windows + XAMPP** (PHP 7.4 or higher)
1. Open the XAMPP Control Panel and start **Apache** and **MySQL**.
2. Copy the `jomokcinema` folder into `C:\xampp\htdocs\`.
3. Import the database:
   - **HeidiSQL**: host `127.0.0.1`, user `root`, empty password → open the **Query** tab → **File > Load SQL file** → select `database/jomokcinema.sql` → press **F9**.
   - **phpMyAdmin**: open `http://localhost/phpmyadmin`, go to the **Import** tab, and import `database/jomokcinema.sql`.
   - The `db_jomokcinema` database is created automatically.
4. Open `http://localhost/jomokcinema/` in your browser.

**Laragon**: copy the folder to `C:\laragon\www\jomokcinema`, click **Start All**, import the same SQL file, and open `http://localhost/jomokcinema/`.

If your MySQL username, password, or port differs, update them in `app/config.php`.

## Demo Accounts

**Local (XAMPP / Laragon — PHP + MySQL):**

| Role | Email | Password |
|---|---|---|
| Admin | `admin@jomokcinema.com` | `admin123` |
| Client | `client@jomokcinema.com` | `client123` |

New clients can also self-register via the **Daftar** (Register) button.

**Live Cloud Demo:**
- Uses one-click **Google Sign-In** (no password registration required).
- Signing in with the registered owner Google account unlocks the **Admin Panel** (*Film*, *Jadwal*, *Pesanan*, *Laporan*) plus a 1-click **Mode Client Demo** switcher in the navbar to preview the buyer flow without switching accounts.
- Any other Google account signs in automatically as a **Client**.
- Includes an interactive **Cinema Locations** map (*Ngawi*, *Jakarta*, *Surabaya*), visual calendar date filter, and pre-seeded demo star ratings.

## User Flows & Permissions

- **Client**: browse movies, pick seats, pay, receive an e-ticket, and view *Pesanan Saya* (My Orders) and notifications.
- **Admin**: access the Admin Panel (manage movies, showtimes, studios, payment methods, accounts, orders, and confirm cash payments), Sales Reports (by movie, month, and day), and Notification Logs.
- Pending orders hold selected seats for **15 minutes**. After expiration, unpaid orders are automatically canceled and seats are released.

## Payment Simulation

- **QRIS**: generates a unique QR code per order. Scan from a phone (connected to the same Wi-Fi, visiting the laptop's LAN IP such as `http://192.168.1.5/jomokcinema/`) or click **"Buka simulator JomokPay"**. Enter PIN `123456`.
- **Bank Transfer (Virtual Account)**: copy the VA number, paste it into the m-banking simulator, and enter PIN `123456`.
- **Cash**: show the payment code to an admin to mark the order as paid in the Admin Panel.
- The checkout page polls payment status every **3 seconds** and redirects automatically to the e-ticket once paid.

## Real Notifications

In-app notifications (bell icon) always work out of the box. To send real emails and WhatsApp messages, configure `app/config.php`:
- `wa_token`: Fonnte API token (`fonnte.com`, link your WhatsApp number by scanning the QR code).
- `smtp.user` and `smtp.pass`: Gmail address and 16-character App Password (Google Account > Security > 2-Step Verification > App Passwords).

While left blank, email and WhatsApp deliveries are logged as `"gagal"` (failed) in Notification Logs, and the **"Kirim ke WhatsApp/Email"** buttons on the e-ticket remain usable.

## Additional Features

- **Homepage Movie Filters**: filter by genre, showtime date calendar (only dates with active schedules are selectable), age rating (`SU`, `13+`, `17+`), and star rating, plus a **Reset** button.
- **Star Ratings**: clients with paid tickets can rate movies from 1 to 5 stars on the *Pesanan Saya* or *E-Ticket* page (one rating per movie, editable). Average ratings appear on movie cards. If you already imported an older database, run `database/migrasi_rating_bintang.sql` (HeidiSQL: File > Load SQL file > F9) without deleting existing data.
- **Custom Logo**: place an image at `assets/img/logo.png` (or `.jpg`, `.webp`, `.svg`) and it will automatically be used in the navbar and browser tab. The default file is `logo.svg`.
- **Admin Reports** (*Laporan* menu): revenue and tickets sold by movie, month, and day (paid orders only, grouped by payment date), printable or exportable to PDF.
- **Forgot Password**: reset links expire in 30 minutes and are sent via email/WhatsApp (requires credentials in `app/config.php`). While credentials are blank and `tampilkan_tautan_reset` is `true`, the reset link is shown on-screen in demo mode. Set it to `false` in production and replace `kunci_rahasia` with your own random secret.
- **Password Visibility Toggle**: eye icon on all password inputs to show/hide typed passwords.

## Project Structure

```text
jomokcinema/
├─ index.php          public homepage
├─ auth/              login, register, logout, forgot password, reset password
├─ client/            seat booking, order creation, checkout, e-ticket, history, notifications, rating
├─ admin/             admin panel, sales reports, notification logs
├─ pembayaran/        JomokPay payment simulator
├─ api/               seats & payment status JSON endpoints for live updates
├─ app/               application logic (not directly accessed via browser)
│  ├─ config.php      central config: database, simulator PIN, email, WhatsApp
│  ├─ bootstrap.php   single application entry point
│  ├─ helpers.php, poster.php, database.php, auth.php
│  ├─ repositories/   SQL queries per entity: film, jadwal, pesanan, akun, notifikasi, laporan, rating
│  ├─ services/       business rules: payment, ticketing, password reset, email/WhatsApp sender
│  └─ aksi_admin.php  admin panel form handlers
├─ views/             HTML templates: layout, pages, emails
├─ assets/            CSS, JS, movie posters, logo images
├─ database/          jomokcinema.sql & migration SQL
└─ dokumentasi/       ERD & LRS (13 tables 3NF), Laporan (.docx), & Presentasi (.pptx)
```

**Code organization rule**: page controllers (`auth/`, `client/`, `admin/`, `api/`) only read input, call `app/`, and render `views/`. SQL queries live strictly in `app/repositories/` and `app/services/`, HTML lives in `views/`, and client-side logic lives in `assets/js/`.

## Troubleshooting

- **"Koneksi database gagal" (Database connection failed)**: ensure MySQL is running, `database/jomokcinema.sql` has been imported, and credentials in `app/config.php` match your setup.
- **Apache won't start**: port 80 is occupied by another service (e.g., Skype, IIS). Change Apache's port or stop the conflicting service.
- **QR code doesn't open on phone**: access the site using your laptop's LAN IP (not `localhost`) and allow Apache through Windows Firewall.
