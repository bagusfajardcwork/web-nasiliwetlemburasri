<script setup lang="ts">
import { computed, onMounted, reactive, ref } from "vue";
import { Service } from "@/services";
import { useAuthStore } from "@/stores/auth.store";
import ModalHapus from "@/components/Common/ModalHapus.vue";
import { useToast } from "vue-toastification";
import { toastSuccess, toastError } from "@/utils/toast";
import {
  getApiErrorMessage,
  getApiValidationErrors,
} from "@/utils/apiError";
import Multiselect from "vue-multiselect";
import "vue-multiselect/dist/vue-multiselect.css";

const toast = useToast();
const auth = useAuthStore();

// ========================================
// TIPE DATA API
// ========================================

interface KategoriNode {
  id: number;
  parent_id: number | null;
  nama_referensi: string;
  slug: string;
  urutan: number;
  icon: string | null;
  deskripsi: string | null;
  is_active: boolean;
  children: KategoriNode[];
}

interface KategoriTreeResponse {
  success: boolean;
  message: string;
  data: KategoriNode[];
}

// ========================================
// TIPE DATA FRONTEND
// ========================================

interface KategoriRow {
  id: number;
  parent_id: number | null;
  nama_referensi: string;
  slug: string;
  urutan: number;
  icon: string | null;
  deskripsi: string | null;
  is_active: boolean;
  level: number;
  jumlah_anak: number;
}

interface KategoriOption {
  id: number;
  label: string;
}

const loading = ref(false);
const errorMessage = ref("");

// Data tree
const tree = ref<KategoriNode[]>([]);
const items = ref<KategoriRow[]>([]);

// Reorder
const reorderingId = ref<number | null>(null);

// Modal form (tambah / ubah)
const showFormModal = ref(false);
const editingId = ref<number | null>(null);
const saving = ref(false);
const formErrorMessage = ref("");
const serverErrors = ref<Record<string, string>>({});

const form = reactive({
  nama_referensi: "",
  induk: null as KategoriOption | null,
  slug: "",
  urutan: "0",
  icon: "",
  deskripsi: "",
  is_active: true,
});

const errors = reactive({
  nama_referensi: "",
  induk: "",
  slug: "",
  urutan: "",
});

// Modal hapus
const showDeleteModal = ref(false);
const deletingId = ref<number | null>(null);
const selectedKategori = ref<KategoriRow | null>(null);

const table = {
  fields: [
    { key: "nama_referensi", label: "Nama Kategori" },
    { key: "slug", label: "Slug" },
    { key: "urutan", label: "Urutan", class: "text-center" },
    { key: "is_active", label: "Status", class: "text-center" },
    { key: "actions", label: "Aksi", class: "text-center" },
  ],
};

const judulModal = computed(() =>
  editingId.value ? "Ubah Kategori Produk" : "Tambah Kategori Produk",
);

// Opsi induk: semua kategori kecuali diri sendiri & keturunannya (saat ubah).
const indukOptions = computed<KategoriOption[]>(() => {
  const dikecualikan = new Set<number>();

  if (editingId.value !== null) {
    dikecualikan.add(editingId.value);

    const node = cariNode(tree.value, editingId.value);

    if (node) {
      kumpulkanKeturunan(node).forEach((id) => dikecualikan.add(id));
    }
  }

  return items.value
    .filter((row) => !dikecualikan.has(row.id))
    .map((row) => ({
      id: row.id,
      label: `${"\u00A0\u00A0".repeat(row.level - 1)}${row.level > 1 ? "└─ " : ""}${row.nama_referensi}`,
    }));
});

// ========================================
// HELPER TREE
// ========================================

function flattenTree(nodes: KategoriNode[], level = 1): KategoriRow[] {
  const hasil: KategoriRow[] = [];

  nodes.forEach((node) => {
    hasil.push({
      id: node.id,
      parent_id: node.parent_id,
      nama_referensi: node.nama_referensi,
      slug: node.slug,
      urutan: node.urutan,
      icon: node.icon,
      deskripsi: node.deskripsi,
      is_active: node.is_active,
      level,
      jumlah_anak: node.children?.length ?? 0,
    });

    hasil.push(...flattenTree(node.children ?? [], level + 1));
  });

  return hasil;
}

