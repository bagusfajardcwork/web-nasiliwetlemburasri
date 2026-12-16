<template>
  <div class="login-page-wrapper">
    <div class="container m-auto" style="max-width: 1230px;">
      <div class="row align-items-center justify-content-center">
        
        <!-- Login Illustration -->
        <div class="col-lg-6 d-none d-lg-block">
          <div class="illustration-wrapper">
            <img
              src="@/assets/images/login.jpg"
              class="rounded-4 shadow-sm"
              alt="Login illustration"
            />
            <!-- Decorative subtle blob for modern feel -->
            <div class="decorative-blob"></div>
          </div>
        </div>

        <!-- Login Form -->
        <div class="col-lg-5 offset-lg-1 col-md-8 col-12">
          <div class="glass-card p-4 p-lg-5">
            
            <!-- Logo -->
            <div class="d-inline-block mb-4">
              <img
                src="@/assets/images/logo.svg"
                class="rounded-3 for-light-logo"
                alt="Logo"
                style="max-height: 48px;"
              />
              <img
                src="@/assets/images/white-logo.svg"
                class="rounded-3 for-dark-logo"
                alt="Logo"
                style="max-height: 48px;"
              />
            </div>

            <h3 class="fs-20 fw-bold mb-2 text-dark">
              Website Content Management System
            </h3>

            <p class="fw-medium fs-15 text-secondary mb-4">
              Sign In untuk manajemen sistem website 
              <a href="#" @click.prevent class="text-primary text-decoration-none fw-semibold">xyz.com</a>
            </p>

            <form @submit.prevent="handleLogin">
              <!-- Email -->
              <div class="form-group mb-4">
                <label for="email" class="label fs-14 fw-semibold text-secondary mb-2">
                  Email / Username
                </label>
                <input
                  id="email"
                  v-model.trim="form.email"
                  type="email"
                  class="form-control modern-input h-55"
                  placeholder="example@email.com"
                  autocomplete="username"
                  required
                  :disabled="auth.loading"
                />
              </div>

              <!-- Password -->
              <div class="form-group mb-4">
                <label for="password" class="label fs-14 fw-semibold text-secondary mb-2">
                  Password
                </label>
                <input
                  id="password"
                  v-model="form.password"
                  type="password"
                  class="form-control modern-input h-55"
                  placeholder="Ketikkan password"
                  autocomplete="current-password"
                  required
                  :disabled="auth.loading"
                />
              </div>

              <!-- Submit -->
              <div class="form-group mb-4">
                <button
                  type="submit"
                  class="btn btn-primary modern-btn w-100 h-55 d-flex align-items-center justify-content-center"
                  :disabled="auth.loading || !canSubmit"
                >
                  <span
                    class="material-symbols-outlined text-white fs-20 me-2"
                    aria-hidden="true"
                  >
                    {{ auth.loading ? "progress_activity" : "login" }}
                  </span>
                  <span class="fw-semibold">
                    {{ auth.loading ? "Mohon tunggu..." : "Masuk" }}
                  </span>
                </button>
              </div>

              <!-- Error -->
              <div
                v-if="errorMessage"
                class="alert modern-alert d-flex align-items-center"
                role="alert"
                aria-live="polite"
              >
                <span class="material-symbols-outlined fs-20 me-2">error</span>
                {{ errorMessage }}
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, reactive, ref } from "vue";
import { useRouter } from "vue-router";
import { useAuthStore } from "@/stores/auth.store";

const router = useRouter();
const auth = useAuthStore();

const form = reactive({
  email: "",
  password: "",
});

const errorMessage = ref("");

const canSubmit = computed(() => {
  return form.email.trim().length > 0 && form.password.length > 0;
});

async function handleLogin() {
  if (!canSubmit.value || auth.loading) return;

  errorMessage.value = "";

  try {
    await auth.login({
      email: form.email.trim(),
      password: form.password,
    });

    await router.push("/dashboard");
  } catch (error: unknown) {
    console.error("Login error:", error);
    
    // Type assertion untuk mengakses status
    const err = error as { status?: number };
    
    if (err.status === 403) {
      errorMessage.value = "User tidak aktif. Hubungi admin!";
    } else if (err.status === 401) {
      errorMessage.value = "Username (email) atau password salah!";
    } else {
      errorMessage.value = "Terjadi kesalahan. Silakan coba lagi.";
    }
  }
}
</script>

