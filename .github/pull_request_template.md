## Ringkasan Perubahan
- **Target Branch:** `development` *(ubah ke `main` hanya untuk PR `release/*` atau `hotfix/*`)*
- **Task ID:** `DEV-XX` (contoh: `DEV-05`)
- **FR Terkait:** `FR-XX`
- **PIC:** `@nama` (Radithya / Kevin / Rif'q)
- **Ringkasan singkat:**
  - ...

---

## Checklist Acceptance Criteria (AC) & Business Rule (BR)
- [ ] `AC-XX` (Positive case): ...
- [ ] `AC-XX` (Negative / Authorization case): ...
- [ ] `BR-XX` telah ditegakkan di backend (bukan hanya disembunyikan di frontend).

---

## Checklist Integrasi & Keamanan (WAJIB)
- [ ] Target PR adalah **`development`** (bukan `main`).
- [ ] Branch sudah sinkron dengan `origin/development` terbaru sebelum PR dibuka.
- [ ] `git diff --stat` sudah dicek: hanya menyentuh file dalam ruang lingkup task ini.
- [ ] Tidak mengedit file migration lama yang sudah ada di `development`.
- [ ] Tidak menambah package Composer/NPM tanpa persetujuan Team Leader.
- [ ] Menggunakan Enum pusat (`StatusKasus`, dll.) & Query Scope pusat (`countedInRecap`, `forJurusan`).
- [ ] Tidak ada kebocoran data sensitif di props Inertia (cek privasi Pelapor FR-03 & Publik BR-04).
- [ ] Sudah diuji di tampilan Desktop & Mobile sesuai wireframe.

---

## Checklist Khusus Rilis ke `main` *(Centang hanya untuk PR `release/* → main`)*
- [ ] File internal pengembangan tidak ikut terbawa ke `main`.
- [ ] Status check **`Cek Branch Production (main)`** berstatus hijau.

## Bukti Uji Singkat (Screenshot / Hasil Test)
*(Tempelkan hasil `php artisan test` atau screenshot tampilan jika relevan)*
