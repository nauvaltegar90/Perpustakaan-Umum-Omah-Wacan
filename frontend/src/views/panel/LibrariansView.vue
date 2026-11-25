<script setup>
import { ref, reactive, watch } from 'vue'
import * as librarianService from '@/services/librarianService'
import { usePaginatedList } from '@/composables/usePaginatedList'
import { useDebounce } from '@/composables/useDebounce'
import { useUiStore } from '@/stores/ui'
import DataTable from '@/components/DataTable.vue'
import PaginationBar from '@/components/PaginationBar.vue'
import SearchFilterBar from '@/components/SearchFilterBar.vue'
import FormModal from '@/components/FormModal.vue'
import ConfirmModal from '@/components/ConfirmModal.vue'
import { errorText, fieldErrors } from '@/utils/labels'
import { emailOk, passwordOk, hasErrors } from '@/utils/validate'

const ui = useUiStore()
const search = ref('')
const debounced = useDebounce(search)
const filters = reactive({ search: '' })
watch(debounced, (v) => (filters.search = v))
const { items, meta, loading, error, page, load } = usePaginatedList(
  librarianService.list,
  filters,
  10,
)

const columns = [
  { key: 'name', label: 'Nama' },
  { key: 'email', label: 'Email' },
]

const showForm = ref(false)
const editing = ref(null)
const form = reactive({ name: '', email: '', password: '', password_confirmation: '' })
const errs = ref({})
const formError = ref('')
const busy = ref(false)

function openForm(row) {
  editing.value = row
  Object.assign(form, {
    name: row?.name ?? '',
    email: row?.email ?? '',
    password: '',
    password_confirmation: '',
  })
  errs.value = {}
  formError.value = ''
  showForm.value = true
}

async function save() {
  const e = {}
  if (!form.name.trim()) e.name = 'Nama wajib diisi.'
  if (!emailOk(form.email)) e.email = 'Format email tidak valid.'
  const needPw = !editing.value || form.password
  if (needPw && !passwordOk(form.password))
    e.password = 'Kata sandi minimal 8 karakter dan harus memuat huruf dan angka.'
  if (needPw && form.password !== form.password_confirmation)
    e.password_confirmation = 'Konfirmasi kata sandi tidak sama.'
  errs.value = e
  if (hasErrors(e)) return
  busy.value = true
  formError.value = ''
  try {
    const payload = { name: form.name.trim(), email: form.email.trim() }
    if (needPw)
      Object.assign(payload, {
        password: form.password,
        password_confirmation: form.password_confirmation,
      })
    if (editing.value) await librarianService.update(editing.value.id, payload)
    else await librarianService.create(payload)
    ui.pushToast(
      'success',
      editing.value ? 'Akun petugas diperbarui.' : 'Akun petugas ditambahkan.',
    )
    showForm.value = false
    await load()
  } catch (err) {
    errs.value = fieldErrors(err)
    if (!err.handled && !hasErrors(errs.value)) formError.value = errorText(err)
  } finally {
    busy.value = false
  }
}

const delTarget = ref(null)
async function doDelete() {
  busy.value = true
  try {
    await librarianService.remove(delTarget.value.id)
    ui.pushToast('success', 'Akun petugas dihapus.')
    delTarget.value = null
    await load()
  } catch (err) {
    if (!err.handled) ui.pushToast('error', errorText(err))
    delTarget.value = null
  } finally {
    busy.value = false
  }
}
</script>

<template>
  <div>
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h1 class="ow-page-title mb-0">Petugas</h1>
      <button class="btn btn-primary" @click="openForm(null)">
        <i class="bi bi-plus-lg"></i>Tambah Petugas
      </button>
    </div>
    <SearchFilterBar v-model="search" placeholder="Cari nama atau email" />
    <DataTable
      :columns="columns"
      :rows="items"
      :loading="loading"
      :error="error"
      has-actions
      empty-text="Belum ada petugas."
      @retry="load"
    >
      <template #actions="{ row }">
        <button class="btn btn-sm btn-outline-primary me-1" @click="openForm(row)">Ubah</button>
        <button class="btn btn-sm btn-outline-danger" @click="delTarget = row">Hapus</button>
      </template>
    </DataTable>
    <PaginationBar :meta="meta" @change="page = $event" />

    <FormModal
      :show="showForm"
      :title="editing ? 'Ubah Petugas' : 'Tambah Petugas'"
      :busy="busy"
      :error="formError"
      @submit="save"
      @cancel="showForm = false"
    >
      <div class="mb-3">
        <label for="lname" class="form-label">Nama</label>
        <input
          id="lname"
          v-model="form.name"
          class="form-control"
          :class="{ 'is-invalid': errs.name }"
        />
        <div class="invalid-feedback">{{ errs.name }}</div>
      </div>
      <div class="mb-3">
        <label for="lemail" class="form-label">Email</label>
        <input
          id="lemail"
          v-model="form.email"
          type="email"
          class="form-control"
          :class="{ 'is-invalid': errs.email }"
        />
        <div class="invalid-feedback">{{ errs.email }}</div>
      </div>
      <div class="mb-3">
        <label for="lpw" class="form-label"
          >Kata sandi<span v-if="editing" class="text-muted">
            (kosongkan bila tidak diubah)</span
          ></label
        >
        <input
          id="lpw"
          v-model="form.password"
          type="password"
          class="form-control"
          :class="{ 'is-invalid': errs.password }"
          autocomplete="new-password"
        />
        <div class="invalid-feedback">{{ errs.password }}</div>
      </div>
      <div class="mb-3">
        <label for="lpwc" class="form-label">Ulangi kata sandi</label>
        <input
          id="lpwc"
          v-model="form.password_confirmation"
          type="password"
          class="form-control"
          :class="{ 'is-invalid': errs.password_confirmation }"
          autocomplete="new-password"
        />
        <div class="invalid-feedback">{{ errs.password_confirmation }}</div>
      </div>
    </FormModal>

    <ConfirmModal
      :show="!!delTarget"
      title="Hapus petugas"
      confirm-text="Hapus"
      danger
      :busy="busy"
      :message="`Hapus akun petugas ${delTarget?.name}?`"
      @confirm="doDelete"
      @cancel="delTarget = null"
    />
  </div>
</template>
