<template>
  <div class="main-content-container overflow-hidden">
    
<!-- Welcome Card -->
<div class="card border-0 rounded-3 mb-4 overflow-hidden welcome-card">
  <div class="card-body p-4 p-lg-5">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-4">
      <!-- Welcome Information -->
      <div class="flex-grow-1">
        <span class="badge bg-primary bg-opacity-10 text-primary px-3 py-2 mb-3">
          CMS ADMINISTRATION
        </span>

        <h3 class="mb-2">
          Selamat datang,
          <span class="text-primary">
            {{ auth.user?.name || "Pengguna" }}
          </span>
          👋
        </h3>

        <p class="text-secondary mb-3">
          Senang melihat Anda kembali. Kelola konten website dan
          administrasi CMS melalui dashboard ini.
        </p>

        <div class="d-flex align-items-center flex-wrap gap-2">
          <span class="text-secondary fs-12">
            Role Anda:
          </span>

          <span
            v-for="role in auth.roles"
            :key="role.id"
            class="badge bg-primary bg-opacity-10 text-primary px-3 py-2"
          >
            {{ role.name }}
          </span>

          <span
            v-if="!auth.roles.length"
            class="badge bg-secondary bg-opacity-10 text-secondary px-3 py-2"
          >
            Pengguna
          </span>
        </div>
      </div>

      <!-- Illustration -->
      <div class="welcome-illustration d-none d-md-flex">
        <div class="welcome-icon-wrapper">
          <i class="material-symbols-outlined">
            space_dashboard
          </i>
        </div>
      </div>
    </div>
  </div>
