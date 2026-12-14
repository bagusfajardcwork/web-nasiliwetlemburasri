<script setup lang="ts">
import { computed, onMounted, reactive, ref } from "vue";
import { useRouter, useRoute } from "vue-router";
import { Service } from "@/services";
import { useToast } from "vue-toastification";
import { toastSuccess, toastError } from "@/utils/toast";
import Multiselect from "vue-multiselect";
import "vue-multiselect/dist/vue-multiselect.css";

// ========================================
// INTERFACES
// ========================================

interface PermissionPayload {
  module: string;
  action: string;
  description?: string | null;
}

interface PermissionItem {
  id: number;
  name: string;
  module: string | null;
  action: string | null;
  description: string | null;
}

interface PermissionsResponse {
  message: string;
  data: PermissionItem[];
}

// Bentuk opsi dari SelectizeController: { id, nama }.
interface OpsiSelectize {
  id: number;
  nama: string;
}

interface OpsiSelectizeResponse {
  message: string;
  data: OpsiSelectize[];
}

// ========================================
// INITIALIZATION
// ========================================

const router = useRouter();
const route = useRoute();
const toast = useToast();
const loading = ref(false);
const loadingDetail = ref(false);
const errorMessage = ref("");
const permissions = ref<PermissionItem[]>([]);
const isEditMode = computed(() => route.params.id !== undefined);
const permissionId = computed(() => Number(route.params.id));

const pageTitle = computed(() =>
  isEditMode.value ? "Edit Permission" : "Tambah Permission"
);

const options = ref({
  module: [],
  action: [],
});

const selected = ref({
  module: "",
  action: "",
});

const form = reactive({
  module: "",
  action: "",
  description: "",
});

const errors = reactive({
  module: "",
  action: "",
});

// Opsi aksi diambil dari tabel referensi dengan jenis = 1 (Aksi CRUD).
const jenisReferensiAksi = 1;
const aksiOptions = ref<OpsiSelectize[]>([]);
const loadingAksi = ref(false);

// Opsi module diambil dari tabel modul.
const modulOptions = ref<OpsiSelectize[]>([]);
const loadingModul = ref(false);

// Nilai yang dipilih vue-multiselect berupa objek { id, nama },
// sedangkan payload ke backend memakai string nama.
const selectedModul = computed<OpsiSelectize | null>({
  get: () =>
    modulOptions.value.find((item) => item.nama === form.module) ?? null,
  set: (value) => {
    form.module = value?.nama ?? "";
    errors.module = "";
  },
});

const selectedAksi = computed<OpsiSelectize | null>({
  get: () =>
    aksiOptions.value.find((item) => item.nama === form.action) ?? null,
  set: (value) => {
    form.action = value?.nama ?? "";
    errors.action = "";
  },
});

// ========================================
// COMPUTED
// ========================================

const canSubmit = computed(() => {
  return (
    form.module.trim().length > 0 &&
    form.action.trim().length > 0 &&
    // selectedPermissionIds.value.length > 0 &&
    !loading.value
  );
});

// ========================================
// LOAD PERMISSIONS
// ========================================

async function loadPermission() {
  loading.value = true;

  try {
    const response = await Service.get<PermissionsResponse>("/permissions");

    permissions.value = response.data.data ?? [];
  } catch (error: unknown) {
    console.error("Gagal memuat permission:", error);

    errorMessage.value = "Gagal memuat daftar permission.";
    toastError(toast, errorMessage.value);
  } finally {
    loading.value = false;
  }
}

// ========================================
// LOAD OPSI AKSI (SELECTIZE)
// ========================================

async function loadAksiOptions() {
  loadingAksi.value = true;

  try {
    const response = await Service.get<OpsiSelectizeResponse>(
      `/selectize/referensi/${jenisReferensiAksi}`
    );

    aksiOptions.value = response.data.data ?? [];
  } catch (error: unknown) {
    console.error("Gagal memuat opsi aksi:", error);

    aksiOptions.value = [];
    toastError(toast, "Gagal memuat daftar aksi.");
  } finally {
    loadingAksi.value = false;
  }
}

// ========================================
// LOAD OPSI MODUL (SELECTIZE)
// ========================================

async function loadModulOptions() {
  loadingModul.value = true;

  try {
    const response = await Service.get<OpsiSelectizeResponse>(
      "/selectize/modul"
    );

    modulOptions.value = response.data.data ?? [];
  } catch (error: unknown) {
    console.error("Gagal memuat opsi modul:", error);

    modulOptions.value = [];
    toastError(toast, "Gagal memuat daftar modul.");
  } finally {
    loadingModul.value = false;
  }
}

// ========================================
// LAZY LOAD OPSI SAAT DROPDOWN DIBUKA
// ========================================

// Data hanya di-fetch sekali saat dropdown pertama kali dibuka.
// Kalau fetch sebelumnya gagal (opsi masih kosong), buka berikutnya mencoba lagi.
function onAksiOpen() {
  if (loadingAksi.value || aksiOptions.value.length > 0) return;

  void loadAksiOptions();
}

function onModulOpen() {
  if (loadingModul.value || modulOptions.value.length > 0) return;

  void loadModulOptions();
}

// ========================================
// VALIDATION
// ========================================

// Permission unik berdasarkan kombinasi module + action (case-insensitive).
function isDuplicatePermission(): boolean {
  const module = form.module.trim().toLowerCase();
  const action = form.action.trim().toLowerCase();

  return permissions.value.some(
    (item) =>
      (item.module ?? "").toLowerCase() === module &&
      (item.action ?? "").toLowerCase() === action &&
      (!isEditMode.value || item.id !== permissionId.value)
  );
}

