<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref, watch } from "vue";
import { useRouter } from "vue-router";
import { Service } from "@/services";
import { useAuthStore } from "@/stores/auth.store";
import BasePagination from "@/components/Common/BasePagination.vue";
import { useToast } from "vue-toastification";
import {
  toastSuccess,
  toastError,
} from "@/utils/toast";
import ModalHapus from "@/components/Common/ModalHapus.vue";

const toast = useToast();
const showDeleteModal = ref(false);
const selectedReferensi = ref<Referensi | null>(null);

// Format asli dari API Laravel
interface ApiReferensi {
  id: number;
  jenis: string;
  nama_referensi: string;
  deskripsi: string;
  is_active: boolean;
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
interface Referensi {
  id: number;
  jenis: string;
  nama_referensi: string;
  deskripsi: string;
  is_active: boolean;
  createdAt: string;
}

interface Pagination {
  page: number;
  perPage: number;
  total: number;
  totalPages: number;
}

interface ReferensiResponse {
  data: ApiReferensi[];
  pagination: ApiPagination;
}

const router = useRouter();
const auth = useAuthStore();

const errorMessage = ref("");
const deletingId = ref<number | null>(null);
const flagSelected1 = ref(false);
const flagSelected2 = ref("");
const flagSelected3 = ref(null);

const table1 = {
  fields: [
    { key: "id", label: "ID", class: "text-center" },
    { key: "nama_referensi", label: "Referensi" },
    { key: "deskripsi", label: "Deskripsi" },
    { key: "is_active", label: "Status", class: "text-center" },
    { key: "actions", label: "Aksi", class: "text-center" },
  ],
  items: ref<Referensi[]>([]),
  pagination: ref<Pagination>({
    page: 1,
    perPage: 10,
    total: 0,
    totalPages: 0,
  }),
  searchTerm: ref(""),
  loading: ref(false)
};

const table2 = {
  fields: [
    { key: "id", label: "ID", class: "text-center" },
    { key: "nama_referensi", label: "Jen. Referensi" },
    { key: "deskripsi", label: "Deskripsi" },
    { key: "is_active", label: "Status", class: "text-center" },
    { key: "actions", label: "Aksi", class: "text-center" },
  ],
  items: ref<Referensi[]>([]),
  pagination: ref<Pagination>({
    page: 1,
    perPage: 10,
    total: 0,
    totalPages: 0,
  }),
  searchTerm: ref(""),
  loading: ref(false),
  id: ref<number | null>(null)
};

function mapApiReferensi(reftable1: ApiReferensi): Referensi {
  return {
    id: reftable1.id,
    jenis: reftable1.jenis,
    nama_referensi: reftable1.nama_referensi,
    deskripsi: reftable1.deskripsi,
    is_active: reftable1.is_active,
    createdAt: reftable1.created_at,
  };
}

async function loadReferensi() {
  table1.loading.value = true;
  errorMessage.value = "";

  try {
    const response = await Service.get<ReferensiResponse>("/referensi_paging", {
      params: {
        page: table1.pagination.value.page,
        perPage: table1.pagination.value.perPage,
        search: table1.searchTerm.value.trim(),
      },
    });

    const result = response.data;

    table1.items.value = result.data.map(mapApiReferensi);

    table1.pagination.value = {
      page: result.pagination.currentPage,
      perPage: result.pagination.perPage,
      total: result.pagination.total,
      totalPages: result.pagination.totalPages,
    };
  } catch (error: unknown) {
    console.error("Gagal memuat referensi:", error);
    errorMessage.value = "Gagal memuat data referensi.";
    toast.error(errorMessage.value);
  } finally {
    table1.loading.value = false;
  }
}

async function loadJenisReferensi(param1: number) {
  table2.loading.value = true;
  errorMessage.value = "";

  try {
    const response = await Service.get<ReferensiResponse>(`/jenis_referensi_paging/${param1}`, {
      params: {
        page: table2.pagination.value.page,
        perPage: table2.pagination.value.perPage,
        search: table2.searchTerm.value.trim(),
      },
    });

    const result = response.data;

    table2.items.value = result.data.map(mapApiReferensi);

    table2.pagination.value = {
      page: result.pagination.currentPage,
      perPage: result.pagination.perPage,
      total: result.pagination.total,
      totalPages: result.pagination.totalPages,
    };
  } catch (error: unknown) {
    console.error("Gagal memuat referensi:", error);
    errorMessage.value = "Gagal memuat data referensi.";
    toast.error(errorMessage.value);
  } finally {
    table2.loading.value = false;
  }
}

function changePageTable1(page: number) {
  if (
      page < 1 ||
      page > table1.pagination.value.totalPages ||
      page === table1.pagination.value.page
  ) {
    return;
  }

  table1.pagination.value.page = page;
  loadReferensi();
}

function changePageTable2(page: number) {
  if (
      page < 1 ||
      page > table2.pagination.value.totalPages ||
      page === table2.pagination.value.page
  ) {
    return;
  }

  table2.pagination.value.page = page;
  loadJenisReferensi(flagSelected3.value);
}

function goToCreate(param1: string, param2: number) {
  if (param1 === 'table1') {
    router.push("/referensi/add-referensi");
  } else if (param1 === 'table2') {
    router.push(`/referensi/add-jenis-referensi/${param2}`);
  }
}

function goToEdit(param1: string, referensi: Referensi) {
  router.push(`/referensi/edit-referensi/${referensi.id}`);
  // if (param1 === 'table1') {
  //   router.push(`/referensi/edit-referensi/${referensi.id}`);
  // } else if (param1 === 'table2') {
  //   router.push(`/referensi/edit-referensi/${referensi.id}`);
  // }
}

async function deleteUser() {
  const user = selectedReferensi.value;

  if (!user) return;

  deletingId.value = user.id;

  try {
    await Service.delete(`/users/${user.id}`);

    if (table1.items.value.length === 1 && table1.pagination.value.page > 1) {
      table1.pagination.value.page -= 1;
    }

    await loadReferensi();

    toastSuccess(toast, "Pengguna berhasil dihapus.");
    showDeleteModal.value = false;
    selectedReferensi.value = null;
  } catch (error: unknown) {
    console.error("Gagal menghapus user:", error);
    toastError(toast, "Gagal menghapus user.");
  } finally {
    deletingId.value = null;
  }
}

function openDeleteModal(user: Referensi) {
  selectedReferensi.value = user;
  showDeleteModal.value = true;
}

// 1. Ubah tipe data parameter kedua menjadi ARRAY (Referensi[])
function onSelectedItems(param1: string, selectedItems: Referensi[]) {
  if (selectedItems.length > 0) {
    const selectedItem = selectedItems[0];
    flagSelected1.value = true;
    flagSelected2.value = selectedItem?.nama_referensi || "";
    flagSelected3.value = selectedItem?.id || null;
    loadJenisReferensi(flagSelected3.value);
  } else {
    flagSelected1.value = false;
    flagSelected2.value = "";
    flagSelected3.value = null;
    table2.items.value = [];
    table2.searchTerm.value = "";
  }
}

let searchTimeout: ReturnType<typeof setTimeout> | undefined;

watch(table1.searchTerm, () => {
  if (searchTimeout) clearTimeout(searchTimeout);

  searchTimeout = setTimeout(() => {
    table1.pagination.value.page = 1;
    loadReferensi();
  }, 350);
});

onMounted(() => {
  loadReferensi();
});

onBeforeUnmount(() => {
  if (searchTimeout) {
    clearTimeout(searchTimeout);
  }
});
</script>

<template>
  <div class="card border-0 rounded-3 bg-white">
    <div class="card-header bg-white border-bottom d-flex flex-wrap align-items-center justify-content-between gap-3 p-4">
      <div>
        <h3 class="mb-1 fs-18 fw-semibold">Manajemen Referensi</h3>
        <p class="text-secondary mb-0">
          Kelola kamus referensi untuk kebutuhan mastering konfigurasi.
        </p>
      </div>
    </div>

