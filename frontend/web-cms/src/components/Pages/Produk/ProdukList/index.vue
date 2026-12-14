<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from "vue";
import { useRouter } from "vue-router";
import { Service } from "@/services";
import { useAuthStore } from "@/stores/auth.store";
import BasePagination from "@/components/Common/BasePagination.vue";
import ModalHapus from "@/components/Common/ModalHapus.vue";
import { useToast } from "vue-toastification";
import { toastSuccess, toastError } from "@/utils/toast";
import { formatRupiah } from "@/utils/formatCurrency";
import { getApiErrorMessage } from "@/utils/apiError";
import Multiselect from "vue-multiselect";
import "vue-multiselect/dist/vue-multiselect.css";

const toast = useToast();

// ========================================
// TIPE DATA API
// ========================================

interface ApiKategoriRingkas {
  id: number;
  nama_referensi: string;
}

interface ApiProduk {
  id: number;
  nama_produk: string;
  sku: string;
  kategori_id: number;
  kategori: ApiKategoriRingkas | null;
  harga: string;
  harga_coret: string | null;
  stok: number;
  total_stok: number;
  status: string;
  is_rekomendasi: boolean;
  gambar_utama_url: string | null;
}

interface ApiPagination {
  currentPage: number;
  perPage: number;
  total: number;
  totalPages: number;
}

interface ProdukListResponse {
  success: boolean;
  message: string;
  data: ApiProduk[];
  pagination: ApiPagination;
}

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

// ========================================
// TIPE DATA FRONTEND
// ========================================

interface Produk {
  id: number;
  nama_produk: string;
  sku: string;
  kategori_nama: string;
  harga: string;
  harga_coret: string | null;
  total_stok: number;
  status: string;
  gambar_url: string | null;
  is_rekomendasi: boolean;
}

interface KategoriOption {
  id: number;
  label: string;
}

interface Pagination {
  page: number;
  perPage: number;
  total: number;
  totalPages: number;
}

const router = useRouter();
const auth = useAuthStore();

const errorMessage = ref("");
const deletingId = ref<number | null>(null);
const selectedProduk = ref<Produk | null>(null);
const showDeleteModal = ref(false);

// Filter
const kategoriFilter = ref<KategoriOption | null>(null);
const statusFilter = ref("");
const kategoriOptions = ref<KategoriOption[]>([]);
const loadingKategori = ref(false);

const statusOptions = [
  { value: "", text: "Semua status" },
  { value: "aktif", text: "Aktif" },
  { value: "draft", text: "Draft" },
  { value: "nonaktif", text: "Nonaktif" },
];

const table = {
  fields: [
    { key: "gambar", label: "Gambar", class: "text-center" },
    { key: "nama_produk", label: "Produk" },
    { key: "kategori_nama", label: "Kategori" },
    { key: "harga", label: "Harga", class: "text-end" },
    { key: "total_stok", label: "Stok", class: "text-center" },
    { key: "status", label: "Status", class: "text-center" },
    { key: "actions", label: "Aksi", class: "text-center" },
  ],
  items: ref<Produk[]>([]),
  pagination: ref<Pagination>({
    page: 1,
    perPage: 10,
    total: 0,
    totalPages: 0,
  }),
  searchTerm: ref(""),
  loading: ref(false),
};

const adaFilter = computed(() => {
  return (
    table.searchTerm.value.trim() !== "" ||
    kategoriFilter.value !== null ||
    statusFilter.value !== ""
  );
});

// ========================================
// LOAD DATA
// ========================================

async function loadProduk() {
  table.loading.value = true;
  errorMessage.value = "";

  try {
    const response = await Service.get<ProdukListResponse>("/produk", {
      params: {
        page: table.pagination.value.page,
        perPage: table.pagination.value.perPage,
        search: table.searchTerm.value.trim(),
        kategori_id: kategoriFilter.value?.id ?? undefined,
        status: statusFilter.value || undefined,
      },
    });

    const result = response.data;

    table.items.value = (result.data ?? []).map(mapApiProduk);

    table.pagination.value = {
      page: result.pagination.currentPage,
      perPage: result.pagination.perPage,
      total: result.pagination.total,
      totalPages: result.pagination.totalPages,
    };
  } catch (error: unknown) {
    console.error("Gagal memuat produk:", error);

    errorMessage.value = getApiErrorMessage(
      error,
      "Gagal memuat data produk.",
    );
    toastError(toast, errorMessage.value);
  } finally {
    table.loading.value = false;
  }
}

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

