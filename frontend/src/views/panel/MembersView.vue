<script setup>
import { ref, watch, onMounted } from 'vue'
import { useUiStore } from '@/stores/ui'
import memberService from '@/services/memberService'
import { useDebounce } from '@/composables/useDebounce'
import StatusBadge from '@/components/StatusBadge.vue'
import PaginationBar from '@/components/PaginationBar.vue'
import FormModal from '@/components/FormModal.vue'
import ConfirmModal from '@/components/ConfirmModal.vue'
import LoadingSpinner from '@/components/LoadingSpinner.vue'
import AlertMessage from '@/components/AlertMessage.vue'
import EmptyState from '@/components/EmptyState.vue'

const ui = useUiStore()

const members = ref([])
const meta = ref({ current_page: 1, last_page: 1, per_page: 10, total: 0 })
const loading = ref(true)
const error = ref('')

const searchInput = ref('')
const debouncedSearch = useDebounce(searchInput, 400)
const statusFilter = ref('')
const currentPage = ref(1)

const showMemberModal = ref(false)
const editingMember = ref(null)
const savingMember = ref(false)
const memberErrorMsg = ref('')
const memberErrors = ref({})
const memberForm = ref({
  name: '',
  email: '',
  password: '',
  password_confirmation: '',
  phone: '',
  address: '',
})

const resetTarget = ref(null)
const resetForm = ref({ password: '', password_confirmation: '' })
const resetting = ref(false)
const resetError = ref('')

const confirmAction = ref(null)
const actionLoading = ref(false)

async function loadMembers() {
  loading.value = true
  error.value = ''
  try {
    const params = { page: currentPage.value }
    if (debouncedSearch.value.trim()) params.search = debouncedSearch.value.trim()
    if (statusFilter.value) params.status = statusFilter.value

    const res = await memberService.list(params)
    members.value = res.data?.data || []
    if (res.data?.meta) meta.value = res.data.meta
  } catch (err) {
    error.value = err.response?.data?.message || 'Data gagal dimuat. Coba lagi.'
  } finally {
    loading.value = false
  }
}

watch([debouncedSearch, statusFilter], () => {
  currentPage.value = 1
  loadMembers()
})

function openCreate() {
  editingMember.value = null
  memberErrorMsg.value = ''
  memberErrors.value = {}
  memberForm.value = {
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
    phone: '',
    address: '',
  }
  showMemberModal.value = true
}

function openEdit(m) {
  editingMember.value = m
  memberErrorMsg.value = ''
  memberErrors.value = {}
  memberForm.value = {
    name: m.name,
    email: m.email,
    password: '',
    password_confirmation: '',
    phone: m.phone || '',
    address: m.address || '',
  }
  showMemberModal.value = true
}

async function submitMember() {
  savingMember.value = true
  memberErrorMsg.value = ''
  memberErrors.value = {}

  try {
    if (editingMember.value) {
      await memberService.update(editingMember.value.id, {
        name: memberForm.value.name.trim(),
        email: memberForm.value.email.trim(),
        phone: memberForm.value.phone.trim() || null,
        address: memberForm.value.address.trim() || null,
      })
      ui.pushToast('success', 'Perubahan disimpan.')
    } else {
      const res = await memberService.create({
        name: memberForm.value.name.trim(),
        email: memberForm.value.email.trim(),
        password: memberForm.value.password,
        password_confirmation: memberForm.value.password_confirmation,
        phone: memberForm.value.phone.trim() || null,
        address: memberForm.value.address.trim() || null,
      })
      const num = res.data?.data?.member_number || ''
      ui.pushToast('success', `Anggota terdaftar dengan nomor ${num}.`)
    }
    showMemberModal.value = false
    await loadMembers()
  } catch (err) {
    memberErrorMsg.value = err.response?.data?.message || 'Gagal menyimpan data anggota.'
    memberErrors.value = err.response?.data?.errors || {}
  } finally {
    savingMember.value = false
  }
}

