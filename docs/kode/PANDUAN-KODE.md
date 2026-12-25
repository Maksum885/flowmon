# Panduan Kode Flowmon

**Susunan file, alur kode setiap fitur, dan panduan mencari masalah**

Panduan ini menjelaskan **di file mana** setiap bagian Flowmon berada, **bagaimana file-file itu saling memanggil**, dan **ke mana harus melihat** saat ada masalah. Nomor baris (`file.php:12`) mengacu pada kode saat dokumen ini dibuat. Bila kode berubah, nomor bisa bergeser sedikit, tetapi nama fungsinya tetap.

---

## Daftar isi

1. [Konsep dasar: cara Laravel bekerja](#1-konsep-dasar-cara-laravel-bekerja)
2. [Peta folder](#2-peta-folder)
3. [Alur satu permintaan halaman](#3-alur-satu-permintaan-halaman)
4. [Fitur per fitur](#4-fitur-per-fitur)
5. [Proses latar belakang (data meter)](#5-proses-latar-belakang-data-meter)
6. [Model dan tabel](#6-model-dan-tabel)
7. [Lapisan pendukung](#7-lapisan-pendukung)
8. [Tampilan: layout, partial, CSS, JS](#8-tampilan-layout-partial-css-js)
9. [Database: migrasi](#9-database-migrasi)
10. [Konfigurasi dan deploy](#10-konfigurasi-dan-deploy)
11. [Pengujian otomatis](#11-pengujian-otomatis)
12. [Panduan mencari masalah](#12-panduan-mencari-masalah)
13. [Resep perubahan yang sering dilakukan](#13-resep-perubahan-yang-sering-dilakukan)
14. [File yang tidak dipakai](#14-file-yang-tidak-dipakai)

---

## 1. Konsep dasar: cara Laravel bekerja

Flowmon dibangun dengan **Laravel** memakai pola **MVC** ditambah **Service**:

| Lapisan | Folder | Tugas | Analogi |
|---|---|---|---|
| **Route** | `routes/` | Menentukan alamat URL mana memanggil fungsi mana | Resepsionis |
| **Middleware** | `app/Http/Middleware/` + bawaan Laravel | Pemeriksaan sebelum masuk: sudah login? bahasa apa? | Satpam |
| **Controller** | `app/Http/Controllers/` | Menerima permintaan, mengambil data, memilih tampilan | Pelayan |
| **Model** | `app/Models/` | Mewakili satu tabel database | Lemari arsip |
| **Service** | `app/Services/` | Logika bisnis yang rumit (urai pesan, hitung volume, cek alert) | Dapur |
| **View** | `resources/views/` | Template HTML (Blade) yang dilihat pengguna | Piring saji |
| **Command** | `app/Console/Commands/` | Perintah konsol / proses latar belakang | Petugas malam |

Aturan praktis:

- **Ada yang salah di tampilan?** Lihat **view** (`resources/views/…`) dan **CSS/JS** (`public/…`).
- **Angka yang tampil salah?** Lihat **controller** halaman itu, lalu **service** yang dipanggilnya.
- **Data tidak masuk?** Lihat **proses latar belakang** (bagian 5).

---

## 2. Peta folder

```
flowmon/
├── app/
│   ├── Console/Commands/      ← perintah php artisan flowmon:*
│   │   ├── ListenMqtt.php         penerima MQTT (selalu berjalan)
│   │   ├── RecalcWindows.php      hitung ulang pemakaian harian
│   │   ├── CheckAlerts.php        jalankan pemeriksaan alert
│   │   ├── ReprocessMessages.php  proses ulang pesan diabaikan/gagal
│   │   ├── InitApp.php            buat akun admin + data awal
│   │   └── PublishTest.php        kirim pesan contoh (uji lokal)
│   ├── Http/
│   │   ├── Controllers/       ← satu controller per menu
│   │   │   ├── AuthController.php        masuk / keluar
│   │   │   ├── DashboardController.php   Ringkasan
│   │   │   ├── PemakaianController.php   Pemakaian Harian + ekspor CSV
│   │   │   ├── GrafikController.php      Grafik Aliran
│   │   │   ├── KesehatanController.php   Kesehatan Meter
│   │   │   ├── AlertController.php       Alert
│   │   │   ├── LogController.php         Log Data
│   │   │   └── PengaturanController.php  Pengaturan (5 tab)
│   │   └── Middleware/
│   │       └── SetLocale.php      pilih bahasa dari cookie
│   ├── Models/                ← satu model per tabel
│   ├── Services/              ← logika inti
│   │   ├── MessageReceiver.php    simpan & olah pesan MQTT
│   │   ├── MessageParser.php      urai isi pesan → nilai meter
│   │   ├── WindowService.php      ambil data & simpan volume harian
│   │   ├── WindowCalculator.php   rumus volume (murni, tanpa database)
│   │   └── AlertChecker.php       aturan alert
│   ├── Support/
│   │   ├── Display.php            format angka, tanggal, status untuk tampilan
│   │   └── AlertRuleCatalog.php   daftar aturan alert (nama, parameter)
│   └── Providers/AppServiceProvider.php   (kosong)
├── bootstrap/app.php          ← daftar route, middleware, penanganan error
├── config/
│   ├── flowmon.php            ← pengaturan MQTT
│   ├── app.php                ← nama aplikasi, zona waktu tampilan
│   ├── database.php, session.php, auth.php …  (bawaan Laravel)
├── database/migrations/       ← struktur tabel
├── lang/id.json               ← terjemahan Bahasa Indonesia
├── public/
│   ├── css/flowmon.css        ← SEMUA gaya tampilan
│   ├── js/flowmon.js          ← SEMUA interaksi (menu, tema, live, grafik)
│   └── images/                ← logo
├── resources/views/           ← template halaman (Blade)
│   ├── layouts/app.blade.php      kerangka: menu samping + bar atas
│   ├── partials/                  potongan yang dipakai ulang
│   └── *.blade.php                satu file per halaman
├── routes/
│   ├── web.php                ← semua alamat halaman
│   └── console.php            ← jadwal tugas otomatis
├── tests/                     ← uji otomatis (PHPUnit)
├── docker/, Dockerfile, compose*.yaml, fm.sh   ← deploy produksi
└── docs/                      ← dokumentasi (manual, dokumen sistem, panduan ini)
```

---

## 3. Alur satu permintaan halaman

Contoh: pengguna membuka **Ringkasan** (`/`).

```mermaid
flowchart LR
    A["Browser<br/>GET /"] --> B["routes/web.php<br/>Route::get('/')"]
    B --> C{"Middleware<br/>auth + SetLocale"}
    C -- "belum login" --> L["redirect /login"]
    C -- "sudah login" --> D["DashboardController<br/>__invoke()"]
    D --> E["Model: Meter, Reading,<br/>UsageWindow, Alert"]
    D --> F["Service: WindowService<br/>running(), buckets()"]
    E --> DB[("PostgreSQL")]
    F --> DB
    D --> G["view('ringkasan', data)"]
    G --> H["layouts/app.blade.php<br/>+ partials"]
    H --> I["HTML + flowmon.css<br/>+ flowmon.js"]
    I --> A
```

Langkah demi langkah:

1. **Route**: [routes/web.php](../../routes/web.php) mencocokkan `/` dengan `DashboardController`.
2. **Middleware**:
   - `auth` (bawaan Laravel) mengalihkan ke `/login` bila belum masuk;
   - `SetLocale` ([app/Http/Middleware/SetLocale.php](../../app/Http/Middleware/SetLocale.php)) membaca cookie `lang` lalu mengatur bahasa. Didaftarkan di [bootstrap/app.php](../../bootstrap/app.php).
3. **Controller**: [DashboardController.php:19](../../app/Http/Controllers/DashboardController.php#L19) `__invoke()` mengumpulkan data.
4. **Model/Service**: mengambil data dari database.
5. **View**: [resources/views/ringkasan.blade.php](../../resources/views/ringkasan.blade.php) mewarisi `layouts/app.blade.php` (`@extends`) dan memakai partial (`@include`).
6. **Browser**: menerima HTML, memuat `public/css/flowmon.css` dan `public/js/flowmon.js`.

**Cara Blade menyusun halaman:**

```
layouts/app.blade.php            ← kerangka (sidebar, top bar, @yield('content'))
 └── ringkasan.blade.php         ← @extends('layouts.app') + @section('content')
      ├── @include('partials.icon')
      ├── @include('partials.barchart')
      └── @include('partials.help')
```

---

## 4. Fitur per fitur

Format tiap fitur: **Route → Controller → Model/Service → View**.

### 4.1 Masuk dan keluar (login/logout)

| Bagian | File | Keterangan |
|---|---|---|
| Route | [routes/web.php](../../routes/web.php) | `GET /login` (nama `login`, middleware `guest`), `POST /login` (`guest` + `throttle:5,1`), `POST /logout` (`auth`) |
| Controller | [AuthController.php](../../app/Http/Controllers/AuthController.php) | `show()` baris 12: tampilkan form · `login()` baris 17: validasi + `Auth::attempt()` · `logout()` baris 38: hapus sesi |
| Model | [User.php](../../app/Models/User.php) | Tabel `users`: kolom `username`, `password` (hash) |
| View | [login.blade.php](../../resources/views/login.blade.php) | Form masuk + panel kiri berlogo. Memakai `partials.headmeta` dan `partials.prefs` |
| Konfigurasi | [config/auth.php](../../config/auth.php), [config/session.php](../../config/session.php), `.env` `SESSION_DRIVER`, `SESSION_LIFETIME` | Sesi disimpan di tabel `sessions` |
| Akun awal | [InitApp.php](../../app/Console/Commands/InitApp.php) | `php artisan flowmon:init` membuat akun admin |

Alur `login()`:

```
validate(username, password)  →  Auth::attempt(['username'=>…, 'password'=>…])
   gagal  → back()->withErrors(...)       (pesan "Incorrect username or password.")
   berhasil → session()->regenerate() → redirect()->intended('/')
```

> **Throttle** `throttle:5,1` artinya maksimal 5 percobaan per 1 menit per IP. Lebih dari itu → halaman error 429.

### 4.2 Bahasa dan tema

| Bagian | File | Keterangan |
|---|---|---|
| Route bahasa | [routes/web.php](../../routes/web.php) | `GET /lang/{lang}` → simpan cookie `lang` (en/id) → kembali ke halaman sebelumnya |
| Middleware | [SetLocale.php](../../app/Http/Middleware/SetLocale.php) | `LOCALES = ['en','id']`; cookie dibaca setiap permintaan |
| Terjemahan | [lang/id.json](../../lang/id.json) | `"Teks Inggris": "Teks Indonesia"`. Di view ditulis `{{ __('Teks Inggris') }}` |
| Tombol | [partials/prefs.blade.php](../../resources/views/partials/prefs.blade.php) | Tautan EN/ID + tombol tema |
| Tema | [partials/headmeta.blade.php](../../resources/views/partials/headmeta.blade.php) (skrip awal) + [flowmon.js:32](../../public/js/flowmon.js#L32) | `html[data-theme=light|dark]`, disimpan di `localStorage` `flowmon.theme` |
| Warna | [flowmon.css](../../public/css/flowmon.css) baris awal | Variabel warna `:root` (terang) dan `[data-theme=dark]` (gelap) |

> Bahasa **default** adalah Inggris (`config/app.php` → `locale`). Uji otomatis memeriksa hal ini.

### 4.3 Ringkasan (`/`)

| Bagian | File | Keterangan |
|---|---|---|
| Route | `Route::get('/', DashboardController::class)` | nama `ringkasan` |
| Controller | [DashboardController.php:19](../../app/Http/Controllers/DashboardController.php#L19) | Satu fungsi `__invoke()` |
| Model | `Meter`, `Reading`, `UsageWindow`, `Alert`, `AlertRule` | |
| Service | `WindowService::running()` (air keluar hari ini), `buckets()` (per jam), `boundsFor()` (batas hari) | |
| View | [ringkasan.blade.php](../../resources/views/ringkasan.blade.php) | `partials.barchart`, `partials.help`, `partials.icon` |
| Live | `@extends('layouts.app', ['live' => 15])` | Halaman dimuat ulang otomatis tiap 15 detik |

Data yang disiapkan controller dan dikirim ke view (`compact(...)` di akhir fungsi):

| Variabel | Isi | Dari mana |
|---|---|---|
| `$meters`, `$meter` | Semua meter / meter terpilih | `Meter::ordered()`, `Meter::pick($r->query('meter'))` |
| `$overview` | Kartu tiap meter (online, air keluar hari ini) | `Reading` terakhir + `running()` |
| `$runningVolume` | Air keluar hari ini | `WindowService::running()` |
| `$hourly`, `$thisHour` | Batang per jam | `WindowService::buckets(…, 3600, 24)` |
| `$daily`, `$avg7`, `$yesterday` | 14 hari terakhir, rata-rata 7 hari, kemarin | `UsageWindow` |
| `$netTotal` | Totalizer net = `pos_total − neg_total` | `Reading` terakhir |
| `$checks` | Daftar cek kesehatan singkat | dihitung di controller |
| `$alerts` | 3 alert terbaru | `Alert` |

### 4.4 Pemakaian Harian (`/pemakaian`)

| Bagian | File | Keterangan |
|---|---|---|
| Route | `GET /pemakaian` (`pemakaian`), `GET /pemakaian/export` (`pemakaian.export`) | |
| Controller | [PemakaianController.php](../../app/Http/Controllers/PemakaianController.php) | `index()` baris 17 · `export()` baris 81 |
| Model | `UsageWindow` (15 per halaman, `simplePaginate`) | |
| Service | `WindowService::buckets()` untuk rincian per jam (`?day=<unix>`); `WindowService::compute()` untuk rentang bebas (`?tab=rentang`) | |
| View | [pemakaian.blade.php](../../resources/views/pemakaian.blade.php) | `partials.barchart`, `partials.meterpicker` |

Parameter URL:

| Parameter | Arti |
|---|---|
| `?meter=2` | Pilih meter (id) |
| `?day=1766559600` | Tampilkan rincian per jam untuk hari yang dimulai pada waktu Unix itu |
| `?tab=rentang&from=…&to=…` | Hitung rentang bebas lewat `WindowService::compute()` (maks. 31 hari, dicek di `index()`) |
| `/pemakaian/export?xf=2026-12-01&xt=2026-12-31&meter=1` | Unduh CSV |

### 4.5 Grafik Aliran (`/grafik`)

| Bagian | File | Keterangan |
|---|---|---|
| Controller | [GrafikController.php:21](../../app/Http/Controllers/GrafikController.php#L21) | `RANGES` (24j / 7h / 30h) menentukan rentang dan lebar rata-rata (*bucket*) |
| Query | SQL `date_bin(...)` | Rata-rata per interval. **Khusus PostgreSQL**: tidak jalan di SQLite |
| View | [grafik.blade.php](../../resources/views/grafik.blade.php) | Memanggil `partials.linechart` 4 kali |
| Partial | [partials/linechart.blade.php](../../resources/views/partials/linechart.blade.php) | Menggambar SVG + garis batas + tabel data |
| JS | [flowmon.js:67](../../public/js/flowmon.js#L67) `initCharts()` | Tooltip dan garis bantu saat mouse digerakkan |

### 4.6 Kesehatan Meter (`/kesehatan`)

| Bagian | File | Keterangan |
|---|---|---|
| Controller | [KesehatanController.php:14](../../app/Http/Controllers/KesehatanController.php#L14) | Pembacaan terakhir + ringkasan 24 jam (SQL agregat) + status setiap aturan alert + batas dari `alert_rules.params` |
| View | [kesehatan.blade.php](../../resources/views/kesehatan.blade.php) | `partials.gauge` (batang progres), `partials.help` |
| Live | `'live' => 15` | |

### 4.7 Alert (`/alert`)

| Bagian | File | Keterangan |
|---|---|---|
| Route | `GET /alert`, `POST /alert/seen-all`, `POST /alert/{alert}/seen` | |
| Controller | [AlertController.php](../../app/Http/Controllers/AlertController.php) | `index()` baris 13 (`?tab=riwayat`, selain itu tab aktif/perlu perhatian; 20 per halaman) · `seen()` baris 27 · `seenAll()` baris 34 |
| Model | [Alert.php](../../app/Models/Alert.php) | Relasi `rule()`, `window()`, `meter()` |
| Format | `Display::alertStatus()`, `alertDuration()`, `alertDetail()` | Teks status, durasi, dan penjelasan alert |
| View | [alert.blade.php](../../resources/views/alert.blade.php) | |
| Angka lonceng | [layouts/app.blade.php:25](../../resources/views/layouts/app.blade.php#L25) | `Alert::whereNull('seen_at')->count()` |

> **Membuka dan menutup** alert bukan tugas controller ini, melainkan `AlertChecker` (bagian 5.3). Controller ini hanya menampilkan alert dan mengisi `seen_at`.

### 4.8 Log Data (`/log`)

| Bagian | File | Keterangan |
|---|---|---|
| Controller | [LogController.php:15](../../app/Http/Controllers/LogController.php#L15) | `?tab=pembacaan` → `Reading` (50/halaman) · `?tab=pesan` → `MqttMessage` (30/halaman), filter `?tanggal=` dan `?status=` |
| Format status | `Display::MESSAGE_STATUSES`, `messageStatus()`, `messageReason()` | Terjemahan alasan pesan diabaikan |
| View | [log.blade.php](../../resources/views/log.blade.php) | |

### 4.9 Pengaturan (`/pengaturan`)

Satu controller menangani 5 tab: `?tab=general|meters|alerts|account|advanced` (`PengaturanController::TABS`, baris 36).

| Tab | Route simpan | Fungsi controller | Disimpan di |
|---|---|---|---|
| Umum | `POST /pengaturan/umum` | `umum()` baris 73 | `settings.window_start` |
| Meter: tambah | `POST /pengaturan/meter` | `meterStore()` baris 94 → `saveMeter()` baris 105 | `meters` |
| Meter: ubah | `POST /pengaturan/meter/{meter}` | `meterUpdate()` baris 99 → `saveMeter()` | `meters` |
| Aturan alert | `POST /pengaturan/alert` | `alert()` baris 185 | `alert_rules.enabled`, `params`, `consecutive_count` |
| Akun | `POST /pengaturan/sandi` (+ throttle 5/menit) | `sandi()` baris 214 | `users.password` |
| Lanjutan | `POST /pengaturan/umum` (field `net_acc`) | `umum()` | `settings.net_acc_check_enabled` |

Pendukung:

| File | Kegunaan |
|---|---|
| `index()` baris 38 | Menyiapkan data semua tab |
| `get()` / `put()` baris 19 / 26 | Baca / tulis tabel `settings` |
| `saveMeter()` baris 105 | Validasi kode unik, mapping JSON, kolom mapping dikenal (`MessageParser::COLUMNS`) |
| [Meter.php](../../app/Models/Meter.php) `suggestMapping()` / `suggestNew()` | Isian awal mapping saat menambah meter |
| [AlertRuleCatalog.php](../../app/Support/AlertRuleCatalog.php) | Nama, keterangan, dan kolom parameter setiap aturan |
| View [pengaturan.blade.php](../../resources/views/pengaturan.blade.php) | `@if ($tab === …)` per tab; `partials.meterfields` untuk form meter |

Pola simpan yang sama di setiap tab:

```
Form POST (+ @csrf)  →  $r->validate([...])  →  simpan ke model
   gagal   → kembali ke form + pesan @error
   berhasil → redirect()->route('pengaturan', ['tab' => …])->with('status', 'pesan')
                (pesan 'status' tampil sebagai toast di layout)
```

---

## 5. Proses latar belakang (data meter)

Bagian ini **tidak dipicu oleh pengguna**, melainkan berjalan terus di server.

```mermaid
flowchart TB
    R["R40A"] -- MQTT --> B["Mosquitto"]
    B --> L["ListenMqtt.php<br/>flowmon:listen"]
    L --> MR["MessageReceiver::handle()"]
    MR -- "simpan mentah" --> M[("mqtt_messages")]
    MR --> P["MessageReceiver::process()"]
    P --> MP["MessageParser::parse()<br/>per meter aktif"]
    MP --> RD[("readings")]
    S["routes/console.php<br/>scheduler"] -- "tiap jam" --> RW["RecalcWindows.php"]
    S -- "tiap menit" --> CA["CheckAlerts.php"]
    RW --> WS["WindowService::recalcRecent()"]
    WS --> WC["WindowCalculator::compute()"]
    WS --> UW[("usage_windows")]
    CA --> AC["AlertChecker::run()"]
    AC --> AL[("alerts")]
    RD --> WS
    RD --> AC
    UW --> AC
```

### 5.1 Menerima data: `flowmon:listen`

| Urutan | File | Fungsi | Tugas |
|---|---|---|---|
| 1 | [ListenMqtt.php](../../app/Console/Commands/ListenMqtt.php) | `handle()` | Sambung ke broker (`config/flowmon.php`), subscribe topik `MQTT_TOPIC`, sambung ulang otomatis (jeda 1→60 detik), putar ulang file cadangan tiap 60 detik |
| 2 | [MessageReceiver.php:14](../../app/Services/MessageReceiver.php#L14) | `handle()` | Simpan pesan mentah (`status = baru`). Gagal simpan → tulis ke `storage/app/spool/mqtt.jsonl` |
| 3 | [MessageReceiver.php:42](../../app/Services/MessageReceiver.php#L42) | `process()` | Cari meter aktif yang cocok topik (`Meter::acceptsTopic()`), olah per meter, tentukan status akhir |
| 4 | [MessageReceiver.php:71](../../app/Services/MessageReceiver.php#L71) | `processFor()` | Urai pesan untuk satu meter → `Reading::insertOrIgnore()`; bila waktu sama sudah ada → lengkapi kolom kosong |
| 5 | [MessageParser.php:71](../../app/Services/MessageParser.php#L71) | `parse()` | Ratakan JSON `sensorDatas`, cocokkan `flag` dengan mapping, ambil `time`, skala sinyal (÷ `SIGNAL_SCALE` 40,95) |
| 6 | [MessageReceiver.php:115](../../app/Services/MessageReceiver.php#L115) | `finish()` | Simpan status `ok` / `diabaikan` / `gagal` + alasan |

Konstanta penting di [MessageParser.php](../../app/Services/MessageParser.php):

| Konstanta | Isi |
|---|---|
| `INTS`, `FLOATS` (baris 11–13) | Kolom yang dikenal (bilangan bulat / desimal) |
| `BLIIOT_DEFAULT` (baris 27) | Mapping default REG R40A |
| `SIGNAL_SCALE` (baris 50) | 40,95: pembagi sinyal up/down |
| `COLUMNS` (baris 53) | Semua kolom yang boleh dipakai di mapping |

### 5.2 Menghitung pemakaian harian: `flowmon:recalc`

| Urutan | File | Fungsi | Tugas |
|---|---|---|---|
| 1 | [routes/console.php](../../routes/console.php) | `Schedule::command('flowmon:recalc')->hourly()` | Jadwal tiap jam |
| 2 | [RecalcWindows.php](../../app/Console/Commands/RecalcWindows.php) | `handle()` | Argumen `{days=3}` |
| 3 | [WindowService.php:149](../../app/Services/WindowService.php#L149) | `recalcRecent()` | Untuk tiap meter aktif dan tiap hari yang sudah selesai |
| 4 | [WindowService.php:23](../../app/Services/WindowService.php#L23) | `boundsFor()` | Batas hari dari `settings.window_start` (default 09:00) |
| 5 | [WindowService.php:31](../../app/Services/WindowService.php#L31) | `compute()` | Ambil pembacaan dari database → kirim ke kalkulator |
| 6 | [WindowCalculator.php:19](../../app/Services/WindowCalculator.php#L19) | `compute()` | **Rumus inti**: buang lonjakan, deteksi reset, Δ maju − Δ balik, cari celah, cek silang integrasi laju |
| 7 | [WindowService.php:116](../../app/Services/WindowService.php#L116) | `store()` | Simpan ke `usage_windows` (tidak menimpa hasil dengan `no_data`) |

Konstanta rumus di [WindowCalculator.php:7-14](../../app/Services/WindowCalculator.php#L7-L14):

| Konstanta | Nilai | Arti |
|---|---|---|
| `TOL` | 0,5 m³ | Toleransi derau totalizer |
| `CAP_PER_SEC` | 0,05 m³/detik | Kenaikan wajar maksimal |
| `SPIKE_RUN` | 3 | Lonjakan yang kembali dalam ≤ 3 pembacaan dibuang |
| `MAX_GAP` | 300 detik | Jeda lebih dari ini = "Data bolong" |
| `RESET_RATIO` | 0,5 | Totalizer turun di bawah 50 % = dianggap reset |
| `BACKFLOW_M3` | 0,1 m³ | Ambang aliran balik |
| `CROSS_PCT` | 2 % | Toleransi cek silang dengan integrasi laju (selebihnya `mismatch`) |
| `FLOW_COVER` | 0,99 | Cek silang hanya bila data laju ≥ 99 % |

Fungsi lain di [WindowService.php](../../app/Services/WindowService.php) yang dipakai halaman:

| Fungsi | Baris | Dipakai di |
|---|---|---|
| `buckets()` | 59 | Grafik per jam (Ringkasan, Pemakaian) |
| `running()` | 99 | Air keluar hari ini |
| `tz()` | 17 | Zona waktu tampilan (`display_timezone` di [config/app.php](../../config/app.php), saat ini Asia/Jakarta) |

### 5.3 Memeriksa alert: `flowmon:check-alerts`

| Urutan | File | Fungsi | Tugas |
|---|---|---|---|
| 1 | [routes/console.php](../../routes/console.php) | `->everyMinute()->withoutOverlapping()` | Jadwal tiap menit |
| 2 | [CheckAlerts.php](../../app/Console/Commands/CheckAlerts.php) | `handle()` | Panggil `AlertChecker::run()` |
| 3 | [AlertChecker.php:19](../../app/Services/AlertChecker.php#L19) | `run()` | Tutup alert aturan/meter yang mati, lalu untuk setiap aturan aktif × meter aktif panggil `check<Kode>()` |
| 4 | baris 53–130 | `checkOffline()`, `checkErrorCode()`, `checkSignalQ()`, `checkWeakSignal()`, `checkTimeRatio()`, `checkZeroFlow()`, `checkBackflow()`, `checkIncompleteWindow()` | Satu fungsi per aturan |
| 5 | baris 152 | `consecutive()` | Pola "N pembacaan berturut-turut" |
| 6 | baris 193 / 208 | `open()` / `close()` | Buka / tutup alert |

> Nama fungsi dibentuk otomatis dari kode aturan: `signal_q` → `checkSignalQ`. Aturan `clock_drift` **tidak punya** `checkClockDrift()`, jadi tidak pernah diperiksa.

### 5.4 Daftar perintah konsol

| Perintah | File | Kapan dipakai |
|---|---|---|
| `php artisan flowmon:init` | InitApp.php | Sekali saat pemasangan |
| `php artisan flowmon:listen` | ListenMqtt.php | Selalu berjalan (kontainer `listener`) |
| `php artisan schedule:work` | (Laravel) | Selalu berjalan (kontainer `scheduler`): menjalankan jadwal di `routes/console.php` |
| `php artisan flowmon:recalc 7` | RecalcWindows.php | Hitung ulang 7 hari terakhir secara manual |
| `php artisan flowmon:check-alerts` | CheckAlerts.php | Jalankan cek alert sekali |
| `php artisan flowmon:reprocess --since="2026-12-24 16:00"` | ReprocessMessages.php | Setelah mapping diperbaiki. Opsi: `--status=diabaikan,gagal` (default), `--since=`, `--until=` (waktu lokal) |
| `php artisan flowmon:publish-test 5` | PublishTest.php | Uji lokal tanpa router |

---

## 6. Model dan tabel

| Model | Tabel | Relasi | Fungsi bantu | Dipakai di |
|---|---|---|---|---|
| [User](../../app/Models/User.php) | users | – | – | AuthController, PengaturanController::sandi |
| [Meter](../../app/Models/Meter.php) | meters | – | `ordered()`, `active()`, `pick()`, `acceptsTopic()`, `suggestMapping()`, `label()` | Hampir semua controller, MessageReceiver, AlertChecker |
| [MqttMessage](../../app/Models/MqttMessage.php) | mqtt_messages | – | – | MessageReceiver, LogController, ReprocessMessages |
| [Reading](../../app/Models/Reading.php) | readings | `meter()` | – | Semua halaman data, WindowService, AlertChecker |
| [UsageWindow](../../app/Models/UsageWindow.php) | usage_windows | `meter()` | – | Ringkasan, Pemakaian, AlertChecker |
| [AlertRule](../../app/Models/AlertRule.php) | alert_rules | – | – | AlertChecker, Kesehatan, Pengaturan |
| [Alert](../../app/Models/Alert.php) | alerts | `rule()`, `window()`, `meter()` | – | AlertController, Ringkasan, layout |
| [Setting](../../app/Models/Setting.php) | settings | – | `read($key, $default)` | WindowService, PengaturanController |

Rincian kolom ada di [Dokumen Sistem → Kamus data](../sistem/DOKUMEN-SISTEM.md#9-kamus-data).

---

## 7. Lapisan pendukung

### 7.1 `app/Support/Display.php`: format tampilan

Semua angka, tanggal, dan label status **untuk ditampilkan** dibuat di sini agar seragam. Di view dipanggil lewat alias `D`:

```blade
@use('App\Support\Display', 'D')
{{ D::volume($row->volume_m3) }}
```

| Fungsi | Baris | Hasil |
|---|---|---|
| `num()` / `volume()` | 24 / 34 | Angka dengan pemisah ribuan |
| `local()` | 41 | Ubah UTC → zona waktu tampilan + bahasa aktif |
| `dateTime()`, `short()`, `smart()` | 47 / 53 / 64 | Format tanggal |
| `ago()`, `agoFrom()`, `duration()` | 75 / 91 / 97 | "2 menit lalu", "1 jam 35 mnt" |
| `quality()` | 122 | Label + warna kualitas hari (Lengkap / Data bolong / …) |
| `alertStatus()`, `alertDuration()`, `alertDetail()` | 137 / 147 / 162 | Teks alert |
| `MESSAGE_STATUSES`, `messageStatus()`, `messageReason()` | 226 / 234 / 242 | Status dan alasan pesan MQTT |

### 7.2 `app/Support/AlertRuleCatalog.php`: katalog aturan alert

`RULES` (baris 12) berisi untuk setiap kode aturan: **nama, keterangan, apakah memakai "N berturut-turut", dan daftar parameter** (kunci, label, satuan). Form Pengaturan → Aturan alert dan halaman Kesehatan dibuat otomatis dari daftar ini.

### 7.3 Terjemahan: `lang/id.json`

- Teks di kode ditulis dalam **bahasa Inggris**: `__('Water out today')`.
- Bila bahasa = id, Laravel mencari kunci itu di `lang/id.json`: `"Water out today": "Air keluar hari ini"`.
- Bila tidak ditemukan, teks Inggris yang tampil. Jadi teks yang muncul dalam bahasa Inggris saat mode ID berarti **kuncinya belum ada** di `id.json`.
- Teks dengan isian: `__('Last data :ago', ['ago' => $x])` ↔ `"Last data :ago": "Data terakhir :ago"`.

---

## 8. Tampilan: layout, partial, CSS, JS

### 8.1 Layout utama: `resources/views/layouts/app.blade.php`

| Baris (kira-kira) | Bagian |
|---|---|
| awal | `<html lang>` + `@include('partials.headmeta')` |
| 25 | Hitung `$unseenAlerts` (angka lonceng) |
| 30–50 | **Sidebar**: logo + daftar menu (array `$groups`, diulang dengan `@foreach`) |
| 52–76 | **Top bar**: tombol ☰, Live + jam, `partials.prefs`, lonceng, menu akun |
| 78–79 | `<div class="content" data-live-root="15">`, tempat `@yield('content')` |
| 84–91 | Toast pesan `session('status')` + `<script src="js/flowmon.js?v=…">` (versi = waktu ubah file, agar cache browser diperbarui) |

Variabel yang dikirim halaman ke layout: `@extends('layouts.app', ['title' => …, 'live' => 15])`.

### 8.2 Partial (`resources/views/partials/`)

| File | Kegunaan | Parameter utama |
|---|---|---|
| headmeta | `<meta>`, favicon, font, CSS, skrip tema awal | – |
| prefs | Tombol EN/ID + tema | – |
| icon | Ikon SVG | `name`, `size`, `stroke` |
| help | Ikon **?** dengan tooltip | `text` |
| barchart | Grafik batang (per jam / per hari) | `bars` [label, v, tip, dim, href], `avg`, `w`, `h`, `every`, `title` |
| linechart | Grafik garis | `$c` (title, points, unit, lines = garis batas, vlines), `$t0`, `$t1`, `$bsec`, `$xfmt`, `$tz` |
| gauge | Batang progres dengan rentang normal | `$value`, `$min`, `$max`, `$zone`, `$tick` (batas alert), `$state` |
| meterpicker | Tombol pilih meter | `meters`, `meter` |
| meterfields | Isian form meter (kode, nama, topik, mapping) | `meter` |

### 8.3 CSS: `public/css/flowmon.css`

Satu file, dibagi per bagian (cari komentar `/* ---------- … */`):

| Baris | Bagian |
|---|---|
| 1–154 | Variabel warna terang/gelap, font, dasar |
| 155 | Shell (sidebar + main) · 198: sidebar ciut |
| 271 | Indikator live |
| 288 | Judul halaman |
| 318 | Kartu dan grid · 343: kartu utama (hero) |
| 369 | Tooltip **?** |
| 388 | Pill status |
| 415 | Kartu meter · 432: Ringkasan air keluar |
| 461 | Tab pengaturan |
| 513 | Grafik · 540: tabel |
| 559 | Form dan tombol · 599: sakelar · 608: segmented control |
| 648 | Toast · 661: halaman login |
| 696 | **Responsif** (breakpoint 1180 / 920 / 860 / 640 px) |

> Mengubah warna utama cukup di variabel `:root` dan `[data-theme="dark"]` di bagian atas file.

### 8.4 JavaScript: `public/js/flowmon.js`

Tanpa pustaka tambahan. Bekerja lewat atribut `data-*` di HTML:

| Baris | Fitur | Atribut HTML |
|---|---|---|
| 11 | Buka/tutup sidebar | `[data-nav-toggle]`, `[data-nav-close]`, kelas `html.side-mini`, `body.nav-open` |
| 32 | Ganti tema | `[data-theme-toggle]` |
| 42 | Menu akun | `.usermenu` (`<details>`) |
| 59 | Toast | `[data-toast-close]` |
| 67 | Grafik interaktif | `<svg data-chart='{"pts":[[x,y,"waktu","nilai"],…]}'>` |
| 152 | Live refresh | `[data-live-root=N]`, `[data-live-toggle]` |

Live refresh: setiap N detik halaman diambil ulang dengan `fetch`, lalu isi `.content` ditukar tanpa memuat ulang penuh. Live berhenti saat tab tersembunyi, saat pengguna mengetik, atau saat dimatikan lewat tombol Live.

---

## 9. Database: migrasi

Dijalankan berurutan dengan `php artisan migrate` (di produksi otomatis lewat `docker/php/entrypoint.sh`).

| File | Isi |
|---|---|
| 0001_01_01_000000_create_users_table | users, password_reset_tokens, sessions (bawaan) |
| 0001_01_01_000001 / 000002 | cache, jobs (bawaan) |
| 2026_11_11_185900_create_flowmon_tables | users → username; mqtt_messages, readings, usage_windows, alert_rules, alerts, settings |
| 2026_11_11_190435_relax_generated_columns | pos_total/neg_total boleh kosong |
| 2026_11_13_000000_translate_alert_rule_names | Nama aturan → bahasa Inggris |
| 2026_11_13_000100_remove_duplicate_open_alerts | Bersihkan alert ganda |
| 2026_12_24_000000_add_meters | Tabel meters + kolom meter_id (multi-meter) |
| 2026_12_24_000100_widen_signal_columns | signal_up/down → decimal(8,2) |
| 2026_12_24_000200_scale_signal_strength | Skala ulang sinyal lama ÷ 40,95 |

> **Jangan mengubah file migrasi yang sudah dijalankan di produksi.** Buat file migrasi baru: `php artisan make:migration nama_perubahan`.

---

## 10. Konfigurasi dan deploy

### 10.1 File `.env` (tidak masuk git)

| Kunci | Kegunaan |
|---|---|
| `APP_KEY` | Kunci enkripsi (dibuat `php artisan key:generate`) |
| `APP_URL`, `APP_ENV`, `APP_DEBUG` | Alamat dan mode aplikasi (`APP_DEBUG=false` di produksi) |
| `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Koneksi PostgreSQL |
| `MQTT_HOST`, `MQTT_PORT`, `MQTT_USERNAME`, `MQTT_PASSWORD`, `MQTT_TOPIC`, `MQTT_CLIENT_ID` | Broker MQTT (dibaca [config/flowmon.php](../../config/flowmon.php)) |
| `SESSION_DRIVER`, `SESSION_LIFETIME` | Sesi login |

> Setelah mengubah `.env` di produksi, jalankan ulang kontainer (entrypoint menjalankan `config:cache`).

### 10.2 Docker (produksi)

| File | Isi |
|---|---|
| [Dockerfile](../../Dockerfile) | Image PHP aplikasi |
| [compose.prod.yaml](../../compose.prod.yaml) | Layanan: `postgres`, `mosquitto`, `app` (web), `listener` (`flowmon:listen`), `scheduler` (`schedule:work`), `caddy` (HTTPS) |
| [compose.vps.yaml](../../compose.vps.yaml) | Penyesuaian untuk VPS |
| [docker/php/entrypoint.sh](../../docker/php/entrypoint.sh) | Saat start: buat folder storage, **migrate** (hanya kontainer web), `config:cache`, `route:cache`, `view:cache` |
| [docker/caddy/Caddyfile](../../docker/caddy/Caddyfile) | Domain dan HTTPS |
| [docker/mosquitto/](../../docker/mosquitto/) | Konfigurasi broker dan ACL |
| [fm.sh](../../fm.sh) | Singkatan `docker compose -f compose.prod.yaml -f compose.vps.yaml --env-file .env.production …` |

### 10.3 Lokal (pengembangan)

```
php artisan serve          ← web di http://127.0.0.1:8000
php artisan flowmon:listen ← penerima MQTT (terminal terpisah)
php artisan schedule:work  ← jadwal recalc & alert (terminal terpisah)
```

---

## 11. Pengujian otomatis

Jalankan: `php artisan test`. Pengujian memakai SQLite di memori (lihat [phpunit.xml](../../phpunit.xml)), jadi database Anda tidak tersentuh.

| File | Jumlah uji | Yang diuji |
|---|---|---|
| tests/Unit/MessageParserTest.php | 7 | Penguraian JSON datar |
| tests/Unit/BliiotParserTest.php | 12 | Format `sensorDatas` R40A, skala sinyal |
| tests/Unit/WindowCalculatorTest.php | 8 | Rumus volume, reset, celah, lonjakan |
| tests/Unit/DisplayTest.php | 7 | Format angka dan waktu |
| tests/Feature/MultiMeterReceiverTest.php | 8 | Satu pesan → beberapa meter, penggabungan pesan terpecah |
| tests/Feature/AlertCheckerTest.php | 7 | Buka/tutup alert |
| tests/Feature/ExampleTest.php | 7 | Halaman login, bahasa default, akses tanpa login |

> Setelah mengubah kode, jalankan `php artisan test`. Semua harus lulus (**passed**) sebelum commit.

---

## 12. Panduan mencari masalah

### 12.1 Alat bantu umum

| Alat | Perintah / lokasi | Kegunaan |
|---|---|---|
| Log aplikasi | `storage/logs/laravel.log` | Pesan error lengkap (*stack trace*) |
| Log kontainer | `./fm.sh logs -f listener` (atau `app`, `scheduler`) | Keluaran proses di produksi |
| Tinker | `php artisan tinker` | Coba perintah PHP/Eloquent langsung, misalnya `App\Models\Reading::latest('measured_at')->first()` |
| Daftar route | `php artisan route:list` | Cek URL → controller |
| Bersihkan cache | `php artisan optimize:clear` | Setelah ubah config/route/view tapi tidak berubah |
| Pantau MQTT | `mosquitto_sub -h … -u … -P … -t "#" -v` | Lihat pesan yang benar-benar dikirim router |
| Mode debug | `.env` `APP_DEBUG=true` (**hanya lokal**) | Error tampil detail di browser |

### 12.2 Gejala → di mana mencari

| Gejala | Kemungkinan penyebab | Lihat di |
|---|---|---|
| **Tidak bisa login** | Username/sandi salah, akun belum dibuat | `AuthController::login()`; cek `php artisan tinker` → `App\Models\User::pluck('username')`. Reset sandi lewat tinker: `App\Models\User::where('username','admin')->update(['password'=>bcrypt('sandiBaru123')])` |
| **Error 429** saat login | Lebih dari 5 percobaan/menit | `routes/web.php` `throttle:5,1`; tunggu 1 menit |
| **Error 419 (Page Expired)** | Sesi habis / token CSRF kedaluwarsa | Muat ulang halaman. `SESSION_LIFETIME` di `.env` |
| **Semua meter Offline** | `flowmon:listen` mati, broker mati, router tidak kirim | Log `listener`; **Log Data → Pesan masuk** (ada pesan baru?); `mosquitto_sub` |
| **Satu meter Offline**, lainnya Online | Meter tidak merespons di RS485, mapping salah, meter nonaktif | **Pesan masuk** → kolom Alasan (`M2: …`); `MessageReceiver::processFor()`; mapping di Pengaturan → Meter |
| **Pesan "Diabaikan"** | Tidak ada nilai yang cocok dengan mapping, topik tidak cocok | `Display::messageReason()` untuk arti alasan; `MessageParser::parse()`; `Meter::acceptsTopic()` |
| **Pesan "Gagal"** | Pesan bukan JSON, error database | Kolom Alasan; `storage/logs/laravel.log` |
| **Angka sinyal up/down aneh** (ribuan) | Skala | `MessageParser::SIGNAL_SCALE`, migrasi `scale_signal_strength` |
| **Volume harian "–" atau terlalu besar** | Celah data, reset totalizer, data uji tercampur | `WindowCalculator::compute()` dan `delta()`; kolom `flags` di `usage_windows`; hitung ulang `php artisan flowmon:recalc 7` |
| **Hari "Perlu dicek" (mismatch)** | Totalizer vs integrasi laju berbeda > 2 % | `WindowCalculator::CROSS_PCT`, `integrateFlow()` |
| **Pemakaian hari ini tidak bertambah** | Tidak ada pembacaan baru | `WindowService::running()`; Log Data → Pembacaan |
| **Pemakaian harian kemarin belum muncul** | Scheduler mati | Log `scheduler`; jalankan manual `flowmon:recalc` |
| **Alert tidak pernah muncul** | Aturan mati, scheduler mati, batas terlalu longgar | Pengaturan → Aturan alert; `AlertChecker::check…()`; `flowmon:check-alerts` manual |
| **Alert muncul terus (palsu)** | Batas terlalu ketat | Naikkan `consecutive_count` ("Setelah … berturut-turut") |
| **Grafik kosong di lokal (SQLite)** | `date_bin()` khusus PostgreSQL | `GrafikController`; pakai PostgreSQL |
| **Perubahan view/route/config tidak terlihat** di produksi | Cache Laravel | `php artisan optimize:clear` atau restart kontainer |
| **Perubahan CSS/JS tidak terlihat** | Cache browser | Tekan Ctrl+F5 |
| **Teks masih bahasa Inggris saat mode ID** | Kunci belum ada di `lang/id.json` | Tambahkan kunci (bagian 7.3) |
| **Halaman tidak update otomatis** | Live dijeda, halaman tanpa `live` | Tombol Live; `@extends(..., ['live' => N])`; `flowmon.js` baris 152 |
| **Error 500** | Exception di controller/view | `storage/logs/laravel.log` (baris paling bawah) |

### 12.3 Pertanyaan cepat lewat tinker

```php
// Pembacaan terakhir tiap meter
App\Models\Meter::all()->map(fn($m) => [$m->code, App\Models\Reading::where('meter_id',$m->id)->max('measured_at')]);

// 5 pesan terakhir dan statusnya
App\Models\MqttMessage::latest('id')->take(5)->get(['id','received_at','status','error']);

// Alert yang masih terbuka
App\Models\Alert::whereNull('closed_at')->with('rule','meter')->get();

// Hasil pemakaian 3 hari terakhir meter 1
App\Models\UsageWindow::where('meter_id',1)->latest('window_start_at')->take(3)->get(['window_start_at','volume_m3','quality','flags']);
```

---

## 13. Resep perubahan yang sering dilakukan

### 13.1 Menambah halaman baru

1. **Controller**: `php artisan make:controller NamaController` → tulis fungsi yang `return view('nama', [...])`.
2. **Route**: di [routes/web.php](../../routes/web.php), di dalam grup `Route::middleware('auth')`:
   `Route::get('/nama', NamaController::class)->name('nama');`
3. **View**: buat `resources/views/nama.blade.php`:
   ```blade
   @extends('layouts.app', ['title' => __('Page name')])
   @section('content')
       <div class="head"><h1>{{ __('Page name') }}</h1></div>
       <section class="card">…</section>
   @endsection
   ```
4. **Menu**: tambahkan `['nama', __('Page name'), 'ikon']` ke array `$groups` di [layouts/app.blade.php](../../resources/views/layouts/app.blade.php).
5. **Terjemahan**: tambahkan `"Page name": "Nama halaman"` ke [lang/id.json](../../lang/id.json).

### 13.2 Menambah aturan alert baru

1. [AlertRuleCatalog.php](../../app/Support/AlertRuleCatalog.php): tambahkan entri di `RULES` (kode, nama, keterangan, parameter).
2. [AlertChecker.php](../../app/Services/AlertChecker.php): tambahkan fungsi `checkNamaKode(AlertRule $r)` yang memanggil `open()`/`close()` atau `consecutive()`.
3. Masukkan baris ke tabel `alert_rules`: lewat migrasi baru, atau tambahkan ke daftar `$rules` di [InitApp.php](../../app/Console/Commands/InitApp.php) lalu jalankan `flowmon:init` (memakai `insertOrIgnore`, aman diulang).
4. Tambahkan terjemahan ke `lang/id.json` dan uji di `tests/Feature/AlertCheckerTest.php`.

### 13.3 Menambah kolom pembacaan baru (nilai meter baru)

1. Migrasi baru: tambah kolom di `readings`.
2. [MessageParser.php](../../app/Services/MessageParser.php): tambahkan nama kolom ke `INTS` atau `FLOATS` (otomatis masuk `COLUMNS`, sehingga diterima di mapping).
3. [Reading.php](../../app/Models/Reading.php): tambah `casts` bila perlu.
4. Tampilkan di view (misalnya `log.blade.php`) dan isi mapping meter di Pengaturan → Meter.

### 13.4 Menambah meter (tanpa mengubah kode)

Pengaturan → Meter → **Tambah meter**, isi mapping sesuai REG di R40A. Bila ada pesan lama yang ingin dibaca ulang: `php artisan flowmon:reprocess --since="YYYY-MM-DD HH:MM"` lalu `php artisan flowmon:recalc N`.

### 13.5 Mengubah teks atau terjemahan

- Teks Indonesia saja: ubah nilainya di `lang/id.json`.
- Teks Inggris (sumber): ubah di view/controller **dan** kunci di `lang/id.json` harus ikut diganti persis sama.

---

## 14. File yang tidak dipakai

| File | Keterangan |
|---|---|
| `resources/views/welcome.blade.php` | Halaman bawaan Laravel, tidak ada route ke sini |
| `resources/css/app.css`, `resources/js/app.js`, `vite.config.js` | Bawaan Vite; Flowmon memakai `public/css` dan `public/js` langsung (tanpa build) |
| `livewire/livewire` (composer.json) | Terpasang tetapi tidak dipakai di view |
| `database/factories/UserFactory.php`, `database/seeders/DatabaseSeeder.php` | Bawaan; data awal dibuat `flowmon:init` |

Semuanya aman dibiarkan. Bila ingin dihapus, lakukan dalam satu commit terpisah lalu jalankan `php artisan test`.

---

*Flowmon · Tunas Industrial*
