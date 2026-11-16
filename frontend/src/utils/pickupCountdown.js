export function pickupCountdown(pickupDeadlineIso) {
  if (!pickupDeadlineIso) return ''
  const deadline = new Date(pickupDeadlineIso).getTime()
  const now = Date.now()
  const diffMs = deadline - now
  if (diffMs <= 0) return 'Batas ambil terlewat'
  const hours = Math.ceil(diffMs / (1000 * 60 * 60))
  return `Ambil dalam ${hours} jam`
}
