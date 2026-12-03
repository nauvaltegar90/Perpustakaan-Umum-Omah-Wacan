# Status Endpoint

Diperbarui back-end setiap status endpoint berubah. Status: Belum / Siap / Sudah terintegrasi.
Status "Siap" berarti endpoint sudah lolos tes Pest (Tahap 6).

| Endpoint | Method | Status | Catatan |
|----------|--------|--------|---------|
| /api/captcha | GET | Sudah terintegrasi | Publik, maks. 30/menit per IP. Jenis diatur CAPTCHA_DRIVER. recaptcha (default): {data: {driver: "recaptcha"}}, browser menampilkan kotak Google reCAPTCHA v2 dengan VITE_RECAPTCHA_SITE_KEY. math: {data: {driver: "math", captcha_id, image (SVG data URI soal hitung), expires_in}}, jawaban hanya di server, berlaku 5 menit, sekali pakai. Lolos tes Pest |
| /api/login | POST | Sudah terintegrasi | Wajib captcha_answer: token reCAPTCHA (driver recaptcha, diperiksa server ke Google siteverify: success + hostname dari RECAPTCHA_HOSTNAMES) atau jawaban soal + captcha_id (driver math). Salah/kosong/kedaluwarsa/Google tak terjangkau: 422 errors.captcha_answer, diperiksa sebelum sandi. Admin (2FA wajib): sandi benar TIDAK memberi token, balasan {two_factor: {mode: challenge/setup, ticket, expires_in: 600}}; lanjut ke /two-factor/*. Petugas dan anggota: {token, user} seperti biasa. Sandi salah: 422 {message, attempts_left}; percobaan ke-4 diberi peringatan "Sisa 1 percobaan". Kunci akun bertahap per email (dari IP mana pun, juga email tak terdaftar): setiap 5 sandi salah dikunci 1 → 5 → 15 → 30 menit; selama terkunci, sandi benar pun ditolak 429 {code: LOGIN_LOCKED, message, retry_after (detik)}. Login berhasil mengosongkan hitungan; hitungan hilang sendiri 1 jam setelah salah terakhir. Lapisan kedua: maks. 5 permintaan/menit per email+IP, balasan 429 yang sama. Lolos tes Pest |
| /api/email/verification/send | POST | Sudah terintegrasi | Role: member (token). Kirim kode OTP baru ke email akun; kode lama tidak berlaku. Balasan {message, resend_after}. Jeda 60 detik dan maks. 5 kali per jam: OTP_RESEND_WAIT (429, retry_after). Sudah terverifikasi: EMAIL_ALREADY_VERIFIED (409). SMTP gagal: EMAIL_SEND_FAILED (503). Lolos tes Pest |
| /api/email/verification/verify | POST | Sudah terintegrasi | Role: member (token). {code: 6 digit}. Benar: {data: user dengan email_verified: true}. Salah: OTP_INVALID (422, attempts_left); 5 kali salah: OTP_TOO_MANY_ATTEMPTS (429, harus kirim ulang); lewat 10 menit: OTP_EXPIRED (422). Kode disimpan sebagai hash. Sebelum terverifikasi, semua endpoint anggota (/my/*, POST /loans, /me/profile) membalas 403 EMAIL_NOT_VERIFIED. Akun lama, staf, dan anggota yang didaftarkan petugas sudah terverifikasi. Lolos tes Pest |
| /api/two-factor/challenge | POST | Sudah terintegrasi | Publik, maks. 15/menit per IP. {ticket, code (6 digit dari aplikasi authenticator)} atau {ticket, recovery_code}. Benar: {token, user, recovery_codes_left}. Kode salah: TWO_FACTOR_CODE_INVALID (422, attempts_left); kode yang sudah dipakai ditolak (anti-replay); 5 kali salah: TWO_FACTOR_TOO_MANY_ATTEMPTS (429) dan tiket hangus; tiket habis (10 menit)/sekali pakai: TWO_FACTOR_TICKET_EXPIRED (422); 2FA belum aktif: TWO_FACTOR_NOT_ENABLED. Lolos tes Pest |
| /api/two-factor/setup | POST | Sudah terintegrasi | Login admin pertama (mode setup). {ticket} → {data: {qr (SVG data URI otpauth://), secret (untuk diketik manual), account, issuer}}. Dipanggil ulang memberi kunci yang sama. Kunci belum tersimpan di akun sampai dikonfirmasi. Lolos tes Pest |
| /api/two-factor/setup/confirm | POST | Sudah terintegrasi | {ticket, code}. Kode pertama benar → 2FA aktif, balasan {token, user, recovery_codes: 8 kode XXXX-XXXX}; kode cadangan hanya ditampilkan sekali (disimpan sebagai hash). Darurat: php artisan two-factor:reset {email}. Lolos tes Pest |
| /api/register | POST | Sudah terintegrasi | Publik, daftar mandiri, maks. 5/menit per IP. name, email, phone (wajib), address, identity_type (ktp/student_card/kia/other), password + password_confirmation, identity_confirmed:true, captcha_answer (+ captcha_id untuk driver math), sama seperti login. Akun dibuat dengan email belum terverifikasi dan kode OTP 6 digit langsung dikirim ke email; balasan menambah email_verification {sent: true, resend_after: 60} atau {sent: false, message} bila email gagal terkirim (akun tetap dibuat). Balasan 201 {token, user} seperti login; akun aktif, identity_verified=false. Lolos tes Pest |
| /api/logout | POST | Sudah terintegrasi | Lolos tes Pest |
| /api/me | GET | Sudah terintegrasi | Lolos tes Pest |
| /api/me/password | PUT | Sudah terintegrasi | Lolos tes Pest |
| /api/me/profile | PUT | Sudah terintegrasi | Hanya anggota aktif |
| /api/books | GET | Sudah terintegrasi | Publik. Lolos tes Pest. Urut judul; sort=newest = terakhir dimasukkan dulu (beranda) |
| /api/books/{book} | GET | Sudah terintegrasi | Publik. Lolos tes Pest |
| /api/categories | GET | Sudah terintegrasi | Publik, dengan books_count |
| /api/library-info | GET | Sudah terintegrasi | Publik. Jam buka + loan_days, pickup_days, max_books, late_fine_per_day. Lolos tes Pest |
| /api/books | POST | Sudah terintegrasi | Staf. SIMILAR_BOOK, confirm:true |
| /api/books/{book} | PUT | Sudah terintegrasi | Staf. INVALID_STOCK |
| /api/books/{book} | DELETE | Sudah terintegrasi | Admin. IN_USE. Balasan 200 {"message"} |
| /api/categories | POST | Sudah terintegrasi | Admin |
| /api/categories/{category} | PUT | Sudah terintegrasi | Admin |
| /api/categories/{category} | DELETE | Sudah terintegrasi | Admin. IN_USE |
| /api/settings | GET | Sudah terintegrasi | Staf |
| /api/settings | PUT | Sudah terintegrasi | Admin. Delapan kunci wajib |
| /api/librarians | GET | Sudah terintegrasi | Admin. search, page |
| /api/librarians | POST | Sudah terintegrasi | Admin. Role selalu librarian |
| /api/librarians/{librarian} | PUT | Sudah terintegrasi | Admin. Sandi opsional |
| /api/librarians/{librarian} | DELETE | Sudah terintegrasi | Admin |
| /api/members | GET | Sudah terintegrasi | Staf. search, status, identity (unverified/verified), page. Tiap anggota membawa identity_type, identity_verified, identity_verified_at |
| /api/members | POST | Sudah terintegrasi | Staf. Nomor AGT-0001 otomatis. identity_type wajib; langsung terverifikasi |
| /api/members/{member} | GET | Sudah terintegrasi | Staf |
| /api/members/{member} | PUT | Sudah terintegrasi | Staf |
| /api/members/{member}/password | PUT | Sudah terintegrasi | Staf. Password + password_confirmation |
| /api/members/{member}/deactivate | PUT | Sudah terintegrasi | Staf. MEMBER_HAS_ACTIVE_LOANS |
| /api/members/{member}/activate | PUT | Sudah terintegrasi | Staf |
| /api/members/{member}/verify-identity | PUT | Sudah terintegrasi | Staf. identity_type wajib. Sekali saja: IDENTITY_ALREADY_VERIFIED (409). Lolos tes Pest |
| /api/members/{member} | DELETE | Sudah terintegrasi | Staf. IN_USE |
| /api/loans | POST | Sudah terintegrasi | Lolos tes Pest |
| /api/loans | GET | Sudah terintegrasi | Lolos tes Pest |
| /api/loans/{loan} | GET | Sudah terintegrasi | Lolos tes Pest |
| /api/loans/{loan}/handover | PUT | Sudah terintegrasi | Lolos tes Pest. Wajib pickup_code (kode dari anggota, contoh OW-7K3P; huruf besar/kecil, spasi, dan strip diabaikan) atau pickup_code_skipped:true (petugas mengecek lewat akun anggota). Tanpa kode: PICKUP_CODE_REQUIRED (422); salah atau milik pesanan lain: PICKUP_CODE_INVALID (422). Balasan membawa pickup_method code/account. Anggota belum terverifikasi: wajib identity_type + identity_checked:true, tanpa itu IDENTITY_CHECK_REQUIRED (422); berhasil = anggota tercatat terverifikasi |
| /api/loans/{loan}/return | PUT | Sudah terintegrasi | Lolos tes Pest |
| /api/loans/{loan}/cancel | PUT | Sudah terintegrasi | Lolos tes Pest |
| /api/loans/{loan}/pay | PUT | Sudah terintegrasi | Lolos tes Pest |
| /api/loan-items/{loanItem}/replace | PUT | Sudah terintegrasi | Fase 2 |
| /api/loan-items/{loanItem}/condition | PUT | Sudah terintegrasi | Lolos tes Pest |
| /api/fines | GET | Sudah terintegrasi | Lolos tes Pest |
| /api/my/loans | GET | Sudah terintegrasi | Lolos tes Pest. Pesanan reserved membawa pickup_code (hanya untuk pemilik; staf tidak pernah menerimanya, juga di GET /loans/{loan}) |
| /api/my/quota | GET | Sudah terintegrasi | Lolos tes Pest |
| /api/my/fines | GET | Sudah terintegrasi | Lolos tes Pest |
| /api/dashboard/stats | GET | Sudah terintegrasi | Lolos tes Pest |
