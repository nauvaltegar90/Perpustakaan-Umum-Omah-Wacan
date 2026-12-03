import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const staff = ['librarian', 'admin']

const routes = [
  {
    path: '/',
    component: () => import('@/layouts/PublicLayout.vue'),
    children: [
      { path: '', name: 'home', component: () => import('@/views/HomeView.vue') },
      { path: 'catalog', name: 'catalog', component: () => import('@/views/CatalogView.vue') },
      {
        path: 'daftar',
        name: 'register',
        component: () => import('@/views/RegisterView.vue'),
        meta: { guestOnly: true },
      },
      {
        path: 'books/:id',
        name: 'book-detail',
        component: () => import('@/views/BookDetailView.vue'),
      },
      { path: 'about', name: 'about', component: () => import('@/views/AboutView.vue') },
      {
        path: 'opening-hours',
        name: 'opening-hours',
        component: () => import('@/views/OpeningHoursView.vue'),
      },
    ],
  },
  {
    path: '/login',
    name: 'login',
    component: () => import('@/views/LoginView.vue'),
    meta: { guestOnly: true },
  },
  {
    // Anggota daftar mandiri memasukkan OTP dari email sebelum area anggota terbuka.
    path: '/verifikasi-email',
    name: 'verify-email',
    component: () => import('@/views/VerifyEmailView.vue'),
    meta: { requiresAuth: true, roles: ['member'] },
  },
  {
    path: '/member',
    component: () => import('@/layouts/MemberLayout.vue'),
    meta: { requiresAuth: true, roles: ['member'] },
    children: [
      {
        path: '',
        name: 'member-home',
        component: () => import('@/views/member/MemberHomeView.vue'),
      },
      {
        path: 'catalog',
        name: 'member-catalog',
        component: () => import('@/views/CatalogView.vue'),
      },
      {
        path: 'books/:id',
        name: 'member-book-detail',
        component: () => import('@/views/BookDetailView.vue'),
      },
      {
        path: 'loans',
        name: 'member-loans',
        component: () => import('@/views/member/MyLoansView.vue'),
        meta: { group: 'active' },
        // Tautan lama ?group=history diarahkan ke halaman Riwayat yang baru.
        beforeEnter: (to) => (to.query.group === 'history' ? { name: 'member-history' } : true),
      },
      {
        path: 'history',
        name: 'member-history',
        component: () => import('@/views/member/MyLoansView.vue'),
        meta: { group: 'history' },
      },
      {
        path: 'fines',
        name: 'member-fines',
        component: () => import('@/views/member/MyFinesView.vue'),
      },
      {
        path: 'profile',
        name: 'member-profile',
        component: () => import('@/views/member/ProfileView.vue'),
      },
    ],
  },
  {
    path: '/panel',
    component: () => import('@/layouts/PanelLayout.vue'),
    meta: { requiresAuth: true, roles: staff },
    children: [
      { path: '', redirect: { name: 'panel-dashboard' } },
      {
        path: 'dashboard',
        name: 'panel-dashboard',
        component: () => import('@/views/panel/DashboardView.vue'),
      },
      {
        path: 'books',
        name: 'panel-books',
        component: () => import('@/views/panel/BooksView.vue'),
      },
      {
        path: 'members',
        name: 'panel-members',
        component: () => import('@/views/panel/MembersView.vue'),
      },
      {
        path: 'loans',
        name: 'panel-loans',
        component: () => import('@/views/panel/LoansView.vue'),
      },
      {
        path: 'fines',
        name: 'panel-fines',
        component: () => import('@/views/panel/FinesView.vue'),
      },
      {
        path: 'account',
        name: 'panel-account',
        component: () => import('@/views/panel/AccountView.vue'),
      },
      {
        path: 'librarians',
        name: 'panel-librarians',
        component: () => import('@/views/panel/LibrariansView.vue'),
        meta: { roles: ['admin'] },
      },
      {
        path: 'settings',
        name: 'panel-settings',
        component: () => import('@/views/panel/SettingsView.vue'),
        meta: { roles: ['admin'] },
      },
    ],
  },
  { path: '/403', name: 'forbidden', component: () => import('@/views/ForbiddenView.vue') },
  // Contoh komponen bersama; hanya ada saat `npm run dev`, tidak ikut build produksi.
  ...(import.meta.env.DEV
    ? [{ path: '/dev/komponen', component: () => import('@/views/dev/ComponentsPreview.vue') }]
    : []),
  {
    path: '/:pathMatch(.*)*',
    name: 'not-found',
    component: () => import('@/views/NotFoundView.vue'),
  },
]

const router = createRouter({
  history: createWebHistory(),
  routes,
  scrollBehavior: () => ({ top: 0 }),
})

export function homeFor(role) {
  return role === 'member' ? '/member' : '/panel/dashboard'
}

router.beforeEach(async (to) => {
  const auth = useAuthStore()

  if (auth.token && !auth.user) {
    try {
      await auth.fetchMe()
    } catch {
      auth.clear()
    }
  }

  const needsAuth = to.matched.some((r) => r.meta.requiresAuth)
  if (needsAuth && !auth.isLoggedIn) return { name: 'login', query: { redirect: to.fullPath } }

  if (to.matched.some((r) => r.meta.guestOnly) && auth.isLoggedIn) return homeFor(auth.role)

  const roleRules = to.matched.map((r) => r.meta.roles).filter(Boolean)
  if (roleRules.length && !roleRules.every((roles) => roles.includes(auth.role))) {
    return { name: 'forbidden' }
  }

  // Email belum diverifikasi: seluruh area anggota dialihkan ke halaman OTP, dan sebaliknya.
  const inMemberArea = to.path === '/member' || to.path.startsWith('/member/')
  if (inMemberArea && auth.needsEmailVerification) return { name: 'verify-email' }
  if (to.name === 'verify-email' && !auth.needsEmailVerification) return { name: 'member-home' }
})

export default router
