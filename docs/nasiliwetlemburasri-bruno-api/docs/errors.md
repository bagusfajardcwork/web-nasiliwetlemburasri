# Errors — Format & Daftar Pesan Error

Semua respons error API `/api/v1/*` berformat **JSON** (Laravel dipaksa render JSON untuk `api/*` atau
`Accept: application/json`). Tidak semua error memakai envelope yang sama — kenali 3 bentuk berikut.

Dokumen terkait: [`overview.md`](./overview.md) · [`getting-started.md`](./getting-started.md).

---

## 1. Tiga Bentuk Body Error

| Bentuk | Dipakai oleh | Contoh |
| --- | --- | --- |
| **A. Envelope** `{ success:false, message, data:null }` | Modul **produk** (CRUD, gambar, varian) & **kategori produk** — untuk 404 & 500 | `404 Produk tidak ditemukan.` · `500 Gagal menyimpan produk.` |
| **B. Pesan saja** `{ message }` (404 kadang `+ data:null`) | Auth, users, roles, permissions, modul, referensi | `401 Unauthenticated.` · `404 Pengguna tidak ditemukan.` |
| **C. Permission** `{ message, required_permission }` | Middleware `permission` (semua endpoint ber-permission) | `403 Anda tidak memiliki izin untuk melakukan tindakan ini.` |

Error validasi (`422`) **selalu** berbentuk `{ message, errors: { field: [pesan, ...] } }` **tanpa** field
`success` — termasuk untuk endpoint produk (lihat bagian 7).

---

## 2. Ringkasan Kode Status

| Kode | Arti | Kapan muncul |
| --- | --- | --- |
| `401` | Unauthenticated / login gagal | Token tidak ada/invalid/terhapus; email/password salah saat login |
| `403` | Forbidden | Akun nonaktif; role tidak punya permission (`required_permission`) |
| `404` | Data/route tidak ditemukan | ID tidak ada (atau sudah di-soft-delete); path/route salah; `{id}` bukan angka |
| `405` | Method tidak didukung | Mis. `PATCH /produk/1` |
| `422` | Validasi gagal | Field wajib kosong, format salah, duplikat, melebihi batas, status invalid |
| `500` | Server error | Gagal transaksi DB/storage (`Gagal ...`) atau exception tak terduga |

---

## 3. 401 Unauthorized

### 3.1 Token tidak ada / tidak valid / sudah di-logout

```json
{
  "message": "Unauthenticated."
}
```

Muncul dari `auth:sanctum` (maupun dari `CheckPermission` bila `$request->user()` null). Penyebab:
header `Authorization` tidak dikirim, token salah/formatnya bukan `Bearer {token}`, token sudah dihapus
lewat `POST /auth/logout`.

### 3.2 Login gagal

```json
{
  "message": "Email atau password salah."
}
```

Hanya untuk `POST /auth/login` (email tidak terdaftar atau password salah).

---

## 4. 403 Forbidden

### 4.1 Akun tidak aktif (`is_active = false`)

```json
{
  "message": "Akun tidak aktif."
}
```

Muncul saat `POST /auth/login` dan `GET /auth/me`.

### 4.2 Role tidak memiliki permission

Semua endpoint ber-middleware `permission:<nama>` mengembalikan:

```json
{
  "message": "Anda tidak memiliki izin untuk melakukan tindakan ini.",
  "required_permission": "produk.update"
}
```

`required_permission` = permission yang dibutuhkan endpoint tersebut. Peta ringkas:

