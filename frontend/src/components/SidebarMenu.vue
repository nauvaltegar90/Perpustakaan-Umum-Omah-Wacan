<script setup>
import { computed } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useUiStore } from '@/stores/ui'
import { roleStatus } from '@/utils/labels'
import BrandMark from './BrandMark.vue'

/*
 * Menu panel petugas & admin. Angka di samping menu = pekerjaan yang menunggu,
 * bukan statistik: pesanan yang belum diambil dan pinjaman yang terlambat.
 */
const auth = useAuthStore()
const ui = useUiStore()
const router = useRouter()

const groups = computed(() => [
  {
    items: [{ to: '/panel/dashboard', icon: 'bi-house', label: 'Beranda' }],
  },
  {
    label: 'Layanan',
    items: [
      {
        to: '/panel/loans',
        icon: 'bi-arrow-left-right',
        label: 'Peminjaman',
        count: ui.counts.pending_pickup,
        countLabel: 'pesanan menunggu diambil',
        late: ui.counts.late,
      },
      { to: '/panel/fines', icon: 'bi-cash-coin', label: 'Denda' },
    ],
  },
  {
    label: 'Koleksi dan anggota',
    items: [
      { to: '/panel/books', icon: 'bi-book', label: 'Buku' },
      { to: '/panel/members', icon: 'bi-people', label: 'Anggota' },
    ],
  },
  ...(auth.isAdmin
    ? [
        {
          label: 'Pengelolaan',
          items: [
            { to: '/panel/librarians', icon: 'bi-person-badge', label: 'Petugas' },
            { to: '/panel/settings', icon: 'bi-sliders', label: 'Pengaturan' },
          ],
        },
      ]
    : []),
])

const initials = computed(() =>
  (auth.user?.name ?? '')
    .split(/\s+/)
    .filter(Boolean)
    .slice(0, 2)
    .map((w) => w[0].toUpperCase())
    .join(''),
)
const roleLabel = computed(() => roleStatus[auth.role]?.label ?? '')

const close = () => (ui.sidebarOpen = false)

async function logout() {
  close()
  await auth.logout()
  ui.pushToast('success', 'Kamu sudah keluar.')
  router.push({ name: 'login' })
}
</script>

<template>
  <div class="ow-side">
    <RouterLink to="/panel/dashboard" class="ow-side__brand" aria-label="Omah Wacan, beranda panel" @click="close">
      <BrandMark inverse />
    </RouterLink>

    <nav class="ow-side__nav" aria-label="Menu panel">
      <div v-for="(g, gi) in groups" :key="gi" class="ow-side__group">
        <p v-if="g.label" class="ow-side__label">{{ g.label }}</p>
        <RouterLink
          v-for="i in g.items"
          :key="i.to"
          :to="i.to"
          class="ow-side__link"
          active-class="is-active"
          @click="close"
        >
          <i :class="['bi', i.icon]" aria-hidden="true"></i>
          <span class="ow-side__text">{{ i.label }}</span>
          <span v-if="i.late" class="ow-side__count is-late" :title="`${i.late} pinjaman terlambat`">
            <span class="visually-hidden">,</span>{{ i.late }}<span class="visually-hidden">
              pinjaman terlambat</span
            >
          </span>
          <span v-if="i.count" class="ow-side__count" :title="`${i.count} ${i.countLabel}`">
            <span class="visually-hidden">,</span>{{ i.count }}<span class="visually-hidden">
              {{ i.countLabel }}</span
            >
          </span>
        </RouterLink>
      </div>
    </nav>

    <div class="ow-side__user">
      <span class="ow-side__avatar" aria-hidden="true">{{ initials }}</span>
      <div class="ow-side__who">
        <RouterLink to="/panel/account" class="ow-side__name" @click="close">{{
          auth.user?.name
        }}</RouterLink>
        <span class="ow-side__role">{{ roleLabel }}</span>
      </div>
      <button type="button" class="ow-side__logout" aria-label="Keluar" title="Keluar" @click="logout">
        <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
      </button>
    </div>
  </div>
</template>

<style scoped>
.ow-side {
  display: flex;
  flex-direction: column;
  height: 100%;
  color: #e9ecf3;
}
.ow-side__brand {
  display: flex;
  align-items: center;
  min-height: 64px;
  padding: 0 1.25rem;
  text-decoration: none;
  border-bottom: 1px solid rgba(255, 255, 255, 0.08);
}
.ow-side__nav {
  flex: 1;
  overflow-y: auto;
  padding: 0.75rem 0.75rem 1rem;
}
.ow-side__group + .ow-side__group {
  margin-top: 1.1rem;
}
.ow-side__label {
  margin: 0 0 0.3rem;
  padding: 0 0.75rem;
  font-size: 0.78rem;
  font-weight: 500;
  color: rgba(233, 236, 243, 0.55);
}
.ow-side__link {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  min-height: 44px;
  padding: 0 0.75rem;
  border-radius: 8px;
  color: rgba(233, 236, 243, 0.82);
  text-decoration: none;
  font-weight: 500;
}
.ow-side__link .bi {
  font-size: 1.05rem;
  width: 1.1rem;
  text-align: center;
}
.ow-side__link:hover {
  color: #fff;
  background: rgba(255, 255, 255, 0.07);
}
/* Yang aktif: lembar kertas di atas kain tarum. */
.ow-side__link.is-active {
  background: var(--ow-paper);
  color: var(--ow-tarum);
  font-weight: 600;
}
.ow-side__text {
  flex: 1;
  min-width: 0;
}
.ow-side__count {
  min-width: 1.5rem;
  height: 1.5rem;
  padding: 0 0.4rem;
  border-radius: 999px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 0.75rem;
  font-weight: 700;
  font-variant-numeric: tabular-nums;
  background: rgba(255, 255, 255, 0.14);
  color: #fff;
}
.ow-side__count.is-late {
  background: #c4553f;
}
.ow-side__link.is-active .ow-side__count {
  background: var(--ow-tarum);
}
.ow-side__link.is-active .ow-side__count.is-late {
  background: var(--ow-bata);
}
.ow-side__link :focus-visible,
.ow-side__link:focus-visible,
.ow-side__brand:focus-visible,
.ow-side__logout:focus-visible,
.ow-side__name:focus-visible {
  outline-color: #fff;
}

.ow-side__user {
  display: flex;
  align-items: center;
  gap: 0.7rem;
  padding: 0.85rem 0.75rem 0.85rem 1rem;
  border-top: 1px solid rgba(255, 255, 255, 0.08);
}
.ow-side__avatar {
  flex: none;
  width: 36px;
  height: 36px;
  border-radius: 50%;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  background: var(--ow-soga);
  color: #fff;
  font-weight: 700;
  font-size: 0.8rem;
}
.ow-side__who {
  flex: 1;
  min-width: 0;
  display: flex;
  flex-direction: column;
  line-height: 1.25;
}
.ow-side__name {
  color: #fff;
  font-weight: 600;
  font-size: 0.9rem;
  text-decoration: none;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.ow-side__name:hover {
  text-decoration: underline;
}
.ow-side__role {
  font-size: 0.78rem;
  color: rgba(233, 236, 243, 0.6);
}
.ow-side__logout {
  flex: none;
  width: 40px;
  height: 40px;
  border: 0;
  border-radius: 8px;
  background: transparent;
  color: rgba(233, 236, 243, 0.75);
}
.ow-side__logout:hover {
  background: rgba(255, 255, 255, 0.08);
  color: #fff;
}
</style>
