# Migrasi ke Production — Tabel `pembayaran`, Lunasi Booking Online, Promo & Antrean Editing

Runbook untuk membawa branch **`try-migratedb`** ke server production Yunas Studio.
Sudah diuji penuh di database **`yunas-coba`** (29 Nov 2026). Ikuti berurutan; jangan lompat langkah.

> **Prinsip:** keamanan data > kecepatan. Kalau ada angka yang tidak cocok, **berhenti** dan cari tahu dulu.

---

## 0. Aturan keras

1. **Backup dulu** (langkah 2). Tanpa backup yang sudah diverifikasi, jangan lanjut.
2. **DILARANG** di production: `migrate:fresh`, `migrate:refresh`, `migrate:reset`, `migrate:rollback`, `db:wipe`, `DROP`/`TRUNCATE`/`DELETE` manual.
3. Hanya `php artisan migrate` (biasa). Semua migration baru bersifat **additive** (tabel/kolom baru).
4. Backfill selalu **`--dry-run` dulu**, baca laporannya, baru `--execute`.
5. Kerjakan di jam sepi (tidak ada kasir input & tidak ada booking online masuk), dengan `php artisan down`.

---

## 1. Apa yang berubah

### Migration baru (urut sesuai nama file)

| Migration | Isi | Mengubah data lama? |
|---|---|---|
| `2026_11_27_000000_create_editing_capacities_and_queue_columns` | tabel `editing_capacities` (+ 1 baris default kapasitas 20/hari), kolom `transaksi.editing_queued_at`, `editing_completed_at` | **YA** — mengisi `editing_queued_at` untuk transaksi yang sedang antre edit (belum selesai, status submitted/approved/`Proses Edit`) |
| `2026_11_27_010000_create_promos_and_promo_shares_tables` | tabel `promos`, `promo_shares` | tidak |
| `2026_11_27_020000_create_booking_additional_requests_table` | tabel `booking_additional_requests` | tidak |
| `2026_11_29_000001_create_pembayaran_table` | tabel `pembayaran` (FK **restrict** ke `transaksi`) | tidak |
| `2026_11_29_000002_add_gateway_id_to_transaksi_table` | kolom `transaksi.gateway_id` (nullable, unique) | tidak |
| `2026_11_29_000003_add_paid_at_to_transaksi_gateway_table` | kolom `transaksi_gateway.paid_at` (nullable, **tidak** di-backfill) | tidak |
| `2026_11_29_010000_add_color_to_promos_table` | kolom `promos.color` default `#34c38f` | tidak |
| `2026_11_29_020000_add_is_active_to_promos_table` | kolom `promos.is_active` default `1` | lihat catatan promo di langkah 9 |

Prasyarat: migration `2026_11_11_000000_add_edit_selection_review_to_transaksi_table` sudah jalan (kolom `edit_selection_reviewed_at` dipakai migration pertama).

### Fitur yang ikut
- Pendapatan dihitung dari **`pembayaran.paid_at`** (DP & pelunasan jatuh di harinya masing-masing). Dashboard & kartu "Pendapatan Hari Ini" pakai tabel ini.
- Modal **Lunasi Booking Online**: menautkan booking `transaksi_gateway` ke transaksi kasir (DP online + pelunasan kasir / bayar penuh di kasir).
- Input **Tanggal Bayar** (kasir maks. mundur 7 hari; lebih dari itu hanya admin).
- Webhook Xendit menyimpan `paid_at`; pembayaran online yang datang setelah booking dilunasi di kasir → status `perlu_review` (tidak dobel income).
- Fitur dari branch `fix-fixing-bug-on-booking`: kapasitas & antrean editing, Bagikan Promo, approval additional booking, reschedule di invoice.
- Kolom lama (`transaksi.status`, `dp_amount`, `payment_type`, `expenses`, `balance`) **tetap diisi** seperti sebelumnya.

---

## 2. Backup (WAJIB)

Di server production (ganti `<DB_PROD>`, `<USER>`):

