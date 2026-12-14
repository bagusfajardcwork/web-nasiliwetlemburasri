<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, reactive, ref } from "vue";
import { useRoute, useRouter } from "vue-router";
import { Service } from "@/services";
import ModalHapus from "@/components/Common/ModalHapus.vue";
import { useToast } from "vue-toastification";
import { toastSuccess, toastError } from "@/utils/toast";
import {
  getApiErrorMessage,
  getApiValidationErrors,
} from "@/utils/apiError";
import Multiselect from "vue-multiselect";
import "vue-multiselect/dist/vue-multiselect.css";

const route = useRoute();
const router = useRouter();
const toast = useToast();

// ========================================
// TIPE DATA API
// ========================================

interface ApiKategoriFlat {
  id: number;
  nama_referensi: string;
  label: string;
  level: number;
}

interface KategoriFlatResponse {
  success: boolean;
  message: string;
  data: ApiKategoriFlat[];
}

interface ApiGambar {
  id: number;
  path_gambar: string;
  url: string | null;
  urutan: number;
}

interface ApiVarian {
  id: number;
  nama_varian: string;
  sku_varian: string | null;
  harga_tambahan: string;
  stok: number;
  keterangan: string | null;
  urutan: number;
  is_active: boolean;
}

interface ApiProdukDetail {
  id: number;
  nama_produk: string;
  sku: string;
  kategori_id: number;
  kategori: { id: number; nama_referensi: string } | null;
  harga: string;
  harga_coret: string | null;
  stok: number;
  stok_minimum: number;
  berat: number | null;
  porsi: string | null;
  waktu_persiapan: number | null;
  is_halal: boolean;
  is_preorder: boolean;
  is_rekomendasi: boolean;
  deskripsi: string | null;
  gambar_utama_url: string | null;
  status: string;
  gambar: ApiGambar[];
  varian: ApiVarian[];
}

interface ProdukDetailResponse {
  success: boolean;
  message: string;
  data: ApiProdukDetail;
}

// ========================================
// TIPE DATA FRONTEND
// ========================================

interface KategoriOption {
  id: number;
  label: string;
}

interface VarianRow {
  id?: number;
  nama_varian: string;
  sku_varian: string;
  harga_tambahan: string;
  stok: string;
  keterangan: string;
  is_active: boolean;
}

interface GambarTersimpan {
  id: number;
  url: string;
}

const isEditMode = computed(() => route.params.id !== undefined);
const produkId = computed(() => Number(route.params.id));
const pageTitle = computed(() =>
  isEditMode.value ? "Ubah Produk" : "Tambah Produk",
);

const loading = ref(false);
const loadingData = ref(false);
const errorMessage = ref("");
const serverErrors = ref<Record<string, string>>({});

const statusOptions = [
  { value: "draft", text: "Draft" },
  { value: "aktif", text: "Aktif" },
  { value: "nonaktif", text: "Nonaktif" },
];

// ========================================
// STATE FORM
// ========================================

const form = reactive({
  nama_produk: "",
  sku: "",
  kategori: null as KategoriOption | null,
  harga: "",
  harga_coret: "",
  stok: "0",
  stok_minimum: "0",
  berat: "",
  porsi: "",
  waktu_persiapan: "",
  is_halal: true,
  is_preorder: false,
  is_rekomendasi: false,
  deskripsi: "",
  status: "draft",
});

const errors = reactive({
  nama_produk: "",
  kategori_id: "",
  harga: "",
  harga_coret: "",
  gambar_utama: "",
  gambar_detail: "",
});

const kategoriOptions = ref<KategoriOption[]>([]);
const loadingKategori = ref(false);

// Gambar utama
const gambarUtamaFile = ref<File | null>(null);
const gambarUtamaPreview = ref<string | null>(null);
const gambarUtamaLama = ref<string | null>(null);

// Gambar detail
const gambarTersimpan = ref<GambarTersimpan[]>([]);
const gambarDetailFiles = ref<File[]>([]);
const gambarDetailPreview = ref<string[]>([]);

// Modal hapus gambar detail tersimpan
const showHapusGambarModal = ref(false);
const gambarAkanDihapus = ref<GambarTersimpan | null>(null);
const deletingGambarId = ref<number | null>(null);

// Varian
const varian = ref<VarianRow[]>([]);

