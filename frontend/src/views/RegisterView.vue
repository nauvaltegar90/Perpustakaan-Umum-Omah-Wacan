<script setup>
import { ref, reactive, onMounted } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useUiStore } from '@/stores/ui'
import * as libraryInfo from '@/services/libraryInfoService'
import { identityOptions, errorText, fieldErrors } from '@/utils/labels'
import { emailOk, passwordOk, phoneRequiredOk, hasErrors } from '@/utils/validate'
import CaptchaField from '@/components/CaptchaField.vue'

/*
 * Daftar mandiri. Akun langsung aktif dan langsung masuk, tetapi buku baru bisa
 * dipinjam setelah petugas mencocokkan kartu identitas di meja (sekali saja).
 */
const auth = useAuthStore()
const ui = useUiStore()
const router = useRouter()

const form = reactive({
  name: '',
  email: '',
  phone: '',
  address: '',
  identity_type: '',
  password: '',
  password_confirmation: '',
  identity_confirmed: false,
  captcha_id: '',
  captcha_answer: '',
})
const captcha = ref(null)
const errs = ref({})
const formError = ref('')
const busy = ref(false)
const show = ref(false)

const info = ref(null)
const dotted = (t) =>
  String(t ?? '')
    .slice(0, 5)
    .replace(':', '.')
onMounted(async () => {
  try {
    info.value = await libraryInfo.get()
  } catch {
    info.value = null
  }
})

function validate() {
  const e = {}
  if (!form.name.trim()) e.name = 'Nama wajib diisi.'
  else if (form.name.trim().length > 100) e.name = 'Nama terlalu panjang.'
  if (!form.email.trim()) e.email = 'Email wajib diisi.'
  else if (!emailOk(form.email.trim())) e.email = 'Format email tidak valid.'
  if (!form.phone.trim()) e.phone = 'Nomor telepon wajib diisi.'
  else if (!phoneRequiredOk(form.phone)) e.phone = 'Nomor telepon tidak valid.'
  if (form.address.length > 500) e.address = 'Alamat terlalu panjang.'
  if (!form.identity_type) e.identity_type = 'Pilih kartu identitas yang akan kamu bawa.'
  if (!passwordOk(form.password))
    e.password = 'Kata sandi minimal 8 karakter dan harus memuat huruf dan angka.'
  if (form.password !== form.password_confirmation)
    e.password_confirmation = 'Konfirmasi kata sandi tidak sama.'
  if (!form.identity_confirmed) e.identity_confirmed = 'Centang pernyataan ini untuk melanjutkan.'
  if (!form.captcha_answer.trim())
    e.captcha_answer = captcha.value?.emptyMessage ?? 'Selesaikan CAPTCHA dulu.'
  errs.value = e
  return !hasErrors(e)
}

async function submit() {
  formError.value = ''
  if (!validate()) {
    document.querySelector('.ow-regform .is-invalid')?.focus()
    return
  }
  busy.value = true
  try {
    const user = await auth.register({
      ...form,
      name: form.name.trim(),
      email: form.email.trim(),
      phone: form.phone.trim(),
      address: form.address.trim() || null,
      captcha_answer: form.captcha_answer.trim(),
    })
    ui.pushToast('success', `Pendaftaran berhasil. Nomor anggotamu ${user.member?.member_number}.`)
    // Area anggota baru terbuka setelah kode dari email dimasukkan.
    router.push({ name: user.email_verified === false ? 'verify-email' : 'member-home' })
  } catch (err) {
    const fe = fieldErrors(err)
    if (fe.captcha_id && !fe.captcha_answer) fe.captcha_answer = fe.captcha_id
    errs.value = fe
    if (!err.handled && !hasErrors(errs.value)) formError.value = errorText(err)
    // Soal sudah terpakai di percobaan ini, jadi selalu diganti.
    captcha.value?.refresh()
  } finally {
    busy.value = false
  }
}
</script>