function cariNode(nodes: KategoriNode[], id: number): KategoriNode | null {
  for (const node of nodes) {
    if (node.id === id) return node;

    const hasil = cariNode(node.children ?? [], id);

    if (hasil) return hasil;
  }

  return null;
}

function kumpulkanKeturunan(node: KategoriNode): number[] {
  const ids: number[] = [];

  (node.children ?? []).forEach((anak) => {
    ids.push(anak.id, ...kumpulkanKeturunan(anak));
  });

  return ids;
}

// ========================================
// LOAD DATA
// ========================================

async function loadKategori() {
  loading.value = true;
  errorMessage.value = "";

  try {
    // all=1 → sertakan kategori non-aktif agar bisa dikelola.
    const response = await Service.get<KategoriTreeResponse>(
      "/referensi/kategori-produk",
      { params: { all: 1 } },
    );

    tree.value = response.data.data ?? [];
    items.value = flattenTree(tree.value, 1);
  } catch (error: unknown) {
    console.error("Gagal memuat kategori produk:", error);

    errorMessage.value = getApiErrorMessage(
      error,
      "Gagal memuat data kategori produk.",
    );
    toastError(toast, errorMessage.value);
  } finally {
    loading.value = false;
  }
}

// ========================================
// REORDER (NAIK / TURUN)
// ========================================

function getSiblings(row: KategoriRow): KategoriRow[] {
  return items.value.filter(
    (item) => (item.parent_id ?? null) === (row.parent_id ?? null),
  );
}

function bisaNaik(row: KategoriRow): boolean {
  return getSiblings(row).findIndex((item) => item.id === row.id) > 0;
}

function bisaTurun(row: KategoriRow): boolean {
  const siblings = getSiblings(row);
  const index = siblings.findIndex((item) => item.id === row.id);

  return index >= 0 && index < siblings.length - 1;
}

async function pindahUrutan(row: KategoriRow, arah: -1 | 1) {
  if (reorderingId.value !== null) return;

  const siblings = getSiblings(row);
  const index = siblings.findIndex((item) => item.id === row.id);
  const target = index + arah;

  if (index < 0 || target < 0 || target >= siblings.length) return;

  const urutanBaru = [...siblings];

  [urutanBaru[index], urutanBaru[target]] = [
    urutanBaru[target],
    urutanBaru[index],
  ];

  reorderingId.value = row.id;

  try {
    await Service.put("/referensi/kategori-produk/reorder", {
      items: urutanBaru.map((item, i) => ({
        id: item.id,
        parent_id: item.parent_id ?? null,
        urutan: i + 1,
      })),
    });

    await loadKategori();

    toastSuccess(toast, "Urutan kategori berhasil diperbarui.");
  } catch (error: unknown) {
    console.error("Gagal menyimpan urutan kategori:", error);
    toastError(
      toast,
      getApiErrorMessage(error, "Gagal menyimpan urutan kategori."),
    );
  } finally {
    reorderingId.value = null;
  }
}

// ========================================
// MODAL FORM
// ========================================

function resetErrors() {
  errors.nama_referensi = "";
  errors.induk = "";
  errors.slug = "";
  errors.urutan = "";
  serverErrors.value = {};
  formErrorMessage.value = "";
}

function bukaTambah() {
  editingId.value = null;

  form.nama_referensi = "";
  form.induk = null;
  form.slug = "";
  form.urutan = "0";
  form.icon = "";
  form.deskripsi = "";
  form.is_active = true;

  resetErrors();
  showFormModal.value = true;
}

