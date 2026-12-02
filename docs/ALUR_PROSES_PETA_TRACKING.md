# Dokumentasi Lengkap Alur Proses Peta Pelacakan (Input Booking &rarr; Peta Leaflet GPS)
**Aplikasi Logistik PT Dinamik Transindo Solusi (DTS)**

Dokumen ini menjelaskan secara teknis dan mendalam bagaimana alur pemrosesan data koordinat geografis bekerja, mulai dari saat Customer Service (CS) / Pelanggan menginputkan alamat pengiriman & penerimaan di form booking, hingga diproyeksikan menjadi garis rute belokan jalan raya nyata, garis alur pelayaran laut/udara, dan ikon armada yang bergerak secara dinamis di peta **Leaflet.js**.

---

## 1. Diagram Alur Proses Menyeluruh

```mermaid
flowchart TD
    subgraph S1["1. INPUT BOOKING (Pengirim & Penerima)"]
        A1["User ketik alamat di Form / Cari di Kotak Pencarian"] --> A2["Nominatim Geocoding API (OSM)"]
        A2 -->|Dapatkan Lat & Lng| A3["Pin Marker digeser / diposisikan pada Peta Picker"]
        A3 -->|Reverse Geocoding| A4["Auto-fill Provinsi, Kota, Kecamatan & Kode Pos"]
        A4 --> A5["Tersimpan di Database: origin_lat, origin_lng, dest_lat, dest_lng"]
    end

    subgraph S2["2. INPUT TITIK TRANSIT (Multimodal Routing)"]
        B1["User tambah Titik Transit (Pelabuhan / Bandara / Hub)"] --> B2["Pilih Preset Populer / Input Manual"]
        B2 --> B3["Tersimpan di Database: shipment_legs (Segmen 1, 2, 3...)"]
    end

    subgraph S3["3. RESOLUSI KOORDINAT DI HALAMAN LACAK"]
        C1["Halaman Lacak Resi Dibuka (CS / Publik / Pelanggan)"] --> C2["ShipmentService::smartTrackingLookup()"]
        C2 --> C3["Backend format shipment_legs & koordinat"]
        C3 --> C4["Frontend terima JSON Config peta Leaflet"]
    end

    subgraph S4["4. RENDERING RUTE & FLEET MARKER DI PETA"]
        D1{"Pengecekan Moda Segmen"}
        D1 -->|Moda Darat| D2["OSRM Routing API (Jalan Raya Nyata)"]
        D1 -->|Moda Laut / Udara| D3["L.polyline Garis Lurus Langsung (Antar Pelabuhan/Bandara)"]
        D2 --> D4["Garis Polyline: Hijau (Selesai), Solid/Dashed (Aktif), Abu-abu (Pending)"]
        D3 --> D4
        D4 --> D5["Marker Pin A (Asal), T1..Tn (Transit), B (Tujuan)"]
        D5 --> D6["Marker Armada Bergerak (Truk 🚚, Kapal 🚢, Pesawat ✈️)"]
    end

    S1 --> S3
    S2 --> S3
    S3 --> S4
```

---

## 2. Tahap 1: Penginputan Tempat Pengiriman & Penerimaan (Address & Map Picker)

Di formulir **Input Booking CS** (`resources/views/cs/input-booking/partials/section-shipper-consignee.blade.php`), terdapat dua komponen peta interaktif:
1. **Peta Lokasi Pengirim (Origin / Titik Muat)**
2. **Peta Lokasi Penerima (Destination / Titik Bongkar)**

### A. Mekanisme Pencarian Alamat (Forward Geocoding)
- Ketika petugas CS mengetikkan alamat (misal: *"Gudang PT Maju Bersama, Batu Ampar, Batam"* atau *"Kawasan Industri Pulogadung, Jakarta Timur"*), sistem memanggil endpoint Nominatim OpenStreetMap:
  ```http
  GET https://nominatim.openstreetmap.org/search?format=json&limit=5&countrycodes=id&q={query_alamat}
  ```
- Sistem menerima daftar kandidat lokasi lengkap dengan koordinat latitude dan longitude.
- Ketika salah satu lokasi dipilih, Leaflet langsung menggeser pin marker ke koordinat tersebut secara halus (`map.flyTo([lat, lng], 16)`).

### B. Mekanisme Penyesuaian Titik Pin (Reverse Geocoding Otomatis)
- Petugas CS dapat **mengklik langsung** area peta atau **men-drag marker** ke gerbang gudang/pabrik yang tepat.
- Saat pin dilepas (`dragend` / `click`), sistem menjalankan reverse geocoding:
  ```http
  GET https://nominatim.openstreetmap.org/reverse?format=json&lat={lat}&lon={lng}
  ```
- Hasil data wilayah dari satelit/peta dipetakan secara cerdas oleh `map-picker.js` ke dropdown:
  * Provinsi &rarr; otomatis memilih dropdown Provinsi.
  * Kota / Kabupaten &rarr; otomatis memfilter dan memilih Kota.
  * Kecamatan & Kelurahan &rarr; otomatis terisi.
  * Kode Pos &rarr; otomatis sinkron ke kolom input.
