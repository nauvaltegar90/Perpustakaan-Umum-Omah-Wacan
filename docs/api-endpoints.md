# Status Endpoint

Diperbarui back-end setiap status endpoint berubah. Status: Belum / Siap / Sudah terintegrasi.
"Diuji manual" berarti sudah dicoba lewat curl; tes Pest menyusul di Tahap 6.

| Endpoint | Method | Status | Catatan |
|----------|--------|--------|---------|
| /api/login | POST | Siap | Diuji manual (Tahap 2) |
| /api/logout | POST | Siap | Diuji manual |
| /api/me | GET | Siap | Diuji manual |
| /api/me/password | PUT | Siap | Diuji manual |
| /api/me/profile | PUT | Siap | Hanya anggota aktif |
| /api/books | GET | Siap | Publik. Diuji manual |
| /api/books/{book} | GET | Siap | Publik. Diuji manual |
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
| /api/loans | POST | Siap | Diuji manual (Tahap 4) |
| /api/loans | GET | Siap | Diuji manual (Tahap 4) |
| /api/loans/{loan} | GET | Siap | Diuji manual (Tahap 4) |
| /api/loans/{loan}/handover | PUT | Siap | Diuji manual (Tahap 4) |
| /api/loans/{loan}/return | PUT | Siap | Diuji manual (Tahap 4) |
| /api/loans/{loan}/cancel | PUT | Siap | Diuji manual (Tahap 4) |
| /api/loans/{loan}/pay | PUT | Siap | Diuji manual (Tahap 4) |
| /api/loan-items/{loanItem}/replace | PUT | Belum | Fase 2 |
| /api/loan-items/{loanItem}/condition | PUT | Siap | Diuji manual (Tahap 4) |
| /api/fines | GET | Siap | Diuji manual (Tahap 4) |
| /api/my/loans | GET | Siap | Diuji manual (Tahap 4) |
| /api/my/quota | GET | Siap | Diuji manual (Tahap 4) |
| /api/my/fines | GET | Siap | Diuji manual (Tahap 4) |
| /api/dashboard/stats | GET | Siap | Diuji manual (Tahap 4) |
