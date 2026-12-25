# Dokumen Sistem Flowmon

**Spesifikasi Kebutuhan Perangkat Lunak (SRS), Use Case, Activity Diagram, dan Rancangan Database (ERD)**

| | |
|---|---|
| Sistem | Flowmon: pemantauan flow meter ultrasonik |
| Pemilik | Tunas Industrial |
| Versi dokumen | 1.0 |
| Cakupan versi aplikasi | Branch `feature/multi-meter` (multi-meter, dwibahasa, tema terang/gelap) |

> Diagram di dokumen ini ditulis dengan **Mermaid**. Diagram tampil langsung bila file dibuka di GitHub atau VS Code (dengan ekstensi Mermaid), dan sudah tergambar di versi PDF.

---

## Daftar isi

1. [Pendahuluan](#1-pendahuluan)
2. [Deskripsi umum sistem](#2-deskripsi-umum-sistem)
3. [Kebutuhan fungsional](#3-kebutuhan-fungsional)
4. [Kebutuhan non-fungsional](#4-kebutuhan-non-fungsional)
5. [Kebutuhan antarmuka](#5-kebutuhan-antarmuka)
6. [Use case](#6-use-case)
7. [Activity diagram](#7-activity-diagram)
8. [Rancangan database (ERD)](#8-rancangan-database-erd)
9. [Kamus data](#9-kamus-data)
10. [Matriks keterlacakan](#10-matriks-keterlacakan)

---

## 1. Pendahuluan

### 1.1 Tujuan

Dokumen ini menjelaskan **apa yang harus dilakukan** sistem Flowmon (kebutuhan), **siapa yang memakainya** (use case), **bagaimana alur kerjanya** (activity diagram), dan **bagaimana data disimpan** (ERD dan kamus data).

Dokumen ini menjadi acuan bersama untuk pengembang, teknisi lapangan, dan pemilik sistem saat mengembangkan, menguji, atau memelihara Flowmon.

### 1.2 Ruang lingkup

Flowmon adalah aplikasi web untuk memantau **air yang keluar** dari stasiun pompa melalui flow meter ultrasonik (converter TUF-2000). Sistem:

- menerima data meter secara otomatis lewat router 4G **BLIIoT R40A** dan protokol **MQTT**;
- menyimpan seluruh pesan mentah dan hasil pembacaannya;
- menghitung **volume air keluar** per hari (jendela 09:00 → 09:00), per jam, dan rentang bebas;
- memantau **kesehatan meter** (sinyal, time ratio, kode error);
- membuat **alert** otomatis bila ada kondisi tidak normal;
- menyediakan laporan yang bisa diunduh (CSV).

Di luar cakupan: kontrol pompa/aktuator, notifikasi WhatsApp/email, manajemen banyak akun dan peran, serta konfigurasi router R40A (dilakukan di perangkat router).

### 1.3 Definisi dan singkatan

| Istilah | Arti |
|---|---|
| **Converter / meter** | Flow meter ultrasonik TUF-2000 yang mengukur aliran di pipa. |
| **R40A** | Router 4G BLIIoT yang membaca meter lewat RS485/Modbus dan mengirim data lewat MQTT. |
| **MQTT** | Protokol pesan ringan *publish/subscribe*. |
| **Broker** | Server MQTT perantara (Mosquitto). |
| **Topik** | Alamat kanal pesan MQTT, misalnya `r40a/flowmeter`. |
| **Mapping** | Pasangan kolom data Flowmon ↔ titik data (REG) di pesan R40A. |
| **Pembacaan (reading)** | Satu set nilai meter pada satu waktu. |
| **Jendela (window)** | Periode satu hari pemakaian, default 09:00 sampai 09:00 hari berikutnya. |
| **Totalizer** | Total kumulatif aliran maju (*pos*) dan balik (*neg*) yang dihitung meter. |
| **Volume bersih** | Volume maju dikurangi volume balik dalam satu periode. |
| **Kualitas sinyal (Q)** | Mutu sinyal ultrasonik (0–99). |
| **Time ratio** | Rasio waktu tempuh terukur dengan perkiraan (normal ±100 %). |
| **Alert** | Peringatan yang dibuat sistem saat aturan pemeriksaan terlanggar. |
| **SRS** | *Software Requirements Specification*. |
| **FR / NFR** | Kebutuhan fungsional / non-fungsional. |
| **UC** | *Use case*. |

### 1.4 Referensi

- Manual pengguna: [docs/manual/MANUAL.md](../manual/MANUAL.md)
- Manual router BLIIoT R40A
- Manual converter TUF-2000 (register Modbus)
- IEEE 830 / ISO/IEC/IEEE 29148: struktur SRS

---

## 2. Deskripsi umum sistem

### 2.1 Perspektif produk dan arsitektur

Flowmon adalah sistem mandiri yang berjalan di server (Docker di produksi) dan dibuka lewat browser.

```mermaid
flowchart LR
    subgraph Lapangan["Lokasi pompa"]
        M1["Flow meter 1<br/>(slave 1)"]
        M2["Flow meter 2<br/>(slave 2)"]
        R["Router R40A<br/>(4G)"]
        M1 -- "RS485 / Modbus" --- R
        M2 -- "RS485 / Modbus<br/>(daisy chain)" --- R
    end
    subgraph Server["Server Flowmon"]
        B["Broker MQTT<br/>(Mosquitto)"]
        L["Proses listener<br/>flowmon:listen"]
        SCH["Penjadwal<br/>(scheduler)"]
        W["Aplikasi web<br/>(Laravel)"]
        DB[("PostgreSQL")]
        B --> L --> DB
        SCH -- "hitung jendela tiap jam<br/>cek alert tiap menit" --> DB
        W <--> DB
    end
    R -- "MQTT (JSON sensorDatas)" --> B
    U["Pengguna<br/>(browser PC / HP)"] -- "HTTPS" --> W
```

### 2.2 Fungsi utama

1. **Akuisisi data**: menerima, menyimpan, dan mengurai pesan MQTT dari R40A untuk beberapa meter sekaligus.
2. **Perhitungan volume**: volume harian, per jam, berjalan (hari ini), dan rentang bebas, lengkap dengan label kualitas data.
3. **Pemantauan**: ringkasan, grafik, dan kesehatan meter dengan pembaruan otomatis.
4. **Alert**: pemeriksaan otomatis tiap menit, pembukaan dan penutupan alert otomatis.
5. **Laporan**: ekspor pemakaian harian ke CSV.
6. **Pengaturan**: jam mulai hari, meter dan mapping, aturan alert, kata sandi.

### 2.3 Karakteristik pengguna

| Pengguna | Deskripsi | Akses |
|---|---|---|
| **Pengguna (operator/admin)** | Staf operasional yang memantau pemakaian air dan menindaklanjuti alert. Tidak perlu latar belakang IT. | Semua menu web. Satu akun bersama, satu peran. |
| **Teknisi / admin server** | Memasang server, mengatur router dan mapping, menjalankan perintah perawatan. | Konsol server (perintah `flowmon:*`) + menu web. |

### 2.4 Lingkungan operasi

| Komponen | Spesifikasi |
|---|---|
| Server | Linux (Docker) di produksi; Windows untuk pengembangan lokal |
| Runtime | PHP 8.5, Laravel 13 |
| Database | PostgreSQL 16 (pengujian otomatis memakai SQLite) |
| Broker MQTT | Mosquitto (port 1883, dengan username/password) |
| Browser | Chrome, Edge, Firefox, Safari versi terbaru (PC dan HP) |
| Perangkat lapangan | Converter TUF-2000 (RS485/Modbus), router BLIIoT R40A |

### 2.5 Batasan

- Data hanya masuk lewat MQTT dengan format `sensorDatas` R40A (atau JSON datar dengan nama kolom yang sama).
- Satu R40A bisa mengirim data beberapa meter dalam satu pesan; pemisahan per meter dilakukan dengan **mapping** per meter.
- R40A memecah data menjadi beberapa pesan (±11 titik per pesan) dengan waktu yang sama; sistem harus menggabungkannya.
- Nilai sinyal up/down dari register bernilai mentah dan diskalakan di perangkat lunak (÷ 40,95) agar sama dengan layar converter.
- Hanya satu peran pengguna; tidak ada pendaftaran akun dari web.

### 2.6 Asumsi dan ketergantungan

- Jam server tersinkron (NTP); waktu disimpan dalam UTC dan ditampilkan dalam zona waktu aplikasi.
- Koneksi 4G di lokasi tersedia sebagian besar waktu; celah data ditandai, bukan dihilangkan.
- Proses `flowmon:listen` dan penjadwal (`schedule:run` / `schedule:work`) selalu berjalan di server.

---

## 3. Kebutuhan fungsional

Prioritas: **W** = wajib, **P** = penting, **O** = opsional.

### 3.1 Autentikasi dan akun

| ID | Kebutuhan | Prioritas |
|---|---|---|
| FR-01 | Sistem harus meminta **username dan kata sandi** sebelum menampilkan halaman apa pun selain halaman masuk. | W |
| FR-02 | Sistem harus membatasi percobaan masuk menjadi **5 kali per menit** dan menampilkan pesan yang jelas bila salah. | W |
| FR-03 | Pengguna harus bisa **keluar** (logout); sesi dihapus dan token CSRF diperbarui. | W |
| FR-04 | Pengguna harus bisa **mengganti kata sandi** dengan memasukkan kata sandi lama; kata sandi baru minimal **10 karakter** dan harus diulang sama. | W |
| FR-05 | Satu akun boleh dipakai di beberapa perangkat secara bersamaan (sesi per browser). | P |
| FR-06 | Akun awal, aturan alert default, dan pengaturan awal dibuat lewat perintah `flowmon:init`. | W |

### 3.2 Akuisisi data

| ID | Kebutuhan | Prioritas |
|---|---|---|
| FR-07 | Sistem harus berlangganan topik MQTT yang diatur (`MQTT_TOPIC`) dan **menyimpan setiap pesan mentah** beserta waktu terima sebelum diolah. | W |
| FR-08 | Setiap pesan harus diurai **satu kali per meter aktif** yang menerima topik tersebut, memakai mapping meter itu, sehingga satu pesan bisa menghasilkan pembacaan untuk beberapa meter. | W |
| FR-09 | Pembacaan dengan meter dan waktu ukur yang sama harus **digabung** (melengkapi kolom kosong), bukan diduplikasi. | W |
| FR-10 | Setiap pesan harus diberi status **ok / diabaikan / gagal** beserta alasannya (misalnya *M2: meter tidak merespons*). | W |
| FR-11 | Bila database tidak bisa ditulis, pesan disimpan ke **file cadangan** dan diproses ulang otomatis setiap 60 detik. | P |
| FR-12 | Bila koneksi broker putus, listener harus **menyambung ulang** otomatis dengan jeda bertambah (1, 2, 4 … maks. 60 detik). | W |
| FR-13 | Teknisi bisa **memproses ulang** pesan yang diabaikan/gagal (`flowmon:reprocess`), misalnya setelah mapping diperbaiki. | P |
| FR-14 | Nilai sinyal upstream/downstream diskalakan ke rentang 0–99,9 seperti tampilan converter. | P |

### 3.3 Perhitungan volume

| ID | Kebutuhan | Prioritas |
|---|---|---|
| FR-15 | Sistem harus menghitung **volume bersih harian** (maju − balik) per meter untuk jendela jam mulai → jam mulai berikutnya (default 09:00). | W |
| FR-16 | Setiap hari diberi label kualitas: **Lengkap**, **Data bolong** (celah > 5 menit), **Perlu dicek** (totalizer tidak cocok dengan integrasi laju aliran), **Tidak ada data**. | W |
| FR-17 | Sistem harus mendeteksi **reset/lonjakan totalizer** agar tidak terhitung sebagai pemakaian. | W |
| FR-18 | Jendela harian dihitung ulang **setiap jam** untuk 3 hari terakhir (`flowmon:recalc`). | W |
| FR-19 | Sistem harus menampilkan volume **hari ini (berjalan)**, **jam ini**, **kemarin**, dan **rata-rata 7 hari**. | W |
| FR-20 | Sistem harus menampilkan volume **per jam** untuk hari ini dan untuk hari mana pun yang dipilih. | W |
| FR-21 | Pengguna bisa menghitung volume untuk **rentang bebas** (tanggal + jam), maksimal **31 hari**. | P |

### 3.4 Pemantauan dan laporan

| ID | Kebutuhan | Prioritas |
|---|---|---|
| FR-22 | **Ringkasan**: kartu per meter (status online/offline, air keluar hari ini, laju aliran), angka utama hari ini, totalizer net, grafik per jam dan 14 hari, ringkasan kesehatan, dan 3 alert terbaru. | W |
| FR-23 | Meter dianggap **online** bila data terakhir berumur ≤ 5 menit. | W |
| FR-24 | **Pemakaian Harian**: daftar per hari (15 per halaman) dengan status kualitas, grafik per hari yang bisa diklik untuk rincian per jam. | W |
| FR-25 | **Ekspor CSV** pemakaian harian untuk rentang tanggal yang dipilih. | W |
| FR-26 | **Grafik Aliran**: laju aliran, kecepatan, kualitas sinyal, dan time ratio untuk 24 jam / 7 hari / 30 hari, lengkap dengan garis batas alert, tooltip, dan tabel data. | W |
| FR-27 | **Kesehatan Meter**: nilai terkini dan ringkasan 24 jam untuk kualitas sinyal, time ratio, kekuatan sinyal, dan kode error, serta status setiap aturan alert. | W |
| FR-28 | **Log Data**: daftar pembacaan (50 per halaman) dan pesan masuk (30 per halaman) dengan filter tanggal dan status. | P |
| FR-29 | Halaman Ringkasan dan Kesehatan **diperbarui otomatis** setiap 15 detik, Grafik setiap 60 detik; pengguna bisa menjeda. | P |

### 3.5 Alert

| ID | Kebutuhan | Prioritas |
|---|---|---|
| FR-30 | Sistem harus memeriksa aturan alert **setiap menit** untuk setiap meter aktif (`flowmon:check-alerts`). | W |
| FR-31 | Aturan yang didukung: meter offline, kode error, kualitas sinyal rendah, sinyal up/down lemah, time ratio di luar rentang, aliran balik, tidak ada aliran terlalu lama, data harian tidak lengkap. Aturan *jam meter tidak tepat* tersedia di daftar tetapi **belum memiliki pemeriksaan**. | W |
| FR-32 | Aturan berbasis pembacaan memakai parameter **"setelah N pembacaan berturut-turut"** untuk mencegah alert palsu. | W |
| FR-33 | Alert **terbuka** otomatis saat kondisi terjadi dan **tertutup** otomatis saat kondisi normal; maksimal satu alert terbuka per aturan + meter + jendela. | W |
| FR-34 | Alert milik aturan atau meter yang dimatikan ditutup otomatis. | P |
| FR-35 | Pengguna bisa melihat alert **perlu perhatian** dan **riwayat**, menandai satu atau semua alert **dilihat**; jumlah alert belum dilihat tampil di menu dan ikon lonceng. | W |

### 3.6 Pengaturan

| ID | Kebutuhan | Prioritas |
|---|---|---|
| FR-36 | Pengguna bisa mengubah **jam mulai hari** (format 24 jam); berlaku untuk hari yang dihitung setelahnya. | P |
| FR-37 | Pengguna bisa **menambah** dan **mengubah** meter: kode, nama, topik MQTT (opsional), mapping JSON, urutan tampil, dan aktif/nonaktif. Riwayat meter nonaktif tetap disimpan. | W |
| FR-38 | Pengguna bisa mengubah **parameter** dan **status aktif** setiap aturan alert. | W |
| FR-39 | Pengaturan lanjutan: aktifkan pemeriksaan kecocokan volume dengan *Net Acc* meter. | O |

### 3.7 Antarmuka umum

| ID | Kebutuhan | Prioritas |
|---|---|---|
| FR-40 | Tampilan tersedia dalam **bahasa Inggris (default) dan Indonesia**; pilihan disimpan di cookie. | P |
| FR-41 | Tema **terang dan gelap**; mengikuti pengaturan perangkat bila belum dipilih; pilihan disimpan di browser. | P |
| FR-42 | Menu samping bisa **diciutkan** (PC) atau dibuka sebagai laci (HP). | P |
| FR-43 | Istilah teknis diberi penjelasan singkat lewat ikon **?**. | O |

---

## 4. Kebutuhan non-fungsional

| ID | Kategori | Kebutuhan |
|---|---|---|
| NFR-01 | Keandalan | Tidak ada pesan yang hilang saat database bermasalah (cadangan file, FR-11); listener menyambung ulang sendiri (FR-12). |
| NFR-02 | Keandalan | Perhitungan volume bersifat **idempoten**: menghitung ulang jendela yang sama menghasilkan nilai yang sama; jendela berisi hasil tidak ditimpa oleh "tidak ada data". |
| NFR-03 | Integritas data | Pesan mentah selalu disimpan sehingga data bisa diproses ulang. Kolom total (`pos_total`, `neg_total`) dihitung database (*generated column*). |
| NFR-04 | Kinerja | Halaman utama tampil < 2 detik untuk data 1 tahun per meter pada server standar; data grafik dirata-ratakan per interval. |
| NFR-05 | Kinerja | Pesan MQTT diolah < 1 detik sejak diterima. |
| NFR-06 | Keamanan | Kata sandi disimpan sebagai hash (bcrypt); semua formulir dilindungi CSRF; percobaan login dan ganti sandi dibatasi 5/menit. |
| NFR-07 | Keamanan | Broker MQTT memakai username/password; kredensial disimpan di `.env`, bukan di kode. Produksi diakses lewat HTTPS. |
| NFR-08 | Kegunaan | Bisa dipakai operator non-IT: label jelas, status selalu dengan ikon + teks (tidak hanya warna), angka memakai font monospace. |
| NFR-09 | Kegunaan | Responsif untuk layar HP (≥ 360 px) sampai monitor lebar. |
| NFR-10 | Aksesibilitas | Kontras teks memenuhi WCAG AA; elemen bisa difokus dengan keyboard; grafik punya tabel data alternatif. |
| NFR-11 | Pemeliharaan | Teks antarmuka memakai sistem terjemahan (`lang/id.json`); aturan alert terdaftar di satu katalog (`AlertRuleCatalog`). |
| NFR-12 | Pengujian | Tersedia uji otomatis (PHPUnit) untuk parser, perhitungan jendela, penerima multi-meter, dan pemeriksa alert. |
| NFR-13 | Portabilitas | Berjalan di Docker (produksi) maupun lokal (`php artisan serve`). |
| NFR-14 | Waktu | Semua waktu disimpan dalam UTC; tampilan memakai zona waktu aplikasi dan format 24 jam. |

---

## 5. Kebutuhan antarmuka

### 5.1 Antarmuka pengguna

Aplikasi web dengan menu: **Ringkasan, Pemakaian Harian, Grafik Aliran, Kesehatan Meter, Alert, Log Data, Pengaturan**. Rincian tiap layar ada di [manual pengguna](../manual/MANUAL.md).

### 5.2 Antarmuka perangkat keras

| Perangkat | Antarmuka |
|---|---|
| Converter TUF-2000 | RS485 Modbus RTU, alamat slave berbeda per meter (M1 = 1, M2 = 2) |
| Router R40A | Membaca register Modbus secara berkala, mengirim lewat 4G ke broker MQTT |

### 5.3 Antarmuka komunikasi (format pesan MQTT)

Contoh pesan R40A yang diterima:

```json
{
  "sensorDatas": [
    { "flag": "REG21014", "value": "23.41", "status": "1" },
    { "flag": "REG21018", "value": "48613", "status": "1" }
  ],
  "time": "1766600000"
}
```

- `flag` dicocokkan dengan **mapping** meter, misalnya `"flow_rate": "REG21014"`.
- `time` (detik Unix) menjadi waktu ukur. Bila tidak ada, dipakai waktu terima.
- Kolom yang bisa dipetakan: `flow_rate`, `velocity`, `sound_speed`, `pos_int`, `pos_frac`, `neg_int`, `neg_frac`, `error_code`, `working_step`/`step_q`, `signal_quality`, `signal_up`, `signal_down`, `time_ratio`, `net_acc`, `net_today`.

### 5.4 Antarmuka perangkat lunak

| Komponen | Kegunaan |
|---|---|
| PostgreSQL 16 | Penyimpanan utama (jsonb, *generated column*, *partial index*) |
| Mosquitto | Broker MQTT |
| `php-mqtt/client` | Klien MQTT di proses listener |
| Penjadwal Laravel | `flowmon:recalc` tiap jam, `flowmon:check-alerts` tiap menit |

### 5.5 Perintah konsol (untuk teknisi)

| Perintah | Fungsi |
|---|---|
| `flowmon:init` | Membuat akun admin, aturan alert default, dan pengaturan awal |
| `flowmon:listen` | Menjalankan penerima MQTT (harus selalu berjalan) |
| `flowmon:recalc {days=3}` | Menghitung ulang jendela harian N hari terakhir |
| `flowmon:check-alerts` | Menjalankan pemeriksaan alert sekali |
| `flowmon:reprocess` | Memproses ulang pesan yang diabaikan/gagal |
| `flowmon:publish-test {count}` | Mengirim pesan contoh (hanya untuk uji lokal) |

---

## 6. Use case

### 6.1 Aktor

| Aktor | Jenis | Deskripsi |
|---|---|---|
| **Pengguna** | Utama (manusia) | Operator/admin yang memakai aplikasi web. |
| **Teknisi** | Utama (manusia) | Menjalankan perintah konsol dan mengatur mapping meter. Juga bisa melakukan semua yang dilakukan Pengguna. |
| **Router R40A** | Sistem eksternal | Mengirim data meter lewat broker MQTT. |
| **Penjadwal** | Waktu (sistem) | Memicu perhitungan jendela dan pemeriksaan alert secara berkala. |

### 6.2 Diagram use case

```mermaid
flowchart LR
    P(["👤 Pengguna"])
    T(["👤 Teknisi"])
    R(["📡 Router R40A"])
    J(["⏱ Penjadwal"])

    subgraph SYS["Sistem Flowmon"]
        direction TB
        UC01(["UC-01 Masuk"])
        UC02(["UC-02 Keluar"])
        UC03(["UC-03 Lihat ringkasan"])
        UC04(["UC-04 Lihat pemakaian harian & per jam"])
        UC05(["UC-05 Hitung rentang bebas"])
        UC06(["UC-06 Ekspor CSV"])
        UC07(["UC-07 Lihat grafik aliran"])
        UC08(["UC-08 Lihat kesehatan meter"])
        UC09(["UC-09 Kelola alert"])
        UC10(["UC-10 Lihat log data"])
        UC11(["UC-11 Terima data meter"])
        UC12(["UC-12 Hitung pemakaian harian"])
        UC13(["UC-13 Periksa alert"])
        UC14(["UC-14 Atur jam mulai hari"])
        UC15(["UC-15 Kelola meter & mapping"])
        UC16(["UC-16 Atur aturan alert"])
        UC17(["UC-17 Ganti kata sandi"])
        UC18(["UC-18 Ganti bahasa & tema"])
        UC19(["UC-19 Inisialisasi sistem"])
        UC20(["UC-20 Proses ulang pesan"])
    end

    P --- UC01 & UC02 & UC03 & UC04 & UC05 & UC06 & UC07
    P --- UC08 & UC09 & UC10 & UC14 & UC16 & UC17 & UC18
    T --- UC15 & UC19 & UC20
    UC11 --- R
    UC12 --- J
    UC13 --- J

    UC06 -. "«extend»" .-> UC04
    UC05 -. "«extend»" .-> UC04
    UC20 -. "«include»" .-> UC11
    UC15 -. "«extend»" .-> UC20
```

> Semua use case Pengguna (kecuali UC-01 dan UC-18) mensyaratkan pengguna sudah **masuk** (UC-01).
> Teknisi juga dapat melakukan semua use case Pengguna.

### 6.3 Daftar use case

| ID | Nama | Aktor | Ringkasan | FR |
|---|---|---|---|---|
| UC-01 | Masuk | Pengguna | Masuk dengan username dan kata sandi. | FR-01, 02, 05 |
| UC-02 | Keluar | Pengguna | Mengakhiri sesi. | FR-03 |
| UC-03 | Lihat ringkasan | Pengguna | Melihat air keluar hari ini, totalizer, grafik per jam/hari, kesehatan, alert terbaru. | FR-19, 20, 22, 23, 29 |
| UC-04 | Lihat pemakaian harian & per jam | Pengguna | Melihat daftar per hari dan rincian per jam. | FR-15, 16, 20, 24 |
| UC-05 | Hitung rentang bebas | Pengguna | Menghitung volume pada rentang tanggal/jam tertentu. | FR-21 |
| UC-06 | Ekspor CSV | Pengguna | Mengunduh pemakaian harian ke CSV. | FR-25 |
| UC-07 | Lihat grafik aliran | Pengguna | Melihat tren aliran dan sinyal 24 jam/7 hari/30 hari. | FR-26, 29 |
| UC-08 | Lihat kesehatan meter | Pengguna | Melihat sinyal, time ratio, kode error, status aturan. | FR-27, 29 |
| UC-09 | Kelola alert | Pengguna | Melihat alert dan menandainya dilihat. | FR-35 |
| UC-10 | Lihat log data | Pengguna | Melihat pembacaan dan pesan masuk mentah. | FR-28 |
| UC-11 | Terima data meter | Router R40A | Menerima, menyimpan, dan mengurai pesan MQTT. | FR-07 s.d. FR-12, FR-14 |
| UC-12 | Hitung pemakaian harian | Penjadwal | Menghitung ulang jendela harian setiap jam. | FR-15 s.d. FR-18 |
| UC-13 | Periksa alert | Penjadwal | Membuka/menutup alert setiap menit. | FR-30 s.d. FR-34 |
| UC-14 | Atur jam mulai hari | Pengguna | Mengubah awal hari pemakaian. | FR-36 |
| UC-15 | Kelola meter & mapping | Teknisi | Menambah/mengubah meter dan mapping. | FR-37 |
| UC-16 | Atur aturan alert | Pengguna | Mengubah batas dan aktif/nonaktif aturan. | FR-38 |
| UC-17 | Ganti kata sandi | Pengguna | Mengganti kata sandi akun. | FR-04 |
| UC-18 | Ganti bahasa & tema | Pengguna | Memilih EN/ID dan terang/gelap. | FR-40, 41, 42 |
| UC-19 | Inisialisasi sistem | Teknisi | Membuat akun dan data awal (`flowmon:init`). | FR-06 |
| UC-20 | Proses ulang pesan | Teknisi | Memproses ulang pesan diabaikan/gagal. | FR-13 |

### 6.4 Spesifikasi use case utama

#### UC-01 Masuk

| Bagian | Isi |
|---|---|
| Aktor | Pengguna |
| Prakondisi | Akun sudah dibuat (UC-19). Pengguna belum masuk. |
| Alur utama | 1. Pengguna membuka Flowmon. 2. Sistem menampilkan halaman masuk. 3. Pengguna mengisi username dan kata sandi lalu menekan **Masuk**. 4. Sistem memvalidasi. 5. Sistem membuat sesi baru dan membuka **Ringkasan** (atau halaman yang dituju sebelumnya). |
| Alur alternatif | 4a. Data kosong → sistem menampilkan pesan "isi username/kata sandi". 4b. Data salah → sistem menampilkan "username atau kata sandi salah", username tetap terisi. 4c. Lebih dari 5 percobaan/menit → sistem menolak sementara (HTTP 429). |
| Pascakondisi | Sesi aktif; menu dapat diakses. |

#### UC-04 Lihat pemakaian harian & per jam

| Bagian | Isi |
|---|---|
| Aktor | Pengguna |
| Prakondisi | Sudah masuk. Ada data jendela harian. |
| Alur utama | 1. Pengguna membuka **Pemakaian Harian**. 2. Sistem menampilkan grafik dan tabel per hari untuk meter terpilih (15 hari per halaman). 3. Pengguna memilih meter lain (opsional). 4. Pengguna mengklik batang grafik atau tombol **Per jam**. 5. Sistem menghitung dan menampilkan 24 batang volume per jam untuk hari itu. 6. Pengguna menekan **Tutup**. |
| Perluasan | UC-05 (Rentang bebas), UC-06 (Ekspor CSV). |
| Pascakondisi | Tidak ada perubahan data. |

#### UC-09 Kelola alert

| Bagian | Isi |
|---|---|
| Aktor | Pengguna |
| Prakondisi | Sudah masuk. |
| Alur utama | 1. Pengguna membuka **Alert** (menu atau ikon lonceng). 2. Sistem menampilkan alert yang masih berlangsung atau belum dilihat. 3. Pengguna membaca detail alert dan menindaklanjuti di lapangan. 4. Pengguna menekan **Tandai dilihat**. 5. Sistem mengisi `seen_at` dan mengurangi angka di lonceng. |
| Alur alternatif | 4a. Pengguna menekan **Tandai semua dilihat** → semua alert belum dilihat ditandai. 2a. Pengguna memilih tab **Riwayat** → sistem menampilkan semua alert (20 per halaman). |
| Pascakondisi | Alert bertanda dilihat. Status berlangsung/selesai tetap ditentukan UC-13. |

#### UC-11 Terima data meter

| Bagian | Isi |
|---|---|
| Aktor | Router R40A (melalui broker MQTT) |
| Prakondisi | Proses `flowmon:listen` berjalan dan tersambung ke broker. Minimal satu meter aktif. |
| Alur utama | 1. R40A mengirim pesan ke topik. 2. Listener menerima pesan dan menyimpannya (status `baru`). 3. Untuk setiap meter aktif yang menerima topik itu, sistem mengurai pesan dengan mapping meter. 4. Sistem menyimpan pembacaan baru, atau melengkapi pembacaan dengan waktu yang sama. 5. Sistem menandai pesan `ok`. |
| Alur alternatif | 2a. Database gagal → pesan ditulis ke file cadangan, diproses ulang tiap 60 detik. 3a. Tidak ada meter aktif untuk topik → status `diabaikan`. 3b. Tidak ada nilai yang cocok dengan mapping → status `diabaikan` + alasan. 3c. Sebagian meter gagal dibaca → status `ok` + catatan per meter. 3d. Pesan bukan JSON → status `gagal`. Koneksi putus → sambung ulang otomatis. |
| Pascakondisi | Pesan tersimpan dengan status; pembacaan tersedia untuk tampilan, perhitungan, dan alert. |

#### UC-13 Periksa alert

| Bagian | Isi |
|---|---|
| Aktor | Penjadwal (setiap menit) |
| Prakondisi | Aturan alert sudah dibuat (UC-19). |
| Alur utama | 1. Sistem menutup alert milik aturan/meter yang dimatikan. 2. Untuk setiap aturan aktif dan setiap meter aktif, sistem mengevaluasi kondisi pada data terbaru. 3. Bila kondisi terpenuhi (dan untuk aturan berbasis pembacaan, terjadi N kali berturut-turut) dan belum ada alert terbuka → buka alert baru. 4. Bila kondisi tidak terpenuhi dan ada alert terbuka → tutup alert. |
| Pascakondisi | Daftar alert terbuka sesuai kondisi terkini. |

#### UC-15 Kelola meter & mapping

| Bagian | Isi |
|---|---|
| Aktor | Teknisi |
| Prakondisi | Sudah masuk. Teknisi tahu nomor register R40A untuk meter tersebut. |
| Alur utama | 1. Buka **Pengaturan → Meter**. 2. Buka baris meter atau **Tambah meter**. 3. Isi kode, nama, topik (opsional), mapping JSON, urutan, status aktif. 4. Tekan **Simpan**. 5. Sistem memvalidasi (kode unik, JSON valid, kolom mapping dikenal) dan menyimpan. |
| Alur alternatif | 5a. Validasi gagal → pesan kesalahan di formulir, data tidak disimpan. 6. (Opsional) Teknisi menjalankan UC-20 agar pesan lama terbaca dengan mapping baru. |
| Pascakondisi | Pesan berikutnya diurai dengan mapping baru. |

---

## 7. Activity diagram

### 7.1 Masuk (UC-01)

```mermaid
flowchart TD
    S((●)) --> A[Pengguna membuka Flowmon]
    A --> B{Sudah punya sesi?}
    B -- Ya --> Z[Tampilkan Ringkasan]
    B -- Tidak --> C[Tampilkan halaman masuk]
    C --> D[Isi username & kata sandi, tekan Masuk]
    D --> E{Lebih dari 5 percobaan<br/>dalam 1 menit?}
    E -- Ya --> F[Tolak sementara:<br/>terlalu banyak percobaan] --> C
    E -- Tidak --> G{Kolom terisi?}
    G -- Tidak --> H[Tampilkan pesan wajib diisi] --> C
    G -- Ya --> I{Username & sandi cocok?}
    I -- Tidak --> J[Tampilkan pesan salah,<br/>username tetap terisi] --> C
    I -- Ya --> K[Buat sesi baru] --> Z
    Z --> E2((◉))
```

### 7.2 Terima data meter (UC-11)

```mermaid
flowchart TD
    S((●)) --> A[R40A mengirim pesan MQTT]
    A --> B[Listener menerima pesan]
    B --> C{Simpan pesan mentah<br/>ke database berhasil?}
    C -- Tidak --> D[Tulis ke file cadangan] --> D2[Coba ulang setiap 60 detik] --> B
    C -- Ya --> E[Ambil meter aktif<br/>yang menerima topik ini]
    E --> F{Ada meter?}
    F -- Tidak --> X1[Status: diabaikan<br/>tidak ada meter aktif] --> FIN((◉))
    F -- Ya --> G[/Untuk setiap meter/]
    G --> H[Urai pesan dengan mapping meter]
    H --> I{JSON valid?}
    I -- Tidak --> X2[Status: gagal + alasan] --> FIN
    I -- Ya --> J{Ada nilai yang cocok?}
    J -- Tidak --> K[Catat alasan untuk meter ini]
    J -- Ya --> L{Pembacaan dengan waktu<br/>yang sama sudah ada?}
    L -- Tidak --> M[Simpan pembacaan baru]
    L -- Ya --> N[Lengkapi kolom yang masih kosong]
    K --> O{Masih ada meter lain?}
    M --> O
    N --> O
    O -- Ya --> G
    O -- Tidak --> P{Minimal satu meter tersimpan?}
    P -- Ya --> Q[Status: ok + catatan meter yang gagal]
    P -- Tidak --> R[Status: diabaikan + alasan]
    Q --> FIN
    R --> FIN
```

### 7.3 Hitung pemakaian harian (UC-12)

```mermaid
flowchart TD
    S((●)) --> A[Penjadwal memicu flowmon:recalc<br/>setiap jam]
    A --> B[/Untuk setiap meter aktif/]
    B --> C{Meter pernah mengirim data?}
    C -- Tidak --> N{Meter lain?}
    C -- Ya --> D[Tentukan batas jendela<br/>jam mulai → jam mulai besok]
    D --> E{Jendela sudah selesai?}
    E -- Belum --> F[Lewati]
    E -- Sudah --> G[Ambil pembacaan di sekitar jendela]
    G --> H[Buang lonjakan tidak wajar,<br/>deteksi reset totalizer]
    H --> I[Volume = Δ maju − Δ balik]
    I --> J[Integrasikan laju aliran sebagai pembanding]
    J --> K{Tentukan kualitas}
    K -- "tidak ada pembacaan" --> K1[no_data]
    K -- "celah > 5 menit" --> K2[gap]
    K -- "selisih totalizer vs laju<br/>terlalu besar" --> K3[mismatch]
    K -- "normal" --> K4[complete]
    K1 --> L{Jendela sudah punya hasil<br/>dan hasil baru no_data?}
    K2 --> M[Simpan / perbarui usage_windows]
    K3 --> M
    K4 --> M
    L -- Ya --> F
    L -- Tidak --> M
    M --> F2{3 jendela terakhir selesai?}
    F --> F2
    F2 -- Belum --> D
    F2 -- Sudah --> N
    N -- Ya --> B
    N -- Tidak --> FIN((◉))
```

### 7.4 Periksa alert (UC-13)

```mermaid
flowchart TD
    S((●)) --> A[Penjadwal memicu flowmon:check-alerts<br/>setiap menit]
    A --> B[Tutup alert milik aturan<br/>atau meter yang dimatikan]
    B --> C[/Untuk setiap aturan aktif × meter aktif/]
    C --> D[Evaluasi kondisi pada data terbaru]
    D --> E{Kondisi terlanggar?<br/>berbasis pembacaan: N kali berturut-turut}
    E -- Ya --> F{Sudah ada alert terbuka<br/>untuk aturan + meter + jendela?}
    F -- Tidak --> G[Buka alert baru<br/>opened_at, detail]
    F -- Ya --> H[Biarkan tetap terbuka]
    E -- Tidak --> I{Ada alert terbuka?}
    I -- Ya --> J[Tutup alert<br/>closed_at = sekarang]
    I -- Tidak --> K[Tidak ada perubahan]
    G --> L{Pasangan lain?}
    H --> L
    J --> L
    K --> L
    L -- Ya --> C
    L -- Tidak --> FIN((◉))
```

### 7.5 Lihat pemakaian dan ekspor CSV (UC-04, UC-05, UC-06)

```mermaid
flowchart TD
    S((●)) --> A[Buka Pemakaian Harian]
    A --> B[Sistem tampilkan grafik & tabel per hari<br/>meter terpilih]
    B --> C{Apa yang dilakukan pengguna?}
    C -- "Klik hari / Per jam" --> D[Sistem hitung 24 volume per jam] --> E[Tampilkan rincian per jam] --> C
    C -- "Rentang bebas" --> F[Isi Dari & Sampai, tekan Hitung]
    F --> G{Rentang valid<br/>dan ≤ 31 hari?}
    G -- Tidak --> H[Tampilkan pesan kesalahan] --> F
    G -- Ya --> I[Tampilkan volume + status kualitas] --> C
    C -- "Ekspor CSV" --> J[Pilih tanggal Dari & Sampai, tekan Unduh]
    J --> K{Tanggal valid?}
    K -- Tidak --> L[Tampilkan pesan kesalahan] --> J
    K -- Ya --> M[Sistem buat file CSV per hari] --> N[Browser mengunduh file]
    N --> FIN((◉))
    C -- "Selesai" --> FIN
```

### 7.6 Tindak lanjut alert (UC-09)

```mermaid
flowchart TD
    S((●)) --> A[Lonceng menunjukkan angka merah]
    A --> B[Pengguna membuka Alert]
    B --> C[Baca jenis alert, meter, dan waktu]
    C --> D{Status alert?}
    D -- Berlangsung --> E[Periksa di lapangan:<br/>router, kabel, pompa, sensor]
    E --> F[Perbaiki penyebab]
    F --> G[Tunggu pemeriksaan berikutnya<br/>alert tertutup otomatis]
    D -- Selesai --> H[Catat bila perlu]
    G --> I[Tekan Tandai dilihat]
    H --> I
    I --> J[Sistem simpan waktu dilihat,<br/>angka lonceng berkurang]
    J --> FIN((◉))
```

### 7.7 Kelola meter dan mapping (UC-15)

```mermaid
flowchart TD
    S((●)) --> A[Buka Pengaturan → Meter]
    A --> B{Meter baru?}
    B -- Ya --> C[Buka Tambah meter]
    B -- Tidak --> D[Buka baris meter]
    C --> E[Isi kode, nama, topik, mapping JSON,<br/>urutan, status aktif]
    D --> E
    E --> F[Tekan Simpan]
    F --> G{Valid?<br/>kode unik, JSON benar,<br/>kolom mapping dikenal}
    G -- Tidak --> H[Tampilkan kesalahan di formulir] --> E
    G -- Ya --> I[Simpan meter]
    I --> J{Perlu membaca ulang<br/>pesan lama?}
    J -- Ya --> K[Teknisi jalankan flowmon:reprocess<br/>lalu flowmon:recalc]
    J -- Tidak --> FIN((◉))
    K --> FIN
```

### 7.8 Ganti kata sandi (UC-17)

```mermaid
flowchart TD
    S((●)) --> A[Buka Pengaturan → Akun]
    A --> B[Isi sandi saat ini, sandi baru, ulangi sandi baru]
    B --> C[Tekan Simpan]
    C --> D{Sandi saat ini benar?}
    D -- Tidak --> X[Tampilkan kesalahan] --> B
    D -- Ya --> E{Sandi baru ≥ 10 karakter<br/>dan sama dengan ulangannya?}
    E -- Tidak --> X
    E -- Ya --> F[Simpan hash sandi baru]
    F --> G[Tampilkan pesan berhasil]
    G --> FIN((◉))
```

---

## 8. Rancangan database (ERD)

### 8.1 Diagram relasi entitas (data inti)

```mermaid
erDiagram
    meters ||--o{ readings : "punya"
    meters ||--o{ usage_windows : "punya"
    meters |o--o{ alerts : "terkena"
    mqtt_messages |o--o{ readings : "menghasilkan"
    alert_rules ||--o{ alerts : "memicu"
    usage_windows |o--o{ alerts : "terkait"

    meters {
        bigint id PK
        varchar code UK
        varchar name
        varchar topic
        jsonb mapping
        boolean enabled
        smallint sort
        timestamptz created_at
        timestamptz updated_at
    }
    mqtt_messages {
        bigint id PK
        timestamptz received_at
        varchar topic
        text payload
        varchar status
        text error
        timestamptz processed_at
    }
    readings {
        bigint id PK
        bigint meter_id FK
        bigint message_id FK
        timestamptz measured_at
        decimal flow_rate
        decimal velocity
        decimal sound_speed
        bigint pos_int
        decimal pos_frac
        decimal pos_total
        bigint neg_int
        decimal neg_frac
        decimal neg_total
        smallint error_code
        smallint working_step
        smallint signal_quality
        decimal signal_up
        decimal signal_down
        decimal time_ratio
        decimal net_acc
        decimal net_today
    }
    usage_windows {
        bigint id PK
        bigint meter_id FK
        timestamptz window_start_at
        timestamptz window_end_at
        decimal volume_m3
        decimal pos_delta_m3
        decimal neg_delta_m3
        decimal integrated_m3
        varchar quality
        jsonb flags
        int reading_count
        int max_gap_seconds
        timestamptz max_gap_start_at
        smallint calc_version
        timestamptz calculated_at
    }
    alert_rules {
        bigint id PK
        varchar code UK
        varchar name
        boolean enabled
        jsonb params
        smallint consecutive_count
    }
    alerts {
        bigint id PK
        bigint rule_id FK
        bigint meter_id FK
        bigint window_id FK
        timestamptz opened_at
        timestamptz closed_at
        timestamptz seen_at
        jsonb detail
    }
```

### 8.2 Tabel pendukung (akun, sesi, pengaturan)

```mermaid
erDiagram
    users |o--o{ sessions : "memiliki"
    settings {
        varchar key PK
        jsonb value
        timestamptz updated_at
    }
    users {
        bigint id PK
        varchar username UK
        varchar password
        varchar remember_token
        timestamp created_at
        timestamp updated_at
    }
    sessions {
        varchar id PK
        bigint user_id
        varchar ip_address
        text user_agent
        text payload
        int last_activity
    }
```

> `settings` berdiri sendiri (pasangan kunci–nilai) dan tidak berelasi dengan tabel lain.

### 8.3 Penjelasan relasi

| Relasi | Kardinalitas | Aturan hapus | Keterangan |
|---|---|---|---|
| meters → readings | 1 : N | *restrict* | Meter yang punya pembacaan tidak bisa dihapus; nonaktifkan saja. |
| meters → usage_windows | 1 : N | *restrict* | Satu jendela per meter per hari (unik `meter_id + window_start_at`). |
| meters → alerts | 0..1 : N | *cascade* | Alert ikut terhapus bila meter dihapus. |
| mqtt_messages → readings | 0..1 : N | *set null* | Satu pesan bisa menghasilkan pembacaan untuk beberapa meter. |
| alert_rules → alerts | 1 : N | *restrict* | Aturan yang pernah memicu alert tidak bisa dihapus. |
| usage_windows → alerts | 0..1 : N | *set null* | Hanya untuk alert harian (aliran balik, data tidak lengkap). |
| users → sessions | 0..1 : N | – | Sesi login per browser (tanpa *foreign key*). |

### 8.4 Indeks dan batasan penting

| Tabel | Indeks / batasan | Tujuan |
|---|---|---|
| readings | UNIQUE (`meter_id`, `measured_at`) | Mencegah pembacaan ganda; dasar penggabungan pesan terpecah. |
| readings | `pos_total`, `neg_total` = *generated column* | Total selalu konsisten dengan bagian bulat + pecahan. |
| usage_windows | UNIQUE (`meter_id`, `window_start_at`), CHECK `window_end_at > window_start_at`, CHECK `quality` | Satu hasil per hari, nilai kualitas terkendali. |
| alerts | UNIQUE parsial (`rule_id`, `meter_id`, `window_id`) WHERE `closed_at IS NULL` | Maksimal satu alert terbuka per kombinasi. |
| alerts | Indeks parsial `seen_at IS NULL` | Hitung cepat alert belum dilihat (angka lonceng). |
| mqtt_messages | CHECK `status`, indeks `received_at`, indeks parsial `status = 'baru'` | Filter log cepat; antrean pesan belum diproses. |
| alert_rules | UNIQUE `code`, CHECK `consecutive_count >= 1` | Kode aturan tetap; minimal 1 pembacaan. |

> Tabel bawaan Laravel lain (`cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `migrations`) dipakai kerangka kerja dan tidak digambar.

---

## 9. Kamus data

### 9.1 `meters`: daftar flow meter

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| id | bigint | – | Kunci utama |
| code | varchar(16) | – | Kode unik, misalnya `M1` |
| name | varchar(100) | – | Nama tampilan |
| topic | varchar(255) | ya | Topik MQTT khusus; kosong = menerima semua topik |
| mapping | jsonb | – | Pasangan kolom ↔ titik R40A, misalnya `{"flow_rate":"REG21014"}` |
| enabled | boolean | – | Aktif dibaca atau tidak |
| sort | smallint | – | Urutan tampil |
| created_at, updated_at | timestamptz | ya | Waktu dibuat/diubah |

### 9.2 `mqtt_messages`: pesan mentah

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| id | bigint | – | Kunci utama |
| received_at | timestamptz | – | Waktu diterima server |
| topic | varchar(255) | – | Topik MQTT |
| payload | text | – | Isi pesan asli |
| status | varchar(16) | – | `baru`, `ok`, `diabaikan`, `gagal` |
| error | text | ya | Alasan/catatan (maks. 500 karakter) |
| processed_at | timestamptz | ya | Waktu selesai diolah |

### 9.3 `readings`: pembacaan meter

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| id | bigint | – | Kunci utama |
| meter_id | bigint | – | FK → meters |
| message_id | bigint | ya | FK → mqtt_messages (pesan asal) |
| measured_at | timestamptz | – | Waktu ukur (UTC) |
| flow_rate | decimal(10,3) | ya | Laju aliran (m³/jam) |
| velocity | decimal(8,3) | ya | Kecepatan aliran (m/detik) |
| sound_speed | decimal(8,2) | ya | Kecepatan suara (m/detik) |
| pos_int, pos_frac | bigint, decimal(9,6) | ya | Totalizer maju: bagian bulat dan pecahan |
| pos_total | decimal(15,6) | ya | `pos_int + pos_frac` (otomatis) |
| neg_int, neg_frac | bigint, decimal(9,6) | ya | Totalizer balik: bagian bulat dan pecahan |
| neg_total | decimal(15,6) | ya | `neg_int + neg_frac` (otomatis) |
| error_code | smallint | ya | Kode error converter (0 = normal) |
| working_step | smallint | ya | Langkah kerja / status converter |
| signal_quality | smallint | ya | Kualitas sinyal 0–99 |
| signal_up, signal_down | decimal(8,2) | ya | Kekuatan sinyal upstream/downstream (0–99,9 setelah diskalakan) |
| time_ratio | decimal(6,2) | ya | Time ratio (%) |
| net_acc | decimal(15,3) | ya | Total bersih versi meter (opsional) |
| net_today | decimal(12,3) | ya | Total bersih hari ini versi meter (opsional) |

### 9.4 `usage_windows`: hasil pemakaian harian

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| id | bigint | – | Kunci utama |
| meter_id | bigint | – | FK → meters |
| window_start_at, window_end_at | timestamptz | – | Batas jendela (UTC) |
| volume_m3 | decimal(12,3) | ya | Volume bersih (maju − balik) |
| pos_delta_m3, neg_delta_m3 | decimal(12,3) | ya | Selisih totalizer maju dan balik |
| integrated_m3 | decimal(12,3) | ya | Volume dari integrasi laju aliran (pembanding) |
| quality | varchar(16) | – | `complete`, `gap`, `mismatch`, `no_data` |
| flags | jsonb | – | Catatan perhitungan (reset, lonjakan dibuang, dll.) |
| reading_count | int | – | Jumlah pembacaan dalam jendela |
| max_gap_seconds | int | ya | Celah data terpanjang (detik) |
| max_gap_start_at | timestamptz | ya | Awal celah terpanjang |
| calc_version | smallint | – | Versi rumus perhitungan |
| calculated_at | timestamptz | – | Waktu dihitung |

### 9.5 `alert_rules`: aturan alert

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| id | bigint | – | Kunci utama |
| code | varchar(32) | – | `offline`, `error_code`, `signal_q`, `weak_signal`, `time_ratio`, `backflow`, `zero_flow`, `incomplete_window`, `clock_drift` |
| name | varchar(100) | – | Nama aturan |
| enabled | boolean | – | Aktif/nonaktif |
| params | jsonb | – | Parameter, misalnya `{"menit":5}`, `{"min":95,"max":105}` |
| consecutive_count | smallint | – | Jumlah pembacaan berturut-turut sebelum alert dibuka |

**Aturan default** (dibuat `flowmon:init`):

| Kode | Nama | Parameter | Berbasis |
|---|---|---|---|
| offline | Meter offline | `menit` (default 5) | Umur data terakhir |
| error_code | Kode error meter | – | N pembacaan berturut-turut |
| signal_q | Kualitas sinyal rendah | `batas` (default 50) | N pembacaan berturut-turut |
| weak_signal | Sinyal upstream / downstream lemah | `batas` (kosong = mati) | N pembacaan berturut-turut |
| time_ratio | Time ratio di luar rentang | `min` 95, `max` 105 | N pembacaan berturut-turut |
| backflow | Aliran balik | `neg_naik_m3` (default 0,1 m³) | Jendela harian |
| zero_flow | Tidak ada aliran terlalu lama | `menit` (default 30) | Durasi aliran nol |
| incomplete_window | Data harian tidak lengkap | – | Kualitas jendela harian |
| clock_drift | Jam meter tidak tepat | `detik` (default 60) | Belum ada pemeriksaan (cadangan) |

### 9.6 `alerts`: kejadian alert

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| id | bigint | – | Kunci utama |
| rule_id | bigint | – | FK → alert_rules |
| meter_id | bigint | ya | FK → meters |
| window_id | bigint | ya | FK → usage_windows (alert harian) |
| opened_at | timestamptz | – | Waktu alert dibuka |
| closed_at | timestamptz | ya | Waktu alert tertutup; kosong = masih berlangsung |
| seen_at | timestamptz | ya | Waktu ditandai dilihat; kosong = belum dilihat |
| detail | jsonb | – | Nilai pemicu, misalnya `{"signal_quality":41}` |

### 9.7 `settings`: pengaturan aplikasi

| Kunci | Contoh nilai | Keterangan |
|---|---|---|
| window_start | `"09:00"` | Jam mulai hari pemakaian |
| net_acc_check_enabled | `false` | Pemeriksaan kecocokan dengan Net Acc meter |

### 9.8 `users` dan `sessions`

| Tabel | Kolom penting | Keterangan |
|---|---|---|
| users | `username` (unik), `password` (hash bcrypt), `remember_token` | Akun masuk; satu peran |
| sessions | `id`, `user_id`, `ip_address`, `user_agent`, `last_activity` | Sesi login per browser (driver database, umur 120 menit tanpa aktivitas) |

---

## 10. Matriks keterlacakan

| Use case | Kebutuhan fungsional | Tabel yang dipakai |
|---|---|---|
| UC-01 Masuk | FR-01, FR-02, FR-05 | users, sessions |
| UC-02 Keluar | FR-03 | sessions |
| UC-03 Lihat ringkasan | FR-19, FR-20, FR-22, FR-23, FR-29 | meters, readings, usage_windows, alerts |
| UC-04 Lihat pemakaian | FR-15, FR-16, FR-20, FR-24 | usage_windows, readings |
| UC-05 Rentang bebas | FR-21 | readings |
| UC-06 Ekspor CSV | FR-25 | usage_windows |
| UC-07 Grafik aliran | FR-26, FR-29 | readings, alert_rules |
| UC-08 Kesehatan meter | FR-27, FR-29 | readings, alert_rules, alerts |
| UC-09 Kelola alert | FR-35 | alerts |
| UC-10 Log data | FR-28 | readings, mqtt_messages |
| UC-11 Terima data meter | FR-07 – FR-12, FR-14 | mqtt_messages, readings, meters |
| UC-12 Hitung pemakaian | FR-15 – FR-18 | readings, usage_windows, settings |
| UC-13 Periksa alert | FR-30 – FR-34 | alert_rules, alerts, readings, usage_windows |
| UC-14 Jam mulai hari | FR-36 | settings |
| UC-15 Kelola meter | FR-37 | meters |
| UC-16 Aturan alert | FR-38 | alert_rules |
| UC-17 Ganti kata sandi | FR-04 | users |
| UC-18 Bahasa & tema | FR-40 – FR-43 | – (cookie & penyimpanan browser) |
| UC-19 Inisialisasi | FR-06 | users, alert_rules, settings |
| UC-20 Proses ulang pesan | FR-13 | mqtt_messages, readings |

---

*Flowmon · Tunas Industrial*
