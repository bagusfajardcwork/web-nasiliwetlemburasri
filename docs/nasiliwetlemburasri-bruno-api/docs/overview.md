# Overview API — CMS Nasi Liwet Lembur Asri

Dokumentasi ringkas REST API backend CMS **Nasi Liwet Lembur Asri**, sebagai pendamping koleksi Bruno
di folder `docs/nasiliwetlemburasri-bruno-api/`.

Dokumen lain:
- [`getting-started.md`](./getting-started.md) — cara menyiapkan backend, import koleksi, login, dan mencoba request.
- [`errors.md`](./errors.md) — semua format error (401/403/404/405/422/500) + contoh nyata.

---

## 1. Ringkasan Teknis

| Item | Nilai |
| --- | --- |
| Framework | Laravel Framework **13.38.0** |
| Autentikasi | Laravel Sanctum **^4.0** — Bearer Token (`$user->createToken('auth-token')->plainTextToken`) |
| Database | MySQL |
| Prefix API | `/api/v1` (file `routes/api.php`) |
| Base URL (environment koleksi) | `http://localhost:8000/api/v1` |
| Format respons | JSON — dipaksa JSON untuk `api/*` (`shouldRenderJsonWhen`) |
| Koleksi Bruno | `docs/nasiliwetlemburasri-bruno-api/`, environment `.env nasiliwetlemburasri` |

---

## 2. Autentikasi

| Method | Endpoint | Middleware | Keterangan |
| --- | --- | --- | --- |
| POST | `/auth/login` | — (publik) | Body `email` + `password` → `accessToken` |
| GET | `/auth/me` | `auth:sanctum` | Profil + roles + permissions user login |
| POST | `/auth/logout` | `auth:sanctum` | Menghapus **token yang sedang dipakai** |

- Semua endpoint lain di bawah `/api/v1/*` memakai `auth:sanctum` + middleware permission.
- Header: `Authorization: Bearer {{auth_token}}` (koleksi Bruno sudah memasang header ini per request).
- Token **tidak kedaluwarsa otomatis** (tanpa expiry); dihapus hanya lewat `POST /auth/logout`.
- Akun dengan `is_active = false` ditolak `403 { "message": "Akun tidak aktif." }` saat login dan `GET /auth/me`.
- Kredensial salah → `401 { "message": "Email atau password salah." }`.

---

## 3. Format Respons

### 3.1 Endpoint CRUD (users, roles, permissions, moduls, referensi, kategori produk, produk, varian, gambar)

```json
{
  "success": true,
  "message": "Data produk berhasil diambil.",
  "data": { }
}
```

- List ber-pagination menambahkan objek `pagination` (di level root, sejajar `data`):

```json
{
  "currentPage": 1,
  "perPage": 10,
  "total": 12,
  "totalPages": 2
}
```

- Hapus/sukses tanpa data: `"data": null`.

### 3.2 Endpoint auth (tanpa envelope `success`/`data`)

| Endpoint | Bentuk respons |
| --- | --- |
| `POST /auth/login` | `{ message, accessToken, token_type, user }` |
| `GET /auth/me` | `{ user }` |
| `POST /auth/logout` | `{ message }` |

`user` berisi: `id, name, email, is_active, roles[{id,name}], permissions[{id,name}]`.

---

## 4. Konvensi Pagination

Berlaku **konsisten di semua endpoint ber-pagination** (`GET /users`, `/roles_paging`, `/permissions_paging`,
`/moduls_paging`, `/referensi_paging`, `/jenis_referensi_paging/{jenis}`, `/produk`):

| Parameter | Tipe | Keterangan |
| --- | --- | --- |
| `page` | integer | Min `1`, default `1` |
| `perPage` | integer | **camelCase** (bukan `per_page`), `1`–`100`, default `10` |
| `search` | string | Opsional, `LIKE %search%` (kolom per modul: users → `name`/`email`, referensi → `nama_referensi`, produk → `nama_produk`/`sku`, dll.) |

> ⚠️ `per_page` (snake_case) **tidak dibaca** — gunakan `perPage`.

---

## 5. Modul, Permission & Role

### 5.1 Modul (`ModulSeeder`)