const varianFields = [
  { key: "nama_varian", label: "Nama Varian *" },
  { key: "sku_varian", label: "SKU Varian" },
  { key: "harga_tambahan", label: "Harga Tambahan", class: "text-center" },
  { key: "stok", label: "Stok", class: "text-center" },
  { key: "keterangan", label: "Keterangan" },
  { key: "is_active", label: "Aktif", class: "text-center" },
  { key: "actions", label: "Aksi", class: "text-center" },
];

const dapatSubmit = computed(() => {
  return !loading.value && !loadingData.value;
});

// Pesan error varian (dari validasi lokal maupun 422 backend).
const varianErrors = computed(() =>
  Object.entries(serverErrors.value)
    .filter(([kunci]) => kunci.startsWith("varian"))
    .map(([, pesan]) => pesan),
);

// ========================================
// FORMAT & HELPER
// ========================================

function keTeksAngka(nilai: string | number | null | undefined): string {
  if (nilai === null || nilai === undefined || nilai === "") return "0";

  const angka = Number(nilai);

  return Number.isNaN(angka) ? "0" : String(angka);
}

function keTeksOpsional(
  nilai: string | number | null | undefined,
): string {
  if (nilai === null || nilai === undefined) return "";

  return String(nilai);
}

function pesanErrorField(kunci: string): string {
  return serverErrors.value[kunci] ?? "";
}

// ========================================
// LOAD DATA
// ========================================

async function loadKategoriOptions() {
  loadingKategori.value = true;

  try {
    const response = await Service.get<KategoriFlatResponse>(
      "/referensi/kategori-produk/flat",
    );

    kategoriOptions.value = (response.data.data ?? []).map((item) => ({
      id: item.id,
      label: item.label || item.nama_referensi,
    }));
  } catch (error: unknown) {
    console.error("Gagal memuat kategori produk:", error);

    kategoriOptions.value = [];
    toastError(toast, "Gagal memuat daftar kategori produk.");
  } finally {
    loadingKategori.value = false;
  }
}

async function loadProduk() {
  if (!isEditMode.value) return;

  if (!Number.isInteger(produkId.value) || produkId.value <= 0) {
    toastError(toast, "ID produk tidak valid.");
    await router.replace("/produk");
    return;
  }

  loadingData.value = true;

  try {
    const response = await Service.get<ProdukDetailResponse>(
      `/produk/${produkId.value}`,
    );

    const produk = response.data.data;

    form.nama_produk = produk.nama_produk;
    form.sku = produk.sku ?? "";
    form.harga = keTeksAngka(produk.harga);
    form.harga_coret =
      produk.harga_coret === null ? "" : keTeksAngka(produk.harga_coret);
    form.stok = keTeksAngka(produk.stok);
    form.stok_minimum = keTeksAngka(produk.stok_minimum);
    form.berat = keTeksOpsional(produk.berat);
    form.porsi = produk.porsi ?? "";
    form.waktu_persiapan = keTeksOpsional(produk.waktu_persiapan);
    form.is_halal = produk.is_halal;
    form.is_preorder = produk.is_preorder;
    form.is_rekomendasi = produk.is_rekomendasi;
    form.deskripsi = produk.deskripsi ?? "";
    form.status = produk.status;

    // Kategori terpilih: cocokkan dengan opsi; fallback bila kategori non-aktif.
    const opsiCocok = kategoriOptions.value.find(
      (item) => item.id === produk.kategori_id,
    );

    form.kategori =
      opsiCocok ?? {
        id: produk.kategori_id,
        label: produk.kategori?.nama_referensi ?? `Kategori #${produk.kategori_id}`,
      };

    gambarUtamaLama.value = produk.gambar_utama_url;
    gambarTersimpan.value = (produk.gambar ?? [])
      .filter((item) => !!item.url)
      .map((item) => ({ id: item.id, url: item.url as string }));

    varian.value = (produk.varian ?? []).map((item) => ({
      id: item.id,
      nama_varian: item.nama_varian,
      sku_varian: item.sku_varian ?? "",
      harga_tambahan: keTeksAngka(item.harga_tambahan),
      stok: keTeksAngka(item.stok),
      keterangan: item.keterangan ?? "",
      is_active: item.is_active,
    }));
  } catch (error: unknown) {
    console.error("Gagal mengambil detail produk:", error);

    toastError(toast, "Gagal mengambil detail produk.");
    await router.replace("/produk");
  } finally {
    loadingData.value = false;
  }
}

