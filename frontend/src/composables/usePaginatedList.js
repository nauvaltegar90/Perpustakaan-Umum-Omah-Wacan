import { ref, reactive, watch, onMounted } from 'vue'
import { errorText } from '@/utils/labels'

// fetcher(params) -> { data, meta }. Mengurus 4 kondisi: memuat, kosong, galat, sukses.
export function usePaginatedList(fetcher, filters = reactive({}), perPage) {
  const items = ref([])
  const meta = ref({ current_page: 1, last_page: 1, total: 0 })
  const loading = ref(false)
  const error = ref('')
  const page = ref(1)
  let seq = 0

  async function load() {
    const my = ++seq
    loading.value = true
    error.value = ''
    try {
      const params = { page: page.value }
      if (perPage) params.per_page = perPage
      for (const [k, v] of Object.entries(filters)) {
        if (v !== '' && v !== null && v !== undefined) params[k] = v
      }
      const res = await fetcher(params)
      if (my !== seq) return
      items.value = res.data
      meta.value = res.meta ?? { current_page: 1, last_page: 1, total: res.data.length }
    } catch (e) {
      if (my !== seq) return
      error.value = errorText(e)
    } finally {
      if (my === seq) loading.value = false
    }
  }

  watch(
    filters,
    () => {
      if (page.value !== 1) page.value = 1
      else load()
    },
    { deep: true },
  )
  watch(page, load)
  onMounted(load)

  return { items, meta, loading, error, page, load }
}