| `nama_modul` | Deskripsi |
| --- | --- |
| `users` | Modul untuk mengelola data pengguna. |
| `roles` | Modul untuk mengelola role. |
| `permissions` | Modul untuk mengelola permission. |
| `modul` | Modul untuk mengelola data modul. |
| `referensi` | Modul untuk mengelola data referensi. |
| `produk` | Modul untuk mengelola data produk dan kategori produk. |

### 5.2 Permission (`PermissionSeeder`, 24 permission)

Tiap modul punya 4 permission dengan format `module.action`:
`<modul>.read`, `<modul>.create`, `<modul>.update`, `<modul>.delete`
(modul: `users`, `roles`, `permissions`, `modul`, `referensi`, `produk`).

### 5.3 Role bawaan (`RoleSeeder` + `PermissionSeeder`)

| Role | Permission |
| --- | --- |
| **Administrator** | Ke--24 permission (users, roles, permissions, modul, referensi, produk) |
| **Supervisor** | `users.read`, `users.create`, `users.update` |
| **Staff** | `users.read` |

- Pengecekan izin (`CheckPermission`): user dianggap punya akses bila **salah satu role-nya** memiliki
  permission yang diminta (`$user->roles()->whereHas('permissions', ...)`).
- Tanpa permission → `403 { message, required_permission }` (lihat `errors.md`).

### 5.4 Catatan permission khusus

- Endpoint **kategori produk** (`/referensi/kategori-produk*`) memakai permission **`produk.*`**
  (`produk.read`, `produk.create`, `produk.update`, `produk.delete`) **bukan** `referensi.*`, walau URL-nya
  berawalan `/referensi`.
- Endpoint **gambar & varian produk** (`POST /produk/{id}/gambar`, `DELETE /produk/{id}/gambar/{gambarId}`,
  `POST /produk/{id}/varian`, `PUT /produk/{id}/varian/{varianId}`, `DELETE /produk/{id}/varian/{varianId}`)
  memakai **`produk.update`**; varian-list memakai `produk.read`; hapus varian juga `produk.update`
  (bukan `produk.delete`).
- `DELETE /produk/{id}` memakai `produk.delete`.

---

## 6. Daftar Endpoint

### 6.1 Auth — folder `auth/` & `test-auth/`

| Method | Endpoint | Akses |
| --- | --- | --- |
| POST | `/auth/login` | Publik |
| GET | `/auth/me` | Token (`auth:sanctum`) |
| POST | `/auth/logout` | Token (`auth:sanctum`) |

### 6.2 Users — folder `users/`

| Method | Endpoint | Permission |
| --- | --- | --- |
| GET | `/users` | `users.read` |
| GET | `/users/{id}` | `users.read` |
| POST | `/users` | `users.create` |
| PUT | `/users/{id}` | `users.update` |
| DELETE | `/users/{id}` | `users.delete` |

### 6.3 Roles — folder `roles/`

| Method | Endpoint | Permission |
| --- | --- | --- |
| GET | `/roles` | `roles.read` |
| GET | `/roles_paging` | `roles.read` |
| GET | `/roles/{id}` | `roles.read` |
| POST | `/roles` | `roles.create` |
| PUT | `/roles/{id}` | `roles.update` |
| DELETE | `/roles/{id}` | `roles.delete` |

### 6.4 Permissions — folder `permissions/`

| Method | Endpoint | Permission |
| --- | --- | --- |
| GET | `/permissions` | `permissions.read` |
| GET | `/permissions_paging` | `permissions.read` |
| GET | `/permissions/{id}` | `permissions.read` |
| POST | `/permissions` | `permissions.create` |
| PUT | `/permissions/{id}` | `permissions.update` |
| DELETE | `/permissions/{id}` | `permissions.delete` |

### 6.5 Modul — folder `moduls/`

| Method | Endpoint | Permission |
| --- | --- | --- |
| GET | `/moduls` | `modul.read` |
| GET | `/moduls_paging` | `modul.read` |
| GET | `/moduls/{id}` | `modul.read` |
| POST | `/moduls` | `modul.create` |
| PUT | `/moduls/{id}` | `modul.update` |
| DELETE | `/moduls/{id}` | `modul.delete` |

### 6.6 Referensi — folder `referensi/`

