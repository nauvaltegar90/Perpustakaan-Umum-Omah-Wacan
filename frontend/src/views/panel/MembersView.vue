<script setup>
import { ref, reactive, watch } from 'vue'
import * as memberService from '@/services/memberService'
import { usePaginatedList } from '@/composables/usePaginatedList'
import { useDebounce } from '@/composables/useDebounce'
import { useUiStore } from '@/stores/ui'
import DataTable from '@/components/DataTable.vue'
import PaginationBar from '@/components/PaginationBar.vue'
import SearchFilterBar from '@/components/SearchFilterBar.vue'
import FormModal from '@/components/FormModal.vue'
import ConfirmModal from '@/components/ConfirmModal.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import { errorText, fieldErrors, identityTypes, identityOptions } from '@/utils/labels'
import { emailOk, passwordOk, phoneOk, hasErrors } from '@/utils/validate'

const ui = useUiStore()
const search = ref('')
const debounced = useDebounce(search)
const filters = reactive({ search: '', status: '', identity: '' })
watch(debounced, (v) => (filters.search = v))
const { items, meta, loading, error, page, load } = usePaginatedList(
  memberService.list,
  filters,
  10,
)

const columns = [
  { key: 'member_number', label: 'No. anggota' },
  { key: 'name', label: 'Nama' },
  { key: 'email', label: 'Email' },
  { key: 'phone', label: 'Telepon' },
  { key: 'active_books', label: 'Buku aktif' },
  { key: 'identity', label: 'Kartu identitas' },
  { key: 'status', label: 'Status' },
]

const showForm = ref(false)
const editing = ref(null)
const form = reactive({
  name: '',
  email: '',
  password: '',
  password_confirmation: '',
  phone: '',
  address: '',
  identity_type: '',
})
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
    phone: row?.phone ?? '',
    address: row?.address ?? '',
    identity_type: '',
  })
  errs.value = {}
  formError.value = ''
  showForm.value = true
}

async function save() {
  const e = {}
  if (!form.name.trim()) e.name = 'Nama wajib diisi.'
  if (!emailOk(form.email)) e.email = 'Format email tidak valid.'
  if (!editing.value) {
    if (!passwordOk(form.password))
      e.password = 'Kata sandi minimal 8 karakter dan harus memuat huruf dan angka.'
    if (form.password !== form.password_confirmation)
      e.password_confirmation = 'Konfirmasi kata sandi tidak sama.'
    if (!form.identity_type) e.identity_type = 'Pilih jenis kartu identitas.'
  }
  if (!phoneOk(form.phone)) e.phone = 'Nomor telepon tidak valid.'
  if (form.address.length > 500) e.address = 'Alamat terlalu panjang.'
  errs.value = e
  if (hasErrors(e)) return
  busy.value = true
  formError.value = ''
  try {
    const payload = {
      name: form.name.trim(),
      email: form.email.trim(),
      phone: form.phone.trim() || null,
      address: form.address.trim() || null,
    }
    if (editing.value) {
      await memberService.update(editing.value.id, payload)
      ui.pushToast('success', 'Data anggota diperbarui.')
    } else {
      const m = await memberService.create({
        ...payload,
        password: form.password,
        password_confirmation: form.password_confirmation,
        identity_type: form.identity_type,
      })
      ui.pushToast('success', `Anggota terdaftar dengan nomor ${m.member_number}.`)
    }
    showForm.value = false
    await load()
  } catch (err) {
    errs.value = fieldErrors(err)
    if (!err.handled && !hasErrors(errs.value)) formError.value = errorText(err)
  } finally {
    busy.value = false
  }
}

// atur ulang sandi
const pwTarget = ref(null)
const pw = reactive({ password: '', password_confirmation: '' })
const pwErrs = ref({})
const pwError = ref('')
function openPw(row) {
  pwTarget.value = row
  Object.assign(pw, { password: '', password_confirmation: '' })
  pwErrs.value = {}
  pwError.value = ''
}
async function savePw() {
  const e = {}
  if (!passwordOk(pw.password))
    e.password = 'Kata sandi minimal 8 karakter dan harus memuat huruf dan angka.'
  if (pw.password !== pw.password_confirmation)
    e.password_confirmation = 'Konfirmasi kata sandi tidak sama.'
  pwErrs.value = e
  if (hasErrors(e)) return
  busy.value = true
  try {
    await memberService.resetPassword(pwTarget.value.id, { ...pw })
    ui.pushToast('success', 'Kata sandi anggota diatur ulang.')
    pwTarget.value = null
  } catch (err) {
    pwErrs.value = fieldErrors(err)
    if (!err.handled && !hasErrors(pwErrs.value)) pwError.value = errorText(err)
  } finally {
    busy.value = false
  }
}

