# Status Endpoint

Diperbarui back-end setiap status endpoint berubah. Status: Belum / Siap / Sudah terintegrasi.
Status "Siap" berarti endpoint sudah lolos tes Pest (Tahap 6).

| Endpoint | Method | Status | Catatan |
|----------|--------|--------|---------|
| /api/login | POST | Siap | Lolos tes Pest |
| /api/logout | POST | Siap | Lolos tes Pest |
| /api/me | GET | Siap | Lolos tes Pest |
| /api/me/password | PUT | Siap | Lolos tes Pest |
| /api/me/profile | PUT | Siap | Hanya anggota aktif |
| /api/books | GET | Siap | Publik. Lolos tes Pest |
| /api/books/{book} | GET | Siap | Publik. Lolos tes Pest |
| /api/categories | GET | Siap | Publik, dengan books_count |
| /api/library-info | GET | Siap | Publik |
| /api/books | POST | Siap | Staf. SIMILAR_BOOK, confirm:true |
| /api/books/{book} | PUT | Siap | Staf. INVALID_STOCK |
| /api/books/{book} | DELETE | Siap | Admin. IN_USE. Balasan 200 {"message"} |
| /api/categories | POST | Siap | Admin |
| /api/categories/{category} | PUT | Siap | Admin |
| /api/categories/{category} | DELETE | Siap | Admin. IN_USE |
| /api/settings | GET | Siap | Staf |
| /api/settings | PUT | Siap | Admin. Delapan kunci wajib |
| /api/librarians | GET | Siap | Admin. search, page |
| /api/librarians | POST | Siap | Admin. Role selalu librarian |
| /api/librarians/{librarian} | PUT | Siap | Admin. Sandi opsional |
| /api/librarians/{librarian} | DELETE | Siap | Admin |
| /api/members | GET | Siap | Staf. search, status, page |
| /api/members | POST | Siap | Staf. Nomor AGT-0001 otomatis |
| /api/members/{member} | GET | Siap | Staf |
| /api/members/{member} | PUT | Siap | Staf |
| /api/members/{member}/password | PUT | Siap | Staf. Password + password_confirmation |
| /api/members/{member}/deactivate | PUT | Siap | Staf. MEMBER_HAS_ACTIVE_LOANS |
| /api/members/{member}/activate | PUT | Siap | Staf |
| /api/members/{member} | DELETE | Siap | Staf. IN_USE |
| /api/loans | POST | Siap | Lolos tes Pest |
| /api/loans | GET | Siap | Lolos tes Pest |
| /api/loans/{loan} | GET | Siap | Lolos tes Pest |
| /api/loans/{loan}/handover | PUT | Siap | Lolos tes Pest |
| /api/loans/{loan}/return | PUT | Siap | Lolos tes Pest |
| /api/loans/{loan}/cancel | PUT | Siap | Lolos tes Pest |
| /api/loans/{loan}/pay | PUT | Siap | Lolos tes Pest |
| /api/loan-items/{loanItem}/replace | PUT | Belum | Fase 2 |
| /api/loan-items/{loanItem}/condition | PUT | Siap | Lolos tes Pest |
| /api/fines | GET | Siap | Lolos tes Pest |
| /api/my/loans | GET | Siap | Lolos tes Pest |
| /api/my/quota | GET | Siap | Lolos tes Pest |
| /api/my/fines | GET | Siap | Lolos tes Pest |
| /api/dashboard/stats | GET | Siap | Lolos tes Pest |
