import { ref } from 'vue'
import { useUiStore } from '@/stores/ui'
import * as loanService from '@/services/loanService'
import { errorText } from '@/utils/labels'

/*
 * Membatalkan pesanan tidak bisa dibalik lewat API (tidak ada endpoint untuk
 * memulihkan pesanan), jadi selalu lewat dialog konfirmasi, tanpa tombol Batalkan
 * di notifikasi.
 */
export function useCancelLoan(onDone) {
  const ui = useUiStore()
  const target = ref(null)
  const busy = ref(false)

  async function confirm() {
    busy.value = true
    try {
      await loanService.cancel(target.value.id)
      ui.pushToast('success', 'Pesanan dibatalkan. Stok buku dikembalikan.')
      target.value = null
      if (onDone) await onDone()
    } catch (e) {
      if (!e.handled) ui.pushToast('error', errorText(e))
      target.value = null
    } finally {
      busy.value = false
    }
  }

  return { target, busy, ask: (loan) => (target.value = loan), confirm, cancel: () => (target.value = null) }
}
