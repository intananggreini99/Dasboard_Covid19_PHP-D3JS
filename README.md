<div align="center">

# Dashboard Distribution Covid19 Cases in Indonesia

<<<<<<< HEAD
**Dashboard web interaktif untuk memantau sebaran kasus COVID-19 di 34 provinsi Indonesia, dibangun dengan PHP, MySQL, D3.js, dan Leaflet, serta dilengkapi sistem rekomendasi untuk Dinas Kesehatan: level situasi & paket tindakan, peringatan dini berbasis tren, dan peringkat prioritas wilayah (AHP + TOPSIS).**
=======
**Dashboard web interaktif untuk memantau sebaran kasus COVID-19 di 34 provinsi Indonesia, dibangun dengan PHP, MySQL, D3.js, dan Leaflet, serta dilengkapi segmentasi risiko wilayah menggunakan K-Means Clustering.**
>>>>>>> 455f7d9186b061e8e8ec590fe40320f891e701f3

![PHP](https://img.shields.io/badge/PHP-777BB4?style=for-the-badge&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-F7DF1E?style=for-the-badge&logo=javascript&logoColor=black)
![D3.js](https://img.shields.io/badge/D3.js_v7-F9A03C?style=for-the-badge&logo=d3dotjs&logoColor=white)
![Leaflet](https://img.shields.io/badge/Leaflet_1.9.4-199900?style=for-the-badge&logo=leaflet&logoColor=white)
![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-06B6D4?style=for-the-badge&logo=tailwindcss&logoColor=white)
<br>
![Python](https://img.shields.io/badge/Python-3776AB?style=for-the-badge&logo=python&logoColor=white)
![pandas](https://img.shields.io/badge/pandas-150458?style=for-the-badge&logo=pandas&logoColor=white)
![scikit-learn](https://img.shields.io/badge/scikit--learn-F7931E?style=for-the-badge&logo=scikitlearn&logoColor=white)
![Google Colab](https://img.shields.io/badge/Google_Colab-F9AB00?style=for-the-badge&logo=googlecolab&logoColor=white)
![XAMPP](https://img.shields.io/badge/XAMPP-FB7A24?style=for-the-badge&logo=xampp&logoColor=white)

<img src="docs/screenshots/dashboard-overview.png" alt="Tampilan utama Dashboard COVID-19 Indonesia" width="100%">

</div>

---

Project ini dikembangkan sebagai tugas mata kuliah **Praktikum Eksplorasi & Visualisasi Data** di Program Studi D4 Sains Data Terapan, **Politeknik Elektronika Negeri Surabaya (PENS)**.

<<<<<<< HEAD
Tujuannya adalah mengubah data time-series COVID-19 Indonesia (1 Maret – 30 Juni 2020) menjadi dashboard yang mudah dibaca. Pengguna dapat melihat **di mana** kasus terkonsentrasi, **bagaimana** tren kasus harian bergerak, dan — melalui sistem rekomendasi — **wilayah mana yang perlu didahulukan** serta **tindakan apa** yang disarankan bagi Dinas Kesehatan.
=======
Tujuannya adalah mengubah data time-series COVID-19 Indonesia (1 Maret – 30 Juni 2020) menjadi dashboard yang mudah dibaca. Pengguna dapat melihat **di mana** kasus terkonsentrasi, **bagaimana** tren kasus harian bergerak, dan **provinsi mana** yang termasuk kelompok risiko tinggi.
>>>>>>> 455f7d9186b061e8e8ec590fe40320f891e701f3

Project ini mencakup seluruh alur data secara end-to-end:

1. **Eksplorasi & pemodelan data** dengan Python (pandas, scikit-learn) di Jupyter Notebook / Google Colab.
2. **Penyimpanan data** di database MySQL (XAMPP).
3. **Backend API** berbasis PHP yang mengagregasi data dan mengembalikannya dalam format JSON.
4. **Frontend interaktif** dengan D3.js v7 dan Leaflet, ditata menggunakan Tailwind CSS.

---

## Fitur Utama

| # | Visual | Library | Deskripsi | Interaksi |
|---|--------|---------|-----------|-----------|
| 1 | **Map Distribution Cases** | Leaflet + GeoJSON | Peta choropleth 34 provinsi dengan 4 kelas warna (krem → merah tua) berdasarkan ambang 25/50/75% dari jumlah kasus tertinggi | Tooltip saat hover; klik provinsi untuk highlight, marker, `flyTo()`, popup tabel statistik, dan tombol **Download Excel** |
| 2 | **Total Cases Confirmed** | D3.js | Scorecard berisi angka total kasus terkonfirmasi | — |
| 3 | **Total Recovered vs Total Deaths** | D3.js (`d3.pie`, `d3.arc`) | Donut chart proporsi pasien sembuh dan meninggal, lengkap dengan label persentase | Tooltip berisi nilai dan persentase |
<<<<<<< HEAD
| 4 | **Rekomendasi Prioritas Wilayah** (panel ringkas di Home) | D3.js | Lima provinsi Prioritas Utama minggu terakhir: skor TOPSIS, level situasi (L1–L4), dan jumlah peringatan dini | Tooltip berisi skor, level, peringatan, dan tindakan teratas; klik baris membuka detail di `rekomendasi.php` |
| 5 | **Total New Cases by Province** | D3.js (`scaleBand`) | Bar chart horizontal total kasus baru per provinsi, diurutkan dari yang tertinggi | Tooltip per bar |
| 6 | **Total New Cases by Date** | D3.js (`scaleTime`, `d3.line`) | Line chart time series kasus baru harian dengan grid horizontal | Focus line dan tooltip mengikuti kursor (`d3.bisector`), bergaya Grafana |
| 7 | **Sistem Rekomendasi** (halaman `rekomendasi.php`) | D3.js | Level situasi & paket tindakan, peringatan dini berbasis tren, peringkat prioritas AHP + TOPSIS, tabel seluruh provinsi | Pilih minggu evaluasi, klik provinsi untuk detail rekomendasi, simulasi bobot AHP, unduh CSV |

**Fitur pendukung**

- **Sidebar navigasi** berisi 7 menu: Home, halaman Sistem Rekomendasi (`rekomendasi.php`), dan 5 halaman single-chart (`maps.php`, `lineChart.php`, `barChart.php`, `donuts.php`, `scoreCard.php`).
=======
| 4 | **Cluster Cases by Province** | D3.js (`d3.treemap`) | Treemap dengan luas kotak = total kasus dan warna = cluster 1–4 (gold → maroon), dilengkapi legend gradien | Tooltip berisi provinsi, cluster, kasus, kematian, dan kesembuhan |
| 5 | **Total New Cases by Province** | D3.js (`scaleBand`) | Bar chart horizontal total kasus baru per provinsi, diurutkan dari yang tertinggi | Tooltip per bar |
| 6 | **Total New Cases by Date** | D3.js (`scaleTime`, `d3.line`) | Line chart time series kasus baru harian dengan grid horizontal | Focus line dan tooltip mengikuti kursor (`d3.bisector`), bergaya Grafana |

**Fitur pendukung**

- **Sidebar navigasi** berisi 7 menu: Home dan 6 halaman single-chart (`maps.php`, `heatmap.php`, `lineChart.php`, `barChart.php`, `donuts.php`, `scoreCard.php`).
>>>>>>> 455f7d9186b061e8e8ec590fe40320f891e701f3
- **Dark theme** dengan aksen merah yang konsisten di seluruh visual.
- **Layout grid responsif** (`grid-cols-1` → `xl:grid-cols-3`) menggunakan Tailwind CSS.
- **Normalisasi nama provinsi** untuk mencocokkan data database dengan GeoJSON (misalnya *DKI Jakarta* ↔ *Jakarta*, *Irian Jaya Barat* ↔ *Papua Barat*).

---

## Tech Stack

| Layer | Teknologi | Peran |
|-------|-----------|-------|
<<<<<<< HEAD
| **Data Preparation** | Python 3, pandas, NumPy, scikit-learn, Jupyter Notebook / Google Colab | EDA, cleaning, agregasi, K-Means clustering, indikator mingguan untuk sistem rekomendasi, export CSV |
| **Database** | MySQL / MariaDB (XAMPP), phpMyAdmin | Menyimpan tabel `covid19_recap`, `covid19_cluster`, `covid19_weekly_indicators`, dan tabel konfigurasi rekomendasi `rec_*` |
| **Backend** | PHP (ekstensi `mysqli`), Apache | Endpoint JSON yang menjalankan query agregasi (`SUM`, `GROUP BY`, `ORDER BY`) dan engine rekomendasi (aturan, AHP, TOPSIS) |
| **Container** | Docker, Docker Compose, MariaDB 11.4, phpMyAdmin 5.2 | Menjalankan web, database (terisi otomatis), dan phpMyAdmin dengan satu perintah |
=======
| **Data Preparation** | Python 3, pandas, NumPy, scikit-learn, Jupyter Notebook / Google Colab | EDA, cleaning, agregasi, K-Means clustering, export CSV |
| **Database** | MySQL / MariaDB (XAMPP), phpMyAdmin | Menyimpan tabel `covid19_recap` dan `covid19_cluster` |
| **Backend** | PHP (ekstensi `mysqli`), Apache | Endpoint JSON yang menjalankan query agregasi (`SUM`, `GROUP BY`, `ORDER BY`) |
>>>>>>> 455f7d9186b061e8e8ec590fe40320f891e701f3
| **Frontend** | HTML5, JavaScript (ES6), Tailwind CSS (CDN) | Layout dashboard, sidebar, grid responsif |
| **Visualisasi** | D3.js v7, Leaflet 1.9.4 | Chart SVG interaktif dan peta choropleth |
| **Layanan Eksternal** | GeoJSON provinsi Indonesia ([superpikar/indonesia-geojson](https://github.com/superpikar/indonesia-geojson)), CARTO Dark basemap | Batas wilayah dan peta dasar |

---

## Arsitektur Sistem

<p align="center">
  <img src="docs/diagrams/architecture.png" alt="Diagram arsitektur sistem Dashboard COVID-19 Indonesia" width="100%">
</p>

---

## Workflow Sistem

<p align="center">
  <img src="docs/diagrams/workflow.png" alt="Diagram workflow sistem Dashboard COVID-19 Indonesia" width="100%">
</p>

---

## Dataset & Analisis Data

### Ringkasan dataset

| Atribut | Nilai |
|---------|-------|
| File | `Eksplorasi_Data/DataCovid19Excel.xlsx` |
| Ukuran | 3.493 baris × 37 kolom |
| Periode | 1 Maret 2020 – 30 Juni 2020 (122 hari) |
| Cakupan | 34 provinsi (3.372 baris) + agregat nasional "Indonesia" (121 baris) |
| Kolom utama | `New Cases`, `New Deaths`, `New Recovered`, `Total Cases`, `Total Deaths`, `Total Recovered`, `Province`, `Longitude`, `Latitude`, serta data demografi & rasio (`Population`, `Case Fatality Rate`, dll.) |

### Tahapan preprocessing

1. **Standarisasi nama kolom** ke format `lowerCamelCase` (`New Cases` → `newCases`) agar konsisten dengan kode PHP dan JavaScript.
2. **Drop kolom** `cityOrRegency` karena seluruh data berada di level provinsi atau nasional.
3. **Agregasi per provinsi** dengan mengambil nilai kumulatif maksimum `totalCases`, `totalDeaths`, dan `totalRecovered`.

### K-Means clustering

Provinsi dikelompokkan berdasarkan tiga fitur kumulatif (`totalCases`, `totalDeaths`, `totalRecovered`) menggunakan:

```python
KMeans(n_clusters=4, init='k-means++', n_init='auto', max_iter=500, random_state=0)
```

Label hasil K-Means (0–3) dipetakan ulang berdasarkan besar centroid menjadi skala keparahan **1 (Rendah) → 4 (Sangat Tinggi)**:

| Cluster | Tingkat Keparahan | Jumlah Provinsi | Rata-rata Total Kasus | Rata-rata Meninggal | Rata-rata Sembuh | Anggota |
|:-------:|-------------------|:---------------:|----------------------:|--------------------:|-----------------:|---------|
| **4** | Sangat Tinggi (epicenter) | 2 | 11.513,5 | 752,0 | 5.236,5 | Jawa Timur, DKI Jakarta |
| **3** | Menengah-Tinggi | 4 | 3.816,8 | 167,3 | 1.339,8 | Sulawesi Selatan, Jawa Tengah, Jawa Barat, Kalimantan Selatan |
| **2** | Menengah-Rendah | 8 | 1.432,0 | 60,0 | 633,0 | Sumatera Selatan, Papua, Sumatera Utara, Bali, Banten, Nusa Tenggara Barat, Sulawesi Utara, Kalimantan Tengah |
| **1** | Rendah | 20 | 298,3 | 8,9 | 189,8 | 20 provinsi lainnya (lihat di bawah) |

<details>
<summary>Anggota Cluster 1 (Rendah)</summary>

Maluku, Sumatera Barat, Maluku Utara, Kalimantan Timur, Sulawesi Tenggara, Kalimantan Barat, Daerah Istimewa Yogyakarta, Kepulauan Riau, Gorontalo, Papua Barat, Riau, Kalimantan Utara, Lampung, Sulawesi Tengah, Kepulauan Bangka Belitung, Bengkulu, Jambi, Sulawesi Barat, Nusa Tenggara Timur, Aceh.

</details>

**Insight utama**

- **Jawa Timur** (12.087 kasus) dan **DKI Jakarta** (10.940 kasus) menjadi epicenter. Keduanya memiliki jumlah kasus sekitar 3× lebih tinggi dibanding rata-rata cluster berikutnya.
- Cluster 3 berisi dua provinsi besar di Pulau Jawa (Jawa Barat dan Jawa Tengah), ditambah Sulawesi Selatan dan Kalimantan Selatan.
- Lebih dari separuh provinsi (20 dari 34) masih berada di kategori risiko rendah pada akhir Juni 2020.
  
---

<<<<<<< HEAD
## Sistem Rekomendasi untuk Dinas Kesehatan

<p align="center">
  <img src="docs/screenshots/dashboard-rekomendasi.png" alt="Halaman Sistem Rekomendasi" width="100%">
</p>

Halaman `rekomendasi.php` membantu Dinas Kesehatan menjawab tiga pertanyaan untuk setiap minggu evaluasi: **wilayah ini level berapa dan apa yang harus dilakukan**, **wilayah mana yang mulai memburuk**, dan **wilayah mana yang didahulukan bila sumber daya terbatas**.

### Alur data

```text
Covid19.ipynb  ──►  covid19_weekly_indicators (17 minggu × 34 provinsi)
                         │
rec_* (konfigurasi) ─────┤
                         ▼
connectDB/get_recommendation.php ──► recommendation_engine.php ──► JSON ──► rekomendasi.php / panel Home
```

Notebook menyiapkan indikator mingguan (memperbaiki format tanggal yang bercampur, hanya memakai baris provinsi agar tidak terhitung ganda dengan agregat nasional). Perhitungan aturan, AHP, dan TOPSIS dijalankan PHP setiap kali endpoint dipanggil, sehingga **ambang, aturan, tindakan, dan bobot bisa diubah dari tabel MySQL tanpa menjalankan ulang notebook**.

### 1. Level situasi & paket tindakan (berbasis aturan)

| Indikator (per 100 ribu penduduk per minggu) | Level 1 | Level 2 | Level 3 | Level 4 |
|---|:-:|:-:|:-:|:-:|
| Kasus konfirmasi | < 20 | 20 – < 50 | 50 – < 150 | ≥ 150 |
| Rawat inap RS *(data belum tersedia)* | < 5 | 5 – < 10 | 10 – < 30 | ≥ 30 |
| Kematian | < 1 | 1 – < 2 | 2 – < 5 | ≥ 5 |

Ambang mengacu pada Kepmenkes HK.01.07/MENKES/4805/2021 (berbasis panduan WHO). Level keseluruhan = level tertinggi dari indikator yang tersedia. Setiap level dipetakan ke paket tindakan di tabel `rec_actions` (template awal yang dapat disesuaikan Dinkes).

### 2. Peringatan dini berbasis tren

| Kode | Aturan bawaan | Tingkat |
|---|---|:-:|
| `KENAIKAN_BERUNTUN` | Kasus naik > 20% selama 2 minggu berturut-turut, minimal 20 kasus minggu ini | Tinggi |
| `LONJAKAN` | Rasio kasus minggu ini / minggu lalu ≥ 2×, minimal 20 kasus | Tinggi |
| `KEMATIAN_NAIK` | Kematian mingguan naik > 50%, minimal 5 kematian | Tinggi |
| `MENDEKATI_AMBANG` | Indikator sudah ≥ 80% dari batas level berikutnya | Sedang |
| `CFR_TINGGI` | CFR > 1,5× CFR nasional, minimal 100 total kasus | Sedang |

Semua ambang ada di tabel `rec_alert_rules` (kolom `threshold_value`, `min_count`, `consecutive_weeks`, `is_active`). Setiap peringatan menambahkan tindakan spesifiknya sendiri.

### 3. Peringkat prioritas wilayah (AHP + TOPSIS)

| Kode | Kriteria | Bobot bawaan (AHP) |
|---|---|:-:|
| C1 | Insiden kasus 7 hari per 100 ribu | 42,4% |
| C2 | Rasio pertumbuhan mingguan | 22,7% |
| C3 | CFR kumulatif | 12,2% |
| C4 | Kasus aktif per 100 ribu | 22,7% |

- **AHP** menghitung bobot dari matriks perbandingan berpasangan (`rec_ahp_pairwise`, skala Saaty) dengan eigenvector utama, lengkap dengan Consistency Ratio (CR bawaan = 0,004; dianggap konsisten bila < 0,10). Bobot bawaan adalah **contoh awal** — sebaiknya diganti dengan penilaian pakar/pejabat Dinkes.
- **TOPSIS** (normalisasi vektor) memberi skor 0–1 untuk setiap provinsi. Peringkat 1–5 = *Prioritas Utama*, 6–12 = *Prioritas Menengah*, sisanya *Pemantauan Rutin* (`rec_settings`). Provinsi tanpa kasus baru dan tanpa kasus aktif selalu *Pemantauan Rutin*.
- Angka dari kasus yang sangat sedikit tidak stabil, jadi pada TOPSIS rasio pertumbuhan dinetralkan (= 1) bila kasus minggu itu < 10 dan dibatasi maksimal 3×, sedangkan CFR diganti CFR nasional bila total kasus < 50. Setiap penyesuaian ditampilkan sebagai catatan pada detail provinsi.
- Halaman menyediakan **simulasi bobot**: ubah perbandingan berpasangan lalu klik *Simulasikan peringkat* (tidak disimpan ke database) untuk analisis sensitivitas.

### Endpoint

```text
GET connectDB/get_recommendation.php                 → minggu terakhir, bobot dari database
GET connectDB/get_recommendation.php?week=6          → minggu ke-6 (8–14 Apr 2020)
GET connectDB/get_recommendation.php?pw=1,1,1,1,1,1  → simulasi AHP (C1-C2, C1-C3, C1-C4, C2-C3, C2-C4, C3-C4)
```

### Tabel konfigurasi

| Tabel | Isi |
|---|---|
| `covid19_weekly_indicators` | Indikator mingguan per provinsi (hasil notebook) |
| `rec_levels`, `rec_level_thresholds` | Nama level dan ambang tiap indikator |
| `rec_actions` | Paket tindakan per level, per peringatan, dan per kategori prioritas |
| `rec_alert_rules` | Aturan peringatan dini |
| `rec_ahp_criteria`, `rec_ahp_pairwise` | Kriteria dan matriks perbandingan berpasangan AHP |
| `rec_settings` | Batas kategori prioritas dan penyesuaian TOPSIS |

### Keterbatasan

- Data rawat inap, jumlah tes/positivity rate, dan BOR belum tersedia, sehingga level situasi bersifat **indikatif**. Dengan data Juni 2020 (testing masih rendah), seluruh 34 provinsi berada di Level 1; komponen peringatan dini dan peringkat prioritas yang membedakan wilayah.
- Peringkat prioritas bersifat **relatif** antarprovinsi pada minggu yang sama.
- Rekomendasi adalah bahan pertimbangan; keputusan akhir tetap di tangan Dinas Kesehatan.

---

## Instalasi & Menjalankan Project

Ada dua cara menjalankan project: **Docker Compose** (disarankan, tanpa import manual) atau **XAMPP**.

### Opsi A — Docker Compose (disarankan)

**Prasyarat:** [Docker Desktop](https://www.docker.com/products/docker-desktop/) (Windows/macOS) atau Docker Engine + plugin Compose (Linux), serta koneksi internet untuk mengunduh image dan memuat CDN/peta di browser.

```bash
git clone https://github.com/intananggreini99/Dasboard_Covid19_PHP-D3JS.git
cd Dasboard_Covid19_PHP-D3JS
docker compose up -d --build
```

Tunggu sampai service `db` berstatus *healthy* (cek dengan `docker compose ps`), lalu buka:

| Alamat | Isi |
|---|---|
| `http://localhost:8080` | Dashboard |
| `http://localhost:8080/rekomendasi.php` | Sistem rekomendasi |
| `http://localhost:8081` | phpMyAdmin — login `covid` / `covid_pass` (atau `root` / `root_pass`) |

| Service | Image | Fungsi |
|---|---|---|
| `web` | dibangun dari `Dockerfile` (PHP 8.3 + Apache + mysqli) | Halaman dashboard dan endpoint `connectDB/` |
| `db` | `mariadb:11.4` | Database `db_covid19`; tidak dibuka ke host |
| `phpmyadmin` | `phpmyadmin:5.2` | Melihat data dan mengubah tabel konfigurasi `rec_*` |

Saat pertama kali dijalankan (volume database masih kosong), MariaDB otomatis menjalankan file SQL di folder `database/` sesuai urutan nama:

```text
database/
├── 01_covid19_recap.sql        # tabel covid19_recap (3.493 baris)
├── 02_covid19_cluster.sql      # tabel covid19_cluster (34 provinsi)
└── 03_rekomendasi_setup.sql    # covid19_weekly_indicators + tabel konfigurasi rec_*
```

Container `web` baru dijalankan setelah database siap. Kredensial database dikirim ke PHP lewat environment variable (`DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`) yang dibaca `connectDB/connect.php`.

**Mengubah port, password, atau akses jaringan:** salin `.env.example` menjadi `.env`, lalu ubah nilainya. Secara bawaan port hanya dibuka untuk komputer sendiri (`BIND_ADDRESS=127.0.0.1`); ganti ke `0.0.0.0` agar bisa dibuka dari jaringan lokal, dan ganti password terlebih dahulu.

**Perintah yang sering dipakai:**

```bash
docker compose ps                 # status service
docker compose logs -f db         # memantau proses import database
docker compose up -d --build      # menerapkan perubahan kode PHP/JS
docker compose down               # menghentikan container (data tetap tersimpan)
docker compose down -v            # menghapus volume database; import ulang saat up berikutnya
```

**Memperbarui data setelah notebook dijalankan ulang:**

1. Buat ulang file SQL tabel utama dari CSV hasil notebook:

   ```bash
   python docker/csv_ke_sql.py <folder-berisi-csv> database
   ```

2. Salin `covid19_weekly_indicators.sql` hasil notebook ke `database/04_covid19_weekly_indicators.sql` (dijalankan setelah file `03_`, menggantikan data mingguan bawaan).
3. Jalankan `docker compose down -v` lalu `docker compose up -d`.

> File di `database/` hanya dijalankan saat volume masih kosong. Perubahan konfigurasi `rec_*` lewat phpMyAdmin tersimpan di volume dan hilang bila menjalankan `docker compose down -v`.

### Opsi B — XAMPP

**Prasyarat:**

- [XAMPP](https://www.apachefriends.org/) (Apache, PHP, MySQL/MariaDB, phpMyAdmin)
- Python 3 + Jupyter, atau akun Google untuk menjalankan notebook di Google Colab (hanya bila ingin membuat ulang data)
- Browser modern dan **koneksi internet** (untuk CDN Tailwind/D3/Leaflet, GeoJSON, dan tile peta)

#### 1. Clone repository ke folder `htdocs`
=======
## Instalasi & Menjalankan Project

### Prasyarat

- [XAMPP](https://www.apachefriends.org/) (Apache, PHP, MySQL/MariaDB, phpMyAdmin)
- Python 3 + Jupyter, atau akun Google untuk menjalankan notebook di Google Colab
- Browser modern dan **koneksi internet** (untuk CDN Tailwind/D3/Leaflet, GeoJSON, dan tile peta)

### 1. Clone repository ke folder `htdocs`
>>>>>>> 455f7d9186b061e8e8ec590fe40320f891e701f3

```bash
cd C:\xampp\htdocs
git clone https://github.com/intananggreini99/Dasboard_Covid19_PHP-D3JS.git
```

<<<<<<< HEAD
#### 2. Siapkan data (opsional)

Folder `database/` sudah berisi data siap import. Untuk membuat ulang data, buka `Eksplorasi_Data/Covid19.ipynb` di Jupyter atau [Google Colab](https://colab.research.google.com/drive/1sF5e165C4F9DxvDCMNBeLMZ32r4QF7xQ?usp=sharing), unggah `DataCovid19Excel.xlsx`, lalu jalankan semua cell. Notebook menghasilkan:

- `covid19_recap.csv`
- `covid19_cluster.csv`
- `covid19_weekly_indicators.csv` dan `covid19_weekly_indicators.sql` (indikator mingguan untuk sistem rekomendasi)

Ubah kedua CSV pertama menjadi file SQL dengan `python docker/csv_ke_sql.py <folder-berisi-csv> database`.

#### 3. Buat database & import SQL
=======
### 2. Siapkan data (Fase 1)

Buka `Eksplorasi_Data/Covid19.ipynb` di Jupyter atau [Google Colab](https://colab.research.google.com/drive/1sF5e165C4F9DxvDCMNBeLMZ32r4QF7xQ?usp=sharing), unggah `DataCovid19Excel.xlsx`, lalu jalankan semua cell. Notebook akan menghasilkan dua file:

- `covid19_recap.csv`
- `covid19_cluster.csv`

> **Tips:** `to_csv()` menyertakan index pandas sebagai kolom pertama. Gunakan `to_csv(..., index=False)` atau hapus kolom tersebut setelah import.

### 3. Buat database & import CSV
>>>>>>> 455f7d9186b061e8e8ec590fe40320f891e701f3

1. Jalankan **Apache** dan **MySQL** dari XAMPP Control Panel.
2. Buka `http://localhost/phpmyadmin`, lalu buat database baru:

   ```sql
   CREATE DATABASE db_covid19 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

<<<<<<< HEAD
3. Pilih `db_covid19`, lalu melalui tab **Import** jalankan berurutan:
   `database/01_covid19_recap.sql`, `database/02_covid19_cluster.sql`, dan `database/03_rekomendasi_setup.sql`. Ketiganya aman dijalankan ulang (`DROP TABLE IF EXISTS`).

   > Bila data mingguan berubah, import juga `covid19_weekly_indicators.sql` hasil notebook. File itu mengosongkan dan mengisi ulang tabel `covid19_weekly_indicators`; tabel konfigurasi `rec_*` tidak tersentuh.

#### 4. Koneksi database

`connectDB/connect.php` membaca environment variable `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, dan `DB_PASSWORD`. Di XAMPP variabel tersebut biasanya tidak ada, sehingga dipakai nilai bawaan XAMPP:

```php
$host = getenv('DB_HOST') ?: 'localhost';
$user = getenv('DB_USER') ?: 'root';
$pass = '';               // bila DB_PASSWORD tidak diatur
$db   = getenv('DB_NAME') ?: 'db_covid19';
```

#### 5. Jalankan dashboard
=======
3. Import `covid19_recap.csv` dan `covid19_cluster.csv` melalui tab **Import**, dengan nama tabel `covid19_recap` dan `covid19_cluster`. Centang opsi *"The first line of the file contains the table column names"*.

### 4. Sesuaikan koneksi database (opsional)

Kredensial default XAMPP sudah diatur di `connectDB/connect.php`:

```php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "db_covid19";
```

### 5. Jalankan dashboard
>>>>>>> 455f7d9186b061e8e8ec590fe40320f891e701f3

Buka di browser:

```text
http://localhost/Dasboard_Covid19_PHP-D3JS/index.php
```

<<<<<<< HEAD
Halaman sistem rekomendasi tersedia di `http://localhost/Dasboard_Covid19_PHP-D3JS/rekomendasi.php`.

Untuk menguji endpoint secara langsung, buka misalnya `http://localhost/Dasboard_Covid19_PHP-D3JS/connectDB/get_recommendation.php`.
=======
Untuk menguji endpoint secara langsung, buka misalnya `http://localhost/Dasboard_Covid19_PHP-D3JS/connectDB/get_covid_cluster.php`.
>>>>>>> 455f7d9186b061e8e8ec590fe40320f891e701f3

---

## Tampilan Dashboard

<p align="center">
  <img src="docs/screenshots/dashboard-layout.png" alt="Struktur layout dashboard: sidebar, body, footer" width="100%">
  <br><em>Struktur layout: Sidebar (navigasi), Body (header + grid visual), dan Footer</em>
</p>

<p align="center">
  <img src="docs/screenshots/dashboard-line-chart.png" alt="Line chart total new cases by date dan bar chart per provinsi" width="100%">
  <br><em>Line chart kasus baru harian dan bar chart kasus per provinsi</em>
</p>

---

<div align="center">

<sub>© 2025 Intan Dwi Anggreini</sub>

</div>