// ========================================
// GAMBAR
// ========================================

function validasiFileGambar(file: File, maksKb: number): string {
  const tipeDiizinkan = ["image/jpeg", "image/png", "image/webp"];

  if (!tipeDiizinkan.includes(file.type)) {
    return "Gambar harus berformat jpg, jpeg, png, atau webp.";
  }

  if (file.size > maksKb * 1024) {
    const maksMb = Math.round((maksKb / 1024) * 10) / 10;

    return `Ukuran gambar maksimal ${maksMb}MB.`;
  }

  return "";
}

function onGambarUtamaChange(event: Event) {
  const input = event.target as HTMLInputElement;
  const file = input.files?.[0] ?? null;

  errors.gambar_utama = "";
  serverErrors.value = {};

  if (gambarUtamaPreview.value) {
    URL.revokeObjectURL(gambarUtamaPreview.value);
  }

  if (!file) {
    gambarUtamaFile.value = null;
    gambarUtamaPreview.value = null;
    return;
  }

  const pesan = validasiFileGambar(file, 1024);

  if (pesan) {
    errors.gambar_utama = pesan;
    input.value = "";
    gambarUtamaFile.value = null;
    gambarUtamaPreview.value = null;
    return;
  }

  gambarUtamaFile.value = file;
  gambarUtamaPreview.value = URL.createObjectURL(file);
}

function onGambarDetailChange(event: Event) {
  const input = event.target as HTMLInputElement;
  const files = Array.from(input.files ?? []);

  errors.gambar_detail = "";
  serverErrors.value = {};

  if (files.length === 0) return;

  if (gambarDetailFiles.value.length + files.length > 5) {
    errors.gambar_detail = "Maksimal 5 gambar detail per unggah.";
    input.value = "";
    return;
  }

  for (const file of files) {
    const pesan = validasiFileGambar(file, 5120);

    if (pesan) {
      errors.gambar_detail = `${file.name}: ${pesan}`;
      input.value = "";
      return;
    }
  }

  files.forEach((file) => {
    gambarDetailFiles.value.push(file);
    gambarDetailPreview.value.push(URL.createObjectURL(file));
  });

  input.value = "";
}

function hapusGambarDetailBaru(index: number) {
  const url = gambarDetailPreview.value[index];

  if (url) URL.revokeObjectURL(url);

  gambarDetailFiles.value.splice(index, 1);
  gambarDetailPreview.value.splice(index, 1);
}

function bukaHapusGambarModal(gambar: GambarTersimpan) {
  gambarAkanDihapus.value = gambar;
  showHapusGambarModal.value = true;
}

async function hapusGambarTersimpan() {
  const gambar = gambarAkanDihapus.value;

  if (!gambar || !isEditMode.value) return;

  deletingGambarId.value = gambar.id;

  try {
    await Service.delete(
      `/produk/${produkId.value}/gambar/${gambar.id}`,
    );

    gambarTersimpan.value = gambarTersimpan.value.filter(
      (item) => item.id !== gambar.id,
    );

    toastSuccess(toast, "Gambar detail berhasil dihapus.");
    showHapusGambarModal.value = false;
    gambarAkanDihapus.value = null;
  } catch (error: unknown) {
    console.error("Gagal menghapus gambar:", error);
    toastError(toast, getApiErrorMessage(error, "Gagal menghapus gambar."));
  } finally {
    deletingGambarId.value = null;
  }
}

// ========================================
// VARIAN
// ========================================

function tambahVarian() {
  varian.value.push({
    nama_varian: "",
    sku_varian: "",
    harga_tambahan: "0",
    stok: "0",
    keterangan: "",
    is_active: true,
  });
}

function hapusVarian(index: number) {
  varian.value.splice(index, 1);
}

// ========================================
// VALIDATION
// ========================================