```bash
TS=$(date +%Y%m%d_%H%M%S)
mysqldump -u <USER> -p --single-transaction --routines --triggers <DB_PROD> > backup_${TS}_<DB_PROD>.sql
ls -lh backup_${TS}_<DB_PROD>.sql          # pastikan ukurannya wajar, bukan 0 byte
tail -1 backup_${TS}_<DB_PROD>.sql         # harus berisi "-- Dump completed"
```

Simpan file backup **di luar** folder aplikasi, dan unduh salinannya ke komputer lokal.

---

## 3. Snapshot angka SEBELUM migrasi

Jalankan di MySQL production dan **simpan hasilnya** (copy ke catatan). Angka ini dipakai untuk validasi.

```sql
-- jumlah & uang per status
SELECT status, COUNT(*) n, SUM(total_price) total, SUM(COALESCE(dp_amount,0)) dp
FROM transaksi GROUP BY status;

-- rincian untuk ekspektasi backfill
SELECT
  SUM(status='sudah dibayar' AND dp_amount > 0)                              AS lunas_dengan_dp,
  SUM(status='sudah dibayar' AND (dp_amount IS NULL OR dp_amount <= 0) AND total_price > 0) AS lunas_penuh,
  SUM(status='sudah dibayar' AND total_price <= 0)                           AS lunas_total_nol,
  SUM(status='dp' AND dp_amount > 0)                                         AS dp_valid,
  SUM(status='dp' AND (dp_amount IS NULL OR dp_amount <= 0))                 AS dp_tanpa_nominal
FROM transaksi;

-- tabel yang tidak boleh berubah oleh backfill
SELECT COUNT(*) FROM transaksi_gateway;
SELECT COUNT(*) FROM additional_transaksi;
SELECT COUNT(*) n, SUM(CASE WHEN type='income' THEN amount END) income FROM expenses;
SELECT id, amount FROM balance;

-- CRC isi kolom lama transaksi (tidak terpengaruh kolom baru)
SELECT SUM(CRC32(CONCAT_WS('|', transaction_id, order_id, status, payment_type, total_price,
       dp_amount, discount, receipt_code, created_at, updated_at))) AS crc_transaksi_lama FROM transaksi;
```

**Ekspektasi backfill** (rumus):
`baris = lunas_dengan_dp × 2 + lunas_penuh + dp_valid`
`uang  = SUM(total_price status 'sudah dibayar') + SUM(dp_amount status 'dp')`
(Di yunas-coba: 194×2 + 695 + 6 = **1.089** dikurangi 1 transaksi lunas Rp0 = **1.088 baris**, Rp608.860.000.)

> Catatan: `CHECKSUM TABLE transaksi` dan `transaksi_gateway` **pasti berubah** setelah migrate karena ada kolom baru (dan migration antrean editing mengisi `editing_queued_at`). Itu normal — untuk membuktikan data lama tidak berubah pakai `crc_transaksi_lama` di atas.

---

## 4. Deploy kode

```bash
php artisan down                      # maintenance mode
git fetch origin
git checkout try-migratedb            # atau main, jika try-migratedb sudah di-merge lewat PR
git pull

composer install --no-dev --optimize-autoloader
```

Cek dependency:
- `phpoffice/phpspreadsheet` **harus** ter-install (dipakai Export Excel). Di laptop dev paket ini belum ter-install di `vendor/`.
- `composer.lock` mengunci phpspreadsheet ke PHP `< 8.5`. Pastikan versi PHP server cocok (`php -v`).

`.env` production — pastikan ada:
`XENDIT_SECRET_KEY`, `XENDIT_CALLBACK_TOKEN`, `XENDIT_IS_PRODUCTION=true`, `WHATSAPP_ADMIN_NUMBER`, `APP_URL` = domain production.
Timezone sudah di-hardcode `Asia/Jakarta` di `config/app.php` (dipakai untuk `paid_at` & Tanggal Bayar) — jangan diubah.

---

## 5. Migrate

```bash
php artisan migrate:status            # catat mana yang Pending
php artisan migrate --pretend         # baca SQL-nya: hanya CREATE TABLE / ALTER ... ADD / INSERT editing_capacities / UPDATE editing_queued_at
php artisan migrate --force           # --force wajib di APP_ENV=production
php artisan migrate:status            # semua harus "Ran"
```