<template>
  <div class="ow-reg">
    <header class="ow-reg__head">
      <h1 class="ow-page-title">Daftar anggota</h1>
      <p class="ow-reg__lede">
        Isi formulir ini dan akunmu langsung aktif. Kamu bisa langsung memesan buku dari katalog.
      </p>
    </header>

    <div class="ow-reg__grid">
      <form class="ow-regform" novalidate @submit.prevent="submit">
        <div v-if="formError" class="alert alert-danger" role="alert">{{ formError }}</div>

        <fieldset>
          <legend>Data diri</legend>
          <div class="mb-3">
            <label for="rname" class="form-label">Nama lengkap</label>
            <input
              id="rname"
              v-model="form.name"
              class="form-control"
              :class="{ 'is-invalid': errs.name }"
              autocomplete="name"
              aria-describedby="rname-hint"
            />
            <div id="rname-hint" class="form-text">Tulis sesuai kartu identitasmu.</div>
            <div class="invalid-feedback">{{ errs.name }}</div>
          </div>
          <div class="row g-3 mb-3">
            <div class="col-sm-6">
              <label for="remail" class="form-label">Email</label>
              <input
                id="remail"
                v-model="form.email"
                type="email"
                class="form-control"
                :class="{ 'is-invalid': errs.email }"
                autocomplete="email"
              />
              <div class="invalid-feedback">{{ errs.email }}</div>
            </div>
            <div class="col-sm-6">
              <label for="rphone" class="form-label">Nomor telepon / WhatsApp</label>
              <input
                id="rphone"
                v-model="form.phone"
                type="tel"
                inputmode="tel"
                class="form-control"
                :class="{ 'is-invalid': errs.phone }"
                autocomplete="tel"
                placeholder="08xxxxxxxxxx"
              />
              <div class="invalid-feedback">{{ errs.phone }}</div>
            </div>
          </div>
          <div class="mb-1">
            <label for="raddr" class="form-label"
              >Alamat <span class="ow-optional">(boleh dikosongkan)</span></label
            >
            <textarea
              id="raddr"
              v-model="form.address"
              rows="2"
              class="form-control"
              :class="{ 'is-invalid': errs.address }"
              autocomplete="street-address"
            ></textarea>
            <div class="invalid-feedback">{{ errs.address }}</div>
          </div>
        </fieldset>

        <fieldset :class="{ 'is-invalid': errs.identity_type }">
          <legend>Kartu identitas yang akan kamu bawa</legend>
          <p class="ow-fieldnote">
            Kartu harus atas nama kamu sendiri. Nomornya tidak perlu diisi dan tidak disimpan.
          </p>
          <div class="ow-idcards" role="radiogroup" aria-label="Kartu identitas">
            <label
              v-for="o in identityOptions"
              :key="o.value"
              class="ow-idcard"
              :class="{ 'is-checked': form.identity_type === o.value }"
            >
              <input
                v-model="form.identity_type"
                type="radio"
                name="identity_type"
                :value="o.value"
                class="form-check-input"
                :class="{ 'is-invalid': errs.identity_type }"
              />
              <span>{{ o.label }}</span>
            </label>
          </div>
          <div v-if="errs.identity_type" class="ow-error">{{ errs.identity_type }}</div>
        </fieldset>

        <fieldset>
          <legend>Kata sandi</legend>
          <div class="row g-3">
            <div class="col-sm-6">
              <label for="rpw" class="form-label">Kata sandi</label>
              <input
                id="rpw"
                v-model="form.password"
                :type="show ? 'text' : 'password'"
                class="form-control"
                :class="{ 'is-invalid': errs.password }"
                autocomplete="new-password"
                aria-describedby="rpw-hint"
              />
              <div id="rpw-hint" class="form-text">Minimal 8 karakter, berisi huruf dan angka.</div>
              <div class="invalid-feedback">{{ errs.password }}</div>
            </div>
            <div class="col-sm-6">
              <label for="rpwc" class="form-label">Ulangi kata sandi</label>
              <input
                id="rpwc"
                v-model="form.password_confirmation"
                :type="show ? 'text' : 'password'"
                class="form-control"
                :class="{ 'is-invalid': errs.password_confirmation }"
                autocomplete="new-password"
              />
              <div class="invalid-feedback">{{ errs.password_confirmation }}</div>
            </div>
          </div>
          <div class="form-check mt-2">
            <input id="rshow" v-model="show" type="checkbox" class="form-check-input" />
            <label for="rshow" class="form-check-label">Tampilkan kata sandi</label>
          </div>
        </fieldset>

        <div class="ow-pledge" :class="{ 'is-invalid': errs.identity_confirmed }">
          <div class="form-check">
            <input
              id="rpledge"
              v-model="form.identity_confirmed"
              type="checkbox"
              class="form-check-input"
              :class="{ 'is-invalid': errs.identity_confirmed }"
            />
            <label for="rpledge" class="form-check-label">
              Saya akan menunjukkan kartu identitas tersebut di meja petugas sebelum meminjam buku.
            </label>
          </div>
          <div v-if="errs.identity_confirmed" class="ow-error">{{ errs.identity_confirmed }}</div>
        </div>

        <CaptchaField
          ref="captcha"
          v-model="form.captcha_answer"
          v-model:id="form.captcha_id"
          input-id="rcaptcha"
          :error="errs.captcha_answer"
          class="ow-reg__captcha"
        />

        <button type="submit" class="btn btn-primary ow-reg__submit" :disabled="busy">
          <span v-if="busy" class="spinner-border spinner-border-sm"></span>Daftar
        </button>
        <p class="ow-reg__login">Sudah punya akun? <RouterLink to="/login">Login</RouterLink></p>
      </form>

      <aside class="ow-reg__aside" aria-labelledby="after-title">
        <h2 id="after-title" class="h5">Setelah mendaftar</h2>
        <ol class="ow-reg__steps">
          <li>
            <strong>Pesan buku dari katalog.</strong>
            <span
              >Akunmu langsung aktif<template v-if="info">
                dan bisa memesan sampai {{ info.max_books }} buku</template
              >.</span
            >
          </li>
          <li>
            <strong>Ambil di meja petugas.</strong>
            <span
              >Datang<template v-if="info">
                dalam {{ info.pickup_days }} hari, pukul {{ dotted(info.opening_time) }}–{{
                  dotted(info.closing_time)
                }}
                WIB</template
              >.</span
            >
          </li>
          <li>
            <strong>Tunjukkan kartu identitasmu.</strong>
            <span>Hanya pada peminjaman pertama. Setelah itu tidak ditanya lagi.</span>
          </li>
        </ol>
        <p class="ow-reg__nocard">
          Belum punya kartu identitas atas nama sendiri? Pendaftaran belum bisa dilakukan.
        </p>
      </aside>
    </div>
  </div>
