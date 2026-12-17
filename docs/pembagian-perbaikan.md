# Pembagian Perbaikan Code Smell per Anggota

Sumber data: **Code Smell Explorer** — hasil analisis statis repo InfraCheck
(`Andi_Branch`, generated 2026-12-17 04:34 UTC).

- Total class dianalisis: **56**
- Total file: **57**
- Total SLOC: **4.185**
- Total method: **278**
- Total temuan: **131** (P1 Urgent: 0, P2 High: 8, P3 Medium: 41, P4 Low: 48, P5: 34)

Pembagian kepemilikan file menggunakan author utama dari riwayat `git log`
per file. File dengan beberapa kontributor (mis. `Report.php`, `Assignment.php`,
`Device.php`, `Comment.php`, `User.php`) dibebankan ke author dengan commit
terbanyak dan perlu dikonfirmasi ke yang bersangkutan.

## Ringkasan per anggota

| Anggota | Branch | File/Class | Temuan | P2 | P3 | P4 | P5 |
|---|---|---|---:|---:|---:|---:|---:|
| Andi (ANDI MUH. ARIF DARMA S.) | `Andi_Branch` | 15 | 37 | 4 | 10 | 15 | 8 |
| Ihsan (ihsan416) | `Ihsan_Branch` | 13 | 26 | 3 | 8 | 7 | 8 |
| Gabriella (gabriellaangelin) | `Gabriella_Branch` | 8 | 23 | 0 | 9 | 7 | 7 |
| Endar (endtya) | `Endar_Branch` | 4 | 15 | 0 | 6 | 5 | 4 |
| Ikhsan Fadli | `Ikhsan_Branch` | 10 | 12 | 0 | 4 | 3 | 5 |
| Gilang (gilangrstu128) | `Gilang_Branch` | 2 | 10 | 0 | 3 | 7 | 0 |
| Arbi (ARBI LAKSMANA PUTRA R.) | `Arbi_Branch` | 4 | 8 | 1 | 1 | 4 | 2 |

---

## 1. Andi — 37 temuan (4 P2)

**P2 — Duplicated Code (boilerplate model `lines 9-18/9-24`):**
- `app/Models/Priority.php` — 58,3% duplikat (7 baris)
- `app/Models/UrgencyLevel.php` — 58,3% duplikat (7 baris)
- `app/Models/ReportStatus.php` — 43,8% duplikat (7 baris)
- `app/Models/RepairSchedule.php` — 59,1% duplikat (13 baris)
- **Fix:** ekstrak template model duplikat (`$table`, `$primaryKey`, `$fillable`, relasi) ke trait/concern bersama, atau satukan dengan `RepairProgress`/`Comment`.

**P3:**
- `Admin/AssignmentController`, `Admin/PriorityController`, `Admin/VerificationController` — blok duplikat antar-controller (15,4% / 11,3% / 27,3%); ekstrak ke trait/base method.
- `DashboardController` — `index()` 66 SLOC, 40% duplikat → pecah `Extract Method`.
- `Report.php` — **Large Class** (147 SLOC, 21 method) + Shotgun Surgery (17 class bergantung); pisahkan query/scope atau service.
- `ReportPhoto.php` — 40% duplikat (shared block 4 class).
- `Controller.php` — base class dipakai 20 class (Shotgun Surgery); jaga perubahan minimal dan koordinasikan dengan tim.

**P4/P5:** `Comment.php` duplikat + `getParsedDataAttribute` (CC 12); `DeviceType.php` inappropriate intimacy; `Report.php` duplikat & intimacy; `User.php` message chain & intimacy.

---

## 2. Ihsan (ihsan416) — 26 temuan (3 P2)

**P2 — Duplicated Code:**
- `app/Http/Requests/StoreUserRequest.php` — 56,4% duplikat (blok baris 47-63 disalin ke **7 Request class**: `UpdateUserRequest`, `StoreRepairDocumentRequest`, `RoomRequest`, dll.)
- `app/Models/Assignment.php` — 30,2% duplikat (13 baris, sama dengan `StatusHistory`; 15 baris `Device`)
- `app/Models/StatusHistory.php` — 43,3% duplikat (13 baris)
- **Fix:** ekstrak `messages()`/`rules()` berulang ke trait `HasIndonesianValidationMessages`; satukan boilerplate model ke trait concern.

**P3:**
- `UserController.php` — **Large Class** (238 SLOC, 15 method, WMC 55) + 3 long method (`update` 55 SLOC CC 17, `destroy` 36, `deletionBlockers` 28).
- `UpdatePasswordRequest` (25,8%), `UpdateProfileRequest` (29,5%), `UpdateUserRequest` (37,3%) — duplikat blok request; gabung trait bersama.
- `Assignment` & `StatusHistory` — Shotgun Surgery + Alternative Classes (mirip `Comment`, `Device`).

