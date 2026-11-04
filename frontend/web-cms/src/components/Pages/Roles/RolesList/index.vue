<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref, watch } from "vue";
import { useRouter } from "vue-router";
import { Service } from "@/services";
import { useAuthStore } from "@/stores/auth.store";
import BasePagination from "@/components/Common/BasePagination.vue";
import { useToast } from "vue-toastification";
import { formatDate } from "@/utils/formatDate";
import { toastSuccess, toastError } from "@/utils/toast";
import ModalHapus from "@/components/Common/ModalHapus.vue";

// ========================================
// INITIALIZATION
// ========================================

const router = useRouter();
const auth = useAuthStore();
const toast = useToast();

const showDeleteModal = ref(false);
const selectedRole = ref<Role | null>(null);

const roles = ref<Role[]>([]);
const loading = ref(false);
const errorMessage = ref("");
const searchTerm = ref("");
const deletingId = ref<number | null>(null);

// ========================================
// INTERFACES
// ========================================

// Format asli dari API Laravel
interface ApiRole {
  id: number;
  name: string;
  description: string | null;
  permissions_count: number;
  users_count: number;
  created_at: string;
  updated_at: string;
}

interface ApiPagination {
  currentPage: number;
  perPage: number;
  total: number;
  totalPages: number;
}

// Format yang digunakan frontend
interface Role {
  id: number;
  name: string;
  description: string | null;
  permissions_count: number;
  users_count: number;
  createdAt: string;
}

interface Pagination {
  page: number;
  perPage: number;
  total: number;
  totalPages: number;
}

interface RolesResponse {
  data: ApiRole[];
  pagination: ApiPagination;
}

// ========================================
// PAGINATION
// ========================================

const pagination = ref<Pagination>({
  page: 1,
  perPage: 10,
  total: 0,
  totalPages: 0,
});

// ========================================
// TABLE FIELDS
// ========================================

const fields = [
  { key: "id", label: "ID", class: "text-center" },
  { key: "name", label: "Roles" },
  {
    key: "permissions_count",
    label: "Jml. Akses Digunakan",
    class: "text-center",
  },
  {
    key: "users_count",
    label: "Jml. Pengguna",
    class: "text-center",
  },
  {
    key: "createdAt",
    label: "Tanggal Dibuat",
    class: "text-center",
  },
  {
    key: "actions",
    label: "Aksi",
    class: "text-center",
  },
];

// ========================================
// MAP API RESPONSE
// ========================================

function mapApiRole(role: ApiRole): Role {
  return {
    id: role.id,
    name: role.name,
    description: role.description,
    permissions_count: role.permissions_count,
    users_count: role.users_count,
    createdAt: role.created_at,
  };
}

// ========================================
// LOAD ROLES
// ========================================

async function loadRoles() {
  loading.value = true;
  errorMessage.value = "";

  try {
    const response = await Service.get<RolesResponse>(
      "/roles_paging",
      {
        params: {
          page: pagination.value.page,
          perPage: pagination.value.perPage,
          search: searchTerm.value.trim() || undefined,
        },
      }
    );

    const result = response.data;

    roles.value = result.data.map(mapApiRole);

    pagination.value = {
      page: result.pagination.currentPage,
      perPage: result.pagination.perPage,
      total: result.pagination.total,
      totalPages: result.pagination.totalPages,
    };
  } catch (error: unknown) {
    console.error("Gagal memuat data roles:", error);

    errorMessage.value = "Gagal memuat data roles.";
    toastError(toast, errorMessage.value);
  } finally {
    loading.value = false;
  }
}

// ========================================
// PAGINATION HANDLER
// ========================================

function changePage(page: number) {
  if (
    page < 1 ||
    page > pagination.value.totalPages ||
    page === pagination.value.page
  ) {
    return;
  }

  pagination.value.page = page;
  loadRoles();
}

// ========================================
// NAVIGATION
// ========================================

function goToCreate() {
  router.push("/roles/add-role");
}

function goToEdit(role: Role) {
  router.push(`/roles/edit-role/${role.id}`);
}

// ========================================
// DELETE ROLE
// ========================================

function openDeleteModal(role: Role) {
  selectedRole.value = role;
  showDeleteModal.value = true;
}

async function deleteRole() {
  const role = selectedRole.value;

  if (!role || deletingId.value !== null) return;

  deletingId.value = role.id;

  try {
    await Service.delete(`/roles/${role.id}`);

    showDeleteModal.value = false;
    selectedRole.value = null;

    // Jika data terakhir di halaman dihapus,
    // pindah ke halaman sebelumnya.
    if (
      roles.value.length === 1 &&
      pagination.value.page > 1
    ) {
      pagination.value.page -= 1;
    }

    await loadRoles();

    toastSuccess(toast, "Role berhasil dihapus.");
  } catch (error: unknown) {
    console.error("Gagal menghapus role:", error);

    toastError(toast, "Gagal menghapus role.");
  } finally {
    deletingId.value = null;
  }
}

// ========================================
// SEARCH DEBOUNCE
// ========================================

