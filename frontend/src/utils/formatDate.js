const MONTHS_ID = [
  'Jan',
  'Feb',
  'Mar',
  'Apr',
  'Mei',
  'Jun',
  'Jul',
  'Agu',
  'Sep',
  'Okt',
  'Nov',
  'Des',
]
const DAYS_ID = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu']

export function formatDate(dateStr) {
  if (!dateStr) return '-'
  const clean = String(dateStr).slice(0, 10)
  const parts = clean.split('-')
  if (parts.length !== 3) return dateStr
  const year = parts.at(0)
  const monthIdx = parseInt(parts.at(1), 10) - 1
  const day = parseInt(parts.at(2), 10)
  return `${day} ${MONTHS_ID.at(monthIdx) || parts.at(1)} ${year}`
}

export function formatDateTime(isoStr) {
  if (!isoStr) return '-'
  const date = new Date(isoStr)
  if (Number.isNaN(date.getTime())) return isoStr

  const formatter = new Intl.DateTimeFormat('en-US', {
    timeZone: 'Asia/Jakarta',
    weekday: 'short',
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
    hour: '2-digit',
    minute: '2-digit',
    hour12: false,
  })

  const parts = {}
  for (const part of formatter.formatToParts(date)) {
    parts[part.type] = part.value
  }

  const weekdayMap = {
    Sun: DAYS_ID.at(0),
    Mon: DAYS_ID.at(1),
    Tue: DAYS_ID.at(2),
    Wed: DAYS_ID.at(3),
    Thu: DAYS_ID.at(4),
    Fri: DAYS_ID.at(5),
    Sat: DAYS_ID.at(6),
  }

  const dayName = weekdayMap[parts.weekday] || ''
  const dayNum = parseInt(parts.day, 10)
  const monthName = MONTHS_ID.at(parseInt(parts.month, 10) - 1) || parts.month
  const hour = parts.hour === '24' ? '00' : parts.hour
  return `${dayName}, ${dayNum} ${monthName} ${parts.year} ${hour}.${parts.minute}`
}

export function formatHour(timeStr) {
  if (!timeStr) return '-'
  return String(timeStr).replace(':', '.')
}