| Prefix endpoint | Permission yang dicek |
| --- | --- |
| `GET /users`, `/users/{id}` | `users.read` |
| `POST /users` | `users.create` |
| `PUT /users/{id}` | `users.update` |
| `DELETE /users/{id}` | `users.delete` |
| `GET /roles`, `/roles_paging`, `/roles/{id}` | `roles.read` |
| `POST /roles` / `PUT /roles/{id}` / `DELETE /roles/{id}` | `roles.create` / `roles.update` / `roles.delete` |
| `GET /permissions*` | `permissions.read` |
| `POST/PUT/DELETE /permissions*` | `permissions.create` / `.update` / `.delete` |
| `GET /moduls*` | `modul.read` |
| `POST/PUT/DELETE /moduls*` | `modul.create` / `.update` / `.delete` |
| `GET /selectize/modul` | `modul.read` |
| `GET /referensi*`, `/jenis_referensi_paging/*`, `/selectize/referensi/{jenis}` | `referensi.read` |
| `POST/PUT/DELETE /referensi*` (kecuali kategori-produk) | `referensi.create` / `.update` / `.delete` |
| `GET /referensi/kategori-produk`, `.../flat` | `produk.read` |
| `POST /referensi/kategori-produk` | `produk.create` |
| `PUT /referensi/kategori-produk/{id}`, `.../reorder` | `produk.update` |
| `DELETE /referensi/kategori-produk/{id}` | `produk.delete` |
| `GET /produk`, `/produk/{id}` | `produk.read` |
| `POST /produk` | `produk.create` |
| `PUT /produk/{id}` | `produk.update` |
| `DELETE /produk/{id}` | `produk.delete` |
| `POST /produk/{id}/gambar`, `DELETE /produk/{id}/gambar/{gambarId}` | `produk.update` |
| `POST/PUT/DELETE /produk/{id}/varian*` | `produk.update` |

Catatan: permission dicek dari **salah satu role** user; role `Administrator` punya 24 permission,
`Supervisor` hanya `users.read/create/update`, `Staff` hanya `users.read`.

---

## 5. 404 Not Found

### 5.1 Data tidak ditemukan (pesan per modul)

| Modul | Bentuk body | Pesan |
| --- | --- | --- |
| Produk (detail/update/delete; create gambar; create/update/delete varian saat produk tak ada) | `{ success:false, message, data:null }` | `Produk tidak ditemukan.` |
| Gambar detail produk (`DELETE /produk/{id}/gambar/{gambarId}` — termasuk bila gambar bukan milik produk `id`) | `{ success:false, message, data:null }` | `Gambar produk tidak ditemukan.` |
| Varian produk (`PUT`/`DELETE /produk/{id}/varian/{varianId}` — termasuk bila varian bukan milik produk `id`) | `{ success:false, message, data:null }` | `Varian produk tidak ditemukan.` |
| Kategori produk (`/referensi/kategori-produk/{id}`) | `{ success:false, message, data:null }` | `Kategori produk tidak ditemukan.` |
| Referensi (umum) | `{ message, data:null }` | `Data referensi tidak ditemukan.` |
| Modul | `{ message, data:null }` | `Data modul tidak ditemukan.` |
| Users | `{ message }` | `Pengguna tidak ditemukan.` |
| Roles / Permissions | default Laravel (`findOrFail`) | `No query results for model [App\Models\Role] 99` (variant `...Permission...`) |

Contoh nyata (produk):

```json
{
  "success": false,
  "message": "Produk tidak ditemukan.",
  "data": null
}
```

> Produk yang sudah di-soft-delete (`DELETE /produk/{id}`) juga menghasilkan 404 ini saat diakses lagi.

### 5.2 Route tidak ditemukan

Contoh: `GET /api/v1/produk/abc` (`{id}` wajib angka — `whereNumber`) atau `PATCH /api/v1/produk/1/status`
(endpoint tidak ada):

```json
{
  "message": "The route api/v1/produk/abc could not be found."
}
```

Saat `APP_DEBUG=true` (mode lokal), Laravel menambahkan detail debug:

```json
{
  "message": "The route api/v1/produk/abc could not be found.",
  "exception": "Symfony\\Component\\HttpKernel\\Exception\\NotFoundHttpException",
  "file": "C:\\...\\vendor\\laravel\\framework\\src\\Illuminate\\Routing\\AbstractRouteCollection.php",
  "line": 44,
  "trace": [ "..." ]
}
```

