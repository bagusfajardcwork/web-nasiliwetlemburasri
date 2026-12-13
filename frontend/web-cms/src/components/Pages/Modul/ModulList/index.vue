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

// Format asli dari API Laravel
interface ApiModul {
  id: number;
  nama_modul: string;
  deskripsi: string;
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
interface Modul {
  id: number;
  nama_modul: string;
  deskripsi: string;
  createdAt: string;
}

interface Pagination {
  page: number;
  perPage: number;
  total: number;
  totalPages: number;
}

interface ModulResponse {
  data: ApiModul[];
  pagination: ApiPagination;
}

const router = useRouter();
const auth = useAuthStore();

const errorMessage = ref("");
const deletingId = ref<number | null>(null);
const selectedModul = ref(null);

const table = {
  fields: [
    { key: "id", label: "ID", class: "text-center" },
    { key: "nama_modul", label: "Modul " },
    { key: "deskripsi", label: "Deskripsi" },
    { key: "actions", label: "Aksi", class: "text-center" },
  ],
  items: ref<Modul[]>([]),
  pagination: ref<Pagination>({
    page: 1,
    perPage: 10,
    total: 0,
    totalPages: 0,
  }),
  searchTerm: ref(""),
  loading: ref(false)
};

async function loadModul() {
  table.loading.value = true;
  errorMessage.value = "";

  try {
    const response = await Service.get<ModulResponse>("/moduls_paging", {
      params: {
        page: table.pagination.value.page,
        perPage: table.pagination.value.perPage,
        search: table.searchTerm.value.trim(),
      },
    });

    const result = response.data;

    table.items.value = result.data.map(mapApiModul);

    table.pagination.value = {
      page: result.pagination.currentPage,
      perPage: result.pagination.perPage,
      total: result.pagination.total,
      totalPages: result.pagination.totalPages,
    };
  } catch (error: unknown) {
    console.error("Gagal memuat modul:", error);
    errorMessage.value = "Gagal memuat data modul.";
    toast.error(errorMessage.value);
  } finally {
    table.loading.value = false;
  }
}

function changePagetable(page: number) {
  if (
      page < 1 ||
      page > table.pagination.value.totalPages ||
      page === table.pagination.value.page
  ) {
    return;
  }

  table.pagination.value.page = page;
  loadModul();
}

function goToCreate() {
  router.push("/modul/add-modul");
}

function goToEdit(modul: Modul) {
  router.push(`/modul/edit-modul/${modul.id}`);
}

async function deleteModul() {
  const modul = selectedModul.value;

  if (!modul) return;

  deletingId.value = modul.id;

  try {
    await Service.delete(`/moduls/${modul.id}`);

    if (table.items.value.length === 1 && table.pagination.value.page > 1) {
      table.pagination.value.page -= 1;
    }

    await loadModul();

    toastSuccess(toast, "Modul berhasil dihapus.");
    showDeleteModal.value = false;
    selectedModul.value = null;
  } catch (error: unknown) {
    console.error("Gagal menghapus modul:", error);
    toastError(toast, "Gagal menghapus modul.");
  } finally {
    deletingId.value = null;
  }
}

function openDeleteModal(modul: Modul) {
  selectedModul.value = modul;
  showDeleteModal.value = true;
}

function mapApiModul(apiModul: ApiModul): Modul {
  return {
    id: apiModul.id,
    nama_modul: apiModul.nama_modul,
    deskripsi: apiModul.deskripsi,
    createdAt: apiModul.created_at,
  };
}

let searchTimeout: ReturnType<typeof setTimeout> | undefined;

watch(table.searchTerm, () => {
  if (searchTimeout) clearTimeout(searchTimeout);

  searchTimeout = setTimeout(() => {
    table.pagination.value.page = 1;
    loadModul();
  }, 350);
});

onMounted(() => {
  loadModul();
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
      <div class="d-flex align-items-center justify-content-between w-100">
        <div>
          <h3 class="mb-1 fs-18 fw-semibold">Manajemen Modul</h3>
          <p class="text-secondary mb-0">
            Kelola modul kebutuhan modul yang digunakan.
          </p>
        </div>
         <BButton v-if="auth.hasPermission('modul.create')"
            variant="primary" @click="goToCreate()"
          >
            <i class="ri-add-fill"></i> Modul
          </BButton>
      </div>
    </div>

    <div class="card-body p-4">

      <div class="row mb-4">
        <div class="col-sm-12 col-md-12 col-lg-12 col-xl-12">
          <div class="d-flex flex-row justify-content-center gap-2 mb-2">
            <b-input-group size="sm" class="mb-2 mr-sm-2 mb-sm-0">
              <template #prepend>
                <b-input-group-text>
                  <i class="material-symbols-outlined fs-20">search</i>
                </b-input-group-text>
              </template>
              <b-form-input id="inline-form-input-search" v-model="table.searchTerm.value" placeholder="Cari modul" />
            </b-input-group>
          </div>
          <div>
            <!-- Loading -->
            <div v-if="table.loading.value" class="text-center py-5">
              <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Memuat data...</span>
              </div>
              <p class="text-secondary mt-2 mb-0">Memuat data modul...</p>
            </div>

            <!-- Table -->
            <div v-else class="table-responsive">
              <BTable
                  :items="table.items.value"
                  :fields="table.fields" selectable
                  responsive hover outlined striped show-empty
                  empty-text="Belum ada data modul"
                  class="align-middle mb-0"
                >
                <template #cell(id)="{ item }">
                  <span class="text-secondary">{{ item.id }}</span>
                </template>

                <template #cell(nama_modul)="{ item }">
                  <span class="fw-semibold">{{ item.nama_modul }}</span>
                </template>

                <template #cell(actions)="{ item }">
                  <div class="d-flex justify-content-center align-items-center gap-2">

                    <BButton
                        v-if="auth.hasPermission('modul.update')"
                        variant="outline-primary" @click="goToEdit(item)"
                    >
                      <i class="ri-ball-pen-fill" />
                    </BButton>


                    <span v-if="!auth.hasPermission('modul.update')" class="text-secondary">
                      -
                    </span>
                  </div>
                </template>
              </BTable>
            </div>

            <!-- Pagination -->
            <BasePagination
                :page="table.pagination.value.page"
                :per-page="table.pagination.value.perPage"
                :total="table.pagination.value.total"
                :limit="5"
                size="sm"
                class="mt-4"
                @update:page="changePagetable"
            />
          </div>
        </div>
      </div>

      <!-- Error -->
      <div v-if="errorMessage" class="alert alert-danger" role="alert">
        {{ errorMessage }}
        <button type="button" class="btn btn-sm btn-outline-danger ms-2" @click="loadModul">
          Coba lagi
        </button>
      </div>
    </div>

    <ModalHapus
        v-model:show="showDeleteModal"
        title="Hapus Modul"
        message="Apakah Anda yakin ingin menghapus modul berikut?"
        :item-name="selectedModul?.name ?? ''"
        :loading="deletingId !== null"
        @confirm="deleteModul"
    />
  </div>
</template>