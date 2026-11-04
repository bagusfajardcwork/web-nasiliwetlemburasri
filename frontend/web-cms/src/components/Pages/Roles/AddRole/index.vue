<script setup lang="ts">
import { computed, onMounted, reactive, ref } from "vue";
import { useRouter, useRoute } from "vue-router";
import { Service } from "@/services";
import { useToast } from "vue-toastification";
import { toastSuccess, toastError } from "@/utils/toast";

// ========================================
// INTERFACES
// ========================================

interface Permission {
  id: number;
  name: string;
  description?: string | null;
}

interface PermissionGroup {
  name: string;
  permissions: Permission[];
}

interface PermissionsResponse {
  data: Permission[];
}

interface RolePayload {
  name: string;
  description: string | null;
  permission_ids: number[];
}

interface RoleResponse {
  message: string;
  data: {
    id: number;
    name: string;
    description: string | null;
    permissions: Permission[];
  };
}

// ========================================
// INITIALIZATION
// ========================================

const router = useRouter();
const route = useRoute();
const toast = useToast();
const loading = ref(false);
const loadingPermission = ref(false);
const loadingDetail = ref(false);
const errorMessage = ref("");
const permissions = ref<Permission[]>([]);
const selectedPermissionIds = ref<number[]>([]);
const isEditMode = computed(() => route.params.id !== undefined);
const roleId = computed(() => Number(route.params.id));

const pageTitle = computed(() =>
  isEditMode.value ? "Edit Role" : "Tambah Role"
);

const form = reactive({
  name: "",
  description: "",
});

const errors = reactive({
  name: "",
  description: "",
  permission_ids: "",
});

// ========================================
// GROUP PERMISSIONS
// ========================================

const permissionGroups = computed<PermissionGroup[]>(() => {
  const groups = new Map<string, Permission[]>();

  permissions.value.forEach((permission) => {
    const [module] = permission.name.split(".");

    const groupName = module || "other";

    if (!groups.has(groupName)) {
      groups.set(groupName, []);
    }

    groups.get(groupName)!.push(permission);
  });

  return Array.from(groups.entries()).map(([name, items]) => ({
    name,
    permissions: items,
  }));
});

// ========================================
// COMPUTED
// ========================================

const canSubmit = computed(() => {
  return (
    form.name.trim().length > 0 &&
    selectedPermissionIds.value.length > 0 &&
    !loading.value &&
    !loadingPermission.value &&
    !loadingDetail.value
  );
});

// ========================================
// PERMISSION HELPERS
// ========================================

function formatModuleName(name: string): string {
  return name.charAt(0).toUpperCase() + name.slice(1);
}

function formatPermissionName(name: string): string {
  const action = name.split(".")[1] ?? name;

  const labels: Record<string, string> = {
    read: "Lihat",
    create: "Tambah",
    update: "Ubah",
    delete: "Hapus",
  };

  return labels[action] ?? formatModuleName(action);
}

function isGroupSelected(group: PermissionGroup): boolean {
  return group.permissions.every((permission) =>
    selectedPermissionIds.value.includes(permission.id)
  );
}

function toggleGroup(group: PermissionGroup) {
  const groupIds = group.permissions.map((permission) => permission.id);

  if (isGroupSelected(group)) {
    selectedPermissionIds.value =
      selectedPermissionIds.value.filter((id) => !groupIds.includes(id));
  } else {
    selectedPermissionIds.value = [
      ...new Set([
        ...selectedPermissionIds.value,
        ...groupIds,
      ]),
    ];
  }
}

// ========================================
// LOAD PERMISSIONS
// ========================================

async function loadPermission() {
  loadingPermission.value = true;

  try {
    const response = await Service.get<PermissionsResponse>("/permissions");

    permissions.value = response.data.data ?? [];
  } catch (error: unknown) {
    console.error("Gagal memuat permission:", error);

    errorMessage.value = "Gagal memuat daftar permission.";
    toastError(toast, errorMessage.value);
  } finally {
    loadingPermission.value = false;
  }
}

// ========================================
// LOAD ROLE DETAIL (EDIT)
// ========================================

async function loadRole() {
  if (!isEditMode.value) return;

  if (!Number.isInteger(roleId.value) || roleId.value <= 0) {
    toastError(toast, "ID role tidak valid.");
    await router.replace("/roles");
    return;
  }

  loadingDetail.value = true;

  try {
    const response = await Service.get<RoleResponse>(
      `/roles/${roleId.value}`
    );

    const role = response.data.data;

    form.name = role.name;
    form.description = role.description ?? "";

    selectedPermissionIds.value = role.permissions.map(
      (permission) => permission.id
    );
  } catch (error: unknown) {
    console.error("Gagal mengambil detail role:", error);

    toastError(toast, "Gagal mengambil detail role.");
    await router.replace("/roles");
  } finally {
    loadingDetail.value = false;
  }
}

// ========================================
// VALIDATION
// ========================================