---

## 6. 405 Method Not Allowed

Contoh nyata `PATCH /api/v1/produk/1` (tidak ada endpoint `PATCH` — lihat `overview.md`):

```json
{
  "message": "The PATCH method is not supported for route api/v1/produk/1. Supported methods: GET, HEAD, PUT, DELETE.",
  "exception": "Symfony\\Component\\HttpKernel\\Exception\\MethodNotAllowedHttpException"
}
```

(`exception`, `file`, `line`, `trace` hanya saat `APP_DEBUG=true`.)

> `PATCH /api/v1/produk/1/status` menghasilkan **404 route tidak ditemukan** (bukan 405), karena path-nya
> memang tidak terdaftar. Ubah status produk lewat `PUT /produk/{id}` JSON `{ "status": "aktif" }`.

---

## 7. 422 Unprocessable Entity (Validasi)

### 7.1 Struktur umum

```json
{
  "message": "<pesan error pertama>",
  "errors": {
    "nama_field": ["<pesan error 1>", "<pesan error 2>"]
  }
}
```

- `message` = ringkasan error pertama. Untuk validasi default Laravel dengan >1 error, `message` berbentuk
  `"<error pertama> (and N more error)"` — lihat contoh login.
- `errors` = objek; key = nama field (field bersarang memakai titik: `varian.0.nama_varian`,
  `gambar_detail.0`, dst.); value = array pesan.

### 7.2 Gaya pesan: custom Indonesia vs default Inggris

| Sumber validasi | Gaya pesan | Contoh endpoint |
| --- | --- | --- |
| **FormRequest** (modul produk & kategori produk) | Custom bahasa Indonesia | `POST/PUT /produk*`, `POST/PUT/DELETE /referensi/kategori-produk*`, gambar, varian |
| `$request->validate()` di controller | **Default Laravel (Inggris)** | `POST /auth/login`, query filter `GET /produk`, dll. |

### 7.3 Contoh nyata — modul produk (pesan custom)

`PUT /produk/1` dengan `harga_coret < harga`:

```json
{
  "message": "Harga coret harus lebih besar atau sama dengan harga.",
  "errors": {
    "harga_coret": ["Harga coret harus lebih besar atau sama dengan harga."]
  }
}
```

`PUT /produk/1` dengan `status: "ngawur"` (validasi `$request->validate` → pesan Inggris):

```json
{
  "message": "The selected status is invalid.",
  "errors": {
    "status": ["The selected status is invalid."]
  }
}
```

`POST /produk/12/varian` tanpa `nama_varian`:

```json
{
  "message": "Nama varian wajib diisi.",
  "errors": {
    "nama_varian": ["Nama varian wajib diisi."]
  }
}
```

### 7.4 Contoh nyata — `POST /auth/login` (pesan default)

Body `{ "email": "bukan-email" }` (password kosong):

```json
{
  "message": "The email field must be a valid email address. (and 1 more error)",
  "errors": {
    "email": ["The email field must be a valid email address."],
    "password": ["The password field is required."]
  }
}
```

### 7.5 Pesan validasi custom modul produk (ringkas)

