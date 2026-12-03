// Label & warna status (Bagian 14.3). Nilai mentah API tidak pernah tampil ke pengguna.
const S = (label, color, bg) => ({ label, color, bg })

// Warna mengikuti palet Omah Wacan: tarum, daun, bata, dan abu kertas.
export const loanStatus = {
  reserved: S('Dipesan', '#23346A', '#E4E8F2'),
  borrowed: S('Dipinjam', '#2F6B3F', '#E3EEE5'),
  late: S('Terlambat', '#A23A2A', '#F5E3DF'),
  returned: S('Selesai', '#4A524F', '#E7E9E4'),
  expired: S('Kadaluarsa', '#4A524F', '#E7E9E4'),
  cancelled: S('Dibatalkan', '#4A524F', '#E7E9E4'),
}
export const conditionStatus = {
  good: S('Baik', '#2E7D4F', '#E6F4EA'),
  damaged: S('Rusak', '#B07A1A', '#FDF3DC'),
  lost: S('Hilang', '#B3392F', '#FBE9E7'),
}
export const fineStatus = {
  unpaid: S('Belum dibayar', '#B3392F', '#FBE9E7'),
  paid: S('Lunas', '#1F5C4A', '#E3F1EA'),
  waived: S('Dihapus (buku diganti)', '#6B6B66', '#EEEDE8'),
}
export const printStatus = {
  in_print: S('Masih diterbitkan', '#2E7D4F', '#E6F4EA'),
  out_of_print: S('Tidak diterbitkan lagi', '#6B6B66', '#EEEDE8'),
}
export const roleStatus = {
  admin: S('Admin', '#1F5C4A', '#E3F1EA'),
  librarian: S('Petugas', '#2F6FB3', '#E6F0FA'),
  member: S('Anggota', '#6B6B66', '#EEEDE8'),
}
export const activeStatus = {
  active: S('Aktif', '#2E7D4F', '#E6F4EA'),
  inactive: S('Nonaktif', '#6B6B66', '#EEEDE8'),
}
// Kartu identitas yang diterima (atas nama sendiri). Nomor kartunya tidak pernah disimpan.
export const identityTypes = {
  ktp: 'KTP',
  student_card: 'Kartu pelajar / NISN',
  kia: 'KIA (Kartu Identitas Anak)',
  other: 'Lainnya (paspor atau SIM)',
}
export const identityOptions = Object.entries(identityTypes).map(([value, label]) => ({
  value,
  label,
}))

export const settlementLabels = {
  paid: 'Dibayar',
  replaced: 'Diganti buku',
  none: '-',
}

export const maps = {
  loan: loanStatus,
  condition: conditionStatus,
  fine: fineStatus,
  print: printStatus,
  role: roleStatus,
  active: activeStatus,
}

export function loanStatusKey(loan) {
  if (loan.status === 'borrowed' && loan.is_late) return 'late'
  return loan.status
}

// Pesan galat berdasarkan kode (Bagian 14.6). Pesan server dipakai bila kode tak dikenal.
const errorMessages = {
  UNPAID_FINE: 'Anda masih punya denda yang belum dibayar. Lunasi dulu di loket perpustakaan.',
  TITLE_ALREADY_ACTIVE: 'Anda sudah memesan atau meminjam judul ini.',
  BOOK_LIMIT_REACHED: 'Batas pinjaman Anda sudah penuh.',
  OUT_OF_STOCK: 'Stok buku ini sedang habis.',
  INVALID_STATUS: 'Status data sudah berubah. Muat ulang halaman.',
  PICKUP_DEADLINE_PASSED: 'Batas pengambilan sudah terlewat.',
  IN_USE: 'Data ini masih dipakai sehingga tidak bisa dihapus.',
  MEMBER_HAS_ACTIVE_LOANS: 'Anggota ini masih punya peminjaman aktif.',
  OUT_OF_PRINT: 'Buku ini tidak diterbitkan lagi sehingga tidak bisa diganti.',
  INVALID_STOCK: 'Stok tidak boleh kurang dari jumlah yang sedang dipinjam.',
  ACCOUNT_INACTIVE: 'Akun Anda dinonaktifkan. Hubungi petugas perpustakaan.',
  IDENTITY_CHECK_REQUIRED: 'Cocokkan kartu identitas anggota sebelum menyerahkan buku.',
  IDENTITY_ALREADY_VERIFIED: 'Identitas anggota ini sudah diverifikasi.',
  PICKUP_CODE_REQUIRED: 'Masukkan kode pengambilan dari anggota sebelum menyerahkan buku.',
  PICKUP_CODE_INVALID:
    'Kode pengambilan tidak cocok dengan pesanan ini. Periksa lagi kode yang ditunjukkan anggota.',
  EMAIL_NOT_VERIFIED: 'Verifikasi email Anda dulu dengan kode yang kami kirim.',
  TWO_FACTOR_TICKET_EXPIRED: 'Waktu verifikasi sudah habis. Silakan masuk lagi dari awal.',
  TWO_FACTOR_TOO_MANY_ATTEMPTS: 'Terlalu banyak kode salah. Silakan masuk lagi dari awal.',
}

export function errorText(err, fallback = 'Terjadi gangguan. Coba lagi.') {
  const data = err?.response?.data
  if (data?.code && errorMessages[data.code]) return errorMessages[data.code]
  if (data?.errors) {
    const first = Object.values(data.errors)[0]
    if (Array.isArray(first) && first[0]) return first[0]
  }
  return data?.message || fallback
}

export function fieldErrors(err) {
  const e = err?.response?.data?.errors
  if (!e) return {}
  return Object.fromEntries(Object.entries(e).map(([k, v]) => [k, Array.isArray(v) ? v[0] : v]))
}

export function formatMemberNumber(n) {
  if (typeof n === 'string' && n.startsWith('AGT-')) return n
  return 'AGT-' + String(n ?? 0).padStart(4, '0')
}
