# Getting Started — Menjalankan & Mencoba API

Panduan langkah demi langkah: menyiapkan backend, membuka koleksi Bruno, login, dan mencoba endpoint.

Dokumen terkait: [`overview.md`](./overview.md) (ringkasan modul & endpoint) · [`errors.md`](./errors.md) (format error).

---

## 1. Menyiapkan Backend (sekali saja)

Jalankan dari folder `cms-backend/`:

```bash
composer install
copy .env.example .env          # lalu isi koneksi MySQL
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

Catatan penting:

- **`php artisan migrate --seed`** menjalankan `DatabaseSeeder` dengan urutan:
  `RoleSeeder → PermissionSeeder → AdminUserSeeder → ReferensiSeeder → ModulSeeder →
  ReferensiKategoriSeeder → ProdukSeeder`.
- **`AdminUserSeeder` butuh env** `ADMIN_NAME`, `ADMIN_EMAIL`, `ADMIN_PASSWORD` di `.env` — bila kosong,
  seeder melempar error. Nilai kredensial tidak dicantumkan di dokumentasi ini; gunakan akun yang Anda
  buat sendiri dan jangan pernah membagikan/meng-commit password atau token asli.
  Bila email admin sudah ada, user lama tidak diubah (hanya role `Administrator` di-attach).
- **`php artisan storage:link`** wajib agar URL gambar produk (`gambar_utama_url`, `gambar[].url`) bisa
  diakses. `APP_URL` di `.env` harus sesuai alamat server (mis. `http://localhost:8000`) — URL gambar
  dibentuk dari `APP_URL` + `/storage/...`.
- Cek server hidup: `GET http://localhost:8000/up`.

---

## 2. Membuka Koleksi di Bruno

1. Buka Bruno → **Open Collection** → pilih folder `docs/nasiliwetlemburasri-bruno-api`.
2. Pilih environment **`.env nasiliwetlemburasri`** (pojok kanan atas aplikasi Bruno).

Isi environment (`environments/.env*.yml`):

| Variable | Value awal | Keterangan |
| --- | --- | --- |
| `base_url` | `http://localhost:8000/api/v1` | Prefix API |
| `auth_token` | *(token contoh)* | Terisi otomatis dari respons login oleh script `auth/login.yml`; isi manual bila perlu |
| `login_email` | *(email akun uji Anda)* | **Wajib diisi sendiri** — dipakai `auth/login.yml` |
| `login_password` | *(password akun uji Anda)* | **Wajib diisi sendiri** — dipakai `auth/login.yml` |

> File environment di-ignore git (`.gitignore` berisi `.env*`). Token dan kredensial di file itu
> bersifat lokal — jangan taruh token/kredensial asli atau produksi di dalam repo atau dokumentasi.
> Kredensial uji **tidak boleh** ditulis langsung di file request `.yml`; selalu lewat
> `{{login_email}}` dan `{{login_password}}`.

---

## 3. Langkah 1 — Login

Request: `POST {{base_url}}/auth/login` (folder `auth/`, file `login.yml`), body JSON:

```json
{
  "email": "{{login_email}}",
  "password": "{{login_password}}"
}
```

Nilai `{{login_email}}` dan `{{login_password}}` diambil dari environment Bruno — isi dulu keduanya
sesuai akun uji Anda (lihat bagian 2).

Respons sukses `200`:

```json
{
  "message": "Login berhasil.",
  "accessToken": "1|xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx",
  "token_type": "Bearer",
  "user": {
    "id": 1,
    "name": "Administrator",
    "email": "admin@example.com",
    "is_active": true,
    "roles": [
      { "id": 1, "name": "Administrator" }
    ],
    "permissions": [
      { "id": 1, "name": "users.read" },
      { "id": 21, "name": "produk.read" }
    ]
  }
}
```

Kemungkinan error:

| Status | Body | Penyebab |
| --- | --- | --- |
| 401 | `{ "message": "Email atau password salah." }` | Email tidak terdaftar / password salah |
| 403 | `{ "message": "Akun tidak aktif." }` | `is_active = false` |
| 422 | `{ message, errors: { email, password } }` | Email/password kosong atau email tidak valid (pesan default Inggris) |

---

## 4. Langkah 2 — Simpan Token ke `auth_token`

1. Salin nilai `accessToken` dari respons login (format `{id}|{hash}`).
2. Di Bruno: klik nama environment **`.env nasiliwetlemburasri`** → ubah variable `auth_token` →
   **Save**.
3. Semua request non-auth di koleksi sudah membawa header:

```http
Authorization: Bearer {{auth_token}}
Accept: application/json
```

\> Tidak perlu menambahkan header manual di tiap request.

---

## 5. Langkah 3 — Verifikasi Token (`GET /auth/me`)

Request: `GET {{base_url}}/auth/me` → `200`:

```json
{
  "user": {
    "id": 1,
    "name": "Administrator",
    "email": "admin@example.com",
    "is_active": true,
    "roles": [
      { "id": 1, "name": "Administrator" }
    ],
    "permissions": [
      { "id": 1, "name": "users.read" },
      { "id": 2, "name": "users.create" }
    ]
  }
}
```