</div>


    <!-- Statistics Overview -->
    <div class="card bg-white border-0 rounded-3 mb-4">
      <div class="card-body p-4 pb-0">
        <div class="mb-3 mb-lg-4">
          <h3 class="mb-0">CMS Overview</h3>
        </div>

        <div class="row">
          <!-- Total Users -->
          <div class="col-xxl-6 col-xl-6 col-sm-6">
            <div
              class="card bg-primary bg-opacity-10 border-primary border-opacity-10 rounded-3 mb-4 stats-box style-three"
            >
              <div class="card-body p-4">
                <div class="d-flex align-items-center mb-3">
                  <div class="flex-shrink-0">
                    <i class="material-symbols-outlined fs-40 text-primary">
                      group
                    </i>
                  </div>

                  <div class="flex-grow-1 ms-2">
                    <span>Total Pengguna</span>
                    <h3 class="fs-20 mt-1 mb-0">
                      {{ statistics.totalUsers }}
                    </h3>
                  </div>
                </div>

                <div
                  class="d-flex justify-content-between flex-wrap gap-2 align-items-center"
                >
                  <span class="fs-12">Seluruh akun CMS</span>
                  <span class="count up fw-medium ms-0">
                    Pengguna
                  </span>
                </div>
              </div>
            </div>
          </div>

          <!-- Active Users -->
          <div class="col-xxl-6 col-xl-6 col-sm-6">
            <div
              class="card bg-success bg-opacity-10 border-success border-opacity-10 rounded-3 mb-4 stats-box style-three"
            >
              <div class="card-body p-4">
                <div class="d-flex align-items-center mb-3">
                  <div class="flex-shrink-0">
                    <i class="material-symbols-outlined fs-40 text-success">
                      person_check
                    </i>
                  </div>

                  <div class="flex-grow-1 ms-2">
                    <span>Pengguna Aktif</span>
                    <h3 class="fs-20 mt-1 mb-0">
                      {{ statistics.activeUsers }}
                    </h3>
                  </div>
                </div>

                <div
                  class="d-flex justify-content-between flex-wrap gap-2 align-items-center"
                >
                  <span class="fs-12">Akun berstatus aktif</span>
                  <span class="count up fw-medium ms-0">
                    Aktif
                  </span>
                </div>
              </div>
            </div>
          </div>

          <!-- Total Roles -->
          <div class="col-xxl-6 col-xl-6 col-sm-6">
            <div
              class="card bg-warning bg-opacity-10 border-warning border-opacity-10 rounded-3 mb-4 stats-box style-three"
            >
              <div class="card-body p-4">
                <div class="d-flex align-items-center mb-3">
                  <div class="flex-shrink-0">
                    <i class="material-symbols-outlined fs-40 text-warning">
                      admin_panel_settings
                    </i>
                  </div>

                  <div class="flex-grow-1 ms-2">
                    <span>Total Roles</span>
                    <h3 class="fs-20 mt-1 mb-0">
                      {{ statistics.totalRoles }}
                    </h3>
                  </div>
                </div>

                <div
                  class="d-flex justify-content-between flex-wrap gap-2 align-items-center"
                >
                  <span class="fs-12">Role yang tersedia</span>
                  <span class="count up fw-medium ms-0">
                    Roles
                  </span>
                </div>
              </div>
            </div>
          </div>

          <!-- Total Permissions -->
          <div class="col-xxl-6 col-xl-6 col-sm-6">
            <div
              class="card bg-primary-div bg-opacity-10 border-primary-div border-opacity-10 rounded-3 mb-4 stats-box style-three"
            >
              <div class="card-body p-4">
                <div class="d-flex align-items-center mb-3">
                  <div class="flex-shrink-0">
                    <i class="material-symbols-outlined fs-40 text-primary-div">
                      verified_user
                    </i>
                  </div>

                  <div class="flex-grow-1 ms-2">
                    <span>Total Permissions</span>
                    <h3 class="fs-20 mt-1 mb-0">
                      {{ statistics.totalPermissions }}
                    </h3>
                  </div>
                </div>

                <div
                  class="d-flex justify-content-between flex-wrap gap-2 align-items-center"
                >
                  <span class="fs-12">Hak akses tersedia</span>
                  <span class="count up fw-medium ms-0">
                    Permissions
                  </span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
    
    <!-- Main Menu Overview -->
    <div class="card bg-white border-0 rounded-3 mb-4">
      <div class="card-body p-4">
        <div class="mb-3 mb-lg-4">
          <h3 class="mb-1">Menu Utama</h3>
          <p class="text-secondary mb-0">
            Akses cepat untuk mengelola CMS.
          </p>
        </div>

        <div class="row">
          <!-- Users -->
          <div
            v-if="auth.hasPermission('users.read')"
            class="col-xxl-4 col-xl-6 col-sm-6"
          >
            <div
              class="card bg-primary bg-opacity-10 border-primary border-opacity-10 rounded-3 mb-4 stats-box style-three h-100"
            >
              <div class="card-body p-4">
                <div class="d-flex align-items-center mb-3">
                  <div class="flex-shrink-0">
                    <i class="material-symbols-outlined fs-40 text-primary">
                      group
                    </i>
                  </div>

                  <div class="flex-grow-1 ms-2">
                    <span>Manajemen Pengguna</span>
                    <h3 class="fs-20 mt-1 mb-0">Pengguna</h3>
                  </div>
                </div>

                <div
                  class="d-flex justify-content-between flex-wrap gap-2 align-items-center"
                >
                  <span class="fs-12">Kelola akun pengguna CMS</span>

                  <RouterLink
                    to="/users/users-list"
                    class="btn btn-primary btn-sm"
                  >
                    Buka Menu
                  </RouterLink>
                </div>
              </div>
            </div>
          </div>

          <!-- Roles -->
          <div
            v-if="auth.hasPermission('roles.read')"
            class="col-xxl-4 col-xl-6 col-sm-6"
          >
            <div
              class="card bg-success bg-opacity-10 border-success border-opacity-10 rounded-3 mb-4 stats-box style-three h-100"
            >
              <div class="card-body p-4">
                <div class="d-flex align-items-center mb-3">
                  <div class="flex-shrink-0">
                    <i
                      class="material-symbols-outlined fs-40 text-success"
                    >
                      admin_panel_settings
                    </i>
                  </div>

                  <div class="flex-grow-1 ms-2">
                    <span>Manajemen Hak Akses</span>
                    <h3 class="fs-20 mt-1 mb-0">Roles</h3>
                  </div>
                </div>

                <div
                  class="d-flex justify-content-between flex-wrap gap-2 align-items-center"
                >
                  <span class="fs-12">Atur role dan hak akses</span>

                  <RouterLink
                    to="/roles"
                    class="btn btn-success btn-sm"
                  >
                    Buka Menu
                  </RouterLink>
                </div>
              </div>
            </div>
          </div>

          <!-- Permissions -->
          <div
            v-if="auth.hasPermission('permissions.read')"
            class="col-xxl-4 col-xl-6 col-sm-6"
          >
            <div
              class="card bg-warning bg-opacity-10 border-warning border-opacity-10 rounded-3 mb-4 stats-box style-three h-100"
            >
              <div class="card-body p-4">
                <div class="d-flex align-items-center mb-3">
                  <div class="flex-shrink-0">
                    <i
                      class="material-symbols-outlined fs-40 text-warning"
                    >
                      verified_user
                    </i>
                  </div>

                  <div class="flex-grow-1 ms-2">
                    <span>Konfigurasi Sistem</span>
                    <h3 class="fs-20 mt-1 mb-0">Permissions</h3>
                  </div>
                </div>

                <div
                  class="d-flex justify-content-between flex-wrap gap-2 align-items-center"
                >
                  <span class="fs-12">Lihat daftar hak akses CMS</span>

                  <RouterLink
                    to="/permissions"
                    class="btn btn-warning btn-sm"
                  >
                    Buka Menu
                  </RouterLink>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { reactive } from "vue";
import { useAuthStore } from "@/stores/auth.store";

const auth = useAuthStore();

// Data sementara, nantinya diganti dengan response API Dashboard.
const statistics = reactive({
  totalUsers: 0,
  activeUsers: 0,
  totalRoles: 0,
  totalPermissions: 0,
});
</script>

<style scoped>
.welcome-card {
  background: linear-gradient(
    110deg,
    #eef4ff 0%,
    #f5f8ff 55%,
    #e5efff 100%
  );
}

.welcome-illustration {
  width: 150px;
  height: 130px;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.welcome-icon-wrapper {
  width: 115px;
  height: 115px;
  border-radius: 30px;
  background: rgba(59, 130, 246, 0.12);
  display: flex;
  align-items: center;
  justify-content: center;
  transform: rotate(-8deg);
}

.welcome-icon-wrapper i {
  font-size: 65px;
  color: #3b82f6;
  transform: rotate(8deg);
}
</style>