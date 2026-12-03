// Skrip Google reCAPTCHA dimuat sekali untuk seluruh aplikasi, baru saat kotak centang dibutuhkan.
let loader = null

export function loadRecaptcha() {
  if (window.grecaptcha?.render) return Promise.resolve(window.grecaptcha)
  if (!loader) {
    loader = new Promise((resolve, reject) => {
      window.__owRecaptchaReady = () => resolve(window.grecaptcha)
      const s = document.createElement('script')
      s.src =
        'https://www.google.com/recaptcha/api.js?onload=__owRecaptchaReady&render=explicit&hl=id'
      s.async = true
      s.defer = true
      s.onerror = () => {
        loader = null
        s.remove()
        reject(new Error('reCAPTCHA gagal dimuat'))
      }
      document.head.appendChild(s)
    })
  }
  return loader
}
