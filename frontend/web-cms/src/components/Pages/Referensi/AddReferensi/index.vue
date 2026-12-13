
<script setup lang="ts">
import { computed, onMounted, reactive, ref } from "vue";
import { useRouter, useRoute } from "vue-router";
import { Service } from "@/services";
import { useToast } from "vue-toastification";
import { toastSuccess, toastError } from "@/utils/toast";

interface ReferensiPayload {
  jenis: number;
  nama_referensi: string;
  deskripsi: string;
  is_active: boolean;
}

interface ReferensiResponse {
  message: string;
  data: {
    id: number;
    jenis: number;
    nama_referensi: string;
    deskripsi: string;
    is_active: boolean;
  };
}

const router = useRouter();
const route = useRoute();
const toast = useToast();

const loading = ref(false);
const loadingReferensi = ref(false);
const errorMessage = ref("");

const isEditMode = computed(() => route.params.id !== undefined);
const referensiId = computed(() => Number(route.params.id));

const pageTitle = computed(() =>
  isEditMode.value ? "Edit Referensi" : "Tambah Referensi"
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
    !loadingReferensi.value
  );
});


// ========================================
// LOAD REFERENSI (EDIT)
// ========================================
async function loadReferensi() {
  if (!isEditMode.value) return;

  if (!Number.isInteger(referensiId.value) || referensiId.value <= 0) {
    toastError(toast, "ID referensi tidak valid.");
    await router.replace("/referensi");
    return;
  }

  try {
    const response = await Service.get<ReferensiResponse>(
      `/referensi/${referensiId.value}`
    );

    const referensi = response.data.data;

    form.nama_referensi = referensi.nama_referensi;
    form.deskripsi = referensi.deskripsi;
    form.jenis = referensi.jenis;
    form.is_active = referensi.is_active == 1 ? true : false;

  } catch (error: unknown) {
    console.error("Gagal mengambil detail referensi:", error);

    toastError(toast, "Gagal mengambil detail referensi.");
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

  const payload: ReferensiPayload = {
    jenis: form.jenis,
    nama_referensi: form.nama_referensi.trim(),
    deskripsi: form.deskripsi.trim(),
    is_active: form.is_active,
  };

  loading.value = true;

  try {
    if (isEditMode.value) {
      await Service.put(`/referensi/${referensiId.value}`, payload);

      toastSuccess(toast, "Referensi berhasil diperbarui.");
    } else {
      await Service.post("/referensi", payload);

      toastSuccess(toast, "Referensi berhasil ditambahkan.");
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
        <h3 class="mb-1 fs-18 fw-semibold">{{ pageTitle }}</h3>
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
              Referensi <span class="text-danger">*</span>
            </label>

            <BFormInput
                id="name"
                v-model="form.nama_referensi"
                placeholder="Masukkan nama referensi"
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
                placeholder="Masukkan deskripsi referensi"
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
                Referensi aktif
              </label>

              <div class="form-text">
                Referensi yang nonaktif tidak dapat menggunakan Referensi yang dipilih pada pilihan di dropdown.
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
                  :disabled="!canSubmit || loadingReferensi"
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
                    : "Simpan Referensi"
                }}
              </BButton>
            </div>
          </div>
        </div>
      </form>
    </div>
  </div>
</template>