// verifikasi kartu identitas di meja (anggota yang daftar sendiri)
const idTarget = ref(null)
const idType = ref('')
const idError = ref('')
function openVerify(row) {
  idTarget.value = row
  idType.value = row.identity_type ?? ''
  idError.value = ''
}
async function saveVerify() {
  if (!idType.value) {
    idError.value = 'Pilih jenis kartu yang ditunjukkan.'
    return
  }
  busy.value = true
  try {
    await memberService.verifyIdentity(idTarget.value.id, idType.value)
    ui.pushToast('success', `Identitas ${idTarget.value.name} terverifikasi.`)
    idTarget.value = null
    await load()
  } catch (err) {
    if (!err.handled) idError.value = errorText(err)
  } finally {
    busy.value = false
  }
}

// nonaktif / aktif / hapus
const toggleTarget = ref(null)
async function doToggle() {
  busy.value = true
  const m = toggleTarget.value
  try {
    if (m.status === 'active') await memberService.deactivate(m.id)
    else await memberService.activate(m.id)
    ui.pushToast(
      'success',
      m.status === 'active' ? 'Anggota dinonaktifkan.' : 'Anggota diaktifkan kembali.',
    )
    toggleTarget.value = null
    await load()
  } catch (err) {
    if (!err.handled) ui.pushToast('error', errorText(err))
    toggleTarget.value = null
  } finally {
    busy.value = false
  }
}

const delTarget = ref(null)
async function doDelete() {
  busy.value = true
  try {
    await memberService.remove(delTarget.value.id)
    ui.pushToast('success', 'Anggota dihapus.')
    delTarget.value = null
    await load()
  } catch (err) {
    if (!err.handled) {
      const extra =
        err.response?.data?.code === 'IN_USE'
          ? ' Coba nonaktifkan anggota ini sebagai gantinya.'
          : ''
      ui.pushToast('error', errorText(err) + extra)
    }
    delTarget.value = null
  } finally {
    busy.value = false
  }
}
</script>

