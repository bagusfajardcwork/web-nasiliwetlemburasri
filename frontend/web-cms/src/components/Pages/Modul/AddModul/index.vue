
<script setup lang="ts">
import { computed, onMounted, reactive, ref } from "vue";
import { useRouter, useRoute } from "vue-router";
import { Service } from "@/services";
import { useToast } from "vue-toastification";
import { toastSuccess, toastError } from "@/utils/toast";

interface ModulPayload {
  nama_modul: string;
  deskripsi: string;
}

interface ModulResponse {
  message: string;
  data: {
    id: number;
    nama_modul: string;
    deskripsi: string;
  };
}

const router = useRouter();
const route = useRoute();
const toast = useToast();

const loading = ref(false);
const loadingModul = ref(false);
const errorMessage = ref("");

const isEditMode = computed(() => route.params.id !== undefined);
const moduliId = computed(() => Number(route.params.id));

const pageTitle = computed(() =>
  isEditMode.value ? "Edit Modul" : "Tambah Modul"
);

const form = reactive({
  nama_modul: "",
  deskripsi: "",
});

const errors = reactive({
  nama_modul: "",
});


const canSubmit = computed(() => {
  return (
    form.nama_modul.trim().length > 0 &&
    !loadingModul.value
  );
});


// ========================================
// LOAD MODUL (EDIT)
// ========================================
async function loadModul() {
  if (!isEditMode.value) return;

  if (!Number.isInteger(moduliId.value) || moduliId.value <= 0) {
    toastError(toast, "ID modul tidak valid.");
    await router.replace("/modul");
    return;
  }

  try {
    const response = await Service.get<ModulResponse>(
      `/moduls/${moduliId.value}`
    );

    const modul = response.data.data;

    form.nama_modul = modul.nama_modul;
    form.deskripsi = modul.deskripsi;

  } catch (error: unknown) {
    console.error("Gagal mengambil detail modul:", error);

    toastError(toast, "Gagal mengambil detail modul.");
    await router.replace("/modul");
  }
}

// ========================================
// VALIDATION
// ========================================
function validateForm(): boolean {
  errors.nama_modul = "";

  let valid = true;

  if (!form.nama_modul.trim()) {
    errors.nama_modul = "Nama modul wajib diisi.";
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

  const payload: ModulPayload = {
    nama_modul: form.nama_modul.trim(),
    deskripsi: form.deskripsi.trim(),
  };

  loading.value = true;

  try {
    if (isEditMode.value) {
      await Service.put(`/moduls/${moduliId.value}`, payload);

      toastSuccess(toast, "Modul berhasil diperbarui.");
    } else {
      await Service.post("/moduls", payload);

      toastSuccess(toast, "Modul berhasil ditambahkan.");
    }

    await router.push("/modul");
  } catch (error: unknown) {
    console.error("Gagal menyimpan modul:", error);

    errorMessage.value = isEditMode.value
      ? "Gagal memperbarui modul."
      : "Gagal menambahkan modul.";

    toastError(toast, errorMessage.value);
  } finally {
    loading.value = false;
  }
}

// ========================================
// NAVIGATION
// ========================================
function goBack() {
  router.push("/modul");
}

// ========================================
// INITIALIZATION
// ========================================
onMounted(async () => {
  await Promise.all([
    loadModul(),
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
<!--          Tambahkan modul baru ke dalam CMS.-->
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
          <!-- Nama Modul -->
          <div class="col-md-12">
            <label for="name" class="form-label">
              Modul <span class="text-danger">*</span>
            </label>

            <BFormInput
                id="name"
                v-model="form.nama_modul"
                placeholder="Masukkan nama modul"
                :disabled="loading"
                :state="errors.nama_modul ? false : null"
            />

            <div v-if="errors.nama_modul" class="text-danger small mt-1">
              {{ errors.nama_modul }}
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
                placeholder="Masukkan deskripsi modul"
                :disabled="loading"
                :state="errors.deskripsi ? false : null"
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
                  :disabled="!canSubmit || loadingModul"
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
                    : "Simpan Modul"
                }}
              </BButton>
            </div>
          </div>
        </div>
      </form>
    </div>
  </div>
</template>