function mapApiProduk(apiProduk: ApiProduk): Produk {
  return {
    id: apiProduk.id,
    nama_produk: apiProduk.nama_produk,
    sku: apiProduk.sku,
    kategori_nama: apiProduk.kategori?.nama_referensi ?? "-",
    harga: apiProduk.harga,
    harga_coret: apiProduk.harga_coret,
    total_stok: apiProduk.total_stok ?? 0,
    status: apiProduk.status,
    gambar_url: apiProduk.gambar_utama_url,
    is_rekomendasi: apiProduk.is_rekomendasi,
  };
}

// ========================================
// PAGINATION & FILTER
// ========================================

function changePage(page: number) {
  if (
    page < 1 ||
    page > table.pagination.value.totalPages ||
    page === table.pagination.value.page
  ) {
    return;
  }

  table.pagination.value.page = page;
  loadProduk();
}

function reloadDariHalamanPertama() {
  table.pagination.value.page = 1;
  loadProduk();
}

function resetFilter() {
  table.searchTerm.value = "";
  kategoriFilter.value = null;
  statusFilter.value = "";
}

// ========================================
// AKSI
// ========================================

function goToCreate() {
  router.push("/produk/add-produk");
}

function goToEdit(produk: Produk) {
  router.push(`/produk/edit-produk/${produk.id}`);
}

function openDeleteModal(produk: Produk) {
  selectedProduk.value = produk;
  showDeleteModal.value = true;
}

async function deleteProduk() {
  const produk = selectedProduk.value;

  if (!produk) return;

  deletingId.value = produk.id;

  try {
    await Service.delete(`/produk/${produk.id}`);

    if (table.items.value.length === 1 && table.pagination.value.page > 1) {
      table.pagination.value.page -= 1;
    }

    await loadProduk();

    toastSuccess(toast, "Produk berhasil dihapus.");
    showDeleteModal.value = false;
    selectedProduk.value = null;
  } catch (error: unknown) {
    console.error("Gagal menghapus produk:", error);
    toastError(toast, getApiErrorMessage(error, "Gagal menghapus produk."));
  } finally {
    deletingId.value = null;
  }
}

// ========================================
// TAMPILAN
// ========================================

function statusLabel(status: string): string {
  if (status === "aktif") return "Aktif";
  if (status === "nonaktif") return "Nonaktif";
  return "Draft";
}

function statusClass(status: string): string {
  if (status === "aktif") return "bg-success";
  if (status === "nonaktif") return "bg-warning text-dark";
  return "bg-secondary";
}

// ========================================
// WATCHER & LIFECYCLE
// ========================================

let searchTimeout: ReturnType<typeof setTimeout> | undefined;

watch(table.searchTerm, () => {
  if (searchTimeout) clearTimeout(searchTimeout);

  searchTimeout = setTimeout(() => {
    reloadDariHalamanPertama();
  }, 350);
});

watch(kategoriFilter, () => {
  reloadDariHalamanPertama();
});

watch(statusFilter, () => {
  reloadDariHalamanPertama();
});

onMounted(() => {
  loadProduk();
  loadKategoriOptions();
});

onBeforeUnmount(() => {
  if (searchTimeout) clearTimeout(searchTimeout);
});
</script>

