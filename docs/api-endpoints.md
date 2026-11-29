# Status Endpoint

Diperbarui back-end setiap status endpoint berubah. Status: Belum / Siap / Sudah terintegrasi.
Status "Siap" berarti endpoint sudah lolos tes Pest (Tahap 6).

| Endpoint | Method | Status | Catatan |
|----------|--------|--------|---------|
| /api/login | POST | Sudah terintegrasi | Lolos tes Pest |
| /api/register | POST | Sudah terintegrasi | Publik, daftar mandiri, maks. 5/menit per IP. name, email, phone (wajib), address, identity_type (ktp/student_card/kia/other), password + password_confirmation, identity_confirmed:true. Balasan 201 {token, user} seperti login; akun aktif, identity_verified=false. Lolos tes Pest |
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
| /api/loans/{loan}/handover | PUT | Sudah terintegrasi | Lolos tes Pest. Anggota belum terverifikasi: wajib identity_type + identity_checked:true, tanpa itu IDENTITY_CHECK_REQUIRED (422); berhasil = anggota tercatat terverifikasi |
| /api/loans/{loan}/return | PUT | Sudah terintegrasi | Lolos tes Pest |
| /api/loans/{loan}/cancel | PUT | Sudah terintegrasi | Lolos tes Pest |
| /api/loans/{loan}/pay | PUT | Sudah terintegrasi | Lolos tes Pest |
| /api/loan-items/{loanItem}/replace | PUT | Sudah terintegrasi | Fase 2 |
| /api/loan-items/{loanItem}/condition | PUT | Sudah terintegrasi | Lolos tes Pest |
| /api/fines | GET | Sudah terintegrasi | Lolos tes Pest |
| /api/my/loans | GET | Sudah terintegrasi | Lolos tes Pest |
| /api/my/quota | GET | Sudah terintegrasi | Lolos tes Pest |
| /api/my/fines | GET | Sudah terintegrasi | Lolos tes Pest |
| /api/dashboard/stats | GET | Sudah terintegrasi | Lolos tes Pest |