function validateForm(): boolean {
  errors.nama_produk = "";
  errors.kategori_id = "";
  errors.harga = "";
  errors.harga_coret = "";

  let valid = true;

  if (!form.nama_produk.trim()) {
    errors.nama_produk = "Nama produk wajib diisi.";
    valid = false;
  }

  if (!form.kategori) {
    errors.kategori_id = "Kategori wajib dipilih.";
    valid = false;
  }

  if (form.harga.trim() === "") {
    errors.harga = "Harga wajib diisi.";
    valid = false;
  } else if (
    Number.isNaN(Number(form.harga)) ||
    Number(form.harga) < 0
  ) {
    errors.harga = "Harga harus berupa angka minimal 0.";
    valid = false;
  }

  if (form.harga_coret.trim() !== "") {
    if (
      Number.isNaN(Number(form.harga_coret)) ||
      Number(form.harga_coret) < 0
    ) {
      errors.harga_coret = "Harga coret harus berupa angka minimal 0.";
      valid = false;
    } else if (
      form.harga.trim() !== "" &&
      Number(form.harga_coret) < Number(form.harga)
    ) {
      errors.harga_coret =
        "Harga coret harus lebih besar atau sama dengan harga.";
      valid = false;
    }
  }

  varian.value.forEach((row, index) => {
    if (!row.nama_varian.trim()) {
      serverErrors.value[`varian.${index}.nama_varian`] =
        `Nama varian baris ${index + 1} wajib diisi.`;
      valid = false;
    }
  });

  return valid;
}

// ========================================
// SUBMIT
// ========================================

function angkaAtauNol(nilai: string): string {
  const teks = nilai.trim();

  if (teks === "") return "0";

  return teks;
}

function buildFormData(): FormData {
  const fd = new FormData();

  fd.append("nama_produk", form.nama_produk.trim());
  fd.append("sku", form.sku.trim());

  if (form.kategori) {
    fd.append("kategori_id", String(form.kategori.id));
  }

  fd.append("harga", form.harga.trim());
  fd.append("harga_coret", form.harga_coret.trim());
  fd.append("stok", angkaAtauNol(form.stok));
  fd.append("stok_minimum", angkaAtauNol(form.stok_minimum));
  fd.append("berat", form.berat.trim());
  fd.append("porsi", form.porsi.trim());
  fd.append("waktu_persiapan", form.waktu_persiapan.trim());

  fd.append("is_halal", form.is_halal ? "1" : "0");
  fd.append("is_preorder", form.is_preorder ? "1" : "0");
  fd.append("is_rekomendasi", form.is_rekomendasi ? "1" : "0");

  fd.append("deskripsi", form.deskripsi.trim());
  fd.append("status", form.status);

  // Varian: selalu dikirim saat update → backend menyinkronkan penuh.
  varian.value.forEach((row, index) => {
    if (row.id) {
      fd.append(`varian[${index}][id]`, String(row.id));
    }

    fd.append(`varian[${index}][nama_varian]`, row.nama_varian.trim());
    fd.append(`varian[${index}][sku_varian]`, row.sku_varian.trim());
    fd.append(
      `varian[${index}][harga_tambahan]`,
      angkaAtauNol(row.harga_tambahan),
    );
    fd.append(`varian[${index}][stok]`, angkaAtauNol(row.stok));
    fd.append(`varian[${index}][keterangan]`, row.keterangan.trim());
    fd.append(`varian[${index}][urutan]`, String(index + 1));
    fd.append(`varian[${index}][is_active]`, row.is_active ? "1" : "0");
  });

  if (gambarUtamaFile.value) {
    fd.append("gambar_utama", gambarUtamaFile.value);
  }

  gambarDetailFiles.value.forEach((file, index) => {
    fd.append(`gambar_detail[${index}]`, file);
  });

  return fd;
}