function openResetPassword(m) {
  resetTarget.value = m
  resetError.value = ''
  resetForm.value = { password: '', password_confirmation: '' }
}

async function submitResetPassword() {
  resetting.value = true
  resetError.value = ''
  try {
    await memberService.resetPassword(resetTarget.value.id, resetForm.value)
    ui.pushToast('success', 'Perubahan disimpan.')
    resetTarget.value = null
  } catch (err) {
    resetError.value = err.response?.data?.message || 'Gagal mengatur ulang kata sandi.'
  } finally {
    resetting.value = false
  }
}

async function executeConfirmAction() {
  if (!confirmAction.value) return
  actionLoading.value = true
  const { type, member } = confirmAction.value
  try {
    if (type === 'deactivate') {
      await memberService.deactivate(member.id)
      ui.pushToast('success', 'Anggota dinonaktifkan.')
    } else if (type === 'activate') {
      await memberService.activate(member.id)
      ui.pushToast('success', 'Perubahan disimpan.')
    } else if (type === 'delete') {
      await memberService.remove(member.id)
      ui.pushToast('success', 'Perubahan disimpan.')
    }
    confirmAction.value = null
    await loadMembers()
  } catch (err) {
    const resData = err.response?.data || {}
    if (resData.code === 'IN_USE') {
      ui.pushToast(
        'danger',
        `${resData.message} Gunakan opsi Nonaktifkan jika anggota sudah tidak aktif.`,
      )
    } else {
      ui.pushToast('danger', resData.message || 'Aksi gagal diproses.')
    }
    confirmAction.value = null
  } finally {
    actionLoading.value = false
  }
}

