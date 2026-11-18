export const LOAN_STATUS_LABELS = {
  reserved: 'Dipesan',
  borrowed: 'Dipinjam',
  returned: 'Selesai',
  expired: 'Kadaluarsa',
  cancelled: 'Dibatalkan',
}

export const CONDITION_LABELS = {
  good: 'Baik',
  damaged: 'Rusak',
  lost: 'Hilang',
}

export const FINE_TYPE_LABELS = {
  late: 'Terlambat',
  damaged: 'Rusak',
  lost: 'Hilang',
}

export const FINE_STATUS_LABELS = {
  unpaid: 'Belum dibayar',
  paid: 'Lunas',
  waived: 'Dihapus',
}

export const PRINT_STATUS_LABELS = {
  in_print: 'Masih diterbitkan',
  out_of_print: 'Tidak diterbitkan lagi',
}

export const MEMBER_STATUS_LABELS = {
  active: 'Aktif',
  inactive: 'Nonaktif',
}

export const ROLE_LABELS = {
  admin: 'Admin',
  librarian: 'Petugas',
  member: 'Anggota',
}

export function getLoanStatusLabel(status, isLate = false) {
  if (status === 'borrowed' && isLate) {
    return 'Terlambat'
  }
  return LOAN_STATUS_LABELS[status] || status
}
