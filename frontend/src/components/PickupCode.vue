<script setup>
import { ref, watch } from 'vue'

/*
 * Kode pengambilan milik anggota: teks besar untuk disebutkan, dan QR berisi teks
 * yang sama untuk dipindai alat pemindai di meja petugas. QR digambar di browser
 * oleh library "qrcode" (dimuat saat dibutuhkan), tanpa layanan luar.
 */
const props = defineProps({ code: { type: String, required: true } })

const qr = ref('')
watch(
  () => props.code,
  async (code) => {
    qr.value = ''
    try {
      const { toDataURL } = await import('qrcode')
      qr.value = await toDataURL(code, {
        errorCorrectionLevel: 'M',
        margin: 1,
        width: 240,
        color: { dark: '#1a4434', light: '#ffffff' },
      })
    } catch {
      qr.value = '' // teks kode tetap bisa dipakai
    }
  },
  { immediate: true },
)
</script>

<template>
  <section class="ow-pickup" aria-label="Kode pengambilan">
    <div class="ow-pickup__text">
      <p class="ow-pickup__label">Kode pengambilan</p>
      <p class="ow-pickup__code">{{ code }}</p>
      <p class="ow-pickup__hint">
        Sebutkan kode ini atau tunjukkan QR-nya ke petugas saat mengambil buku. Jangan bagikan ke
        orang lain.
      </p>
    </div>
    <img v-if="qr" :src="qr" class="ow-pickup__qr" width="112" height="112" :alt="`QR kode pengambilan ${code}`" />
  </section>
</template>

<style scoped>
.ow-pickup {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  margin-top: 1rem;
  padding: 0.9rem 1rem;
  border: 1px dashed var(--ow-tarum);
  border-radius: 10px;
  background: var(--ow-tarum-tint);
}
.ow-pickup__label {
  margin: 0;
  font-size: 0.8rem;
  font-weight: 600;
  color: var(--ow-tarum);
}
.ow-pickup__code {
  margin: 0.1rem 0 0.3rem;
  font-family: var(--ow-font-display);
  font-size: 1.75rem;
  font-weight: 700;
  letter-spacing: 0.08em;
  color: var(--ow-tarum-dark);
  font-variant-numeric: lining-nums;
}
.ow-pickup__hint {
  margin: 0;
  font-size: 0.825rem;
  color: var(--ow-ink-soft);
  max-width: 34ch;
}
.ow-pickup__qr {
  flex: none;
  width: 112px;
  height: 112px;
  border-radius: 6px;
  background: #fff;
  image-rendering: pixelated;
}
@media (max-width: 380px) {
  .ow-pickup {
    flex-direction: column;
    align-items: flex-start;
  }
}
</style>