- **Penyimpanan di Database:**
  Data koordinat disimpan secara presisi ke kolom:
  * `shipments.origin_lat` dan `shipments.origin_lng` (titik pengirim).
  * `shipments.dest_lat` dan `shipments.dest_lng` (titik penerima).

---

## 3. Tahap 2: Pembentukan Rute Kombinasi (Multimodal / Multi-Leg Routing)

Jika pengiriman adalah pengiriman antarpulau atau melibatkan beberapa jenis kendaraan (misalnya: Truk Gudang Jakarta &rarr; Pelabuhan Surabaya via Darat &rarr; Pelabuhan Makassar via Kapal &rarr; Gudang Konsinyee via Truk):

1. **Repeater Titik Transit di CS:**
   - CS menambahkan titik transit perantara.
   - Tersedia tombol cepat untuk pelabuhan dan bandara logistik utama Indonesia (Batu Ampar, Tanjung Priok, Tanjung Perak, Makassar, Belawan, Bandara Soetta, Hang Nadim, dll.).
2. **Penyimpanan Segmen (`shipment_legs`):**
   Backend (`ShipmentService.php`) memecah rute menjadi beberapa baris data di tabel `shipment_legs`:
   * **Leg 1:** Asal Pengirim &rarr; Titik Transit 1 (Moda: `darat`, Armada: `Truk Box`).
   * **Leg 2:** Titik Transit 1 &rarr; Titik Transit 2 (Moda: `laut`, Armada: `KM Sinabung`).
   * **Leg 3:** Titik Transit 2 &rarr; Alamat Penerima (Moda: `darat`, Armada: `Kurir Makassar`).
3. **Fallback Resi Standar:**
   Jika tidak ada titik transit yang diinputkan, sistem otomatis membuat **1 baris segmen langsung** dari Asal ke Tujuan dengan moda pengiriman yang dipilih.

---

## 4. Tahap 3: Pemanggilan Data & Resolusi Koordinat di Halaman Lacak Resi

Saat pelanggan atau CS membuka pelacakan resi (`/lacak-resi?resi=DTS-...` atau `/dashboard/cs/lacak`), backend mengeksekusi `ShipmentService::smartTrackingLookup()`.

### Algoritma Resolusi Koordinat Bertingkat (Coordinate Fallback Hierarchy)
Agar peta tidak pernah gagal me-render rute meskipun salah satu data kosong, sistem menjalankan 4 tingkatan resolusi:
1. **Prioritas 1 (Akurasi Tertinggi - GPS Pinpoint):** Menggunakan `origin_lat`/`lng` dan `dest_lat`/`lng` yang di-pinpoint saat booking.
2. **Prioritas 2 (Kamus Titik Logistik Nasional):** Jika koordinat kosong, sistem mencari nama pelabuhan/kota di kamus bawaan (`portCoords`) yang berisi koordinat pasti 35+ pelabuhan dan bandara di Indonesia.
3. **Prioritas 3 (Nominatim Search Lookup):** Jika tidak ada di kamus, sistem memanggil OpenStreetMap search API untuk mencari koordinat nama kota/pelabuhan tersebut.
4. **Prioritas 4 (Safe Fallback):** Jika seluruh pencarian gagal, menggunakan koordinat aman default jalur logistik nasional (Batam: `[1.1611, 104.0044]` dan Jakarta: `[-6.1025, 106.8833]`).

---

## 5. Tahap 4: Penggambaran Rute Nyata di Peta Leaflet (Routing Engine)

Skrip Leaflet (`resources/js/cs/lacak-resi/lacak-resi.js` dan tampilan publik) membaca daftar segmen perjalanan dan menggambar rute dengan logika pembeda moda:

### A. Segmen Jalur Darat (Truk / Truk Box / Kurir)
- Sistem memanggil **OSRM (Open Source Routing Machine)**:
  ```http
  GET https://router.project-osrm.org/route/v1/driving/{lng1},{lat1};{lng2},{lat2}?overview=full&geometries=geojson
  ```
- OSRM mengembalikan koordinat geometri belokan jalan tol dan jalan raya antar kota secara realistis.
- Rute darat digambar dengan **garis solid tanpa putus** warna Amber `#D97706` (atau Hijau jika telah selesai).

### B. Segmen Jalur Laut (Kapal Kontainer / Feri)
- Kapal laut **tidak boleh** mengikuti jalan raya darat.
- Rute laut digambar sebagai **garis alur perairan langsung** antar koordinat dermaga/pelabuhan menggunakan `L.polyline` dengan garis putus-putus (`dashArray: '8, 8'`) berwarna Biru Laut `#2563EB`.
- Layer peta otomatis menyalakan **Rambu Laut (OpenSeaMap)** untuk memperlihatkan buoy navigasi pelayaran.