function bukaUbah(row: KategoriRow) {
  editingId.value = row.id;

  form.nama_referensi = row.nama_referensi;
  form.slug = row.slug ?? "";
  form.urutan = String(row.urutan ?? 0);
  form.icon = row.icon ?? "";
  form.deskripsi = row.deskripsi ?? "";
  form.is_active = row.is_active;

  if (row.parent_id) {
    form.induk =
      indukOptions.value.find((item) => item.id === row.parent_id) ?? {
        id: row.parent_id,
        label: `Kategori #${row.parent_id}`,
      };
  } else {
    form.induk = null;
  }

  resetErrors();
  showFormModal.value = true;
}

function validateForm(): boolean {
  errors.nama_referensi = "";
  errors.urutan = "";

  let valid = true;

  if (!form.nama_referensi.trim()) {
    errors.nama_referensi = "Nama kategori wajib diisi.";
    valid = false;
  }

  if (form.urutan.trim() === "") {
    errors.urutan = "Urutan wajib diisi (boleh 0).";
    valid = false;
  } else if (Number.isNaN(Number(form.urutan)) || Number(form.urutan) < 0) {
    errors.urutan = "Urutan harus berupa angka minimal 0.";
    valid = false;
  }

  return valid;
}

async function simpanKategori() {
  resetErrors();

  if (!validateForm()) return;

  const payload = {
    nama_referensi: form.nama_referensi.trim(),
    parent_id: form.induk ? form.induk.id : null,
    slug: form.slug.trim() || null,
    urutan: Number(form.urutan) || 0,
    icon: form.icon.trim() || null,
    deskripsi: form.deskripsi.trim() || null,
    is_active: form.is_active,
  };

  saving.value = true;

  try {
    if (editingId.value !== null) {
      await Service.put(`/referensi/kategori-produk/${editingId.value}`, payload);

      toastSuccess(toast, "Kategori produk berhasil diperbarui.");
    } else {
      await Service.post("/referensi/kategori-produk", payload);

      toastSuccess(toast, "Kategori produk berhasil ditambahkan.");
    }

    showFormModal.value = false;

    await loadKategori();
  } catch (error: unknown) {
    console.error("Gagal menyimpan kategori produk:", error);

    const validasi = getApiValidationErrors(error);

    if (Object.keys(validasi).length > 0) {
      serverErrors.value = validasi;

      if (validasi.nama_referensi) {
        errors.nama_referensi = validasi.nama_referensi;
      }
      if (validasi.parent_id) errors.induk = validasi.parent_id;
      if (validasi.slug) errors.slug = validasi.slug;
      if (validasi.urutan) errors.urutan = validasi.urutan;
    }

    formErrorMessage.value = getApiErrorMessage(
      error,
      editingId.value !== null
        ? "Gagal memperbarui kategori produk."
        : "Gagal menambahkan kategori produk.",
    );

    toastError(toast, formErrorMessage.value);
  } finally {
    saving.value = false;
  }
}

// ========================================
// HAPUS
// ========================================

function bukaHapus(row: KategoriRow) {
  selectedKategori.value = row;
  showDeleteModal.value = true;
}

async function hapusKategori() {
  const kategori = selectedKategori.value;

  if (!kategori) return;

  deletingId.value = kategori.id;

  try {
    await Service.delete(`/referensi/kategori-produk/${kategori.id}`);

    await loadKategori();

    toastSuccess(toast, "Kategori produk berhasil dihapus.");
    showDeleteModal.value = false;
    selectedKategori.value = null;
  } catch (error: unknown) {
    console.error("Gagal menghapus kategori produk:", error);

    toastError(
      toast,
      getApiErrorMessage(error, "Gagal menghapus kategori produk."),
    );

    // Pesan 422 (masih ada sub-kategori / dipakai produk) cukup ditampilkan via toast.
    showDeleteModal.value = false;
  } finally {
    deletingId.value = null;
  }
}

// ========================================
// LIFECYCLE
// ========================================

onMounted(() => {
  loadKategori();
});
</script>