| Field | Kondisi | Pesan |
| --- | --- | --- |
| `nama_produk` | kosong | `Nama produk wajib diisi.` |
| `nama_produk` | duplikat | `Nama produk sudah terdaftar.` |
| `sku` | duplikat | `SKU sudah digunakan produk lain.` |
| `kategori_id` | kosong | `Kategori wajib dipilih.` |
| `kategori_id` | bukan referensi `jenis = 2` / tidak ada | `Kategori tidak valid (harus kategori produk).` |
| `harga` | kosong | `Harga wajib diisi.` |
| `harga_coret` | < `harga` | `Harga coret harus lebih besar atau sama dengan harga.` |
| `gambar_utama` | > 1MB | `Ukuran gambar utama maksimal 1MB.` |
| `gambar_utama` | format salah | `Gambar utama harus berformat jpg, jpeg, png, atau webp.` |
| `gambar_detail` | > 5 file | `Gambar detail maksimal 5 file.` |
| `gambar_detail.*` | > 5MB / format salah | `Ukuran tiap gambar detail maksimal 5MB.` / `Gambar detail harus berformat jpg, jpeg, png, atau webp.` |
| `gambar` (upload gambar detail) | kosong | `File gambar wajib dipilih.` |
| `gambar` | > 5MB | `Ukuran gambar detail maksimal 5MB.` |
| `gambar` | format salah | `Gambar detail harus berformat jpg, jpeg, png, atau webp.` |
| `varian.*.nama_varian` | kosong | `Nama varian wajib diisi.` |
| `varian.*.sku_varian` | duplikat | `SKU varian sudah digunakan.` |
| `status` (create/update) | di luar `draft/aktif/nonaktif` | default Inggris: `The selected status is invalid.` |
| `perPage` | > 100 | default Inggris: `The per page field must not be greater than 100.` |
| `kategori_id` (filter list) | bukan kategori produk | default Inggris: `The selected kategori id is invalid.` |
| `nama_referensi` (kategori produk) | kosong / duplikat | `Nama kategori wajib diisi.` / `Nama kategori sudah digunakan.` |
| `slug` (kategori produk) | duplikat | `Slug sudah digunakan kategori lain.` |
| `parent_id` (kategori produk) | tidak valid | `Kategori induk tidak valid.` |
| `items` (reorder kategori) | kosong | `Data urutan kategori wajib dikirim.` |
| `items.*.parent_id` (reorder) | tidak valid | `Kategori induk tidak valid.` |

Daftar lengkap tiap endpoint ada di tab **Docs** masing-masing request koleksi.

---

## 8. 500 Internal Server Error

### 8.1 Kegagalan transaksi (envelope)

Modul produk & kategori produk membungkus kegagalan simpan/ubah/hapus:

```json
{
  "success": false,
  "message": "Gagal menyimpan produk.",
  "data": null
}
```

| Endpoint | Pesan 500 |
| --- | --- |
| `POST /produk` | `Gagal menyimpan produk.` |
| `PUT /produk/{id}` | `Gagal memperbarui produk.` |
| `DELETE /produk/{id}` | `Gagal menghapus produk.` |
| `POST /produk/{id}/gambar` | `Gagal menambahkan gambar produk.` |
| `POST /referensi/kategori-produk` | `Gagal menambahkan kategori produk.` |
| `PUT /referensi/kategori-produk/reorder` | `Gagal menyimpan urutan kategori produk.` |

Detail error dicatat di `cms-backend/storage/logs/laravel.log` (`Log::error(...)`).

### 8.2 Exception tak terduga

- `APP_DEBUG=true` (lokal): `{ message, exception, file, line, trace:[...] }`.
- `APP_DEBUG=false`: `{ "message": "Server Error" }`.

---

## 9. Checklist Debugging

1. **401** → login ulang, pastikan variable `auth_token` di environment Bruno terisi `accessToken`
   (format `id|hash`) dan header terkirim `Authorization: Bearer {{auth_token}}`.
2. **403** → cek `required_permission`; bandingkan dengan `GET /auth/me` → `permissions`. Role
   `Administrator` = 24 permission; role lain terbatas.
3. **404** → pastikan `base_url` berakhiran `/api/v1`; `{id}` numerik; untuk produk pastikan belum
   di-soft-delete.
4. **405 / 422 aneh** → cek method & content-type: multipart + update harus `POST` + `_method=PUT`
   (`produk/04-update.yml`), JSON untuk status/varian.
5. **Gambar tidak tampil** → `php artisan storage:link`, `APP_URL` benar, file benar-benar ter-upload.
6. **500** → baca `cms-backend/storage/logs/laravel.log` (log memuat `Gagal ...` + error asli).
