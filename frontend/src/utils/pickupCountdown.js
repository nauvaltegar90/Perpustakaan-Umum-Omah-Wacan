// Sisa waktu hingga batas pengambilan (ISO datetime).
export function pickupCountdown(deadline, now = Date.now()) {
  if (!deadline) return { text: '', expired: false }
  const diff = new Date(deadline).getTime() - now
  if (diff <= 0) return { text: 'Batas pengambilan terlewat', expired: true }
  const totalMin = Math.floor(diff / 60000)
  const days = Math.floor(totalMin / 1440)
  const hours = Math.floor((totalMin % 1440) / 60)
  const mins = totalMin % 60
  const parts = []
  if (days) parts.push(`${days} hari`)
  if (hours) parts.push(`${hours} jam`)
  if (!days) parts.push(`${mins} menit`)
  return { text: `Sisa ${parts.join(' ')}`, expired: false }
}