<template>
  <div class="card border-0 rounded-3 bg-white">
    <!-- Header -->
    <div
        class="card-header bg-white border-bottom d-flex flex-wrap align-items-center justify-content-between gap-3 p-4"
    >
      <div>
        <h3 class="mb-1 fs-18 fw-semibold">Manajemen Kategori Produk</h3>
        <p class="text-secondary mb-0">
          Kelola kategori dan sub-kategori produk beserta urutannya.
        </p>
      </div>

      <BButton
          v-if="auth.hasPermission('produk.create')"
          variant="primary"
          @click="bukaTambah()"
      >
        <i class="ri-add-fill me-1"></i> Tambah Kategori
      </BButton>
    </div>

    <div class="card-body p-4">
      <!-- Loading -->
      <div v-if="loading" class="text-center py-5">
        <div class="spinner-border text-primary" role="status">
          <span class="visually-hidden">Memuat data...</span>
        </div>
        <p class="text-secondary mt-2 mb-0">Memuat data kategori produk...</p>
      </div>

      <!-- Table -->
      <div v-else class="table-responsive">
        <BTable
            :items="items"
            :fields="table.fields"
            responsive
            hover
            outlined
            striped
            show-empty
            empty-text="Belum ada kategori produk"
            class="align-middle mb-0"
        >
          <template #cell(nama_referensi)="{ item }">
            <div
                class="d-flex align-items-center gap-2"
                :style="{ paddingLeft: 12 + (item.level - 1) * 22 + 'px' }"
            >
              <span
                  v-if="item.icon"
                  class="material-symbols-outlined fs-18 text-primary"
              >
                {{ item.icon }}
              </span>

              <div>
                <span class="fw-semibold">{{ item.nama_referensi }}</span>
                <span
                    v-if="item.jumlah_anak > 0"
                    class="badge bg-light text-secondary ms-1"
                    title="Jumlah sub-kategori"
                >
                  {{ item.jumlah_anak }}
                </span>
                <div v-if="item.deskripsi" class="small text-secondary">
                  {{ item.deskripsi }}
                </div>
              </div>
            </div>
          </template>

          <template #cell(slug)="{ item }">
            <code class="small">{{ item.slug }}</code>
          </template>

          <template #cell(urutan)="{ item }">
            <span class="text-secondary">{{ item.urutan }}</span>
          </template>

          <template #cell(is_active)="{ item }">
            <span
                class="badge"
                :class="item.is_active ? 'bg-success' : 'bg-secondary'"
            >
              {{ item.is_active ? "Aktif" : "Nonaktif" }}
            </span>
          </template>

          <template #cell(actions)="{ item }">
            <div class="d-flex justify-content-center align-items-center gap-2">
              <BButton
                  v-if="auth.hasPermission('produk.update')"
                  variant="outline-secondary"
                  size="sm"
                  title="Naikkan urutan"
                  :disabled="!bisaNaik(item) || reorderingId !== null"
                  @click="pindahUrutan(item, -1)"
              >
                <i class="ri-arrow-up-s-line"></i>
              </BButton>

              <BButton
                  v-if="auth.hasPermission('produk.update')"
                  variant="outline-secondary"
                  size="sm"
                  title="Turunkan urutan"
                  :disabled="!bisaTurun(item) || reorderingId !== null"
                  @click="pindahUrutan(item, 1)"
              >
                <i class="ri-arrow-down-s-line"></i>
              </BButton>

              <BButton
                  v-if="auth.hasPermission('produk.update')"
                  variant="outline-primary"
                  size="sm"
                  title="Ubah kategori"
                  @click="bukaUbah(item)"
              >
                <i class="ri-ball-pen-fill"></i>
              </BButton>

              <BButton
                  v-if="auth.hasPermission('produk.delete')"
                  variant="outline-danger"
                  size="sm"
                  title="Hapus kategori"
                  @click="bukaHapus(item)"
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

      <!-- Error -->
      <div v-if="errorMessage" class="alert alert-danger mt-3" role="alert">
        {{ errorMessage }}
        <button
            type="button"
            class="btn btn-sm btn-outline-danger ms-2"
            @click="loadKategori"
        >
          Coba lagi
        </button>
      </div>
    </div>

    <!-- Modal form tambah / ubah -->
    <BModal
        v-model="showFormModal"
        :title="judulModal"
        centered
        no-close-on-backdrop
        no-close-on-esc
    >
      <div v-if="formErrorMessage" class="alert alert-danger" role="alert">
        {{ formErrorMessage }}
      </div>

      <form @submit.prevent="simpanKategori" novalidate>
        <!-- Nama -->
        <div class="mb-3">
          <label for="nama_referensi" class="form-label">
            Nama Kategori <span class="text-danger">*</span>
          </label>

          <BFormInput
              id="nama_referensi"
              v-model="form.nama_referensi"
              placeholder="Contoh: Makanan Berat"
              :disabled="saving"
              :state="errors.nama_referensi ? false : null"
          />

          <div v-if="errors.nama_referensi" class="text-danger small mt-1">
            {{ errors.nama_referensi }}
          </div>
        </div>

        <!-- Induk -->
        <div class="mb-3">
          <label for="induk" class="form-label">Kategori Induk</label>

          <Multiselect
              id="induk"
              v-model="form.induk"
              :options="indukOptions"
              label="label"
              track-by="id"
              placeholder="Tanpa induk (kategori utama)"
              :allow-empty="true"
              :show-labels="false"
              :disabled="saving"
          />

          <div class="form-text">
            Kosongkan bila kategori ini berada di level teratas.
          </div>

          <div v-if="errors.induk" class="text-danger small mt-1">
            {{ errors.induk }}
          </div>
        </div>

        <div class="row g-3">
          <!-- Slug -->
          <div class="col-md-6">
            <label for="slug" class="form-label">Slug</label>

            <BFormInput
                id="slug"
                v-model="form.slug"
                placeholder="Otomatis dari nama"
                :disabled="saving"
                :state="errors.slug ? false : null"
            />

            <div v-if="errors.slug" class="text-danger small mt-1">
              {{ errors.slug }}
            </div>
          </div>

          <!-- Urutan -->
          <div class="col-md-6">
            <label for="urutan" class="form-label">Urutan</label>

            <BFormInput
                id="urutan"
                v-model="form.urutan"
                type="number"
                min="0"
                step="1"
                :disabled="saving"
                :state="errors.urutan ? false : null"
            />

            <div v-if="errors.urutan" class="text-danger small mt-1">
              {{ errors.urutan }}
            </div>
          </div>

          <!-- Icon -->
          <div class="col-md-6">
            <label for="icon" class="form-label">Icon (Material Symbols)</label>

            <BFormInput
                id="icon"
                v-model="form.icon"
                placeholder="Contoh: restaurant"
                :disabled="saving"
            />
          </div>

          <!-- Deskripsi -->
          <div class="col-md-6">
            <label for="deskripsi" class="form-label">Deskripsi</label>

            <BFormInput
                id="deskripsi"
                v-model="form.deskripsi"
                placeholder="Opsional"
                :disabled="saving"
            />
          </div>
        </div>

        <!-- is_active -->
        <div class="mt-3">
          <BFormCheckbox
              v-model="form.is_active"
              switch
              :disabled="saving"
          >
            Aktif
          </BFormCheckbox>
        </div>
      </form>

      <template #footer>
        <BButton
            variant="dark"
            :disabled="saving"
            @click="showFormModal = false"
        >
          Batal
        </BButton>

        <BButton
            variant="primary"
            :disabled="saving"
            @click="simpanKategori"
        >
          <span
              v-if="saving"
              class="spinner-border spinner-border-sm me-2"
              role="status"
          ></span>

          <i v-else class="ri-save-line me-1"></i>

          {{ saving ? "Menyimpan..." : "Simpan" }}
        </BButton>
      </template>
    </BModal>

    <ModalHapus
        v-model:show="showDeleteModal"
        title="Hapus Kategori Produk"
        message="Apakah Anda yakin ingin menghapus kategori produk berikut?"
        :item-name="selectedKategori?.nama_referensi ?? ''"
        :loading="deletingId !== null"
        @confirm="hapusKategori"
    />
  </div>
</template>
