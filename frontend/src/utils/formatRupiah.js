export function formatRupiah(value) {
  const n = Math.round(Number(value) || 0)
  return 'Rp' + String(n).replace(/\B(?=(\d{3})+(?!\d))/g, '.')
}