    <div class="card-body p-4">

      <div class="row mb-4">
        <div class="col-sm-12 col-md-12 col-lg-4">
          <div class="d-flex flex-row justify-content-center gap-2 mb-2">
            <b-input-group size="sm" class="mb-2 mr-sm-2 mb-sm-0">
              <template #prepend>
                <b-input-group-text>
                  <i class="material-symbols-outlined fs-20">search</i>
                </b-input-group-text>
              </template>
              <b-form-input id="inline-form-input-search" v-model="table1.searchTerm.value" placeholder="Cari referensi" />
            </b-input-group>
            <BButton v-if="auth.hasPermission('referensi.create')"
              variant="primary" @click="goToCreate('table1', null)"
            >
              <i class="ri-add-fill"></i> Referensi
            </BButton>
          </div>
          <div>
            <!-- Loading -->
            <div v-if="table1.loading.value" class="text-center py-5">
              <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Memuat data...</span>
              </div>
              <p class="text-secondary mt-2 mb-0">Memuat data referensi...</p>
            </div>

            <!-- Table -->
            <div v-else class="table-responsive">
              <BTable
                  :items="table1.items.value"
                  :fields="table1.fields"
                  select-mode="single" selectable
                  responsive hover outlined striped show-empty
                  empty-text="Belum ada data referensi"
                  class="align-middle mb-0"
                  @update:selected-items="(val) => onSelectedItems('table1', val)"
                >
                <template #cell(id)="{ item }">
                  <span class="text-secondary">{{ item.id }}</span>
                </template>