</template>

<style scoped>
.ow-reg {
  max-width: 1040px;
  margin-inline: auto;
}
.ow-reg__lede {
  color: var(--ow-ink-soft);
  font-size: 1.05rem;
  margin: 0.5rem 0 1.75rem;
  max-width: 60ch;
}
.ow-reg__grid {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 300px;
  gap: 2rem;
  align-items: start;
}
.ow-regform {
  background: var(--ow-surface);
  border: 1px solid var(--ow-line);
  border-radius: 14px;
  padding: 1.75rem;
}
.ow-regform fieldset {
  margin-bottom: 1.5rem;
  padding-bottom: 1.5rem;
  border-bottom: 1px solid var(--ow-line);
}
.ow-regform legend {
  font-size: 1.05rem;
  font-weight: 700;
  margin-bottom: 0.85rem;
}
.ow-optional {
  font-weight: 400;
  color: var(--ow-ink-soft);
}
.ow-fieldnote {
  font-size: 0.9rem;
  color: var(--ow-ink-soft);
  margin: -0.4rem 0 0.85rem;
}
.ow-idcards {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.6rem;
}
.ow-idcard {
  display: flex;
  align-items: center;
  gap: 0.6rem;
  min-height: 48px;
  padding: 0.6rem 0.85rem;
  border: 1px solid var(--ow-line);
  border-radius: 8px;
  cursor: pointer;
  font-weight: 600;
}
.ow-idcard .form-check-input {
  margin: 0;
  flex: none;
}
.ow-idcard:hover {
  border-color: var(--ow-tarum);
}
.ow-idcard.is-checked {
  border-color: var(--ow-tarum);
  background: var(--ow-tarum-tint);
}
.ow-error {
  margin-top: 0.4rem;
  font-size: 0.875em;
  color: var(--ow-bata);
}
.ow-pledge {
  padding: 0.85rem 1rem;
  border-radius: 8px;
  background: var(--ow-paper);
  margin-bottom: 1.25rem;
}
.ow-pledge.is-invalid {
  box-shadow: inset 0 0 0 1px var(--ow-bata);
}
.ow-reg__captcha {
  margin-bottom: 1.25rem;
}
.ow-reg__submit {
  width: 100%;
}
.ow-reg__login {
  text-align: center;
  margin: 1rem 0 0;
  color: var(--ow-ink-soft);
}
.ow-reg__aside {
  position: sticky;
  top: 1.5rem;
  padding: 1.5rem;
  border-radius: 14px;
  background: var(--ow-tarum-dark);
  color: #e9ecf4;
}
.ow-reg__aside h2 {
  color: #fff;
  font-family: var(--ow-font-ui);
  font-weight: 700;
  margin-bottom: 1rem;
}
.ow-reg__steps {
  list-style: none;
  counter-reset: step;
  padding: 0;
  margin: 0 0 1.25rem;
}
.ow-reg__steps li {
  counter-increment: step;
  position: relative;
  padding: 0 0 1rem 2.4rem;
  display: flex;
  flex-direction: column;
  gap: 0.15rem;
  font-size: 0.925rem;
}
.ow-reg__steps li::before {
  content: counter(step);
  position: absolute;
  left: 0;
  top: -0.05rem;
  width: 1.7rem;
  height: 1.7rem;
  border-radius: 50%;
  display: grid;
  place-items: center;
  font-weight: 700;
  font-size: 0.85rem;
  background: var(--ow-paper);
  color: var(--ow-tarum-dark);
}
.ow-reg__steps strong {
  color: #fff;
}
.ow-reg__nocard {
  margin: 0;
  padding-top: 1rem;
  border-top: 1px solid rgba(255, 255, 255, 0.18);
  font-size: 0.875rem;
}

@media (max-width: 991.98px) {
  .ow-reg__grid {
    grid-template-columns: 1fr;
  }
  .ow-reg__aside {
    position: static;
    order: -1;
  }
}
@media (max-width: 575.98px) {
  .ow-regform {
    padding: 1.25rem;
  }
  .ow-idcards {
    grid-template-columns: 1fr;
  }
}
</style>
