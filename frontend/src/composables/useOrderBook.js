import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useUiStore } from '@/stores/ui'
import * as loanService from '@/services/loanService'
import { formatDateTime } from '@/utils/formatDate'
import { errorText } from '@/utils/labels'

// Alur "Pesan": publik -> /login, anggota -> konfirmasi -> POST /loans.
export function useOrderBook(onDone) {
  const auth = useAuthStore()
  const ui = useUiStore()
  const router = useRouter()
  const target = ref(null)
  const busy = ref(false)

  function ask(book) {
    if (!auth.isLoggedIn) {
      router.push({ name: 'login', query: { redirect: router.currentRoute.value.fullPath } })
      return
    }
    target.value = book
  }

  // Kebalikan dari memesan adalah PUT /loans/{id}/cancel (selama masih "reserved").
  async function undo(loan) {
    try {
      await loanService.cancel(loan.id)
      ui.pushToast('success', 'Pesanan dibatalkan. Stok buku dikembalikan.')
      if (onDone) await onDone()
    } catch (e) {
      if (!e.handled) ui.pushToast('error', errorText(e))
    }
  }

  async function confirm() {
    busy.value = true
    try {
      const loan = await loanService.place([target.value.id])
      ui.pushToast(
        'success',
        `“${target.value.title}” dipesan. Ambil sebelum ${formatDateTime(loan.pickup_deadline)}.`,
        { action: { label: 'Batalkan', run: () => undo(loan) } },
      )
      target.value = null
      if (onDone) await onDone()
    } catch (e) {
      if (!e.handled) ui.pushToast('error', errorText(e))
      target.value = null
    } finally {
      busy.value = false
    }
  }

  return { target, busy, ask, confirm, cancel: () => (target.value = null) }
}