**P4/P5:** `AccessController` long method (`guardMandatoryPermissions` CC 12) & message chains; `UserController` feature envy; `Permission`/`EnsureUserHasPermission` lazy class; `Role` intimacy.

---

## 3. Ikhsan Fadli — 12 temuan (tanpa P2)

**P3:**
- `BuildingController.php` — 40,2% duplikat (33 baris; 72 baris sama dengan `InfrastructureCategoryController`, 25 dengan `RoomController`).
- `InfrastructureCategoryController.php` — 36,7% duplikat.
- `BuildingRequest.php` — 33,3% duplikat; `RoomRequest.php` — 34,5% duplikat (blok 7-class bersama).
- **Fix:** ekstrak CRUD master-data (index/filter/simpan) ke base controller/trait atau FormRequest concern.

**P4/P5:** `RoomController` long method (`persistRoom` 41 SLOC CC 7, `index` 36) + 7,5% duplikat; `AppServiceProvider::boot` feature envy (ATFD 6); `Room` intimacy; message chains di index controllers.

---

## 4. Gabriella — 23 temuan (tanpa P2)

**P3:**
- `RepairDocumentController.php` — 3 long method (`store` 78 SLOC **CC 19**, `index` 59 SLOC) + feature envy ATFD 15; pecah method (validasi, simpan file, update laporan).
- `RepairScheduleController.php` — 20,4% duplikat, 3 long method (`index` 96 SLOC CC 12), feature envy 4 method.
- `StoreRepairDocumentRequest` (28,2%) & `ReplaceRepairDocumentRequest` (28%) duplikat → trait request.
- `RepairDocument.php` (22,6%) & `RepairProgress.php` (43,3%) duplikat → trait model.

**P4/P5:** `RepairProgressController` long method/feature envy; `RepairDocumentPolicy` duplikat + `isTerkunci` message chain; `RepairProgress` intimacy; `ReplaceRepairDocumentRequest` lazy class.

---

## 5. Endar (endtya) — 15 temuan (tanpa P2)

**P3:**
- `ReportCommentController.php` — 45,1% duplikat, 3 long method (`store` 69 SLOC), 4 feature envy → ekstrak shared logic komentar & otorisasi.
- `ReportHistoryController.php` — 27,9% duplikat, feature envy (`buildRingkasan` ATFD 23).
- `ReportStatusController.php` — 37,6% duplikat.
- `ReportHistoryController` ↔ `ReportStatusController` — **Alternative Classes** (86 baris sama, nama method overlap 0,38) → ekstrak trait/service filter & ringkasan bersama.

**P4/P5:** `applyFilters` (CC 9/11), `indexPerPerangkat` 40 SLOC; 6+ message chain; variabel misterius `$c`, `$dq`, `$q` → rename; primitive obsession array-key di `ReportCommentController`.

---

## 6. Gilang — 10 temuan (tanpa P2)

**P3:**
- `ReportController.php` — 6 long method (`update` 90 SLOC CC 12, `index` 51, `susunProgres` 34, `store` 34, `show`, `simpanFotoLaporan` CC 8) + 3 feature envy → pecah jadi method/service.
- `StoreReportRequest.php` — 35,7% duplikat (blok 7-class bersama) → masuk trait bersama.

**P4:** `ReportController` Large Class (334 SLOC, WMC 41, 17,7% duplikat); 5 message chain (`index`, `show`, `update`, `cariLaporanAktif`); Shotgun Surgery.

---

## 7. Arbi — 8 temuan (1 P2)

**P2:**
- `app/Models/Device.php` — 23,9% duplikat (11 baris, `lines 10-23`) → samakan pola model / ekstrak trait.

**P3:** `Device.php` Alternative Classes dengan `Assignment` (15 baris sama).

**P4/P5:** `DeviceController.php` 12,6% duplikat (15 baris dgn Request class), Shotgun Surgery, Alternative Classes; `Device` inappropriate intimacy (3 class); `EnsureUserHasRole` lazy class; `show()` message chain.

---

## Catatan lintas-orang (perlu satu penanggung jawab)

1. **Blok duplikat di 7 FormRequest** (`StoreUserRequest`, `UpdateUserRequest`, `UpdateProfileRequest`, `StoreRepairDocumentRequest`, `RoomRequest`, `BuildingRequest`, `StoreReportRequest`) → satu trait/abstract request. Disarankan **Ihsan** yang memimpin karena `StoreUserRequest` (P2) sumber utamanya.
2. **Blok duplikat model `lines 9-24`** (`Assignment`, `StatusHistory`, `Device`, `Comment`, `RepairDocument`, `RepairProgress`, `RepairSchedule`) → trait model. Penanggung jawab **Andi**.
3. **`Controller.php`** sebagai base class dengan 20 dependen (Shotgun Surgery) — perubahan harus dikoordinasikan seluruh tim.