- `permissions` diambil ulang dari database (selalu mengikuti perubahan izin terbaru).
- Dipakai frontend untuk menentukan menu/aksi yang boleh tampil — **namun pengecekan izin sebenarnya tetap
  dilakukan backend** (403 `required_permission`).
- Token salah/terhapus → `401 { "message": "Unauthenticated." }`.

---

## 6. Langkah 4 — Mencoba Fitur (urutan disarankan)

| # | Request di koleksi | Harapan |
| --- | --- | --- |
| 1 | `GET {{base_url}}/referensi/kategori-produk` (folder `referensi`) | Tree kategori seed: Makanan → Menu Ayam, Minuman → Teh |
| 2 | `GET {{base_url}}/produk` (`produk/01-list`) | 12 produk seed, `pagination.total = 12` |
| 3 | `GET {{base_url}}/produk/12` (`produk/02-detail`) | Teh Pucuk + 2 varian (`Regular`, `Jumbo`) |
| 4 | `POST {{base_url}}/produk` (`produk/03-create`) | Produk baru `201`, `sku` & `slug` otomatis, `status: draft` |
| 5 | `POST {{base_url}}/produk/{id}` + `_method=PUT` (`produk/04-update`) | Update parsial + ganti/tambah gambar |
| 6 | `POST {{base_url}}/produk/1/gambar` (`produk/07-gambar-upload`) | Tambah 1 gambar detail (`201`) |
| 7 | `POST {{base_url}}/produk/12/varian` (`produk/10-varian-create`) | Tambah varian (`201`, `harga_tambahan` boleh negatif) |
| 8 | `PUT {{base_url}}/produk/12/varian/2` (`produk/11-varian-update`) | Update parsial varian |
| 9 | `DELETE {{base_url}}/produk/{id}` (`produk/05-delete`) | Soft delete + hapus file gambar |

### Catatan khusus multipart & file

- Request **multipart** (`03-create`, `04-update`, `07-gambar-upload`):
  - Di Bruno, buka tab **Body → Multipart Form**, lalu **pilih file** pada field `gambar_utama`,
    `gambar_detail[]`, atau `gambar` (nilai file di file `.yml` sengaja kosong — pilih manual di UI).
  - `gambar_utama`: `jpg/jpeg/png/webp`, **maks 1MB**.
  - `gambar_detail[]`: **maks 5 file**, masing-masing `jpg/jpeg/png/webp`, **maks 5MB**.
  - `gambar` (endpoint `POST /produk/{id}/gambar`): `jpg/jpeg/png/webp`, **maks 5MB**.
- **Update dengan file** harus memakai `POST {{base_url}}/produk/{id}` dengan field `_method=PUT`
  (PHP tidak mem-parse multipart pada PUT asli). Ini pola yang dipakai `produk/04-update.yml`.
- **Update tanpa file** (mis. status): `PUT {{base_url}}/produk/{id}` dengan body JSON
  (`produk/06-toggle-status.yml`).
- Varian & kategori memakai **JSON** biasa.
- Contoh payload `varian` di create produk memakai notasi form `varian[0][nama_varian]`,
  `varian[0][harga_tambahan]`, `varian[0][stok]`, dst.

---

## 7. Logout & Siklus Token

- `POST {{base_url}}/auth/logout` → `200 { "message": "Logout berhasil." }` — token yang sedang dipakai
  dihapus. Request berikutnya dengan token itu → `401 { "message": "Unauthenticated." }` → login ulang
  dan perbarui `auth_token`.
- Tidak ada refresh token/expiry otomatis; logout = pencabutan token.

---

## 8. Troubleshooting Cepat

| Gejala | Penyebab umum | Solusi |
| --- | --- | --- |
| `401 { "message": "Unauthenticated." }` | `auth_token` kosong/salah/token sudah di-logout | Login ulang, salin `accessToken` ke variable `auth_token` |
| `403 { message, required_permission }` | Role user tidak punya permission itu (mis. `produk.update`) | Pakai akun role **Administrator**, atau tambahkan permission ke role |
| `403 { "message": "Akun tidak aktif." }` | `is_active = false` | Aktifkan user lewat menu users / database |
| `404 { "message": "The route api/v1/... could not be found." }` | Salah path/prefix, atau `{id}` bukan angka | Pastikan `base_url` berakhiran `/api/v1` dan `{id}` numerik |
| `405` saat `PATCH /api/v1/produk/1` | Tidak ada endpoint PATCH | Gunakan `PUT /produk/{id}` JSON untuk ubah status |
| Update multipart tidak terbaca | PUT multipart | Gunakan `POST` + field `_method=PUT` (`produk/04-update.yml`) |
| Gambar tidak bisa dibuka (`gambar_utama_url` 404) | Belum `storage:link` / `APP_URL` salah | Jalankan `php artisan storage:link`, samakan `APP_URL` dengan alamat server |
| `422` untuk file gambar | Ukuran/format tidak sesuai (1MB utama, 5MB detail) atau file belum dipilih di Bruno | Periksa tab Multipart, pilih file, perkecil ukuran |
| `500` + `Gagal ...` | Kegagalan transaksi (DB/storage) | Cek log: `storage/logs/laravel.log` |

Daftar lengkap pesan validasi & format error: lihat [`errors.md`](./errors.md).
