
<script setup lang="ts">
import { computed, onMounted, reactive, ref } from "vue";
import { useRouter, useRoute } from "vue-router";
import { Service } from "@/services";
import { useToast } from "vue-toastification";
import { toastSuccess, toastError } from "@/utils/toast";

interface JenisReferensiPayload {
  jenis: number;
  nama_referensi: string;
  deskripsi: string;
  is_active: boolean;
}

interface JenisReferensiResponse {
  message: string;
  data: {
    id: number;
    jenis: number;
    nama_referensi: string;
    deskripsi: string;
    is_active: boolean;
  };
}

interface ReferensiResponse {
  nama_referensi: string;
}

const router = useRouter();
const route = useRoute();
const toast = useToast();

const loading = ref(false);
const loadingJenisReferensi = ref(false);
const errorMessage = ref("");

const isEditMode = computed(() => route.params.id !== undefined);
const jenisReferensiId = computed(() => Number(route.params.jenis_referensi));
const label_referensi = ref("");

const pageTitle = computed(() =>
  isEditMode.value ? "Edit Jenis Referensi" : "Tambah Jenis Referensi"
);

const form = reactive({
  jenis: 0,
  nama_referensi: "",
  deskripsi: "",
  is_active: true,
});

const errors = reactive({
  nama_referensi: "",
});


const canSubmit = computed(() => {
  return (
    form.nama_referensi.trim().length > 0 &&
    !loadingJenisReferensi.value
  );
});

// ========================================
// LOAD REFERENSI (EDIT)
// ========================================
async function loadReferensi() {

  if (!Number.isInteger(jenisReferensiId.value) || jenisReferensiId.value <= 0) {
    toastError(toast, "ID jenis referensi tidak valid.");
    await router.replace("/referensi");
    return;
  }

  try {
    const response = await Service.get<ReferensiResponse>(
      `/referensi/${jenisReferensiId.value}`
    );

    const jenisReferensi = response.data.data;

    label_referensi.value = jenisReferensi.nama_referensi;

  } catch (error: unknown) {
    console.error("Gagal mengambil referensi:", error);

    toastError(toast, "Gagal mengambil referensi.");
    await router.replace("/referensi");
  }
}

// ========================================
// VALIDATION
// ========================================
function validateForm(): boolean {
  errors.nama_referensi = "";

  let valid = true;

  if (!form.nama_referensi.trim()) {
    errors.nama_referensi = "Nama referensi wajib diisi.";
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

  const payload: JenisReferensiPayload = {
    jenis: jenisReferensiId.value,
    nama_referensi: form.nama_referensi.trim(),
    deskripsi: form.deskripsi.trim(),
    is_active: form.is_active,
  };

  loading.value = true;

  try {
    if (isEditMode.value) {
      await Service.put(`/referensi/${jenisReferensiId.value}`, payload);

      toastSuccess(toast, "Jenis referensi berhasil diperbarui.");
    } else {
      await Service.post("/referensi", payload);

      toastSuccess(toast, "Jenis referensi berhasil ditambahkan.");
    }

    await router.push("/referensi");
  } catch (error: unknown) {
    console.error("Gagal menyimpan referensi:", error);

    errorMessage.value = isEditMode.value
      ? "Gagal memperbarui referensi."
      : "Gagal menambahkan referensi.";

    toastError(toast, errorMessage.value);
  } finally {
    loading.value = false;
  }
}

// ========================================
// NAVIGATION
// ========================================
function goBack() {
  router.push("/referensi");
}

// ========================================
// INITIALIZATION
// ========================================
onMounted(async () => {
  await Promise.all([
    loadReferensi(),
  ]);
});

</script>

<template>
  <div class="card border-0 rounded-3 bg-white">
    <!-- Header -->
    <div
        class="card-header bg-white border-bottom d-flex flex-wrap align-items-center justify-content-between gap-3 p-4"
    >
      <div>
        <h3 class="mb-1 fs-18 fw-semibold">{{ pageTitle }} <span class="text-primary"> {{ label_referensi }} </span></h3>
<!--        <p class="text-secondary mb-0">-->
<!--          Tambahkan referensi baru ke dalam CMS.-->
<!--        </p>-->
      </div>

      <BButton variant="dark" @click="goBack">
        <i class="ri-arrow-left-line me-1"></i>
        Kembali
      </BButton>
    </div>

    <!-- Form -->
    <div class="card-body p-4">
      <div v-if="errorMessage" class="alert alert-danger" role="alert">
        {{ errorMessage }}
      </div>

      <form @submit.prevent="handleSubmit" novalidate>
        <div class="row g-4">
          <!-- Nama Referensi -->
          <div class="col-md-12">
            <label for="name" class="form-label">
              Jenis Referensi <span class="text-danger">*</span>
            </label>

            <BFormInput
                id="name"
                v-model="form.nama_referensi"
                placeholder="Masukkan nama jenis referensi"
                :disabled="loading"
                :state="errors.nama_referensi ? false : null"
            />

            <div v-if="errors.nama_referensi" class="text-danger small mt-1">
              {{ errors.nama_referensi }}
            </div>
          </div>

          <!-- Deskripsi -->
           <div class="col-md-12">
            <label for="description" class="form-label">
              Deskripsi
            </label>

            <BFormInput
                id="description"
                v-model="form.deskripsi"
                placeholder="Masukkan deskripsi jenis referensi"
                :disabled="loading"
                :state="errors.deskripsi ? false : null"
            />
          </div>

          <!-- Status -->
          <div class="col-12">
            <div class="form-check form-switch">
              <input
                  id="is_active"
                  v-model="form.is_active"
                  class="form-check-input"
                  type="checkbox"
                  role="switch"
                  :disabled="loading"
              />

              <label class="form-check-label fw-medium" for="is_active">
                Jenis Referensi aktif
              </label>

              <div class="form-text">
                Jenis referensi yang nonaktif tidak dapat digunakan pada pilihan di dropdown.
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
                  :disabled="!canSubmit || loadingJenisReferensi"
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
                    : "Simpan Jenis Referensi"
                }}
              </BButton>
            </div>
          </div>
        </div>
      </form>
    </div>
  </div>
</template>