async function handleSubmit() {
  errorMessage.value = "";
  serverErrors.value = {};

  if (!validateForm()) return;

  loading.value = true;

  try {
    const fd = buildFormData();

    const config = {
      headers: { "Content-Type": "multipart/form-data" },
    };

    if (isEditMode.value) {
      // PHP tidak mem-parse multipart pada PUT → pakai POST + method spoofing.
      fd.append("_method", "PUT");

      await Service.post(`/produk/${produkId.value}`, fd, config);

      toastSuccess(toast, "Produk berhasil diperbarui.");
    } else {
      await Service.post("/produk", fd, config);

      toastSuccess(toast, "Produk berhasil ditambahkan.");
    }

    await router.push("/produk");
  } catch (error: unknown) {
    console.error("Gagal menyimpan produk:", error);

    const validasi = getApiValidationErrors(error);

    if (Object.keys(validasi).length > 0) {
      serverErrors.value = validasi;

      if (validasi.nama_produk) errors.nama_produk = validasi.nama_produk;
      if (validasi.kategori_id) errors.kategori_id = validasi.kategori_id;
      if (validasi.harga) errors.harga = validasi.harga;
      if (validasi.harga_coret) errors.harga_coret = validasi.harga_coret;
      if (validasi.gambar_utama) errors.gambar_utama = validasi.gambar_utama;
      if (validasi.gambar_detail) {
        errors.gambar_detail = validasi.gambar_detail;
      }
    }

    errorMessage.value = getApiErrorMessage(
      error,
      isEditMode.value
        ? "Gagal memperbarui produk."
        : "Gagal menambahkan produk.",
    );

    toastError(toast, errorMessage.value);
  } finally {
    loading.value = false;
  }
}

// ========================================
// NAVIGATION
// ========================================

function goBack() {
  router.push("/produk");
}

// ========================================
// LIFECYCLE
// ========================================

onMounted(async () => {
  await loadKategoriOptions();
  await loadProduk();
});

onBeforeUnmount(() => {
  if (gambarUtamaPreview.value) {
    URL.revokeObjectURL(gambarUtamaPreview.value);
  }

  gambarDetailPreview.value.forEach((url) => URL.revokeObjectURL(url));
});
</script>