let searchTimeout: ReturnType<typeof setTimeout> | undefined;

watch(searchTerm, () => {
  if (searchTimeout) {
    clearTimeout(searchTimeout);
  }

  searchTimeout = setTimeout(() => {
    pagination.value.page = 1;
    loadRoles();
  }, 350);
});

// ========================================
// LIFECYCLE
// ========================================

onMounted(() => {
  loadRoles();
});

onBeforeUnmount(() => {
  if (searchTimeout) {
    clearTimeout(searchTimeout);
  }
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
          Manajemen Roles
        </h3>

        <p class="text-secondary mb-0">
          Tetapkan akses untuk roles yang tersedia.
        </p>
      </div>

      <BButton
        v-if="auth.hasPermission('roles.create')"
        variant="primary"
        @click="goToCreate"
      >
        <i class="ri-add-line me-1"></i>
        Tambah
      </BButton>
    </div>

    <!-- Body -->
    <div class="card-body p-4">

      <!-- Search -->
      <div class="row mb-4">
        <div class="col-md-6 col-lg-4">
          <b-input-group size="sm">
            <template #prepend>
              <b-input-group-text>
                <i class="material-symbols-outlined fs-20">
                  search
                </i>
              </b-input-group-text>
            </template>

            <b-form-input
              v-model="searchTerm"
              placeholder="Cari nama atau deskripsi role"
            />
          </b-input-group>
        </div>
      </div>

      <!-- Error -->
      <div
        v-if="errorMessage"
        class="alert alert-danger"
        role="alert"
      >
        {{ errorMessage }}

        <button
          type="button"
          class="btn btn-sm btn-outline-danger ms-2"
          :disabled="loading"
          @click="loadRoles"
        >
          Coba lagi
        </button>
      </div>

      <!-- Loading -->
      <div
        v-if="loading"
        class="text-center py-5"
      >
        <div
          class="spinner-border text-primary"
          role="status"
        >
          <span class="visually-hidden">
            Memuat data...
          </span>
        </div>

        <p class="text-secondary mt-2 mb-0">
          Memuat data roles...
        </p>
      </div>

      <!-- Table -->
      <div v-else class="table-responsive">

        <BTable
          :items="roles"
          :fields="fields"
          responsive
          hover
          outlined
          striped
          show-empty
          empty-text="Belum ada data roles"
          class="align-middle mb-0"
        >

          <!-- ID -->
          <template #cell(id)="{ item }">
            <span class="text-secondary">
              {{ item.id }}
            </span>
          </template>

          <!-- Role Name -->
          <template #cell(name)="{ item }">
            <div>
              <span class="fw-semibold">
                {{ item.name }}
              </span>

              <small
                v-if="item.description"
                class="d-block text-secondary"
              >
                {{ item.description }}
              </small>
            </div>
          </template>

          <!-- Permission Count -->
          <template #cell(permissions_count)="{ item }">
            <span class="badge bg-primary bg-opacity-10 text-primary">
              {{ item.permissions_count }}
            </span>
          </template>

          <!-- User Count -->
          <template #cell(users_count)="{ item }">
            <span class="badge bg-success bg-opacity-10 text-success">
              {{ item.users_count }}
            </span>
          </template>

          <!-- Created At -->
          <template #cell(createdAt)="{ item }">
            {{ formatDate(item.createdAt) }}
          </template>

          <!-- Actions -->
          <template #cell(actions)="{ item }">
            <div
              class="d-flex justify-content-center
              align-items-center gap-2"
            >

              <BButton
                v-if="auth.hasPermission('roles.update')"
                variant="outline-primary"
                size="sm"
                title="Edit Role"
                @click="goToEdit(item)"
              >
                <i class="ri-ball-pen-fill"></i>
              </BButton>

              <BButton
                v-if="auth.hasPermission('roles.delete')"
                variant="outline-danger"
                size="sm"
                title="Hapus Role"
                :disabled="deletingId === item.id"
                @click="openDeleteModal(item)"
              >
                <span
                  v-if="deletingId === item.id"
                  class="spinner-border spinner-border-sm"
                ></span>

                <i
                  v-else
                  class="ri-delete-bin-line"
                ></i>
              </BButton>

              <span
                v-if="
                  !auth.hasPermission('roles.update') &&
                  !auth.hasPermission('roles.delete')
                "
                class="text-secondary"
              >
                -
              </span>

            </div>
          </template>

        </BTable>
      </div>

      <!-- Pagination -->
      <BasePagination
        v-if="pagination.total > 0"
        :page="pagination.page"
        :per-page="pagination.perPage"
        :total="pagination.total"
        :limit="5"
        size="sm"
        class="mt-4"
        @update:page="changePage"
      />

    </div>

    <!-- Delete Modal -->
    <ModalHapus
      v-model:show="showDeleteModal"
      title="Hapus Role"
      message="Apakah Anda yakin ingin menghapus role berikut?"
      :item-name="selectedRole?.name ?? ''"
      :loading="deletingId !== null"
      @confirm="deleteRole"
    />

  </div>
</template>