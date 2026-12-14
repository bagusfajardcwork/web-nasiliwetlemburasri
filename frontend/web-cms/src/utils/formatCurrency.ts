export function formatRupiah(
  value: string | number | null | undefined,
): string {
  if (value === null || value === undefined || value === "") return "-";

  const number = typeof value === "number" ? value : Number(value);

  if (Number.isNaN(number)) return "-";

  return new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency: "IDR",
    maximumFractionDigits: 0,
  }).format(number);
}