<template>
  <div class="card border-0 rounded-3 bg-white">
    <!-- Header -->
    <div
        class="card-header bg-white border-bottom d-flex flex-wrap align-items-center justify-content-between gap-3 p-4"
    >
      <div>
        <h3 class="mb-1 fs-18 fw-semibold">{{ pageTitle }}</h3>
        <p class="text-secondary mb-0">
          Isi data produk, gambar, dan varian (opsional).
        </p>
      </div>

      <BButton variant="dark" @click="goBack">
        <i class="ri-arrow-left-line me-1"></i>
        Kembali
      </BButton>
    </div>

    <!-- Form -->
    <div class="card-body p-4">
      <!-- Loading data (edit) -->
      <div v-if="loadingData" class="text-center py-5">
        <div class="spinner-border text-primary" role="status">
          <span class="visually-hidden">Memuat data...</span>
        </div>
        <p class="text-secondary mt-2 mb-0">Memuat data produk...</p>
      </div>

      <template v-else>
        <div v-if="errorMessage" class="alert alert-danger" role="alert">
          {{ errorMessage }}
        </div>

        <form @submit.prevent="handleSubmit" novalidate>
          <div class="row g-4">
            <!-- Nama Produk -->
            <div class="col-md-8">
              <label for="nama_produk" class="form-label">
                Nama Produk <span class="text-danger">*</span>
              </label>

              <BFormInput
                  id="nama_produk"
                  v-model="form.nama_produk"
                  placeholder="Contoh: Ayam Bakar"
                  :disabled="loading"
                  :state="errors.nama_produk ? false : null"
              />

              <div v-if="errors.nama_produk" class="text-danger small mt-1">
                {{ errors.nama_produk }}
              </div>
            </div>

            <!-- SKU -->
            <div class="col-md-4">
              <label for="sku" class="form-label">SKU</label>

              <BFormInput
                  id="sku"
                  v-model="form.sku"
                  placeholder="Kosongkan untuk otomatis"
                  :disabled="loading"
                  :state="pesanErrorField('sku') ? false : null"
              />

              <div class="form-text">
                Kosongkan agar SKU dibuat otomatis (PRD-YYYYMM-XXXX).
              </div>

              <div v-if="pesanErrorField('sku')" class="text-danger small mt-1">
                {{ pesanErrorField("sku") }}
              </div>
            </div>

            <!-- Kategori -->
            <div class="col-md-6">
              <label for="kategori" class="form-label">
                Kategori <span class="text-danger">*</span>
              </label>

              <Multiselect
                  id="kategori"
                  v-model="form.kategori"
                  :options="kategoriOptions"
                  :loading="loadingKategori"
                  label="label"
                  track-by="id"
                  placeholder="Pilih kategori produk"
                  :allow-empty="true"
                  :show-labels="false"
                  :disabled="loading"
                  :class="{ 'is-invalid': errors.kategori_id }"
              />

              <div v-if="errors.kategori_id" class="text-danger small mt-1">
                {{ errors.kategori_id }}
              </div>
            </div>

            <!-- Status -->
            <div class="col-md-6">
              <label for="status" class="form-label">Status</label>

              <BFormSelect
                  id="status"
                  v-model="form.status"
                  :options="statusOptions"
                  :disabled="loading"
              />
            </div>

            <!-- Harga & Stok -->
            <div class="col-md-3">
              <label for="harga" class="form-label">
                Harga <span class="text-danger">*</span>
              </label>

              <BFormInput
                  id="harga"
                  v-model="form.harga"
                  type="number"
                  min="0"
                  step="any"
                  placeholder="0"
                  :disabled="loading"
                  :state="errors.harga ? false : null"
              />

              <div v-if="errors.harga" class="text-danger small mt-1">
                {{ errors.harga }}
              </div>
            </div>

            <div class="col-md-3">
              <label for="harga_coret" class="form-label">Harga Coret</label>

              <BFormInput
                  id="harga_coret"
                  v-model="form.harga_coret"
                  type="number"
                  min="0"
                  step="any"
                  placeholder="Opsional"
                  :disabled="loading"
                  :state="errors.harga_coret ? false : null"
              />

              <div v-if="errors.harga_coret" class="text-danger small mt-1">
                {{ errors.harga_coret }}
              </div>
            </div>

            <div class="col-md-3">
              <label for="stok" class="form-label">Stok</label>

              <BFormInput
                  id="stok"
                  v-model="form.stok"
                  type="number"
                  min="0"
                  step="1"
                  :disabled="loading"
                  :state="pesanErrorField('stok') ? false : null"
              />

              <div v-if="pesanErrorField('stok')" class="text-danger small mt-1">
                {{ pesanErrorField("stok") }}
              </div>
            </div>

            <div class="col-md-3">
              <label for="stok_minimum" class="form-label">Stok Minimum</label>

              <BFormInput
                  id="stok_minimum"
                  v-model="form.stok_minimum"
                  type="number"
                  min="0"
                  step="1"
                  :disabled="loading"
                  :state="pesanErrorField('stok_minimum') ? false : null"
              />

              <div
                  v-if="pesanErrorField('stok_minimum')"
                  class="text-danger small mt-1"
              >
                {{ pesanErrorField("stok_minimum") }}
              </div>
            </div>

            <!-- Informasi tambahan -->
            <div class="col-md-4">
              <label for="porsi" class="form-label">Porsi</label>

              <BFormInput
                  id="porsi"
                  v-model="form.porsi"
                  placeholder="Contoh: 1 porsi"
                  :disabled="loading"
                  :state="pesanErrorField('porsi') ? false : null"
              />

              <div v-if="pesanErrorField('porsi')" class="text-danger small mt-1">
                {{ pesanErrorField("porsi") }}
              </div>
            </div>

            <div class="col-md-4">
              <label for="waktu_persiapan" class="form-label">
                Waktu Persiapan (menit)
              </label>

              <BFormInput
                  id="waktu_persiapan"
                  v-model="form.waktu_persiapan"
                  type="number"
                  min="0"
                  max="1440"
                  step="1"
                  placeholder="Opsional"
                  :disabled="loading"
                  :state="pesanErrorField('waktu_persiapan') ? false : null"
              />

              <div
                  v-if="pesanErrorField('waktu_persiapan')"
                  class="text-danger small mt-1"
              >
                {{ pesanErrorField("waktu_persiapan") }}
              </div>
            </div>

            <div class="col-md-4">
              <label for="berat" class="form-label">Berat (gram)</label>

              <BFormInput
                  id="berat"
                  v-model="form.berat"
                  type="number"
                  min="0"
                  step="1"
                  placeholder="Opsional"
                  :disabled="loading"
                  :state="pesanErrorField('berat') ? false : null"
              />

              <div v-if="pesanErrorField('berat')" class="text-danger small mt-1">
                {{ pesanErrorField("berat") }}
              </div>
            </div>

            <!-- Deskripsi -->
            <div class="col-12">
              <label for="deskripsi" class="form-label">Deskripsi</label>

              <BFormTextarea
                  id="deskripsi"
                  v-model="form.deskripsi"
                  rows="3"
                  placeholder="Deskripsi produk (opsional)"
                  :disabled="loading"
              />
            </div>

            <!-- Flag -->
            <div class="col-md-4">
              <BFormCheckbox
                  v-model="form.is_halal"
                  switch
                  :disabled="loading"
              >
                Halal
              </BFormCheckbox>
            </div>

            <div class="col-md-4">
              <BFormCheckbox
                  v-model="form.is_preorder"
                  switch
                  :disabled="loading"
              >
                Preorder
              </BFormCheckbox>
            </div>

            <div class="col-md-4">
              <BFormCheckbox
                  v-model="form.is_rekomendasi"
                  switch
                  :disabled="loading"
              >
                Rekomendasi
              </BFormCheckbox>
            </div>

            <!-- Gambar Utama -->
            <div class="col-12">
              <div class="border rounded-3 p-3">
                <h5 class="fs-16 fw-semibold mb-3">Gambar Utama</h5>

                <div class="d-flex flex-wrap gap-3 align-items-start">
                  <div
                      v-if="gambarUtamaPreview || gambarUtamaLama"
                      class="border rounded p-1"
                  >
                    <img
                        :src="gambarUtamaPreview ?? gambarUtamaLama ?? undefined"
                        alt="Gambar utama"
                        class="rounded"
                        style="width: 110px; height: 110px; object-fit: cover"
                    />
                  </div>

                  <div class="flex-grow-1" style="min-width: 260px">
                    <input
                        id="gambar_utama"
                        type="file"
                        class="form-control"
                        accept="image/jpeg,image/png,image/webp"
                        :disabled="loading"
                        @change="onGambarUtamaChange"
                    />

                    <div class="form-text">
                      Format jpg, jpeg, png, atau webp. Maksimal 1MB.
                      <template v-if="isEditMode && gambarUtamaLama">
                        Pilih file baru untuk mengganti gambar utama.
                      </template>
                    </div>

                    <div v-if="errors.gambar_utama" class="text-danger small mt-1">
                      {{ errors.gambar_utama }}
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Gambar Detail -->
            <div class="col-12">
              <div class="border rounded-3 p-3">
                <h5 class="fs-16 fw-semibold mb-3">Gambar Detail</h5>

                <!-- Tersimpan (edit) -->
                <div
                    v-if="gambarTersimpan.length > 0"
                    class="d-flex flex-wrap gap-3 mb-3"
                >
                  <div
                      v-for="gambar in gambarTersimpan"
                      :key="gambar.id"
                      class="position-relative border rounded p-1"
                  >
                    <img
                        :src="gambar.url"
                        alt="Gambar detail"
                        class="rounded"
                        style="width: 90px; height: 90px; object-fit: cover"
                    />
                    <button
                        type="button"
                        class="btn btn-danger btn-sm position-absolute top-0 end-0 translate-middle-y rounded-circle p-0 d-flex align-items-center justify-content-center"
                        style="width: 26px; height: 26px"
                        title="Hapus gambar"
                        :disabled="deletingGambarId !== null"
                        @click="bukaHapusGambarModal(gambar)"
                    >
                      <i class="ri-close-line"></i>
                    </button>
                  </div>
                </div>

                <!-- Baru dipilih -->
                <div
                    v-if="gambarDetailPreview.length > 0"
                    class="d-flex flex-wrap gap-3 mb-3"
                >
                  <div
                      v-for="(url, index) in gambarDetailPreview"
                      :key="url"
                      class="position-relative border rounded p-1"
                  >
                    <img
                        :src="url"
                        alt="Gambar detail baru"
                        class="rounded"
                        style="width: 90px; height: 90px; object-fit: cover"
                    />
                    <button
                        type="button"
                        class="btn btn-danger btn-sm position-absolute top-0 end-0 translate-middle-y rounded-circle p-0 d-flex align-items-center justify-content-center"
                        style="width: 26px; height: 26px"
                        title="Batalkan gambar"
                        :disabled="loading"
                        @click="hapusGambarDetailBaru(index)"
                    >
                      <i class="ri-close-line"></i>
                    </button>
                  </div>
                </div>

                <input
                    id="gambar_detail"
                    type="file"
                    class="form-control"
                    accept="image/jpeg,image/png,image/webp"
                    multiple
                    :disabled="loading"
                    @change="onGambarDetailChange"
                />

                <div class="form-text">
                  Bisa pilih beberapa file sekaligus. Format jpg, jpeg, png, atau
                  webp. Maksimal 5 file, tiap file maksimal 5MB.
                </div>

                <div v-if="errors.gambar_detail" class="text-danger small mt-1">
                  {{ errors.gambar_detail }}
                </div>
              </div>
            </div>

            <!-- Varian -->
            <div class="col-12">
              <div class="border rounded-3 p-3">
                <div
                    class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3"
                >
                  <h5 class="fs-16 fw-semibold mb-0">Varian (Opsional)</h5>

                  <BButton
                      type="button"
                      variant="outline-primary"
                      size="sm"
                      :disabled="loading"
                      @click="tambahVarian"
                  >
                    <i class="ri-add-line me-1"></i> Tambah Varian
                  </BButton>
                </div>

                <div class="table-responsive">
                  <BTable
                      :items="varian"
                      :fields="varianFields"
                      borderless
                      show-empty
                      empty-text="Belum ada varian"
                      class="align-middle mb-0"
                  >
                    <template #cell(nama_varian)="{ item }">
                      <BFormInput
                          v-model="item.nama_varian"
                          size="sm"
                          placeholder="Contoh: Jumbo"
                          :disabled="loading"
                      />
                    </template>

                    <template #cell(sku_varian)="{ item }">
                      <BFormInput
                          v-model="item.sku_varian"
                          size="sm"
                          placeholder="Opsional"
                          :disabled="loading"
                      />
                    </template>

                    <template #cell(harga_tambahan)="{ item }">
                      <BFormInput
                          v-model="item.harga_tambahan"
                          size="sm"
                          type="number"
                          step="any"
                          placeholder="0"
                          :disabled="loading"
                      />
                    </template>

                    <template #cell(stok)="{ item }">
                      <BFormInput
                          v-model="item.stok"
                          size="sm"
                          type="number"
                          min="0"
                          step="1"
                          :disabled="loading"
                      />
                    </template>

                    <template #cell(keterangan)="{ item }">
                      <BFormInput
                          v-model="item.keterangan"
                          size="sm"
                          placeholder="Opsional"
                          :disabled="loading"
                      />
                    </template>

                    <template #cell(is_active)="{ item }">
                      <BFormCheckbox
                          v-model="item.is_active"
                          switch
                          :disabled="loading"
                      />
                    </template>

                    <template #cell(actions)="{ index }">
                      <BButton
                          type="button"
                          variant="outline-danger"
                          size="sm"
                          title="Hapus varian"
                          :disabled="loading"
                          @click="hapusVarian(index)"
                      >
                        <i class="ri-delete-bin-line"></i>
                      </BButton>
                    </template>
                  </BTable>
                </div>

                <div class="form-text">
                  Harga tambahan boleh negatif (potongan). Varian yang dihapus
                  dari daftar ini akan dihapus saat disimpan.
                </div>

                <div
                    v-for="(pesan, index) in varianErrors"
                    :key="index"
                    class="text-danger small mt-1"
                >
                  {{ pesan }}
                </div>
              </div>
            </div>

            <!-- Actions -->
            <div class="col-12">
              <hr />

              <div class="d-flex flex-wrap justify-content-end gap-2">
                <BButton
                    type="button"
                    variant="outline-secondary"
                    :disabled="loading"
                    @click="goBack"
                >
                  Batal
                </BButton>

                <BButton
                    type="submit"
                    variant="primary"
                    :disabled="!dapatSubmit"
                >
                  <span
                      v-if="loading"
                      class="spinner-border spinner-border-sm me-2"
                      role="status"
                  ></span>

                  <i v-else class="ri-save-line me-1"></i>

                  {{ loading
                    ? "Menyimpan..."
                    : isEditMode
                      ? "Simpan Perubahan"
                      : "Simpan Produk"
                  }}
                </BButton>
              </div>
            </div>
          </div>
        </form>
      </template>
    </div>

    <ModalHapus
        v-model:show="showHapusGambarModal"
        title="Hapus Gambar Detail"
        message="Apakah Anda yakin ingin menghapus gambar detail ini?"
        :loading="deletingGambarId !== null"
        @confirm="hapusGambarTersimpan"
    />
  </div>
</template>