<template>
  <div class="card border-0 rounded-3 bg-white">
    <!-- Header -->
    <div
        class="card-header bg-white border-bottom d-flex flex-wrap align-items-center justify-content-between gap-3 p-4"
    >
      <div>
        <h3 class="mb-1 fs-18 fw-semibold">Manajemen Produk</h3>
        <p class="text-secondary mb-0">
          Kelola produk, kategori, harga, stok, dan status produk.
        </p>
      </div>

      <BButton
          v-if="auth.hasPermission('produk.create')"
          variant="primary"
          @click="goToCreate()"
      >
        <i class="ri-add-fill me-1"></i> Tambah Produk
      </BButton>
    </div>

    <div class="card-body p-4">
      <!-- Filter -->
      <div class="row g-3 mb-4 align-items-center">
        <div class="col-12 col-lg-5">
          <b-input-group size="sm">
            <template #prepend>
              <b-input-group-text>
                <i class="material-symbols-outlined fs-20">search</i>
              </b-input-group-text>
            </template>
            <b-form-input
                v-model="table.searchTerm.value"
                placeholder="Cari nama produk atau SKU"
            />
          </b-input-group>
        </div>

        <div class="col-12 col-md-6 col-lg-3">
          <Multiselect
              v-model="kategoriFilter"
              :options="kategoriOptions"
              :loading="loadingKategori"
              label="label"
              track-by="id"
              placeholder="Semua kategori"
              :allow-empty="true"
              :show-labels="false"
              :disabled="table.loading.value"
          />
        </div>

        <div class="col-12 col-md-6 col-lg-2">
          <BFormSelect
              v-model="statusFilter"
              :options="statusOptions"
              aria-label="Filter status produk"
          />
        </div>

        <div class="col-12 col-lg-2">
          <BButton
              variant="outline-secondary"
              class="w-100"
              :disabled="!adaFilter || table.loading.value"
              @click="resetFilter"
          >
            <i class="ri-refresh-line me-1"></i> Reset
          </BButton>
        </div>
      </div>

      <div>
        <!-- Loading -->
        <div v-if="table.loading.value" class="text-center py-5">
          <div class="spinner-border text-primary" role="status">
            <span class="visually-hidden">Memuat data...</span>
          </div>
          <p class="text-secondary mt-2 mb-0">Memuat data produk...</p>
        </div>

        <!-- Table -->
        <div v-else class="table-responsive">
          <BTable
              :items="table.items.value"
              :fields="table.fields"
              responsive
              hover
              outlined
              striped
              show-empty
              empty-text="Belum ada data produk"
              class="align-middle mb-0"
          >
            <template #cell(gambar)="{ item }">
              <img
                  v-if="item.gambar_url"
                  :src="item.gambar_url"
                  :alt="item.nama_produk"
                  class="rounded"
                  style="width: 48px; height: 48px; object-fit: cover"
              />
              <span v-else class="text-secondary">-</span>
            </template>

            <template #cell(nama_produk)="{ item }">
              <div class="fw-semibold">
                {{ item.nama_produk }}
                <i
                    v-if="item.is_rekomendasi"
                    class="ri-star-fill text-warning ms-1"
                    title="Produk rekomendasi"
                ></i>
              </div>
              <div class="small text-secondary">{{ item.sku }}</div>
            </template>

            <template #cell(harga)="{ item }">
              <span class="fw-semibold">{{ formatRupiah(item.harga) }}</span>
              <div
                  v-if="item.harga_coret"
                  class="small text-secondary text-decoration-line-through"
              >
                {{ formatRupiah(item.harga_coret) }}
              </div>
            </template>

            <template #cell(total_stok)="{ item }">
              <span
                  class="badge"
                  :class="item.total_stok > 0 ? 'bg-light text-dark' : 'bg-danger'"
              >
                {{ item.total_stok }}
              </span>
            </template>

            <template #cell(status)="{ item }">
              <span class="badge" :class="statusClass(item.status)">
                {{ statusLabel(item.status) }}
              </span>
            </template>

            <template #cell(actions)="{ item }">
              <div class="d-flex justify-content-center align-items-center gap-2">
                <BButton
                    v-if="auth.hasPermission('produk.update')"
                    variant="outline-primary"
                    size="sm"
                    title="Ubah produk"
                    @click="goToEdit(item)"
                >
                  <i class="ri-ball-pen-fill"></i>
                </BButton>

                <BButton
                    v-if="auth.hasPermission('produk.delete')"
                    variant="outline-danger"
                    size="sm"
                    title="Hapus produk"
                    @click="openDeleteModal(item)"
                >
                  <i class="ri-delete-bin-line"></i>
                </BButton>

                <span
                    v-if="
                      !auth.hasPermission('produk.update') &&
                      !auth.hasPermission('produk.delete')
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
            :page="table.pagination.value.page"
            :per-page="table.pagination.value.perPage"
            :total="table.pagination.value.total"
            :limit="5"
            size="sm"
            class="mt-4"
            @update:page="changePage"
        />
      </div>

      <!-- Error -->
      <div v-if="errorMessage" class="alert alert-danger mt-3" role="alert">
        {{ errorMessage }}
        <button
            type="button"
            class="btn btn-sm btn-outline-danger ms-2"
            @click="loadProduk"
        >
          Coba lagi
        </button>
      </div>
    </div>

    <ModalHapus
        v-model:show="showDeleteModal"
        title="Hapus Produk"
        message="Apakah Anda yakin ingin menghapus produk berikut? Gambar produk juga akan dihapus."
        :item-name="selectedProduk?.nama_produk ?? ''"
        :loading="deletingId !== null"
        @confirm="deleteProduk"
    />
  </div>
</template>
