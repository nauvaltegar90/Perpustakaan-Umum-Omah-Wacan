<script setup>
import { ref, watch, onMounted } from 'vue'
import { RouterView, RouterLink, useRoute } from 'vue-router'
import TopBar from '@/components/TopBar.vue'
import BottomNav from '@/components/BottomNav.vue'
import MainNav from '@/components/MainNav.vue'
import * as fineService from '@/services/fineService'
import { formatRupiah } from '@/utils/formatRupiah'
import { memberNav, bottomItems } from '@/utils/navigation'

const route = useRoute()
const totalUnpaid = ref(0)

async function loadFines() {
  try {
    totalUnpaid.value = (await fineService.myFines()).total_unpaid ?? 0
  } catch {
    // spanduk bersifat tambahan; galat ditangani interceptor
  }
}
onMounted(loadFines)
watch(() => route.path, loadFines)
</script>

<template>
  <div class="d-flex flex-column min-vh-100">
    <TopBar contained>
      <MainNav :items="memberNav" label="Navigasi anggota" />
    </TopBar>

    <!-- Memesan ditolak selama ada denda, jadi ini harus terlihat sebelum mencoba. -->
    <div v-if="totalUnpaid > 0 && route.path !== '/member/fines'" class="ow-finebar" role="status">
      <div class="container ow-finebar__inner">
        <span>
          Ada denda <strong>{{ formatRupiah(totalUnpaid) }}</strong> yang belum dibayar. Lunasi di
          meja petugas supaya bisa memesan lagi.
        </span>
        <RouterLink to="/member/fines">Lihat rincian</RouterLink>
      </div>
    </div>

    <main class="container ow-member-main flex-grow-1">
      <RouterView />
    </main>
    <BottomNav :items="bottomItems(memberNav)" />
  </div>
</template>

<style scoped>
.ow-finebar {
  background: #f4eadf;
  border-bottom: 1px solid #e3d2bf;
  color: #5c3b1c;
  font-size: 0.925rem;
}
.ow-finebar__inner {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 0.25rem 1rem;
  padding-block: 0.7rem;
}
.ow-finebar a {
  color: #5c3b1c;
  font-weight: 600;
}
.ow-member-main {
  padding-top: 2rem;
  padding-bottom: 6rem;
}
@media (min-width: 768px) {
  .ow-member-main {
    padding-top: 2.5rem;
    padding-bottom: 4rem;
  }
}
</style>