<style scoped>
/* Wrapper utama dengan gradient halus agar efek transparan terlihat */
.login-page-wrapper {
  min-height: 100vh;
  display: flex;
  align-items: center;
  background: linear-gradient(135deg, #f6f7f9 0%, #eef2ff 100%);
  padding: 2rem 0;
}

/* Dark mode support untuk wrapper */
:deep(.dark-theme) .login-page-wrapper {
  background: linear-gradient(135deg, #0a0e19 0%, #15203c 100%);
}

/* Glassmorphism Card */
.glass-card {
  background: rgba(255, 255, 255, 0.65);
  backdrop-filter: blur(20px);
  -webkit-backdrop-filter: blur(20px);
  border: 1px solid rgba(255, 255, 255, 0.6);
  border-radius: 16px;
  box-shadow: 0 8px 32px rgba(31, 38, 135, 0.05);
  transition: all 0.3s ease;
}

:deep(.dark-theme) .glass-card {
  background: rgba(12, 20, 39, 0.65);
  border: 1px solid rgba(255, 255, 255, 0.08);
  box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2);
}

/* Ilustrasi Wrapper */
.illustration-wrapper {
  position: relative;
  padding: 20px;
}

.illustration-wrapper img {
  position: relative;
  z-index: 2;
  width: 100%;
  object-fit: cover;
  transition: transform 0.5s ease;
}

.illustration-wrapper:hover img {
  transform: translateY(-5px);
}

/* Decorative Blob di belakang gambar */
.decorative-blob {
  position: absolute;
  top: 50%;
  left: 50%;
  transform: translate(-50%, -50%);
  width: 80%;
  height: 80%;
  background: linear-gradient(135deg, rgba(96, 93, 255, 0.15), rgba(173, 99, 246, 0.15));
  border-radius: 50%;
  filter: blur(40px);
  z-index: 1;
}

:deep(.dark-theme) .decorative-blob {
  background: linear-gradient(135deg, rgba(96, 93, 255, 0.2), rgba(173, 99, 246, 0.2));
}

/* Modern Input Styling */
.modern-input {
  background: rgba(246, 247, 249, 0.5);
  border: 1px solid rgba(0, 0, 0, 0.06);
  border-radius: 10px;
  transition: all 0.3s ease;
}

.modern-input:focus {
  background: rgba(255, 255, 255, 0.9);
  border-color: #605dff;
  box-shadow: 0 0 0 4px rgba(96, 93, 255, 0.1);
}

:deep(.dark-theme) .modern-input {
  background: rgba(21, 32, 60, 0.5);
  border-color: rgba(255, 255, 255, 0.1);
  color: #ffffff;
}

:deep(.dark-theme) .modern-input:focus {
  background: rgba(21, 32, 60, 0.8);
  border-color: #605dff;
}

:deep(.dark-theme) .modern-input::placeholder {
  color: #8695aa;
}

/* Modern Button Styling */
.modern-btn {
  border-radius: 10px;
  letter-spacing: 0.3px;
  box-shadow: 0 4px 15px rgba(96, 93, 255, 0.25);
  transition: all 0.3s ease;
}

.modern-btn:hover:not(:disabled) {
  transform: translateY(-2px);
  box-shadow: 0 6px 20px rgba(96, 93, 255, 0.35);
}

.modern-btn:disabled {
  opacity: 0.7;
  cursor: not-allowed;
  transform: none;
}

/* Modern Alert Styling */
.modern-alert {
  background: rgba(255, 64, 35, 0.08);
  border: 1px solid rgba(255, 64, 35, 0.2);
  color: #ff4023;
  border-radius: 10px;
  font-size: 14px;
  margin-bottom: 0;
}

:deep(.dark-theme) .modern-alert {
  background: rgba(255, 64, 35, 0.15);
  border-color: rgba(255, 64, 35, 0.3);
}

/* Link Styling */
a.text-primary:hover {
  color: #4d4acc !important;
  text-decoration: underline !important;
}
</style>