### C. Segmen Jalur Udara (Pesawat Kargo)
- Rute udara digambar sebagai garis langsung atau busur udara (`flight arc`) antar bandara dengan garis putus-putus rapat (`dashArray: '6, 6'`) berwarna Ungu `#7C3AED`.

### D. Penandaan Status Segmen di Peta
| Status Segmen | Tampilan Garis Peta | Warna Garis | Keterangan Visual |
| :--- | :--- | :--- | :--- |
| **Completed** | Garis Tebal Solid / Dash Halus | **Hijau Emerald (`#10B981`)** | Segmen telah selesai ditempuh oleh armada |
| **In Transit (Aktif)** | Garis Tebal (4.5px) Bersinar | **Sesuai Moda (Amber/Biru/Ungu)** | Segmen yang saat ini sedang dilalui kargo |
| **Pending** | Garis Putus-putus Tipis | **Abu-abu Slate (`#94A3B8`)** | Segmen lanjutan yang belum dimulai |

---

## 6. Tahap 5: Penempatan Ikon Armada Bergerak & Pin Titik Lokasi

1. **Pin Marker Titik Perjalanan:**
   - **Pin A (Hijau):** Menandai gudang / titik asal pengirim kargo.
   - **Pin T1, T2, ... (Biru):** Menandai titik transit, hub perantara, atau pelabuhan pergantian armada.
   - **Pin B (Ungu / Indigo):** Menandai alamat tujuan akhir konsinyee.
2. **Ikon Armada Bergerak (Active Fleet Pulse Marker):**
   - Sistem mendeteksi segmen mana yang berstatus `in_transit`.
   - Menempatkan marker armada di tengah segmen aktif tersebut:
     * Jika segmen darat: Ikon **Truk 🚚** dengan lingkaran amber berkedip (*radar amber pulse*).
     * Jika segmen laut: Ikon **Kapal 🚢** dengan lingkaran biru berkedip (*radar blue pulse*).
     * Jika segmen udara: Ikon **Pesawat ✈️** dengan sudut rotasi hidung pesawat (*bearing angle*) menghadap ke bandara tujuan.
     * Jika seluruh perjalanan selesai (**POD**): Ikon berubah menjadi **Centang Hijau ✓** di titik penerima B.
3. **Popup & HUD Mengambang (Floating HUD):**
   - Saat marker diklik atau peta dalam mode Layar Penuh (*Fullscreen*), muncul panel info:
     * Nama Armada aktual (contoh: *KM Sinabung / Truk CDD Box*).
     * Segmen perjalanan yang sedang ditempuh.
     * Status operasional & estimasi tiba (ETA).
     * Tombol interaktif untuk melihat bukti foto Pick Up (awal) atau POD (akhir).

---

## 7. Rangkuman File Terkait dalam Source Code

1. **Input Booking & Picker Peta:**
   * View: [section-shipper-consignee.blade.php](file:///c:/laragon/www/TrackingDTS/resources/views/cs/input-booking/partials/section-shipper-consignee.blade.php)
   * View Multimodal: [section-freight-rute.blade.php](file:///c:/laragon/www/TrackingDTS/resources/views/cs/input-booking/partials/section-freight-rute.blade.php)
   * Logika Picker: [map-picker.js](file:///c:/laragon/www/TrackingDTS/resources/js/cs/input-booking/map-picker.js)
   * State Alpine.js: [input-booking.js](file:///c:/laragon/www/TrackingDTS/resources/js/cs/input-booking/input-booking.js)
2. **Backend & Database:**
   * Migration: `database/migrations/2026_11_30_000002_create_multimodal_legs_and_checkpoints_tables.php`
   * Models: [Shipment.php](file:///c:/laragon/www/TrackingDTS/app/Models/Shipment.php), [ShipmentLeg.php](file:///c:/laragon/www/TrackingDTS/app/Models/ShipmentLeg.php), [ShipmentCheckpoint.php](file:///c:/laragon/www/TrackingDTS/app/Models/ShipmentCheckpoint.php)
   * Service Payload: [ShipmentService.php](file:///c:/laragon/www/TrackingDTS/app/Services/ShipmentService.php)
3. **Peta Pelacakan (Tracking Map Renderer):**
   * View CS: [cs/lacak-resi/lacak-resi.blade.php](file:///c:/laragon/www/TrackingDTS/resources/views/cs/lacak-resi/lacak-resi.blade.php)
   * View Publik: [public/lacak-resi/lacak-resi.blade.php](file:///c:/laragon/www/TrackingDTS/resources/views/public/lacak-resi/lacak-resi.blade.php)
   * JS Engine CS: [cs/lacak-resi/lacak-resi.js](file:///c:/laragon/www/TrackingDTS/resources/js/cs/lacak-resi/lacak-resi.js)
   * Kamus Koordinat: [port-coordinates.js](file:///c:/laragon/www/TrackingDTS/resources/js/cs/lacak-resi/port-coordinates.js)
