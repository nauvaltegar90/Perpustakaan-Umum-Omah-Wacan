<script setup>
import { ref, watch, onMounted } from 'vue'
import { useUiStore } from '@/stores/ui'
import librarianService from '@/services/librarianService'
import { useDebounce } from '@/composables/useDebounce'
import PaginationBar from '@/components/PaginationBar.vue'
import FormModal from '@/components/FormModal.vue'
import ConfirmModal from '@/components/ConfirmModal.vue'
import LoadingSpinner from '@/components/LoadingSpinner.vue'
import AlertMessage from '@/components/AlertMessage.vue'
import EmptyState from '@/components/EmptyState.vue'

const ui = useUiStore()

const librarians = ref([])
const meta = ref({ current_page: 1, last_page: 1, per_page: 10, total: 0 })
const loading = ref(true)
const error = ref('')

const searchInput = ref('')
const debouncedSearch = useDebounce(searchInput, 400)
const currentPage = ref(1)

const showModal = ref(false)
const editingItem = ref(null)
const saving = ref(false)
const formError = ref('')
const form = ref({
  name: '',
  email: '',
  password: '',
  password_confirmation: '',
})

const deleteTarget = ref(null)
const deleting = ref(false)

async function loadLibrarians() {
  loading.value = true
  error.value = ''
  try {
    const params = { page: currentPage.value }
    if (debouncedSearch.value.trim()) params.search = debouncedSearch.value.trim()

    const res = await librarianService.list(params)
    librarians.value = res.data?.data || []
    if (res.data?.meta) meta.value = res.data.meta
  } catch (err) {
    error.value = err.response?.data?.message || 'Data gagal dimuat. Coba lagi.'
  } finally {
    loading.value = false
  }
}

watch(debouncedSearch, () => {
  currentPage.value = 1
  loadLibrarians()
})

function openCreate() {
  editingItem.value = null
  formError.value = ''
  form.value = { name: '', email: '', password: '', password_confirmation: '' }
  showModal.value = true
}

function openEdit(item) {
  editingItem.value = item
  formError.value = ''
  form.value = { name: item.name, email: item.email, password: '', password_confirmation: '' }
  showModal.value = true
}

async function submitForm() {
  saving.value = true
  formError.value = ''
  try {
    const payload = {
      name: form.value.name.trim(),
      email: form.value.email.trim(),
    }
    if (form.value.password) {
      payload.password = form.value.password
      payload.password_confirmation = form.value.password_confirmation
    }

    if (editingItem.value) {
      await librarianService.update(editingItem.value.id, payload)
    } else {
      await librarianService.create(payload)
    }
    ui.pushToast('success', 'Perubahan disimpan.')
    showModal.value = false
    await loadLibrarians()
  } catch (err) {
    formError.value = err.response?.data?.message || 'Gagal menyimpan data petugas.'
  } finally {
    saving.value = false
  }
}

async function confirmDelete() {
  deleting.value = true
  try {
    await librarianService.remove(deleteTarget.value.id)
    ui.pushToast('success', 'Perubahan disimpan.')
    deleteTarget.value = null
    await loadLibrarians()
  } catch (err) {
    ui.pushToast('danger', err.response?.data?.message || 'Gagal menghapus akun petugas.')
    deleteTarget.value = null
  } finally {
    deleting.value = false
  }
}

onMounted(loadLibrarians)
</script>

<template>
  <div>
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
      <div>
        <h1 class="h3 mb-1" style="color: var(--ow-primary)">Kelola Akun Petugas</h1>
        <p class="text-ow-muted mb-0">
          Tambah atau perbarui akun petugas layanan meja perpustakaan.
        </p>
      </div>
      <button type="button" class="btn btn-ow-primary px-3" @click="openCreate">
        + Tambah Petugas
      </button>
    </div>

    <div class="ow-card p-3 mb-4">
      <input
        v-model="searchInput"
        type="search"
        class="form-control form-control-sm"
        placeholder="Cari nama atau email petugas..."
      />
    </div>

    <LoadingSpinner v-if="loading" />
    <AlertMessage v-else-if="error" :message="error" retryable @retry="loadLibrarians" />
    <EmptyState v-else-if="librarians.length === 0" message="Belum ada data petugas." />

    <div v-else class="ow-card overflow-hidden">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
          <thead class="table-light">
            <tr>
              <th>Nama Lengkap</th>
              <th>Email</th>
              <th class="text-end">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="item in librarians" :key="item.id">
              <td class="fw-medium">{{ item.name }}</td>
              <td>{{ item.email }}</td>
              <td class="text-end text-nowrap">
                <button
                  type="button"
                  class="btn btn-sm btn-outline-secondary me-1"
                  @click="openEdit(item)"
                >
                  Ubah
                </button>
                <button
                  type="button"
                  class="btn btn-sm btn-outline-danger"
                  @click="deleteTarget = item"
                >
                  Hapus
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <div class="p-3 border-top border-ow">
        <PaginationBar
          :meta="meta"
          @change="
            (p) => {
              currentPage = p
              loadLibrarians()
            }
          "
        />
      </div>
    </div>

    <FormModal
      :show="showModal"
      :title="editingItem ? 'Ubah Akun Petugas' : 'Tambah Akun Petugas'"
      :loading="saving"
      @submit="submitForm"
      @close="showModal = false"
    >
      <div v-if="formError" class="alert alert-danger py-2 small">{{ formError }}</div>

      <div class="mb-3">
        <label class="form-label">Nama Lengkap *</label>
        <input v-model="form.name" type="text" class="form-control" required />
      </div>
      <div class="mb-3">
        <label class="form-label">Email *</label>
        <input v-model="form.email" type="email" class="form-control" required />
      </div>
      <div class="mb-3">
        <label class="form-label"
          >Kata Sandi {{ editingItem ? '(kosongkan jika tidak diubah)' : '*' }}</label
        >
        <input
          v-model="form.password"
          type="password"
          class="form-control"
          :required="!editingItem"
        />
        <div class="form-text">Minimal 8 karakter, wajib memuat huruf dan angka.</div>
      </div>
      <div class="mb-0">
        <label class="form-label">Konfirmasi Kata Sandi {{ editingItem ? '' : '*' }}</label>
        <input
          v-model="form.password_confirmation"
          type="password"
          class="form-control"
          :required="!editingItem"
        />
      </div>
    </FormModal>

    <ConfirmModal
      :show="Boolean(deleteTarget)"
      title="Hapus Akun Petugas"
      :message="`Yakin ingin menghapus akun petugas '${deleteTarget?.name}'?`"
      confirm-text="Hapus"
      danger
      :loading="deleting"
      @confirm="confirmDelete"
      @cancel="deleteTarget = null"
    />
  </div>
</template>