<template>
  <div>
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h1 class="ow-page-title mb-0">Anggota</h1>
      <button class="btn btn-primary" @click="openForm(null)">
        <i class="bi bi-plus-lg"></i>Daftarkan Anggota
      </button>
    </div>
    <SearchFilterBar v-model="search" placeholder="Cari nama, email, atau nomor anggota">
      <select v-model="filters.status" class="form-select w-auto" aria-label="Status anggota">
        <option value="">Semua status</option>
        <option value="active">Aktif</option>
        <option value="inactive">Nonaktif</option>
      </select>
      <select v-model="filters.identity" class="form-select w-auto" aria-label="Kartu identitas">
        <option value="">Semua kartu identitas</option>
        <option value="unverified">Belum dicek</option>
        <option value="verified">Sudah dicek</option>
      </select>
    </SearchFilterBar>
    <DataTable
      :columns="columns"
      :rows="items"
      :loading="loading"
      :error="error"
      has-actions
      empty-text="Belum ada anggota."
      @retry="load"
    >
      <template #cell-phone="{ row }">{{ row.phone || '-' }}</template>
      <template #cell-identity="{ row }">
        <span v-if="row.identity_verified" class="ow-id">{{
          identityTypes[row.identity_type] ?? 'Sudah dicek'
        }}</span>
        <span v-else class="ow-id is-pending">Belum dicek</span>
      </template>
      <template #cell-status="{ row }"><StatusBadge type="active" :value="row.status" /></template>
      <template #actions="{ row }">
        <button
          v-if="!row.identity_verified"
          class="btn btn-sm btn-primary"
          @click="openVerify(row)"
        >
          Verifikasi identitas
        </button>
        <button class="btn btn-sm btn-outline-primary" @click="openForm(row)">Ubah</button>
        <button class="btn btn-sm btn-outline-primary" @click="openPw(row)">
          Atur ulang sandi
        </button>
        <button class="btn btn-sm btn-outline-secondary" @click="toggleTarget = row">
          {{ row.status === 'active' ? 'Nonaktifkan' : 'Aktifkan' }}
        </button>
        <button class="btn btn-sm btn-outline-danger" @click="delTarget = row">Hapus</button>
      </template>
    </DataTable>
    <PaginationBar :meta="meta" @change="page = $event" />

    <FormModal
      :show="showForm"
      :title="editing ? 'Ubah Anggota' : 'Daftarkan Anggota'"
      :busy="busy"
      :error="formError"
      @submit="save"
      @cancel="showForm = false"
    >
      <div class="mb-3">
        <label for="mname" class="form-label">Nama</label>
        <input
          id="mname"
          v-model="form.name"
          class="form-control"
          :class="{ 'is-invalid': errs.name }"
        />
        <div class="invalid-feedback">{{ errs.name }}</div>
      </div>
      <div class="mb-3">
        <label for="memail" class="form-label">Email</label>
        <input
          id="memail"
          v-model="form.email"
          type="email"
          class="form-control"
          :class="{ 'is-invalid': errs.email }"
        />
        <div class="invalid-feedback">{{ errs.email }}</div>
      </div>
      <template v-if="!editing">
        <div class="mb-3">
          <label for="mpw" class="form-label">Kata sandi</label>
          <input
            id="mpw"
            v-model="form.password"
            type="password"
            class="form-control"
            :class="{ 'is-invalid': errs.password }"
            autocomplete="new-password"
          />
          <div class="invalid-feedback">{{ errs.password }}</div>
        </div>
        <div class="mb-3">
          <label for="mpwc" class="form-label">Ulangi kata sandi</label>
          <input
            id="mpwc"
            v-model="form.password_confirmation"
            type="password"
            class="form-control"
            :class="{ 'is-invalid': errs.password_confirmation }"
            autocomplete="new-password"
          />
          <div class="invalid-feedback">{{ errs.password_confirmation }}</div>
        </div>
        <div class="mb-3">
          <label for="midtype" class="form-label">Kartu identitas yang dicek</label>
          <select
            id="midtype"
            v-model="form.identity_type"
            class="form-select"
            :class="{ 'is-invalid': errs.identity_type }"
          >
            <option value="" disabled>Pilih jenis kartu</option>
            <option v-for="o in identityOptions" :key="o.value" :value="o.value">
              {{ o.label }}
            </option>
          </select>
          <div class="invalid-feedback">{{ errs.identity_type }}</div>
          <div class="form-text">Hanya jenis kartu yang dicatat, nomornya tidak disimpan.</div>
        </div>
      </template>
      <div class="mb-3">
        <label for="mphone" class="form-label">Telepon</label>
        <input
          id="mphone"
          v-model="form.phone"
          class="form-control"
          :class="{ 'is-invalid': errs.phone }"
        />
        <div class="invalid-feedback">{{ errs.phone }}</div>
      </div>
      <div class="mb-3">
        <label for="maddr" class="form-label">Alamat</label>
        <textarea
          id="maddr"
          v-model="form.address"
          rows="2"
          class="form-control"
          :class="{ 'is-invalid': errs.address }"
        ></textarea>
        <div class="invalid-feedback">{{ errs.address }}</div>
      </div>
    </FormModal>

    <FormModal
      :show="!!pwTarget"
      :title="`Atur ulang sandi — ${pwTarget?.name}`"
      :busy="busy"
      :error="pwError"
      @submit="savePw"
      @cancel="pwTarget = null"
    >
      <div class="mb-3">
        <label for="rpw" class="form-label">Kata sandi baru</label>
        <input
          id="rpw"
          v-model="pw.password"
          type="password"
          class="form-control"
          :class="{ 'is-invalid': pwErrs.password }"
          autocomplete="new-password"
        />
        <div class="invalid-feedback">{{ pwErrs.password }}</div>
      </div>
      <div class="mb-3">
        <label for="rpwc" class="form-label">Ulangi kata sandi baru</label>
        <input
          id="rpwc"
          v-model="pw.password_confirmation"
          type="password"
          class="form-control"
          :class="{ 'is-invalid': pwErrs.password_confirmation }"
          autocomplete="new-password"
        />
        <div class="invalid-feedback">{{ pwErrs.password_confirmation }}</div>
      </div>
    </FormModal>

    <FormModal
      :show="!!idTarget"
      title="Verifikasi kartu identitas"
      :busy="busy"
      :error="idError"
      @submit="saveVerify"
      @cancel="idTarget = null"
    >
      <p>
        Cocokkan nama di kartu dengan <strong>{{ idTarget?.name }}</strong> ({{
          idTarget?.member_number
        }}). Kartu harus atas nama anggota sendiri.
      </p>
      <label for="vidtype" class="form-label">Kartu yang ditunjukkan</label>
      <select id="vidtype" v-model="idType" class="form-select">
        <option value="" disabled>Pilih jenis kartu</option>
        <option v-for="o in identityOptions" :key="o.value" :value="o.value">
          {{ o.label }}
        </option>
      </select>
      <div class="form-text">Setelah diverifikasi, anggota bisa langsung meminjam buku.</div>
    </FormModal>

    <ConfirmModal
      :show="!!toggleTarget"
      :title="toggleTarget?.status === 'active' ? 'Nonaktifkan anggota' : 'Aktifkan anggota'"
      :confirm-text="toggleTarget?.status === 'active' ? 'Nonaktifkan' : 'Aktifkan'"
      :busy="busy"
      :message="`${toggleTarget?.status === 'active' ? 'Nonaktifkan' : 'Aktifkan kembali'} anggota ${toggleTarget?.name}?`"
      @confirm="doToggle"
      @cancel="toggleTarget = null"
    />
    <ConfirmModal
      :show="!!delTarget"
      title="Hapus anggota"
      confirm-text="Hapus"
      danger
      :busy="busy"
      :message="`Hapus anggota ${delTarget?.name}? Tindakan ini tidak dapat dibatalkan.`"
      @confirm="doDelete"
      @cancel="delTarget = null"
    />
  </div>
</template>

<style scoped>
.ow-id {
  font-size: 0.875rem;
  white-space: nowrap;
}
.ow-id.is-pending {
  font-weight: 700;
  color: var(--ow-soga);
}
</style>
