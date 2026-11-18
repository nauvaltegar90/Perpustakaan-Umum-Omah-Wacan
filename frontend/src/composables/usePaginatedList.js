import { ref, reactive } from 'vue'

export function usePaginatedList(fetchFn, initialParams = {}) {
  const items = ref([])
  const meta = ref({ current_page: 1, last_page: 1, per_page: 10, total: 0 })
  const loading = ref(false)
  const error = ref('')
  const params = reactive({ page: 1, ...initialParams })

  async function reload() {
    loading.value = true
    error.value = ''
    try {
      const res = await fetchFn({ ...params })
      items.value = res.data?.data || []
      if (res.data?.meta) {
        meta.value = res.data.meta
      }
    } catch (err) {
      error.value = err.response?.data?.message || 'Data gagal dimuat. Coba lagi.'
    } finally {
      loading.value = false
    }
  }

  function setPage(page) {
    params.page = page
    reload()
  }

  return { items, meta, loading, error, params, reload, setPage }
}