                <template #cell(nama_referensi)="{ item }">
                  <span class="fw-semibold">{{ item.nama_referensi }}</span>
                </template>

                <template #cell(is_active)="{ item }">
                  <span class="badge rounded-pill"
                      :class="item.is_active ? 'bg-success text-white' : 'bg-danger text-white'"
                  >
                    {{ item.is_active ? "Aktif" : "Nonaktif" }}
                  </span>
                </template>

                <template #cell(actions)="{ item }">
                  <div class="d-flex justify-content-center align-items-center gap-2">

                    <BButton
                        v-if="auth.hasPermission('referensi.update')"
                        variant="outline-primary" @click="goToEdit('table1', item)"
                    >
                      <i class="ri-ball-pen-fill" />
                    </BButton>


                    <span v-if="!auth.hasPermission('referensi.update')" class="text-secondary">
                      -
                    </span>
                  </div>
                </template>
              </BTable>
            </div>

            <!-- Pagination -->
            <BasePagination
                :page="table1.pagination.value.page"
                :per-page="table1.pagination.value.perPage"
                :total="table1.pagination.value.total"
                :limit="5"
                size="sm"
                class="mt-4"
                @update:page="changePageTable1"
            />
          </div>
        </div>
        <div class="col-sm-12 col-md-12 col-lg-8">
          <div class="d-flex flex-row justify-content-center gap-2 mb-2">
            <b-input-group size="sm" class="mb-2 mr-sm-2 mb-sm-0">
              <template #prepend>
                <b-input-group-text>
                  <i class="material-symbols-outlined fs-20">search</i>
                </b-input-group-text>
              </template>
              <b-form-input id="inline-form-input-search" v-model="table1.searchTerm.value" placeholder="Cari jenis referensi" />
            </b-input-group>
            <BButton
              v-if="auth.hasPermission('referensi.create') && flagSelected1"
              variant="primary" @click="goToCreate('table2', flagSelected3)"
            >
              <i class="ri-add-fill"></i> Jenis Referensi
            </BButton>
          </div>
          <div v-if="flagSelected1">
            <span class="text-secondary">
              {{ flagSelected2.value }}
              Jenis Referensi <i class="ri-arrow-right-line"></i> <strong>{{ flagSelected2 }}</strong>
            </span>
          </div>
          <div>
            <!-- Loading -->
            <div v-if="table2.loading.value" class="text-center py-5">
              <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Memuat data...</span>
              </div>
              <p class="text-secondary mt-2 mb-0">Memuat data referensi...</p>
            </div>

            <!-- Table -->
            <div v-else class="table-responsive">
              <BTable
                  :items="table2.items.value"
                  :fields="table2.fields"
                  select-mode="single" selectable
                  responsive hover outlined striped show-empty
                  empty-text="Belum ada data referensi"
                  class="align-middle mb-0"
              >
                <template #cell(id)="{ item }">
                  <span class="text-secondary">{{ item.id }}</span>
                </template>

                <template #cell(nama_referensi)="{ item }">
                  <span class="fw-semibold">{{ item.nama_referensi }}</span>
                </template>

                <template #cell(is_active)="{ item }">
                  <span class="badge rounded-pill"
                      :class="item.is_active ? 'bg-success text-white' : 'bg-danger text-white'"
                  >
                    {{ item.is_active ? "Aktif" : "Nonaktif" }}
                  </span>
                </template>

                <template #cell(actions)="{ item }">
                  <div class="d-flex justify-content-center align-items-center gap-2">

                    <BButton
                        v-if="auth.hasPermission('referensi.update')"
                        variant="outline-primary" @click="goToEdit('table2', item)"
                    >
                      <i class="ri-ball-pen-fill" />
                    </BButton>


                    <span v-if="!auth.hasPermission('referensi.update') && !auth.hasPermission('referensi.delete')" class="text-secondary">
                      -
                    </span>
                  </div>
                </template>
              </BTable>
            </div>

            <!-- Pagination -->
            <BasePagination
                :page="table2.pagination.value.page"
                :per-page="table2.pagination.value.perPage"
                :total="table2.pagination.value.total"
                :limit="5"
                size="sm"
                class="mt-4"
                @update:page="changePageTable2"
            />
          </div>
        </div>
      </div>

      <!-- Error -->
      <div v-if="errorMessage" class="alert alert-danger" role="alert">
        {{ errorMessage }}
        <button type="button" class="btn btn-sm btn-outline-danger ms-2" @click="loadReferensi">
          Coba lagi
        </button>
      </div>
    </div>

    <ModalHapus
        v-model:show="showDeleteModal"
        title="Hapus User"
        message="Apakah Anda yakin ingin menghapus pengguna berikut?"
        :item-name="selectedReferensi?.name ?? ''"
        :loading="deletingId !== null"
        @confirm="deleteUser"
    />
  </div>
</template>