function validateForm(): boolean {
  errors.name = "";
  errors.description = "";
  errors.permission_ids = "";

  let valid = true;

  if (!form.name.trim()) {
    errors.name = "Nama role wajib diisi.";
    valid = false;
  }

  if (selectedPermissionIds.value.length === 0) {
    errors.permission_ids = "Pilih minimal satu permission.";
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

  const payload: RolePayload = {
    name: form.name.trim(),
    description: form.description.trim() || null,

    // Gunakan data checkbox yang benar
    permission_ids: selectedPermissionIds.value,
  };

  loading.value = true;

  try {
    if (isEditMode.value) {
      await Service.put(`/roles/${roleId.value}`, payload);

      toastSuccess(toast, "Role berhasil diperbarui.");
    } else {
      await Service.post("/roles", payload);

      toastSuccess(toast, "Role berhasil ditambahkan.");
    }

    await router.push("/roles");
  } catch (error: unknown) {
    console.error("Gagal menyimpan role:", error);

    errorMessage.value = isEditMode.value
      ? "Gagal memperbarui role."
      : "Gagal menambahkan role.";

    toastError(toast, errorMessage.value);
  } finally {
    loading.value = false;
  }
}

// ========================================
// NAVIGATION
// ========================================

function goBack() {
  router.push("/roles");
}

// ========================================
// INITIALIZATION
// ========================================

onMounted(async () => {
  await Promise.all([
    loadPermission(),
    loadRole(),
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
          Atur informasi role dan hak akses pengguna.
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

          <!-- Nama Role -->
          <div class="col-md-12">
            <label for="name" class="form-label">
              Nama Role <span class="text-danger">*</span>
            </label>

            <BFormInput
              id="name"
              v-model="form.name"
              placeholder="Masukkan nama role"
              :disabled="loading"
              :state="errors.name ? false : null"
            />

            <div
              v-if="errors.name"
              class="text-danger small mt-1"
            >
              {{ errors.name }}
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
              placeholder="Jelaskan deskripsi role"
              :disabled="loading"
              :state="errors.description ? false : null"
            />

            <div
              v-if="errors.description"
              class="text-danger small mt-1"
            >
              {{ errors.description }}
            </div>
          </div>

          <!-- Permission -->
          <div class="col-12">

            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
              <div>
                <label class="form-label fw-semibold mb-1">
                  Permission / Hak Akses
                  <span class="text-danger">*</span>
                </label>

                <p class="text-secondary small mb-0">
                  Pilih hak akses yang diberikan kepada role ini.
                </p>
              </div>

              <span class="badge bg-primary bg-opacity-10 text-primary">
                {{ selectedPermissionIds.length }} dipilih
              </span>
            </div>

            <!-- Loading Permission -->
            <div
              v-if="loadingPermission"
              class="text-center py-4"
            >
              <div class="spinner-border spinner-border-sm text-primary"></div>
              <span class="text-secondary ms-2">
                Memuat permission...
              </span>
            </div>

            <!-- Empty -->
            <div
              v-else-if="permissions.length === 0"
              class="alert alert-warning mb-0"
            >
              Belum ada permission yang tersedia.
            </div>

            <!-- Permission Groups -->
            <div v-else class="row g-3">

              <div
                v-for="group in permissionGroups"
                :key="group.name"
                class="col-12 col-md-6 col-xl-4"
              >
                <div class="border rounded-3 h-100">

                  <!-- Group Header -->
                  <div
                    class="d-flex justify-content-between
                    align-items-center border-bottom p-3"
                  >
                    <h6 class="fw-semibold mb-0">
                      {{ formatModuleName(group.name) }}
                    </h6>

                    <BFormCheckbox
                      :model-value="isGroupSelected(group)"
                      :disabled="loading"
                      @update:model-value="toggleGroup(group)"
                    >
                      <small>Pilih semua</small>
                    </BFormCheckbox>
                  </div>

                  <!-- Group Items -->
                  <div class="p-3">
                    <div
                      v-for="permission in group.permissions"
                      :key="permission.id"
                      class="form-check mb-3"
                    >
                      <input
                        :id="`permission-${permission.id}`"
                        v-model="selectedPermissionIds"
                        class="form-check-input"
                        type="checkbox"
                        :value="permission.id"
                        :disabled="loading"
                      />

                      <label class="form-check-label"
                        :for="`permission-${permission.id}`"
                      >
                        <span class="fw-medium">
                          {{ formatPermissionName(permission.name) }}
                        </span>

                        <span
                          v-if="permission.description"
                          class="d-block text-secondary small"
                        >
                          {{ permission.description }}
                        </span>
                      </label>
                    </div>
                  </div>

                </div>
              </div>

            </div>

            <div
              v-if="errors.permission_ids"
              class="text-danger small mt-2"
            >
              {{ errors.permission_ids }}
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
                      : "Simpan Role"
                }}
              </BButton>

            </div>
          </div>

        </div>
      </form>
    </div>
  </div>
</template>