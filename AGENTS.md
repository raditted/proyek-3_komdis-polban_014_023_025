# AGENTS.md — Panduan Kerja Repositori Komdis Polban

> **BACA FILE INI TERLEBIH DAHULU SEBELUM MENULIS ATAU MENGUBAH SATU BARIS KODE PUN.**
>
> Proyek: **Aplikasi Pelaporan dan Informasi Komisi Disiplin Polban** (Kelompok "Antek-Antek Async" — 2A-D3)
> Tech Stack Terkunci: **Laravel 13 (Fortify + Wayfinder) + Inertia.js v3 + Vue 3 (TypeScript, `<script setup lang="ts">`) + Tailwind CSS v4 + MySQL**

---

## 1. ATURAN WAJIB AWAL SESI: KENALI IDENTITAS USER & TANYAKAN MODE KERJA!

Repositori ini dikerjakan secara paralel oleh **3 anggota kelompok**: **Radit** (Radithya), **Kevin**, dan **Rif'q**.

**PROSEDUR WAJIB DI AWAL PERCAKAPAN (TIDAK BOLEH DILEWATI):**
1. **Cek apakah kamu sudah tahu identitas user di percakapan ini** (apakah dia **Radit**, **Kevin**, atau **Rif'q**).
2. **JIKA BELUM TAHU:** **BERHENTI** — jangan membuat, mengedit, atau menjalankan perubahan kode apa pun terlebih dahulu! Tanyakan langsung kepada user:
   > *"Halo! Sebelum mulai, kamu siapa — **Radit**, **Kevin**, atau **Rif'q**? Dan sedang mengerjakan task `DEV-xx` yang mana?"*
3. **JIKA SUDAH KENAL, TANYAKAN / KONFIRMASI MODE KERJA (ANTI-INISIATIF LIAR):**
   - **DILARANG KERAS mengambil inisiatif sendiri untuk langsung menulis atau mengedit file kode aplikasi** tanpa izin eksplisit dari user di percakapan tersebut!
   - Jika user belum menyatakan apakah ingin mengetik kodenya sendiri atau memintamu mengedit file, **tanyakan dulu**:
     > *"Untuk task ini, kamu mau mode **bimbingan** (saya arahkan langkahnya dan berikan kode di chat supaya kamu isi sendiri), atau saya yang langsung menuliskan kodenya ke file (sesuai batas kepemilikan)?"*
   - **Aturan Default Mode Bimbingan:**
     - Khusus **Radit**, mode default adalah **bimbingan di chat** (berikan arahan + potongan kode di chat agar Radit mengisi sendiri), **KECUALI** Radit memberi izin/perintah eksplisit untuk menulis file tertentu.
     - Jika user memilih **mode bimbingan**, kamu **HARAM menyentuh file kode apa pun secara langsung** sampai user secara eksplisit memberi izin untuk file tertentu.
4. **WAJIB baca file panduan lokal anggota tersebut** di folder `docs/` sebelum memberi kode atau mengedit apa pun:

| Nama Panggilan | Nama Lengkap & Role | Task (`DEV-xx`) | File Panduan Lokal Wajib Dibaca |
| :--- | :--- | :--- | :--- |
| **Radit** | Radithya Mahesa Syabil (Team Leader / Gatekeeper) | `DEV-01`, `DEV-09`, `DEV-10`, `DEV-12`, `DEV-14` | `docs/anggota/RADITHYA.md` |
| **Kevin** | Kevin Akbar Darmawan (Developer) | `DEV-02`, `DEV-05`, `DEV-06`, `DEV-11`, `DEV-14` | `docs/anggota/KEVIN.md` |
| **Rif'q** | Muhammad Rif'q Apriliansyah (Developer) | `DEV-03`, `DEV-04`, `DEV-07`, `DEV-08`, `DEV-13`, `DEV-14` | `docs/anggota/RIFQ.md` |

Baca juga 2 dokumen kontrak bersama lokal sebelum mulai:
1. `docs/01-WORKFLOW-DAN-GIT.md` — Alur kerja tim, aturan 2 branch (`development` & `main`), aturan PR.
2. `docs/02-KONTRAK-ARSITEKTUR.md` — Skema 11 tabel terkunci, Enum, Query Scope, dan peta kepemilikan file anti-conflict.

*(Jika folder `docs/` belum ada di mesin lokal user, beri tahu user untuk mengekstrak paket `panduan-tim-komdis.zip` yang dibagikan oleh Radit ke root proyek sebelum mulai coding.)*

---

## 2. Aturan Keras Anti-Blunder (NON-NEGOTIABLE)

Pelanggaran terhadap aturan di bawah ini akan merusak integrasi tim dan menyebabkan Pull Request ditolak:

1. **PATUHI BATAS KEPEMILIKAN FILE (FILE OWNERSHIP):**
   - Hanya bahas/arahkan/ubah file milik anggota yang sedang bekerja (lihat daftar **"Boleh Dibuat/Diedit"** di `docs/anggota/<NAMA>.md`).
   - Ringkasan batas domain (catatan: folder frontend memakai **huruf kecil** mengikuti starter kit Laravel 13):
     - **Radit:** Fondasi (`migrations`, `Models`, `Enums`, `Policies`, `Observers`, `Fortify Auth`, `layouts/AppLayout.vue`, `layouts/PublicLayout.vue`, `pages/kasus/Show.vue` shell), `Direktur/*`, `PenutupanController`, `PostDecisionSkPanel.vue`, `Report/*`, `composer.json`, `package.json`.
     - **Kevin:** `Master/*`, `KomdisJurusan/*`, `KasusIndexController`, `StartInvestigation*`, `pages/kasus/Index.vue`, `StartInvestigationPanel.vue`, `pages/public/aturan/*`, dan route `master-data.php`, `komdis-jurusan.php`, `kasus-list.php`, `public-aturan.php`.
     - **Rif'q:** `Pelapor/*`, `InvestigasiController`, `RekomendasiController`, `RecordInvestigationAction`, `SubmitRecommendationAction`, `InvestigationLogPanel.vue`, `RecommendationPanel.vue`, `pages/public/Home.vue`, `pages/public/statistik/*`, dan route `pelapor.php`, `kasus-investigasi.php`, `public-statistik.php`.
   - **DILARANG** melakukan refactoring "membantu" pada file milik anggota lain atau file inti bersama tanpa izin eksplisit dari Team Leader (Radit).
2. **HARAM MENGUBAH MIGRATION LAMA:**
   - File migrasi di `database/migrations/` yang sudah ada di branch `development` (maupun `main`) bersifat **IMMUTABLE** (termasuk `0001_01_01_000000_create_users_table.php` yang memakai kolom `name`).
   - Jika butuh kolom/tabel baru, buat migrasi baru setelah disetujui Team Leader (Radit).
3. **JANGAN INSTALL PACKAGE SEMBARANGAN:**
   - **DILARANG** menjalankan `composer require` atau `npm install` paket baru tanpa persetujuan Team Leader (Radit).
4. **WAJIB PAKAI INERTIA.JS & WAYFINDER — JANGAN BUAT REST API TERPISAH:**
   - Gunakan `Inertia::render(...)` di Controller dan `useForm()` / `Form` / `router` dari `@inertiajs/vue3` + route helper **Wayfinder** (`@/routes/...`) di frontend Vue.
   - **DILARANG** membuat endpoint `/api/...` atau memakai `axios`/`fetch` untuk CRUD utama.
5. **WAJIB PAKAI ENUM & QUERY SCOPE PUSAT:**
   - **DILARANG** menulis string status secara hardcoded di controller/query. Selalu gunakan PHP Enum (`App\Enums\StatusKasus`, `TingkatPelanggaran`, `RoleUser`, `KategoriAturan`, `JenisCatatanInvestigasi`, dll.).
   - Untuk menghitung rekap/statistik/riwayat pelanggaran (BR-01), **WAJIB** menggunakan `Laporan::countedInRecap()`.
   - Untuk pembatasan akses Komdis Jurusan (BR-04), **WAJIB** menggunakan `Laporan::forJurusan($jurusanId)` dan `LaporanPolicy`.
6. **WAJIB PAKAI ACTION PATTERN — JANGAN TUMPUK DI 1 SERVICE:**
   - Setiap proses bisnis ditaruh di class Action tersendiri di `app/Actions/...` sesuai kepemilikan PIC.
   - Perubahan status kasus dilakukan lewat method transisi terpusat (`$laporan->transitionTo(...)`) agar `LaporanObserver` mencatat `RiwayatStatus` tanpa duplikasi.
7. **ATURAN 2 BRANCH (`main` = PRODUCTION, `development` = KERJA TIM):**
   - **DILARANG KERAS** push langsung ke `main` maupun `development`, dan **DILARANG** membuka PR fitur ke `main`.
   - Semua branch fitur **WAJIB dibuat dari `development`**, menyertakan nama panggilan anggota (`radit`/`kevin`/`rifq`), dan di-PR kembali ke **`development`** dengan format `<tipe>/dev-<nomor>-<nama>-<deskripsi-singkat>` (contoh: `feat/dev-01-radit-foundation`, `feat/dev-02-kevin-master-komdis`, `feat/dev-03-rifq-buat-laporan`, `fix/dev-05-kevin-...`).
   - Folder `docs/` masuk `.gitignore` dan **TIDAK BOLEH** dipaksa commit (`git add -f`) ke branch mana pun. File `AGENTS.md` hanya hidup di `development` dan **TIDAK BOLEH** masuk `main`.

---

## 3. Standar Kode & Privasi Data

- **Backend (Laravel 13 + Larastan Level 7 + Pest 5):** Gunakan Form Request (`app/Http/Requests/...`), Policy (`app/Policies/...`), dan `DB::transaction(...)` untuk operasi multi-tabel. Seluruh kode wajib lolos `composer test` (`pint --parallel --test` + `phpstan analyse` level 7 + `php artisan test`).
- **Frontend (Vue 3 + TypeScript + Inertia v3 + Tailwind CSS v4):** Wajib `<script setup lang="ts">`, impor tipe bersama dari `@/types`, gunakan komponen UI di `resources/js/components/ui/`, lolos `npm run check` & `npm run types:check`, dan pastikan responsif Desktop & Mobile (D00–D10, M00–M15).
- **Privasi Wajib:**
  - **BR-04 (Publik FR-13):** DILARANG mengirim nama terlapor, NIM, nama pelapor, jurusan, atau nomor laporan ke frontend maupun PDF (filter di backend!).
  - **FR-03 (Pelapor):** DILARANG mengirim `catatan_investigasi` dan `rekomendasi_keputusan.rekomendasi_sanksi` ke halaman Pelapor.

---

## 4. Protokol Jika Menemukan Kekurangan Kontrak

Jika butuh menambah kolom database, mengubah relasi Model, atau mengedit file milik anggota lain:
1. **Berhenti sebelum menyentuh file terlarang.**
2. Jelaskan singkat ke user file apa yang butuh diubah dan alasannya.
3. Minta user melapor ke **Radit** untuk disepakati dan diperbarui lewat PR fondasi di `development`.

---

## 5. Checklist Wajib Sebelum Mengatakan "Task Selesai"

- [ ] Identitas user (Radit / Kevin / Rif'q) & mode kerja sudah jelas, dan hanya file milik user tersebut yang diubah/dibahas.
- [ ] Branch aktif adalah `feat/dev-xx-<nama>-...` dari `development` (bukan `main` maupun `development`).
- [ ] `git diff --stat` sudah dicek — tidak ada file terlarang, migration lama, atau folder `docs/` yang ikut masuk commit.
- [ ] `composer test`, `npm run check`, dan `npm run types:check` semuanya lulus tanpa error.
- [ ] Semua Business Rule (BR) dan Acceptance Criteria (AC) positive & negative case telah diuji.
- [ ] Tidak ada kebocoran data sensitif pada props Inertia (BR-04 & FR-03).
