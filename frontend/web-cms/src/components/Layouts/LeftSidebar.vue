<template>
  <div class="sidebar-area">
    <div class="logo position-relative">
      <RouterLink
          to="/dashboard"
          class="d-block text-decoration-none position-relative"
      >
        <img src="@/assets/images/logo-icon.png" alt="logo-icon" />
        <span class="logo-text fw-bold text-dark">CMS Admin</span>
      </RouterLink>

      <button
          class="sidebar-burger-menu bg-transparent p-0 border-0 opacity-0 z-n1 position-absolute top-50 end-0 translate-middle-y"
          id="sidebar-burger-menu"
          @click="stateStoreInstance.onChange"
      >
        <i data-feather="x"></i>
      </button>
    </div>

    <div class="layout-menu menu-vertical menu hover-scroll-bar">
      <ul class="menu-inner">
        <li class="menu-title small text-uppercase">
          <span class="menu-title-text">DASHBOARD</span>
        </li>

        <li class="menu-item">
          <RouterLink to="/dashboard" class="menu-link">
            <span class="material-symbols-outlined menu-icon">
              dashboard
            </span>
            <span class="title">Beranda</span>
          </RouterLink>
        </li>

        <li class="menu-title small text-uppercase">
          <span class="menu-title-text">MANAJEMEN CMS</span>
        </li>

        <li v-if="auth.hasPermission('referensi.read')" class="menu-item">
          <RouterLink to="/referensi" class="menu-link">
            <span class="material-symbols-outlined menu-icon">dictionary</span>
            <span class="title">Referensi</span>
          </RouterLink>
        </li>

        <li v-if="auth.hasPermission('users.read')" class="menu-item">
          <RouterLink to="/users" class="menu-link">
            <span class="material-symbols-outlined menu-icon">group</span>
            <span class="title">Pengguna</span>
          </RouterLink>
        </li>

        <li v-if="auth.hasPermission('roles.read')" class="menu-item">
          <RouterLink to="/roles" class="menu-link">
            <span class="material-symbols-outlined menu-icon">
              admin_panel_settings
            </span>
            <span class="title">Roles</span>
          </RouterLink>
        </li>

        <li v-if="auth.hasPermission('permissions.read')" class="menu-item" >
          <RouterLink to="/permissions" class="menu-link">
            <span class="material-symbols-outlined menu-icon">
              verified_user
            </span>
            <span class="title">Permissions</span>
          </RouterLink>
        </li>

        <li v-if="auth.hasPermission('modul.read')" class="menu-item">
          <RouterLink to="/modul" class="menu-link">
            <span class="material-symbols-outlined menu-icon">view_apps</span>
            <span class="title">Modul</span>
          </RouterLink>
        </li>

        <!-- Produk (menu + sub-menu) -->
        <li
            v-if="auth.hasPermission('produk.read')"
            class="menu-item"
            :class="{ open: isOpen('produk') }"
        >
          <a
              href="javascript:void(0);"
              class="menu-link menu-toggle"
              @click="toggleMenu('produk')"
          >
            <span class="material-symbols-outlined menu-icon">
              restaurant_menu
            </span>
            <span class="title">Produk</span>
          </a>

          <ul class="menu-sub" v-show="isOpen('produk')">
            <li class="menu-item">
              <RouterLink to="/produk" class="menu-link">
                Daftar Produk
              </RouterLink>
            </li>
            <li class="menu-item">
              <RouterLink to="/produk/kategori" class="menu-link">
                Kategori Produk
              </RouterLink>
            </li>
          </ul>
        </li>

        <li class="menu-title small text-uppercase">
          <span class="menu-title-text">AKUN</span>
        </li>

        <li class="menu-item">
          <a href="#" class="menu-link" @click.prevent="handleLogout">
            <span class="material-symbols-outlined menu-icon">logout</span>
            <span class="title">Logout</span>
          </a>
        </li>
      </ul>
    </div>
  </div>
</template>

<script setup lang="ts">
import { onMounted, ref, watch } from "vue";
import { useRoute, useRouter } from "vue-router";
import feather from "feather-icons";
import stateStore from "../../utils/store";
import { useAuthStore } from "../../stores/auth.store";

const router = useRouter();
const route = useRoute();
const auth = useAuthStore();
const stateStoreInstance = stateStore;

// Sub-menu yang sedang terbuka (mengikuti pola LeftSidebarBackup Trezo).
const openMenu = ref<string | null>(null);

function toggleMenu(menu: string) {
  openMenu.value = openMenu.value === menu ? null : menu;
}

function isOpen(menu: string) {
  return openMenu.value === menu;
}

// Buka submenu Produk otomatis saat berada di halaman /produk* (termasuk setelah refresh).
watch(
  () => route.path,
  (path) => {
    if (path.startsWith("/produk")) {
      openMenu.value = "produk";
    }
  },
  { immediate: true }
);

async function handleLogout() {
  await auth.logout();
  router.replace("/authentication/login");
}

onMounted(() => {
  feather.replace();
});
</script>