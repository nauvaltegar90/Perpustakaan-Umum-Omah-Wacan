const TZ = 'Asia/Jakarta'
const BULAN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des']
const HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu']

// Tanggal-saja (YYYY-MM-DD): diformat sebagai teks agar tidak mundur sehari.
export function formatDate(value) {
  if (!value) return '-'
  const m = /^(\d{4})-(\d{2})-(\d{2})/.exec(value)
  if (m && value.length === 10) return `${Number(m[3])} ${BULAN[Number(m[2]) - 1]} ${m[1]}`
  return formatDateOnlyFromDateTime(value)
}

function jakartaParts(value) {
  const d = new Date(value)
  const parts = new Intl.DateTimeFormat('en-GB', {
    timeZone: TZ,
    year: 'numeric',
    month: 'numeric',
    day: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
    hourCycle: 'h23',
    weekday: 'long',
  }).formatToParts(d)
  const get = (t) => parts.find((p) => p.type === t)?.value
  const wd = new Intl.DateTimeFormat('en-US', { timeZone: TZ, weekday: 'short' }).format(d)
  const idx = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'].indexOf(wd)
  return {
    year: get('year'),
    month: Number(get('month')),
    day: Number(get('day')),
    hour: get('hour'),
    minute: get('minute'),
    weekday: HARI[idx],
  }
}

function formatDateOnlyFromDateTime(value) {
  const p = jakartaParts(value)
  return `${p.day} ${BULAN[p.month - 1]} ${p.year}`
}

// Tanggal-waktu ISO: "Rabu, 11 Nov 2026 10.00"
export function formatDateTime(value) {
  if (!value) return '-'
  const p = jakartaParts(value)
  return `${p.weekday}, ${p.day} ${BULAN[p.month - 1]} ${p.year} ${p.hour}.${p.minute}`
}

// Ringkas untuk ruang sempit: "Kamis 26 Nov, 22.00" (tahun dibuang).
export function formatDateTimeShort(value) {
  if (!value) return '-'
  const p = jakartaParts(value)
  return `${p.weekday} ${p.day} ${BULAN[p.month - 1]}, ${p.hour}.${p.minute}`
}

// Tanggal-saja tanpa tahun: "26 Nov".
export function formatDateShort(value) {
  if (!value) return '-'
  const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value)
  if (m) return `${Number(m[3])} ${BULAN[Number(m[2]) - 1]}`
  const p = jakartaParts(value)
  return `${p.day} ${BULAN[p.month - 1]}`
}

export function formatTime(value) {
  if (!value) return '-'
  return String(value).slice(0, 5).replace(':', '.')
}
