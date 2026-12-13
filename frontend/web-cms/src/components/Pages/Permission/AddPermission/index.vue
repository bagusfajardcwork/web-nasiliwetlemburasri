<script setup lang="ts">
import { computed, onMounted, reactive, ref } from "vue";
import { useRouter, useRoute } from "vue-router";
import { Service } from "@/services";
import { useToast } from "vue-toastification";
import { toastSuccess, toastError } from "@/utils/toast";
import Multiselect from "vue-multiselect";

// ========================================
// INTERFACES
// ========================================

interface Permission {
  module: string;
  action: string;
  description?: string | null;
}

interface PermissionsResponse {
  message: string;
  data: {
    id: number;
    module: string;
    action: string;
    description: string | null;
  };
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
const permissions = ref<Permission[]>([]);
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
// VALIDATION
// ========================================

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

  return valid;
}

// ========================================
// SUBMIT
// ========================================

async function handleSubmit() {
  errorMessage.value = "";

  if (!validateForm()) return;

  const payload: Permission = {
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

    await router.push("/permission");
  } catch (error: unknown) {
    console.error("Gagal menyimpan permission:", error);

    errorMessage.value = isEditMode.value
      ? "Gagal memperbarui permission."
      : "Gagal menambahkan permission.";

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
  await Promise.all([
    loadPermission(),
  ]);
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

            <BFormInput
              id="module"
              v-model="form.module"
              placeholder="Masukkan module"
              :disabled="loading"
              :state="errors.module ? false : null"
            />
          </div>
          
          <!-- Aksi -->
          <div class="col-md-12 col-lg-6">
            <label for="action" class="form-label">
              Aksi <span class="text-danger">*</span>
            </label>

            <BFormInput
              id="action"
              v-model="form.action"
              placeholder="Masukkan aksi"
              :disabled="loading"
              :state="errors.action ? false : null"
            />
          </div>

          <!-- Deskripsi -->
          <div class="col-md-12">
            <label for="description" class="form-label">
              Deskripsi
            </label>

            <BFormInput
              id="description"
              v-model="form.description"
              placeholder="Masukkan deskripsi"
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