// Ambil pesan error dari respons backend (mis. 422 validasi duplikat).
function getApiErrorMessage(error: unknown): string {
  const apiError = error as {
    response?: { data?: { message?: string } };
  };

  return apiError?.response?.data?.message ?? "";
}

function validateForm(): boolean {
  errors.module = "";
  errors.action = "";

  let valid = true;

  if (!form.module.trim()) {
    errors.module = "Module wajib diisi.";
    valid = false;
  }

  if (!form.action.trim()) {
    errors.action = "Action wajib diisi.";
    valid = false;
  }

  // Module + action yang sama tidak boleh dibuat dua kali.
  if (valid && isDuplicatePermission()) {
    errors.module =
      "Permission dengan module dan action tersebut sudah tersedia.";
    valid = false;
  }

  return valid;
}

// ========================================
// SUBMIT
// ========================================

async function handleSubmit() {
  errorMessage.value = "";

  if (!validateForm()) return;

  const payload: PermissionPayload = {
    module: form.module.trim(),
    action: form.action.trim(),
    description: form.description.trim() || null,
  };

  loading.value = true;

  try {
    if (isEditMode.value) {
      await Service.put(`/permissions/${permissionId.value}`, payload);

      toastSuccess(toast, "Permission berhasil diperbarui.");
    } else {
      await Service.post("/permissions", payload);

      toastSuccess(toast, "Permission berhasil ditambahkan.");
    }

    await router.push("/permissions");
  } catch (error: unknown) {
    console.error("Gagal menyimpan permission:", error);

    errorMessage.value =
      getApiErrorMessage(error) ||
      (isEditMode.value
        ? "Gagal memperbarui permission."
        : "Gagal menambahkan permission.");

    toastError(toast, errorMessage.value);
  } finally {
    loading.value = false;
  }
}

// ========================================
// NAVIGATION
// ========================================

function goBack() {
  router.push("/permissions");
}

// ========================================
// INITIALIZATION
// ========================================

onMounted(async () => {
  // Opsi selectize (aksi & modul) tidak diambil di sini,
  // melainkan saat dropdown-nya dibuka (lihat onAksiOpen / onModulOpen).
  await loadPermission();
});
</script>

<template>
  <div class="card border-0 rounded-3 bg-white">

    <!-- Header -->
    <div
      class="card-header bg-white border-bottom d-flex flex-wrap
      align-items-center justify-content-between gap-3 p-4"
    >
      <div>
        <h3 class="mb-1 fs-18 fw-semibold">
          {{ pageTitle }}
        </h3>
        <p class="text-secondary mb-0">
          Atur permissions untuk setiap permission.
        </p>
      </div>

      <BButton variant="dark" @click="goBack">
        <i class="ri-arrow-left-line me-1"></i>
        Kembali
      </BButton>
    </div>

    <!-- Form -->
    <div class="card-body p-4">

      <div
        v-if="errorMessage"
        class="alert alert-danger"
        role="alert"
      >
        {{ errorMessage }}
      </div>

      <div
        v-if="loadingDetail"
        
        class="text-center py-4"
      >
        <div class="spinner-border text-primary" role="status">
          <span class="visually-hidden">Memuat...</span>
        </div>
        <p class="text-secondary mt-2 mb-0">
          Memuat detail role...
        </p>
      </div>

      <form
        v-else
        @submit.prevent="handleSubmit"
        novalidate
      >
        <div class="row g-4">

          <!-- Module -->
          <div class="col-md-12 col-lg-6">
            <label for="module" class="form-label">
              Module <span class="text-danger">*</span>
            </label>

            <div
              class="selectize-field"
              :class="{ 'is-invalid': !!errors.module }"
            >
              <Multiselect
                id="module"
                v-model="selectedModul"
                :options="modulOptions"
                label="nama"
                track-by="id"
                placeholder="Pilih module"
                :searchable="true"
                :close-on-select="true"
                :clear-on-select="false"
                :show-labels="false"
                :allow-empty="true"
                :disabled="loading"
                :loading="loadingModul"
                @open="onModulOpen"
              />
            </div>

            <div v-if="errors.module" class="text-danger small mt-1">
              {{ errors.module }}
            </div>
          </div>
          
          <!-- Aksi -->
          <div class="col-md-12 col-lg-6">
            <label for="action" class="form-label">
              Aksi <span class="text-danger">*</span>
            </label>

            <div
              class="selectize-field"
              :class="{ 'is-invalid': !!errors.action }"
            >
              <Multiselect
                id="action"
                v-model="selectedAksi"
                :options="aksiOptions"
                label="nama"
                track-by="id"
                placeholder="Pilih aksi"
                :searchable="true"
                :close-on-select="true"
                :clear-on-select="false"
                :show-labels="false"
                :allow-empty="true"
                :disabled="loading"
                :loading="loadingAksi"
                @open="onAksiOpen"
              />
            </div>

            <div v-if="errors.action" class="text-danger small mt-1">
              {{ errors.action }}
            </div>
          </div>

          <!-- Deskripsi -->
          <div class="col-md-12">
            <label for="description" class="form-label">
              Deskripsi
            </label>

            <BFormInput
              id="description"
              v-model="form.description"
              placeholder="Masukan deskripsi"
              :disabled="loading"
              :state="errors.description ? false : null"
            />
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
                :disabled="!canSubmit"
              >
                <span
                  v-if="loading"
                  class="spinner-border spinner-border-sm me-2"
                  role="status"
                ></span>

                <i
                  v-else
                  class="ri-save-line me-1"
                ></i>

                {{
                  loading
                    ? "Menyimpan..."
                    : isEditMode
                      ? "Simpan Perubahan"
                      : "Simpan Permission"
                }}
              </BButton>

            </div>
          </div>

        </div>
      </form>
    </div>
  </div>
</template>