/*
 * Isi navbar per peran. Dipakai PublicLayout dan MemberLayout, jadi anggota yang
 * membuka halaman publik (Tentang, Jam Buka) tetap melihat menu anggotanya.
 * exact: hanya aktif di alamatnya sendiri, tidak di halaman turunannya.
 */
export const publicNav = [
  { to: '/', icon: 'bi-house', label: 'Beranda', exact: true },
  { to: '/catalog', icon: 'bi-book', label: 'Katalog' },
  { to: '/about', icon: 'bi-info-circle', label: 'Tentang' },
  { to: '/opening-hours', icon: 'bi-clock', label: 'Jam Buka' },
]

export const memberNav = [
  { to: '/member', icon: 'bi-house', label: 'Beranda', exact: true },
  { to: '/member/catalog', icon: 'bi-book', label: 'Katalog' },
  { to: '/member/loans', icon: 'bi-journal-check', label: 'Pesanan Saya', short: 'Pesanan' },
  { to: '/member/history', icon: 'bi-clock-history', label: 'Riwayat', desktopOnly: true },
  { to: '/member/fines', icon: 'bi-cash-coin', label: 'Denda' },
  { to: '/member/profile', icon: 'bi-person', label: 'Profil' },
]

/** Menu bawah ponsel hanya muat lima; Riwayat dibuka dari halaman Pesanan Saya. */
export const bottomItems = (items) =>
  items.filter((i) => !i.desktopOnly).map((i) => ({ ...i, label: i.short ?? i.label }))