Kalau ada error di tengah: **jangan rollback**. Catat error-nya, cek tabel/kolom mana yang sudah terbentuk, lalu perbaiki dan jalankan `migrate` lagi.

---

## 6. Backfill tabel `pembayaran`

### 6a. Dry-run (tidak menulis apa pun)

```bash
php artisan pembayaran:backfill --dry-run --confirm-db=<DB_PROD>
```

`--confirm-db` wajib di database selain `yunas-coba` dan harus sama persis dengan nama DB aktif (pengaman salah database).

Baca laporannya:
- **RENCANA BARIS BARU**: jumlah per jenis (`dp`, `pelunasan`, `penuh`) & total.
- **Ekspektasi dari data … [OK sesuai ekspektasi]** — harus `OK`.
- **VALIDASI** — ketiganya harus `[OK]`:
  - `SUM(pembayaran) == SUM(total lunas) + SUM(dp_amount status dp)`
  - per transaksi: lunas → jumlah = `total_price`; dp → jumlah = `dp_amount`
  - tidak ada pembayaran pada transaksi berstatus lain
- **TABEL YANG DIJAGA** — semua `OK` (dry-run tidak menulis).
- **ANOMALI** — baca & catat (lihat langkah 6c).

Kalau ada `[GAGAL]` / `BEDA dari ekspektasi`: **jangan `--execute`**. Selidiki dulu.

### 6b. Execute

```bash
php artisan pembayaran:backfill --execute --confirm-db=<DB_PROD>
```

Semua insert di dalam satu transaksi DB; kalau validasi gagal → otomatis **rollback seluruhnya**.
Pastikan output akhir: `EXECUTE: backfill selesai & di-commit. Semua validasi LULUS.`

Cek idempoten (harus 0 baris baru):

```bash
php artisan pembayaran:backfill --dry-run --confirm-db=<DB_PROD>
# RENCANA BARIS BARU: TOTAL 0 ; "Baris backfill yang sudah ada & dilewati" = jumlah hasil execute
```

### 6c. Aturan backfill & anomali yang wajar

| Kondisi transaksi | Baris dibuat | `paid_at` |
|---|---|---|
| lunas + `dp_amount > 0` | `dp` + `pelunasan` (sisa) | DP = `created_at` (perkiraan); pelunasan = tanggal income di `expenses` |
| lunas tanpa DP | `penuh` | tanggal income di `expenses` |
| `dp` + `dp_amount > 0` | `dp` | `created_at` |
| `dp` tanpa nominal / lunas total Rp0 | **tidak dibuat** (anomali) | – |
| sudah punya pembayaran dari kasir/gateway | **dilewati** (sudah tercatat aplikasi) | – |

- Tanggal income: `expenses.type='income'` dengan `name = receipt_code`, ambil yang paling awal. `expense_date` bertipe DATE → jam diambil dari `transaksi.updated_at` kalau tanggalnya sama, selain itu `00:00`.
- Tanpa income → pakai `updated_at` (dicatat sebagai anomali).
- `payment_type` `none`/kosong → `metode = 'unknown'`.

Anomali yang ditemukan di yunas-coba (kemungkinan juga ada di production):
- transaksi lunas dengan `total_price` 0; transaksi `dp` dengan `dp_amount` 0
- 1 receipt dengan **income ganda** di `expenses` (balance kemungkinan kelebihan) — dilaporkan, **tidak** diperbaiki otomatis
- 1 transaksi lunas tanpa income
- ±31 transaksi `payment_type = none`
- ±141 transaksi "pelunasan lebih awal dari DP": jam pelunasan 00:00, atau `created_at` tergeser timezone (jam 00–05 dengan tanggal receipt sehari sebelumnya). Total harian tidak terpengaruh kecuali kasus timezone.

Simpan seluruh output dry-run & execute sebagai arsip.

---

## 7. Validasi setelah migrasi

```sql
SELECT COUNT(*) n, SUM(amount) s FROM pembayaran WHERE voided_at IS NULL;   -- = ekspektasi langkah 3
SELECT jenis, source, COUNT(*), SUM(amount) FROM pembayaran GROUP BY jenis, source;
```