| Method | Endpoint | Permission |
| --- | --- | --- |
| GET | `/referensi` | `referensi.read` |
| GET | `/referensi_paging` | `referensi.read` |
| GET | `/referensi/{id}` | `referensi.read` |
| POST | `/referensi` | `referensi.create` |
| PUT | `/referensi/{id}` | `referensi.update` |
| DELETE | `/referensi/{id}` | `referensi.delete` |
| GET | `/jenis_referensi_paging/{jenis_referensi}` | `referensi.read` |

### 6.7 Kategori Produk (referensi `jenis = 2`) — folder `referensi/` (`kategori-*.yml`)

| Method | Endpoint | Permission |
| --- | --- | --- |
| GET | `/referensi/kategori-produk` | `produk.read` |
| GET | `/referensi/kategori-produk/flat` | `produk.read` |
| POST | `/referensi/kategori-produk` | `produk.create` |
| PUT | `/referensi/kategori-produk/{id}` | `produk.update` |
| PUT | `/referensi/kategori-produk/reorder` | `produk.update` |
| DELETE | `/referensi/kategori-produk/{id}` | `produk.delete` |

> Route kategori-produk didaftarkan **sebelum** `/referensi/{id}` di `routes/api.php` agar tidak tertangkap
> sebagai `{id}`. `PUT .../reorder` juga didaftarkan sebelum `PUT .../{id}` (`whereNumber`).

### 6.8 Produk — folder `produk/`

| Method | Endpoint | Permission | File koleksi |
| --- | --- | --- | --- |
| GET | `/produk` | `produk.read` | `01-list.yml` |
| GET | `/produk/{id}` | `produk.read` | `02-detail.yml` |
| POST | `/produk` | `produk.create` | `03-create.yml` |
| PUT | `/produk/{id}` | `produk.update` | `04-update.yml` (multipart via `POST` + `_method=PUT`), `06-toggle-status.yml` (JSON) |
| DELETE | `/produk/{id}` | `produk.delete` | `05-delete.yml` |
| POST | `/produk/{id}/gambar` | `produk.update` | `07-gambar-upload.yml` |
| DELETE | `/produk/{id}/gambar/{gambarId}` | `produk.update` | `08-gambar-delete.yml` |
| GET | `/produk/{id}` (varian ada di `data.varian`) | `produk.read` | `09-varian-list.yml` |
| POST | `/produk/{id}/varian` | `produk.update` | `10-varian-create.yml` |
| PUT | `/produk/{id}/varian/{varianId}` | `produk.update` | `11-varian-update.yml` |
| DELETE | `/produk/{id}/varian/{varianId}` | `produk.update` | `12-varian-delete.yml` |

### 6.9 Selectize (data dropdown) — belum ada folder koleksi khusus

| Method | Endpoint | Permission |
| --- | --- | --- |
| GET | `/selectize/modul` | `modul.read` |
| GET | `/selectize/referensi/{jenis}` | `referensi.read` |

---

## 7. Data Seed Default

Urutan `DatabaseSeeder`:
`RoleSeeder` → `PermissionSeeder` → `AdminUserSeeder` → `ReferensiSeeder` → `ModulSeeder` →
`ReferensiKategoriSeeder` → `ProdukSeeder`.

- **Roles**: `Administrator`, `Supervisor`, `Staff`.
- **Admin user**: dibuat `AdminUserSeeder` dari env `ADMIN_NAME`, `ADMIN_EMAIL`, `ADMIN_PASSWORD`
  (nilainya **tidak** didokumentasikan di sini). Bila email sudah ada, user tidak diubah — hanya role
  `Administrator` di-attach.
- **Referensi** (`ReferensiSeeder`):
  | id | jenis | nama_referensi |
  | --- | --- | --- |
  | 1 | 0 | Aksi CRUD |
  | 2 | 1 | create |
  | 3 | 1 | read |
  | 4 | 1 | update |
  | 5 | 1 | delete |
- **Kategori produk** (`jenis = 2`, `ReferensiKategoriSeeder`): `6` Makanan (induk), `7` Minuman (induk),
  `8` Menu Ayam (anak dari `6`), `9` Teh (anak dari `7`).
- **Produk** (`ProdukSeeder`): **12 produk**, `id` 1–12, semua `harga: 20000.00`, `status: aktif`,
  `gambar_utama: null`, `stok_minimum: 0`. `id` 1–11 berkategori `8` (Menu Ayam), `id` 12 = **Teh Pucuk**
  berkategori `9` (Teh). SKU acak format `PRD-YYYYMM-XXXX`.
