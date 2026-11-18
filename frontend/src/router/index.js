import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

import CatalogView from '@/views/CatalogView.vue'
import BookDetailView from '@/views/BookDetailView.vue'
import AboutView from '@/views/AboutView.vue'
import OpeningHoursView from '@/views/OpeningHoursView.vue'
import LoginView from '@/views/LoginView.vue'
import ForbiddenView from '@/views/ForbiddenView.vue'
import NotFoundView from '@/views/NotFoundView.vue'

import MyLoansView from '@/views/member/MyLoansView.vue'
import MyFinesView from '@/views/member/MyFinesView.vue'
import ProfileView from '@/views/member/ProfileView.vue'

import DashboardView from '@/views/panel/DashboardView.vue'
import BooksView from '@/views/panel/BooksView.vue'
import MembersView from '@/views/panel/MembersView.vue'
import LoansView from '@/views/panel/LoansView.vue'
import FinesView from '@/views/panel/FinesView.vue'
import LibrariansView from '@/views/panel/LibrariansView.vue'
import SettingsView from '@/views/panel/SettingsView.vue'
import AccountView from '@/views/panel/AccountView.vue'

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    { path: '/', name: 'catalog', component: CatalogView, meta: { layout: 'public' } },
    {
      path: '/books/:id',
      name: 'book.detail',
      component: BookDetailView,
      meta: { layout: 'public' },
    },
    { path: '/about', name: 'about', component: AboutView, meta: { layout: 'public' } },
    {
      path: '/opening-hours',
      name: 'opening-hours',
      component: OpeningHoursView,
      meta: { layout: 'public' },
    },
    {
      path: '/login',
      name: 'login',
      component: LoginView,
      meta: { layout: 'public', guestOnly: true },
    },

    {
      path: '/member/catalog',
      name: 'member.catalog',
      component: CatalogView,
      meta: { layout: 'member', requiresAuth: true, roles: ['member'] },
    },
    {
      path: '/member/loans',
      name: 'member.loans',
      component: MyLoansView,
      meta: { layout: 'member', requiresAuth: true, roles: ['member'] },
    },
    {
      path: '/member/fines',
      name: 'member.fines',
      component: MyFinesView,
      meta: { layout: 'member', requiresAuth: true, roles: ['member'] },
    },
    {
      path: '/member/profile',
      name: 'member.profile',
      component: ProfileView,
      meta: { layout: 'member', requiresAuth: true, roles: ['member'] },
    },

    { path: '/panel', redirect: '/panel/dashboard' },
    {
      path: '/panel/dashboard',
      name: 'panel.dashboard',
      component: DashboardView,
      meta: { layout: 'panel', requiresAuth: true, roles: ['librarian', 'admin'] },
    },
    {
      path: '/panel/books',
      name: 'panel.books',
      component: BooksView,
      meta: { layout: 'panel', requiresAuth: true, roles: ['librarian', 'admin'] },
    },
    {
      path: '/panel/members',
      name: 'panel.members',
      component: MembersView,
      meta: { layout: 'panel', requiresAuth: true, roles: ['librarian', 'admin'] },
    },
    {
      path: '/panel/loans',
      name: 'panel.loans',
      component: LoansView,
      meta: { layout: 'panel', requiresAuth: true, roles: ['librarian', 'admin'] },
    },
    {
      path: '/panel/fines',
      name: 'panel.fines',
      component: FinesView,
      meta: { layout: 'panel', requiresAuth: true, roles: ['librarian', 'admin'] },
    },
    {
      path: '/panel/librarians',
      name: 'panel.librarians',
      component: LibrariansView,
      meta: { layout: 'panel', requiresAuth: true, roles: ['admin'] },
    },
    {
      path: '/panel/settings',
      name: 'panel.settings',
      component: SettingsView,
      meta: { layout: 'panel', requiresAuth: true, roles: ['admin'] },
    },
    {
      path: '/panel/account',
      name: 'panel.account',
      component: AccountView,
      meta: { layout: 'panel', requiresAuth: true, roles: ['librarian', 'admin'] },
    },

    { path: '/403', name: 'forbidden', component: ForbiddenView, meta: { layout: 'public' } },
    {
      path: '/:pathMatch(.*)*',
      name: 'not-found',
      component: NotFoundView,
      meta: { layout: 'public' },
    },
  ],
})

router.beforeEach(async (to) => {
  const auth = useAuthStore()

  if (auth.token && !auth.user) {
    try {
      await auth.fetchMe()
    } catch {
      await auth.logout(false)
    }
  }

  if (to.meta.requiresAuth && !auth.isLoggedIn) {
    return '/login'
  }

  if (to.meta.guestOnly && auth.isLoggedIn) {
    return auth.role === 'member' ? '/member/catalog' : '/panel/dashboard'
  }

  if (to.meta.roles && !to.meta.roles.includes(auth.role)) {
    return '/403'
  }
})

export default router