Bandingkan dengan snapshot langkah 3 — harus **sama persis**:
- jumlah baris `transaksi`, `transaksi_gateway`, `additional_transaksi`, `expenses`
- total income `expenses`, `balance.amount`
- `crc_transaksi_lama`

---

## 8. Nyalakan kembali

```bash
php artisan optimize:clear            # config, route, view, cache
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan up
```

Pastikan webhook Xendit tetap mengarah ke `https://<domain>/payment/webhook` (sudah dikecualikan dari CSRF di `VerifyCsrfToken`).

---

## 9. Setelah go-live

**Promo:** migration `is_active` membuat **semua promo lama aktif**, sedangkan fitur membatasi **maks. 5 promo aktif**. Buka menu *Bagikan Promo* dan nonaktifkan promo yang tidak dipakai.

**Kapasitas editing:** cek menu *Kapasitas Editing* — default 20/hari dari migration. Sesuaikan bila perlu.

---

## 10. QA di browser (production)

1. **Dashboard** admin: Total Pemasukan ≈ total `pembayaran`; chart harian/bulanan tampil.
2. **Transactions**:
   - kartu **Pendapatan Hari Ini** → klik → modal rincian pembayaran hari ini.
   - kolom **DP**: nominal, tanggal DP, lalu "Lunas: tanggal" (hijau) atau "Sisa: Rp…" (merah).
3. Buat transaksi **DP** → ubah ke **Lunas** lewat dropdown (modal muncul, isi Tanggal Bayar). Kartu hari ini bertambah sebesar sisa.
4. Login **kasir**: coba Tanggal Bayar 10 hari lalu → ditolak. Admin → boleh. Tanggal masa depan → ditolak.
5. **Lunasi Booking Online**: daftar semua booking tampil (terbaru di atas, live search, filter status, pagination).
   - booking **DP** → pelunasan sisa;
   - booking **Belum Dibayar** → bayar penuh di kasir;
   - booking **sudah ditautkan** → tidak bisa diklik.
   Cek `expenses` hanya bertambah 1 baris income per transaksi & `balance` bertambah sekali.
6. Ubah status transaksi ke **Belum Dibayar** → pembayaran di-*void* (bukan dihapus); coba **hapus** transaksi yang punya pembayaran → ditolak.
7. **Export Excel**: ada kolom *Tanggal DP* & *Tanggal Lunas* (C, D); baris total di N/O/P.
8. Booking online baru via Xendit (DP & lunas): `transaksi_gateway.paid_at` terisi (WIB).
9. Promo & kapasitas editing bisa dibuka tanpa error.

---

## 11. Rollback (jika terjadi masalah serius)

Kode lama tetap kompatibel karena kolom lama tetap diisi. Pilihan, dari yang paling ringan:

1. **Kembalikan kode saja** (`git checkout <commit/branch lama>` + `composer install` + `php artisan optimize:clear`). Tabel/kolom baru dibiarkan — tidak mengganggu kode lama. Pembayaran yang tercatat selama versi baru aktif tetap aman di tabel `pembayaran`.
2. **Restore database** dari backup langkah 2 **hanya** jika data rusak — semua transaksi setelah backup akan hilang, jadi catat dulu transaksi yang masuk setelah jam backup.

**Jangan** pakai `migrate:rollback` di production: `down()` migration akan men-drop tabel `pembayaran`, `promos`, dll. beserta isinya.

---

## 12. Referensi

- Command: `app/Console/Commands/BackfillPembayaran.php` (`pembayaran:backfill {--dry-run} {--execute} {--confirm-db=}`)
- Logika pembayaran: `app/Services/PembayaranService.php`
- Webhook: `app/Http/Controllers/User/PaymentController.php`
- Feature test (pakai `DatabaseTransactions`, hanya jalan di `yunas-coba`): `tests/Feature/Pembayaran/`
  — butuh dev dependency (`composer install` tanpa `--no-dev`) untuk `vendor/bin/phpunit`; **jangan** jalankan di production.
