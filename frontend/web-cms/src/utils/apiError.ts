import axios from "axios";

/**
 * Ambil pesan error dari response API Laravel.
 * Prioritas: errors (validasi 422) → message → fallback.
 */
export function getApiErrorMessage(
  error: unknown,
  fallback: string,
): string {
  if (axios.isAxiosError(error)) {
    const data = error.response?.data as
      | {
          message?: string;
          errors?: Record<string, string[] | string>;
        }
      | undefined;

    if (data?.errors) {
      const semua = Object.values(data.errors).flat();

      if (semua.length > 0) return String(semua[0]);
    }

    if (data?.message) return data.message;
  }

  return fallback;
}

/**
 * Ambil seluruh pesan error validasi (422) dari response API Laravel.
 */
export function getApiValidationErrors(
  error: unknown,
): Record<string, string> {
  if (!axios.isAxiosError(error)) return {};

  const data = error.response?.data as
    | {
        errors?: Record<string, string[] | string>;
      }
    | undefined;

  const hasil: Record<string, string> = {};

  if (!data?.errors) return hasil;

  Object.entries(data.errors).forEach(([key, value]) => {
    hasil[key] = Array.isArray(value) ? String(value[0] ?? "") : String(value);
  });

  return hasil;
}
