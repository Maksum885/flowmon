# Manual Pengguna Flowmon

**Sistem pemantauan flow meter: Tunas Industrial**

Manual ini menjelaskan cara memakai Flowmon, mulai dari masuk (login) sampai pengaturan.
Setiap gambar diberi **kotak merah bernomor**. Nomor di gambar sama dengan nomor di tabel penjelasan di bawahnya.

> Data di gambar adalah **data contoh**, bukan data lapangan yang sebenarnya.

---

## Daftar isi

1. [Mengenal Flowmon](#1-mengenal-flowmon)
2. [Istilah penting](#2-istilah-penting)
3. [Masuk (login)](#3-masuk-login)
4. [Tampilan umum](#4-tampilan-umum)
5. [Ringkasan](#5-ringkasan)
6. [Pemakaian Harian](#6-pemakaian-harian)
7. [Grafik Aliran](#7-grafik-aliran)
8. [Kesehatan Meter](#8-kesehatan-meter)
9. [Alert](#9-alert)
10. [Log Data](#10-log-data)
11. [Pengaturan](#11-pengaturan)
12. [Mode gelap dan menu ringkas](#12-mode-gelap-dan-menu-ringkas)
13. [Masalah umum dan solusinya](#13-masalah-umum-dan-solusinya)
14. [Tips harian](#14-tips-harian)

---

## 1. Mengenal Flowmon

Flowmon memantau **air yang keluar** dari pompa melalui flow meter ultrasonik.

Data berjalan seperti ini:

**Flow meter → kabel RS485 → router R40A (4G) → server → layar Flowmon**

- Data baru masuk kira-kira **setiap beberapa detik sampai 1 menit**.
- Saat ini ada **2 meter**: **Flow meter 1 (M1)** dan **Flow meter 2 (M2)**.
- Flowmon bisa dibuka dari **komputer maupun HP** lewat browser (Chrome, Edge, dan lainnya).
- Bahasa bisa **Indonesia** atau **Inggris**, tema **terang** atau **gelap**.

---

## 2. Istilah penting

| Istilah | Artinya |
|---|---|
| **Air keluar** | Volume bersih air yang lewat meter: aliran maju dikurangi aliran balik. Satuan **m³** (1 m³ = 1.000 liter). |
| **Hari (09:00 → 09:00)** | Satu hari pemakaian dihitung dari **jam 09:00 sampai jam 09:00 besoknya**, bukan dari jam 00:00. Jam mulai bisa diubah di Pengaturan. |
| **Totalizer net** | Angka total di meter sejak meter dipasang (seperti angka meteran PLN/PDAM). Angka ini terus bertambah. |
| **Maju / Balik** | Total aliran ke arah normal (maju) dan ke arah sebaliknya (balik). Aliran balik biasanya sangat kecil. |
| **Laju aliran** | Seberapa deras air mengalir **saat ini**, dalam **m³/jam (m³/h)**. |
| **Online / Offline** | **Online** = data terakhir masuk kurang dari 5 menit lalu. **Offline** = lebih dari 5 menit tidak ada data. |
| **Kualitas sinyal** | Seberapa jelas kedua sensor saling "mendengar" (0–99). Makin tinggi makin baik. Angka rendah biasanya karena gelembung udara, kotoran, atau sensor kendur. |
| **Kekuatan sinyal (Upstream / Downstream)** | Kekuatan suara yang diterima tiap sensor (0–99,9). Keduanya sebaiknya tinggi dan mirip. |
| **Time ratio** | Perbandingan waktu tempuh suara yang terukur dengan yang seharusnya. Normal **95–105 %**, idealnya dekat 100 %. |
| **Kode error** | Kode cek mandiri dari converter. **0 = tidak ada error**. Angka lain bisa dicek di manual converter. |
| **Alert** | Peringatan otomatis bila ada yang tidak normal, misalnya meter offline atau sinyal rendah. |

> **Tips:** Di layar ada ikon **?** kecil di samping beberapa judul. Arahkan mouse (atau ketuk di HP) ke ikon itu untuk melihat penjelasan singkat.

---

## 3. Masuk (login)

Buka alamat Flowmon di browser, lalu halaman masuk akan tampil.

![Halaman masuk](img/01-login.png)

| No | Bagian | Fungsi |
|---|---|---|
| ① | **Nama pengguna** | Ketik nama pengguna (username) Anda. |
| ② | **Kata sandi** | Ketik kata sandi. Tombol **Lihat** menampilkan kata sandi agar bisa dicek sebelum masuk. |
| ③ | **Masuk** | Tekan untuk masuk ke sistem. |
| ④ | **EN / ID** | Pilih bahasa tampilan: Inggris atau Indonesia. |
| ⑤ | **Tema** | Ganti tampilan terang atau gelap. |

**Langkah:**

1. Isi nama pengguna dan kata sandi.
2. Tekan **Masuk**.
3. Bila berhasil, halaman **Ringkasan** langsung terbuka.

> Bila muncul pesan salah, periksa huruf besar/kecil dan pastikan Caps Lock mati.
> Satu akun boleh dipakai di beberapa komputer/HP sekaligus.

---

## 4. Tampilan umum

Bagian ini selalu ada di setiap halaman.

![Tampilan umum](img/02-tampilan-umum.png)

| No | Bagian | Fungsi |
|---|---|---|
| ① | **Tombol menu (☰)** | Membuka/menutup menu samping. Di komputer, menu diciutkan menjadi ikon saja agar layar lebih lega. Di HP, menu muncul dari samping. |
| ② | **Menu samping** | Pindah halaman: **Ringkasan, Pemakaian Harian, Grafik Aliran, Kesehatan Meter, Alert, Log Data, Pengaturan**. Angka merah di **Alert** = jumlah alert yang belum dilihat. |
| ③ | **Live + jam** | Tanda bahwa halaman **diperbarui otomatis**. Jam ditampilkan dalam format 24 jam. Klik untuk **menjeda** pembaruan, klik lagi untuk melanjutkan. |
| ④ | **EN / ID** | Ganti bahasa. |
| ⑤ | **Tema** | Ganti mode terang/gelap. Pilihan disimpan di browser. |
| ⑥ | **Lonceng** | Membuka halaman Alert. Angka merah = alert yang belum dilihat. |
| ⑦ | **Akun (AD)** | Membuka menu akun (lihat di bawah). |

Pembaruan otomatis berjalan di halaman:

- **Ringkasan** dan **Kesehatan Meter**: setiap **15 detik**;
- **Grafik Aliran**: setiap **60 detik**.

### Menu akun

![Menu akun](img/03-menu-akun.png)

| No | Bagian | Fungsi |
|---|---|---|
| ① | **Ganti kata sandi** | Langsung ke Pengaturan → Akun. |
| ② | **Keluar** | Keluar dari sistem (logout). Lakukan ini bila memakai komputer bersama. |

---

## 5. Ringkasan

Halaman utama. Di sini terlihat **berapa banyak air yang keluar hari ini**, per jam, dan per hari.

![Ringkasan](img/04-ringkasan.png)

| No | Bagian | Fungsi |
|---|---|---|
| ① | **Kartu meter** | Satu kartu per flow meter: **air keluar hari ini**, laju aliran, dan kapan data terakhir masuk. Label **Online** hijau = data lancar, **Offline** merah = data terhenti. **Klik kartu** untuk menampilkan detail meter itu di bawahnya. |
| ② | **Air keluar hari ini** | Angka besar: volume air bersih sejak jam 09:00 hari ini. Garis oranye menunjukkan seberapa jauh hari ini sudah berjalan (09:00 → 09:00 besok). |
| ③ | **Jam ini / Kemarin / Rata-rata 7 hari** | **Jam ini** = air keluar sejak awal jam berjalan. **Kemarin** = total hari sebelumnya. **Rata-rata 7 hari** = pembanding: apakah hari ini lebih banyak atau lebih sedikit dari biasanya. |
| ④ | **Totalizer net** | Angka total meter (seperti meteran), ditambah **Maju**, **Balik**, dan **Laju aliran sekarang**. |
| ⑤ | **Air keluar per jam** | Grafik batang untuk setiap jam hari ini. Arahkan mouse ke batang untuk melihat angka pastinya. Batang pucat = jam yang masih berjalan. |
| ⑥ | **Air keluar per hari** | Grafik 14 hari terakhir. Garis putus-putus = rata-rata 7 hari. Batang pucat = hari ini atau hari yang datanya tidak lengkap. **Klik satu batang** untuk melihat rincian per jam hari itu. Tombol **Semua hari** membuka halaman Pemakaian Harian. |
| ⑦ | **Kesehatan meter** | Ringkasan cepat: data masuk, kualitas sinyal, time ratio, kode error. Semua **OK** hijau = meter sehat. **Detail** membuka halaman Kesehatan Meter. |
| ⑧ | **Alert** | 3 alert terbaru. Titik merah = masih berlangsung. **Lihat semua alert** membuka halaman Alert. |

> **Tips:** Bila **Ringkasan** hanya menampilkan satu meter di bagian bawah, klik kartu meter lain di ① untuk berpindah.

---

## 6. Pemakaian Harian

Untuk melihat **air keluar per hari** dan **per jam**, serta mengunduh laporan.

![Pemakaian harian](img/05-pemakaian.png)

| No | Bagian | Fungsi |
|---|---|---|
| ① | **Pilih meter** | Pilih Flow meter 1 atau Flow meter 2. |
| ② | **Per hari / Rentang bebas** | **Per hari** = daftar per hari (09:00 → 09:00). **Rentang bebas** = hitung volume dari jam berapa saja sampai jam berapa saja. |
| ③ | **Grafik per hari** | Batang biru = volume per hari. Batang pucat = hari yang **datanya bolong** (ada data hilang). **Klik batang** untuk melihat rincian per jam. |
| ④ | **Rincian per jam** | Muncul setelah klik satu hari. Menunjukkan air keluar setiap jam pada hari itu. Bagus untuk melihat **jam sibuk** dan jam sepi. |
| ⑤ | **Tutup** | Menutup rincian per jam. |
| ⑥ | **Per jam** | Tombol di tabel untuk membuka rincian per jam dari hari yang dipilih. |
| ⑦ | **Ekspor ke Excel (CSV)** | Pilih tanggal **Dari** dan **Sampai**, lalu tekan **Unduh CSV**. File bisa dibuka di Excel. |

**Arti status di tabel:**

| Status | Artinya |
|---|---|
| ✅ **Lengkap** | Data hari itu lengkap, volume bisa dipercaya. |
| ⚠️ **Data bolong** | Ada data yang hilang (misalnya sinyal 4G putus). Volume tetap dihitung, tapi mungkin sedikit meleset. |
| ❌ **Perlu dicek** | Angka total meter dan laju aliran tidak cocok. Periksa meter. |
| **Tidak ada data** | Tidak ada data masuk sama sekali hari itu. |

### Rentang bebas

![Rentang bebas](img/06-pemakaian-rentang.png)

| No | Bagian | Fungsi |
|---|---|---|
| ① | **Dari / Sampai + Hitung** | Isi tanggal dan jam mulai serta selesai (maksimal 31 hari), lalu tekan **Hitung**. |
| ② | **Hasil** | Volume air keluar pada rentang tersebut, beserta statusnya (Lengkap / Data bolong). |

> Contoh pemakaian: menghitung air keluar selama satu shift kerja, misalnya 07:00 sampai 15:00.

---

## 7. Grafik Aliran

Untuk melihat **pola aliran** dari waktu ke waktu.

![Grafik aliran](img/07-grafik.png)

| No | Bagian | Fungsi |
|---|---|---|
| ① | **Pilih meter** | Pilih flow meter yang ingin dilihat. |
| ② | **24 jam / 7 hari / 30 hari** | Pilih rentang waktu grafik. |
| ③ | **Grafik** | Arahkan mouse ke grafik untuk melihat angka dan jam yang tepat. Grafik yang tersedia: **Laju aliran**, **Kecepatan**, **Kualitas sinyal**, dan **Time ratio**. |
| ④ | **Garis batas (putus-putus)** | Batas alert. Bila garis biru turun **di bawah** batas kualitas sinyal, atau keluar dari batas **Min/Max** time ratio, akan muncul alert. |
| ⑤ | **Tabel data** | Klik untuk melihat angka grafik dalam bentuk tabel. |

> **Cara membaca:** aliran yang tiba-tiba jatuh ke 0 di jam kerja bisa berarti pompa mati atau pipa tertutup. Kualitas sinyal yang turun terus-menerus bisa berarti sensor perlu dibersihkan.

---

## 8. Kesehatan Meter

Untuk mengecek apakah **meter bekerja dengan baik**.

![Kesehatan meter](img/08-kesehatan.png)

| No | Bagian | Fungsi |
|---|---|---|
| ① | **Kualitas sinyal** | Angka saat ini (0–99) beserta rata-rata dan nilai terendah 24 jam. Normal bila di atas batas alert (default 50). |
| ② | **Time ratio** | Angka saat ini. Normal di antara **95–105 %**. |
| ③ | **Kekuatan sinyal** | Upstream dan downstream. Keduanya sebaiknya tinggi dan mirip. |
| ④ | **Kode error** | **0** = tidak ada error. Ditampilkan juga berapa kali error dalam 24 jam. |
| ⑤ | **Keterangan warna** | Bagian hijau pada batang = rentang normal. Garis kecil = batas alert. |
| ⑥ | **Pemeriksaan alert** | Daftar semua pemeriksaan otomatis dan statusnya: **OK** (normal), **Alert aktif** (sedang ada alert, klik untuk membuka halaman Alert), atau **Mati** (pemeriksaan dimatikan). |
| ⑦ | **Ubah batas** | Langsung ke Pengaturan → Aturan alert untuk mengubah batas. |

---

## 9. Alert

Daftar **peringatan** yang dibuat otomatis oleh sistem.

![Alert](img/09-alert.png)

| No | Bagian | Fungsi |
|---|---|---|
| ① | **Perlu perhatian / Riwayat** | **Perlu perhatian** = alert yang masih berlangsung atau belum dilihat. **Riwayat** = semua alert yang pernah terjadi. |
| ② | **Tandai semua dilihat** | Menandai semua alert sebagai sudah dilihat. Angka merah di menu dan lonceng akan hilang. |
| ③ | **Nama alert** | Jenis masalah, meter yang terkena, dan penjelasan singkatnya. |
| ④ | **Status** | ❌ **Berlangsung** = masalah masih terjadi. ⚠️ **Selesai** = masalah sudah hilang sendiri. |
| ⑤ | **Tandai dilihat** | Tandai satu alert sebagai sudah dilihat. |

**Jenis alert:**

| Alert | Kapan muncul |
|---|---|
| Meter offline | Tidak ada data selama N menit. |
| Kode error meter | Meter melaporkan kode error. |
| Kualitas sinyal rendah | Kualitas sinyal di bawah batas minimum. |
| Sinyal upstream / downstream lemah | Kekuatan sinyal di bawah batas. |
| Time ratio di luar rentang | Time ratio di luar batas normal. |
| Aliran balik | Aliran balik dalam sehari melebihi batas. |
| Tidak ada aliran terlalu lama | Aliran nol selama N menit. |
| Data harian tidak lengkap | Dalam sehari ada data hilang atau tidak konsisten. |
| Jam meter tidak tepat | Jam meter berbeda jauh dari jam server. |

> **Penting:** "Tandai dilihat" **tidak memperbaiki** masalahnya. Ini hanya tanda bahwa Anda sudah tahu. Status "Selesai" muncul sendiri bila kondisinya sudah normal kembali.
> Tanda "dilihat" berlaku untuk **semua pengguna** yang memakai akun ini.

---

## 10. Log Data

Catatan data mentah. Biasanya dipakai saat **mengecek masalah** atau bersama teknisi.

### Pembacaan

![Log pembacaan](img/10-log-pembacaan.png)

| No | Bagian | Fungsi |
|---|---|---|
| ① | **Pilih meter** | Pilih flow meter. |
| ② | **Pembacaan / Pesan masuk** | **Pembacaan** = angka meter yang sudah diolah. **Pesan masuk** = pesan asli yang dikirim router. |
| ③ | **Tanggal + Terapkan** | Pilih tanggal lalu tekan **Terapkan** untuk melihat data hari itu. Kosongkan untuk melihat data terbaru. |
| ④ | **Kolom tabel** | Waktu, laju aliran, kecepatan, total maju, total balik, kualitas sinyal, time ratio, dan kode error dari setiap pembacaan. |

### Pesan masuk

![Log pesan masuk](img/11-log-pesan.png)

| No | Bagian | Fungsi |
|---|---|---|
| ① | **Status** | Saring pesan berdasarkan status: Semua, Diproses, Diabaikan, Gagal, Menunggu. |
| ② | **Status pesan** | ✅ **Diproses** = pesan dibaca dengan baik. ⚠️ **Diabaikan** = pesan tidak berisi data meter (misalnya pesan status router). ❌ **Gagal** = pesan tidak bisa dibaca. |
| ③ | **Alasan** | Penjelasan mengapa pesan diabaikan/gagal, atau catatan bila salah satu meter tidak merespons (contoh: *M2: Meter tidak merespons*). |
| ④ | **Pesan** | Isi pesan asli dari router (untuk teknisi). |

---

## 11. Pengaturan

Pengaturan dibagi menjadi **5 tab** di sebelah kiri. Klik tab untuk membuka isinya.

### 11.1 Umum

![Pengaturan umum](img/12-set-umum.png)

| No | Bagian | Fungsi |
|---|---|---|
| ① | **Daftar tab** | **Umum**, **Meter**, **Aturan alert**, **Akun**, **Lanjutan**. |
| ② | **Jam mulai hari** | Jam awal satu hari pemakaian (format 24 jam, contoh 09:00). Pemakaian harian dihitung dari jam ini sampai jam yang sama besok. |
| ③ | **Simpan** | Simpan perubahan. |

> Jam mulai hari yang baru berlaku untuk hari-hari **berikutnya**. Hari yang sudah dihitung tidak berubah. Ubah hanya bila memang diperlukan.

### 11.2 Meter

![Pengaturan meter](img/13-set-meter.png)

| No | Bagian | Fungsi |
|---|---|---|
| ① | **Baris meter** | Klik untuk membuka/menutup pengaturan meter. Label **Aktif** = meter sedang dibaca. |
| ② | **Kode, Nama, Topik MQTT, Urutan tampil** | **Kode** = singkatan (M1, M2). **Nama** = nama yang tampil di layar. **Topik MQTT** = kosongkan bila tidak tahu. **Urutan tampil** = urutan kartu di Ringkasan. |
| ③ | **Mapping** | Pasangan kolom data ↔ titik data di router R40A. **Hanya diubah oleh teknisi**, bila pengaturan router berubah. |
| ④ | **Baca meter ini** | Matikan untuk berhenti membaca meter (misalnya meter dilepas). Riwayat data tetap tersimpan. |
| ⑤ | **Simpan** | Simpan perubahan meter ini. |
| ⑥ | **Tambah meter** | Menambah flow meter baru (bersama teknisi). |

### 11.3 Aturan alert

![Pengaturan aturan alert](img/14-set-alert.png)

| No | Bagian | Fungsi |
|---|---|---|
| ① | **Nama aturan** | Jenis pemeriksaan dan penjelasannya. |
| ② | **Batas** | Angka batas. Contoh: *Tidak ada data selama **5** menit* berarti alert offline muncul setelah 5 menit tanpa data. Kolom **Setelah … pembacaan berturut-turut** mencegah alert palsu dari gangguan sesaat. |
| ③ | **Saklar on/off** | Hijau = pemeriksaan aktif. Abu-abu = mati. |
| ④ | **Simpan** | Simpan semua aturan. |

> **Saran:** Bila terlalu sering muncul alert palsu, naikkan angka **Setelah** (misalnya dari 6 menjadi 10), jangan langsung mematikan aturannya.

### 11.4 Akun

![Pengaturan akun](img/15-set-akun.png)

| No | Bagian | Fungsi |
|---|---|---|
| ① | **Kata sandi saat ini** | Isi kata sandi yang sedang dipakai. |
| ② | **Kata sandi baru** | Minimal **10 karakter**. Gunakan campuran huruf dan angka. |
| ③ | **Ulangi kata sandi baru** | Ketik ulang kata sandi baru, harus sama. |
| ④ | **Simpan** | Simpan kata sandi baru. |

> Setelah kata sandi diganti, beri tahu semua orang yang memakai akun ini.

### 11.5 Lanjutan

![Pengaturan lanjutan](img/16-set-lanjutan.png)

| No | Bagian | Fungsi |
|---|---|---|
| ① | **Peringatan** | Bagian ini **khusus teknisi**. Jangan diubah tanpa diminta. |
| ② | **Cocokkan volume dengan total bersih meter (Net Acc)** | Pilihan cara hitung volume untuk kasus khusus. Biarkan seperti semula kecuali teknisi meminta. |

---

## 12. Mode gelap dan menu ringkas

![Mode gelap dan menu ringkas](img/17-mode-gelap.png)

| No | Bagian | Fungsi |
|---|---|---|
| ① | **Tombol menu (☰)** | Di komputer: menu samping diciutkan menjadi ikon saja. Klik lagi untuk melebarkan. Arahkan mouse ke ikon untuk melihat nama menu. |
| ② | **Tema** | Ikon matahari = kembali ke mode terang. Ikon bulan = pindah ke mode gelap. |

Mode gelap nyaman dipakai di ruang kontrol atau malam hari. Pilihan tema, bahasa, dan menu disimpan di browser masing-masing.

---

## 13. Masalah umum dan solusinya

| Masalah | Kemungkinan penyebab | Yang bisa dilakukan |
|---|---|---|
| Meter **Offline** | Router R40A mati, sinyal 4G hilang, atau kabel RS485 lepas. | Cek lampu dan daya router, cek kabel ke meter. Bila hanya **satu** meter yang offline, cek kabel/alamat meter tersebut. |
| Angka **–** (strip) | Belum ada data yang cukup untuk menghitung. | Tunggu beberapa menit setelah data masuk. |
| Hari berstatus **Data bolong** | Ada data hilang beberapa menit/jam. | Cek **Log Data → Pesan masuk** pada jam tersebut. Biasanya karena sinyal 4G. |
| Alert **Kualitas sinyal rendah** | Gelembung udara, kotoran, atau sensor kendur. | Cek pipa penuh air, bersihkan/periksa sensor bersama teknisi. |
| Alert **Tidak ada aliran terlalu lama** | Pompa mati atau katup tertutup. | Pastikan memang tidak ada pemakaian. Bila seharusnya ada aliran, cek pompa. |
| Halaman tidak berubah | Pembaruan otomatis dijeda. | Klik tombol **Live** di atas, atau muat ulang halaman (F5). |
| Lupa kata sandi | — | Hubungi admin/teknisi untuk reset kata sandi. |
| Bahasa/tema kembali seperti semula | Memakai browser atau perangkat lain. | Pilihan disimpan per browser. Pilih ulang sekali saja. |

---

## 14. Tips harian

1. **Pagi hari:** buka **Ringkasan** dan lihat **Kemarin** dibanding **Rata-rata 7 hari**. Bila jauh berbeda, cek grafik per jam untuk mencari penyebabnya.
2. **Cek label Online** di setiap kartu meter. Semua harus hijau.
3. **Lonceng berangka merah?** Buka **Alert**, baca, lalu **Tandai dilihat** setelah ditangani.
4. **Akhir bulan:** buka **Pemakaian Harian → Ekspor ke Excel (CSV)** untuk laporan.
5. **Seminggu sekali:** buka **Kesehatan Meter** untuk memastikan sinyal dan time ratio tetap normal.

---

*Flowmon · Tunas Industrial*