- **Varian** (`ProdukSeeder`): `id` 1 = **Regular** (tambahan `0.00`, stok 60, urutan 1) dan `id` 2 =
  **Jumbo** (tambahan `3000.00`, stok 40, urutan 2) — keduanya milik Teh Pucuk (`produk_id = 12`).

---

## 8. Konvensi & Catatan Penting

1. **Tidak ada endpoint `PATCH`.** `PATCH /api/v1/produk/1` → `405` (supported: GET, HEAD, PUT, DELETE).
   Ubah status produk memakai `PUT /produk/{id}` (JSON `{ "status": "nonaktif" }`).
2. **Multipart + PUT tidak didukung PHP.** Untuk update produk yang membawa file, kirim **`POST /produk/{id}`
   dengan field `_method=PUT`** (method spoofing Laravel). Update tanpa file boleh JSON `PUT` biasa.
3. **Route parameter angka.** Route `{id}` memakai `->whereNumber(...)`; nilai non-angka
   (`GET /produk/abc`) → `404` route tidak ditemukan.
4. **Parameter URL**: `perPage` **camelCase** (bukan `per_page`); parameter pagination/search memakai
   case-sensitive.
5. **Envelope**: endpoint CRUD memakai `{ success, message, data }`; endpoint auth tidak memakainya.
6. **Soft delete**: `produk` di-soft-delete (`deleted_at`) → data hilang dari list/detail, tapi tetap
   dihitung saat proteksi hapus kategori (`withTrashed()`). Baris `produk_gambar` & `produk_varian`
   di-hard-delete; file fisik gambar ikut dihapus. **Tidak ada endpoint restore/force-delete.**
7. **Desimal sebagai string**: `harga`, `harga_coret`, `harga_tambahan` di-cast `decimal:2` → JSON
   `"20000.00"` (bukan angka). `harga_tambahan` boleh negatif.
8. **Relasi/file**:
   - `GET /produk/{id}` selalu memuat `kategori, gambar, varian, creator, updater` (ada `creator_name`,
     `updater_name`). List/create/update hanya memuat `kategori, gambar, varian` (tanpa `creator_name`/
     `updater_name`).
   - URL gambar (`gambar_utama_url`, `gambar[].url`) memakai `Storage::disk('public')->url()`, butuh
     `php artisan storage:link` dan `APP_URL` yang benar. `null` bila gambar belum ada.
9. **Proteksi role/permission** (`RoleController`, `PermissionController`):
   - Role `Administrator` tidak dapat dihapus.
   - Role yang masih dipakai user tidak dapat dihapus.
   - Permission yang masih dipakai role tidak dapat dihapus; nama permission yang masih dipakai role
     tidak dapat diubah.
10. **Nama endpoint `_paging`** berbeda-beda: `/roles_paging`, `/permissions_paging`, `/moduls_paging`,
    `/referensi_paging`, `/jenis_referensi_paging/{jenis_referensi}` — sedangkan users memakai `GET /users`
    dengan parameter `page`/`perPage`.

---

## 9. Struktur Folder Koleksi

```
docs/nasiliwetlemburasri-bruno-api/
├── opencollection.yml
├── .gitignore                      # mengabaikan .env* (file environments lokal, tidak di-commit)
├── environments/
│   └── .env nasiliwetlemburasri.yml    # base_url, auth_token, login_email, login_password
├── docs/                           # ← dokumen ini
│   ├── overview.md
│   ├── getting-started.md
│   └── errors.md
├── auth/  test-auth/
├── users/
├── roles/
├── permissions/
├── moduls/
├── referensi/                      # termasuk kategori-produk*.yml (6 file)
└── produk/                         # folder.yml + 01-list … 12-varian-delete (12 request)
```

---

## 10. Referensi Cepat

- Env koleksi: `base_url = http://localhost:8000/api/v1`, `auth_token = <plain text token Sanctum>`,
  `login_email` & `login_password` = kredensial akun uji (hanya di file environment lokal, tidak di-commit).
- Health check backend: `GET http://localhost:8000/up` (bukan bagian `/api/v1`).
- Log error backend: `cms-backend/storage/logs/laravel.log`.
- Lihat `getting-started.md` untuk langkah awal, `errors.md` untuk daftar pesan error lengkap.
