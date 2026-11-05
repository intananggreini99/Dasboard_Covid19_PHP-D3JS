<div align="center">

# Dashboard Visualisasi COVID-19 Indonesia

**Dashboard web interaktif untuk memantau sebaran kasus COVID-19 di 34 provinsi Indonesia, dibangun dengan PHP, MySQL, D3.js, dan Leaflet, serta dilengkapi segmentasi risiko wilayah menggunakan K-Means Clustering.**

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

Tujuannya adalah mengubah data time-series COVID-19 Indonesia (1 Maret – 30 Juni 2020) menjadi dashboard yang mudah dibaca. Pengguna dapat melihat **di mana** kasus terkonsentrasi, **bagaimana** tren kasus harian bergerak, dan **provinsi mana** yang termasuk kelompok risiko tinggi.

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
| 4 | **Cluster Cases by Province** | D3.js (`d3.treemap`) | Treemap dengan luas kotak = total kasus dan warna = cluster 1–4 (gold → maroon), dilengkapi legend gradien | Tooltip berisi provinsi, cluster, kasus, kematian, dan kesembuhan |
| 5 | **Total New Cases by Province** | D3.js (`scaleBand`) | Bar chart horizontal total kasus baru per provinsi, diurutkan dari yang tertinggi | Tooltip per bar |
| 6 | **Total New Cases by Date** | D3.js (`scaleTime`, `d3.line`) | Line chart time series kasus baru harian dengan grid horizontal | Focus line dan tooltip mengikuti kursor (`d3.bisector`), bergaya Grafana |

**Fitur pendukung**

- **Sidebar navigasi** berisi 7 menu: Home dan 6 halaman single-chart (`maps.php`, `heatmap.php`, `lineChart.php`, `barChart.php`, `donuts.php`, `scoreCard.php`).
- **Dark theme** dengan aksen merah yang konsisten di seluruh visual.
- **Layout grid responsif** (`grid-cols-1` → `xl:grid-cols-3`) menggunakan Tailwind CSS.
- **Normalisasi nama provinsi** untuk mencocokkan data database dengan GeoJSON (misalnya *DKI Jakarta* ↔ *Jakarta*, *Irian Jaya Barat* ↔ *Papua Barat*).

---

## Tech Stack

| Layer | Teknologi | Peran |
|-------|-----------|-------|
| **Data Preparation** | Python 3, pandas, NumPy, scikit-learn, Jupyter Notebook / Google Colab | EDA, cleaning, agregasi, K-Means clustering, export CSV |
| **Database** | MySQL / MariaDB (XAMPP), phpMyAdmin | Menyimpan tabel `covid19_recap` dan `covid19_cluster` |
| **Backend** | PHP (ekstensi `mysqli`), Apache | Endpoint JSON yang menjalankan query agregasi (`SUM`, `GROUP BY`, `ORDER BY`) |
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

Notebook lengkap: [GitHub](https://github.com/intananggreini99/Dasboard_Covid19_PHP-D3JS/blob/main/Eksplorasi_Data/Covid19.ipynb) · [Google Colab](https://colab.research.google.com/drive/1sF5e165C4F9DxvDCMNBeLMZ32r4QF7xQ?usp=sharing)

---

## Instalasi & Menjalankan Project

### Prasyarat

- [XAMPP](https://www.apachefriends.org/) (Apache, PHP, MySQL/MariaDB, phpMyAdmin)
- Python 3 + Jupyter, atau akun Google untuk menjalankan notebook di Google Colab
- Browser modern dan **koneksi internet** (untuk CDN Tailwind/D3/Leaflet, GeoJSON, dan tile peta)

### 1. Clone repository ke folder `htdocs`

```bash
cd C:\xampp\htdocs
git clone https://github.com/intananggreini99/Dasboard_Covid19_PHP-D3JS.git
```

### 2. Siapkan data (Fase 1)

Buka `Eksplorasi_Data/Covid19.ipynb` di Jupyter atau [Google Colab](https://colab.research.google.com/drive/1sF5e165C4F9DxvDCMNBeLMZ32r4QF7xQ?usp=sharing), unggah `DataCovid19Excel.xlsx`, lalu jalankan semua cell. Notebook akan menghasilkan dua file:

- `covid19_recap.csv`
- `covid19_cluster.csv`

> **Tips:** `to_csv()` menyertakan index pandas sebagai kolom pertama. Gunakan `to_csv(..., index=False)` atau hapus kolom tersebut setelah import.

### 3. Buat database & import CSV

1. Jalankan **Apache** dan **MySQL** dari XAMPP Control Panel.
2. Buka `http://localhost/phpmyadmin`, lalu buat database baru:

   ```sql
   CREATE DATABASE db_covid19 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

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

Buka di browser:

```text
http://localhost/Dasboard_Covid19_PHP-D3JS/index.php
```

Untuk menguji endpoint secara langsung, buka misalnya `http://localhost/Dasboard_Covid19_PHP-D3JS/connectDB/get_covid_cluster.php`.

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