onMounted(loadMembers)
</script>
<template>
  <div>
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
      <div>
        <h1 class="h3 mb-1" style="color: var(--ow-primary)">Kelola Anggota</h1>
        <p class="text-ow-muted mb-0">
          Daftarkan anggota baru di meja layanan dan kelola status keanggotaan.
        </p>
      </div>
      <button type="button" class="btn btn-ow-primary px-3" @click="openCreate">
        + Daftarkan Anggota
      </button>
    </div>

    <div class="ow-card p-3 mb-4">
      <div class="row g-2">
        <div class="col-12 col-md-8">
          <input
            v-model="searchInput"
            type="search"
            class="form-control form-control-sm"
            placeholder="Cari nama, email, atau nomor anggota (AGT-...)..."
          />
        </div>
        <div class="col-12 col-md-4">
          <select v-model="statusFilter" class="form-select form-select-sm">
            <option value="">Semua Status</option>
            <option value="active">Aktif</option>
            <option value="inactive">Nonaktif</option>
          </select>
        </div>
      </div>
    </div>

    <LoadingSpinner v-if="loading" />
    <AlertMessage v-else-if="error" :message="error" retryable @retry="loadMembers" />
    <EmptyState v-else-if="members.length === 0" message="Belum ada data anggota." />

    <div v-else class="ow-card overflow-hidden">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
          <thead class="table-light">
            <tr>
              <th>Nomor</th>
              <th>Nama & Email</th>
              <th>Telepon</th>
              <th>Buku Aktif</th>
              <th>Status</th>
              <th class="text-end">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="m in members" :key="m.id">
              <td class="fw-bold">{{ m.member_number }}</td>
              <td>
                <div class="fw-medium">{{ m.name }}</div>
                <div class="text-ow-muted">{{ m.email }}</div>
              </td>
              <td>{{ m.phone || '-' }}</td>
              <td>{{ m.active_books ?? 0 }}</td>
              <td><StatusBadge type="member" :value="m.status" /></td>
              <td class="text-end text-nowrap">
                <button
                  type="button"
                  class="btn btn-sm btn-outline-secondary me-1"
                  @click="openEdit(m)"
                >
                  Ubah
                </button>
                <button
                  type="button"
                  class="btn btn-sm btn-outline-secondary me-1"
                  @click="openResetPassword(m)"
                >
                  Atur Sandi
                </button>
                <button
                  v-if="m.status === 'active'"
                  type="button"
                  class="btn btn-sm btn-outline-warning me-1"
                  @click="confirmAction = { type: 'deactivate', member: m }"
                >
                  Nonaktifkan
                </button>
                <button
                  v-else
                  type="button"
                  class="btn btn-sm btn-outline-success me-1"
                  @click="confirmAction = { type: 'activate', member: m }"
                >
                  Aktifkan
                </button>
                <button
                  type="button"
                  class="btn btn-sm btn-outline-danger"
                  @click="confirmAction = { type: 'delete', member: m }"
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
              loadMembers()
            }
          "
        />
      </div>
    </div>

    <FormModal
      :show="showMemberModal"
      :title="editingMember ? 'Ubah Data Anggota' : 'Daftarkan Anggota Baru'"
      :loading="savingMember"
      @submit="submitMember"
      @close="showMemberModal = false"
    >
      <div v-if="memberErrorMsg" class="alert alert-danger py-2 small">{{ memberErrorMsg }}</div>

      <div class="mb-3">
        <label class="form-label">Nama Lengkap *</label>
        <input v-model="memberForm.name" type="text" class="form-control" required />
      </div>
      <div class="mb-3">
        <label class="form-label">Email *</label>
        <input v-model="memberForm.email" type="email" class="form-control" required />
      </div>

      <template v-if="!editingMember">
        <div class="mb-3">
          <label class="form-label">Kata Sandi (diketik langsung oleh anggota) *</label>
          <input v-model="memberForm.password" type="password" class="form-control" required />
          <div class="form-text">Minimal 8 karakter, wajib memuat huruf dan angka.</div>
        </div>
        <div class="mb-3">
          <label class="form-label">Konfirmasi Kata Sandi *</label>
          <input
            v-model="memberForm.password_confirmation"
            type="password"
            class="form-control"
            required
          />
        </div>
      </template>

      <div class="mb-3">
        <label class="form-label">Nomor Telepon</label>
        <input v-model="memberForm.phone" type="text" class="form-control" />
      </div>
      <div class="mb-0">
        <label class="form-label">Alamat</label>
        <textarea v-model="memberForm.address" class="form-control" rows="2"></textarea>
      </div>
    </FormModal>

    <FormModal
      :show="Boolean(resetTarget)"
      :title="`Atur Ulang Sandi — ${resetTarget?.name}`"
      :loading="resetting"
      @submit="submitResetPassword"
      @close="resetTarget = null"
    >
      <div v-if="resetError" class="alert alert-danger py-2 small">{{ resetError }}</div>
      <div class="mb-3">
        <label class="form-label">Kata Sandi Baru *</label>
        <input v-model="resetForm.password" type="password" class="form-control" required />
        <div class="form-text">Minimal 8 karakter, wajib memuat huruf dan angka.</div>
      </div>
      <div class="mb-0">
        <label class="form-label">Konfirmasi Kata Sandi Baru *</label>
        <input
          v-model="resetForm.password_confirmation"
          type="password"
          class="form-control"
          required
        />
      </div>
    </FormModal>

    <ConfirmModal
      :show="Boolean(confirmAction)"
      :title="
        confirmAction?.type === 'deactivate'
          ? 'Nonaktifkan Anggota'
          : confirmAction?.type === 'activate'
            ? 'Aktifkan Anggota'
            : 'Hapus Anggota'
      "
      :message="
        confirmAction?.type === 'deactivate'
          ? `Nonaktifkan akun ${confirmAction?.member?.name}? Anggota tidak akan bisa login atau memesan buku.`
          : confirmAction?.type === 'activate'
            ? `Aktifkan kembali akun ${confirmAction?.member?.name}?`
            : `Hapus permanen anggota ${confirmAction?.member?.name}? (Hanya berhasil jika belum pernah bertransaksi).`
      "
      :danger="confirmAction?.type !== 'activate'"
      :loading="actionLoading"
      @confirm="executeConfirmAction"
      @cancel="confirmAction = null"
    />
  </div>
</template>
