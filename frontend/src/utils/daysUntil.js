// Selisih hari kalender (zona Asia/Jakarta) dari hari ini ke tanggal YYYY-MM-DD.
// Positif = masih ada waktu, 0 = hari ini, negatif = sudah lewat.
export function daysUntil(dateStr, now = new Date()) {
  if (!dateStr) return null
  const today = new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Jakarta' }).format(now)
  const a = Date.UTC(...today.split('-').map((n, i) => (i === 1 ? n - 1 : +n)))
  const [y, m, d] = dateStr.slice(0, 10).split('-').map(Number)
  const b = Date.UTC(y, m - 1, d)
  return Math.round((b - a) / 86400000)
}

// "hari ini", "besok", "4 hari lagi", "terlambat 3 hari"
export function dueText(dateStr, now) {
  const n = daysUntil(dateStr, now)
  if (n === null) return ''
  if (n < 0) return `terlambat ${-n} hari`
  if (n === 0) return 'hari ini'
  if (n === 1) return 'besok'
  return `${n} hari lagi`
}
