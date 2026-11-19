# DATABASE.md — Rancangan Database SIKOR

> Acuan penulisan migration, model, factory, dan seeder. DBMS: MySQL (XAMPP). Nama DB: `sikor`.

## 1. Daftar Tabel (8 tabel — kriteria minimal 4 tabel terpenuhi)

1. `users` — akun pengguna aplikasi (admin & bendahara)
2. `members` — data anggota organisasi
3. `categories` — kategori pemasukan/pengeluaran
4. `transactions` — transaksi kas
5. `activities` — kegiatan organisasi
6. `activity_documents` — foto/dokumen kegiatan
7. `transaction_logs` — riwayat perubahan transaksi
8. `activity_logs` — log aktivitas pengguna (login, dsb)

## 2. Rincian Kolom

### 2.1 users
| Kolom | Tipe | Ketentuan |
|---|---|---|
| id | BIGINT UNSIGNED | PK, auto increment |
| name | VARCHAR(100) | tidak boleh kosong |
| email | VARCHAR(255) | UNIQUE, format email |
| email_verified_at | TIMESTAMP | NULLABLE |
| password | VARCHAR(255) | hashed (bcrypt) |
| role | ENUM('admin','user') | default 'user' |
| is_active | BOOLEAN | default TRUE (akun bisa dinonaktifkan) |
| remember_token | VARCHAR(100) | NULLABLE |
| created_at / updated_at | TIMESTAMP | |

### 2.2 members
| Kolom | Tipe | Ketentuan |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| full_name | VARCHAR(150) | |
| nim | VARCHAR(20) | UNIQUE |
| phone | VARCHAR(20) | NULLABLE |
| position | VARCHAR(50) | jabatan: Ketua, Bendahara, Anggota, dsb |
| join_date | DATE | |
| status | ENUM('active','inactive') | default 'active' |
| created_at / updated_at | TIMESTAMP | |

### 2.3 categories
| Kolom | Tipe | Ketentuan |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| name | VARCHAR(100) | |
| type | ENUM('income','expense') | |
| description | TEXT | NULLABLE |
| is_active | BOOLEAN | default TRUE |
| created_at / updated_at | TIMESTAMP | |
| **Unique** | (name, type) | mencegah duplikasi kategori per jenis |

### 2.4 transactions
| Kolom | Tipe | Ketentuan |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| transaction_number | VARCHAR(40) | UNIQUE, format `TRX-IN/EX-YYYYMMDD-XXXX` |
| type | ENUM('income','expense') | |
| transaction_date | DATE | |
| amount | DECIMAL(14,2) | dilarang float |
| description | TEXT | |
| proof_path | VARCHAR(255) | NULLABLE — bukti transaksi |
| status | ENUM('active','cancelled') | default 'active' |
| cancelled_at | TIMESTAMP | NULLABLE |
| category_id | BIGINT UNSIGNED | FK → categories.id, RESTRICT |
| member_id | BIGINT UNSIGNED | FK → members.id, NULLABLE, SET NULL saat member dihapus |
| activity_id | BIGINT UNSIGNED | FK → activities.id, NULLABLE |
| user_id | BIGINT UNSIGNED | FK → users.id (pencatat) |
| created_at / updated_at | TIMESTAMP | |

**Index:** `(type, transaction_date)`, `transaction_date`, `category_id`, `member_id`, `activity_id`, `user_id`, `status`

### 2.5 activities
| Kolom | Tipe | Ketentuan |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| name | VARCHAR(150) | |
| start_date | DATE | |
| end_date | DATE | NULLABLE |
| description | TEXT | |
| location | VARCHAR(150) | |
| status | ENUM('planned','ongoing','completed','cancelled') | default 'planned' |
| user_id | BIGINT UNSIGNED | FK → users.id |
| created_at / updated_at | TIMESTAMP | |

### 2.6 activity_documents
| Kolom | Tipe | Ketentuan |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| activity_id | BIGINT UNSIGNED | FK → activities.id, CASCADE |
| type | ENUM('photo','document') | |
| title | VARCHAR(150) | |
| file_path | VARCHAR(255) | path relatif disk `public` |
| file_size | INT UNSIGNED | byte, untuk validasi tampilan |
| uploaded_by | BIGINT UNSIGNED | FK → users.id |
| created_at / updated_at | TIMESTAMP | |

### 2.7 transaction_logs
| Kolom | Tipe | Ketentuan |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| transaction_id | BIGINT UNSIGNED | FK → transactions.id, CASCADE |
| user_id | BIGINT UNSIGNED | FK → users.id |
| action | ENUM('created','updated','cancelled') | |
| old_data | JSON | NULLABLE — snapshot sebelum |
| new_data | JSON | NULLABLE — snapshot sesudah |
| note | VARCHAR(255) | NULLABLE |
| created_at | TIMESTAMP | (tanpa updated_at) |

### 2.8 activity_logs
| Kolom | Tipe | Ketentuan |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| user_id | BIGINT UNSIGNED | FK → users.id, NULLABLE (untuk login gagal) |
| action | VARCHAR(50) | login, created, updated, cancelled, deleted, dsb |
| module | VARCHAR(50) | auth, transaction, member, category, activity |
| description | TEXT | |
| ip_address | VARCHAR(45) | NULLABLE (dukung IPv6) |
| created_at | TIMESTAMP | (tanpa updated_at) |

## 3. ERD & Relasi

> Diagram memakai sintaks Mermaid (dirender otomatis oleh GitHub). Perubahan desain database wajib memperbarui bagian ini.

### 3.1 Diagram Relasi Antar Tabel (Logis)

```mermaid
erDiagram
    users ||--o{ transactions : "mencatat"
    users ||--o{ activities : "membuat"
    users ||--o{ activity_documents : "mengunggah"
    users ||--o{ transaction_logs : "melakukan"
    users ||--o{ activity_logs : "tercatat"

    members ||--o{ transactions : "terkait (opsional)"

    categories ||--o{ transactions : "mengklasifikasi"

    activities ||--o{ activity_documents : "memiliki"
    activities ||--o{ transactions : "terkait (opsional)"

    transactions ||--o{ transaction_logs : "riwayat perubahan"

    users {
        bigint id PK
        string name
        string email UK
        string password
        enum role "admin / user"
        boolean is_active
        timestamps
    }
    members {
        bigint id PK
        string full_name
        string nim UK
        string phone
        string position
        date join_date
        enum status "active / inactive"
        timestamps
    }
    categories {
        bigint id PK
        string name
        enum type "income / expense"
        text description
        boolean is_active
        timestamps
    }
    transactions {
        bigint id PK
        string transaction_number UK
        enum type "income / expense"
        date transaction_date
        decimal amount 14,2
        text description
        string proof_path
        enum status "active / cancelled"
        datetime cancelled_at
        bigint category_id FK
        bigint member_id FK
        bigint activity_id FK
        bigint user_id FK
        timestamps
    }
    activities {
        bigint id PK
        string name
        date start_date
        date end_date
        text description
        string location
        enum status "planned/ongoing/completed/cancelled"
        bigint user_id FK
        timestamps
    }
    activity_documents {
        bigint id PK
        bigint activity_id FK
        enum type "photo / document"
        string title
        string file_path
        integer file_size
        bigint uploaded_by FK
        timestamps
    }
    transaction_logs {
        bigint id PK
        bigint transaction_id FK
        bigint user_id FK
        enum action "created/updated/cancelled"
        json old_data
        json new_data
        string note
        datetime created_at
    }
    activity_logs {
        bigint id PK
        bigint user_id FK
        string action
        string module
        text description
        string ip_address
        datetime created_at
    }
```

### 3.2 Penjelasan Relasi

| Relasi | Kardinalitas | FK | Catatan |
|---|---|---|---|
| User mencatat Transaksi | 1 : N | `transactions.user_id` | ON DELETE RESTRICT — transaksi milik user |
| Anggota terkait Transaksi | 1 : N (opsional) | `transactions.member_id` | NULLABLE — iuran anggota |
| Kategori → Transaksi | 1 : N | `transactions.category_id` | ON DELETE RESTRICT — kategori terpakai tak boleh dihapus |
| Kegiatan → Transaksi | 1 : N (opsional) | `transactions.activity_id` | NULLABLE — pengeluaran kegiatan |
| Kegiatan → Dokumen | 1 : N | `activity_documents.activity_id` | CASCADE — hapus kegiatan hapus dokumen |
| User mengunggah Dokumen | 1 : N | `activity_documents.uploaded_by` | Siapa pengunggah |
| Transaksi → Log Transaksi | 1 : N | `transaction_logs.transaction_id` | Riwayat tiap perubahan |
| User → Log Transaksi | 1 : N | `transaction_logs.user_id` | Siapa yang mengubah |
| User → Activity Log | 1 : N | `activity_logs.user_id` | Login, perubahan anggota/kategori, dll |

### 3.3 Kardinalitas dalam Bentuk Sederhana

- 1 **user** memiliki banyak **transaction** (1:N)
- 1 **member** dapat memiliki banyak **transaction** terkait (1:N, opsional)
- 1 **category** memiliki banyak **transaction** (1:N)
- 1 **activity** memiliki banyak **activity_document** (1:N)
- 1 **activity** dapat memiliki banyak **transaction** (1:N, opsional)
- 1 **transaction** memiliki banyak **transaction_log** (1:N)

### 3.4 Relasi Eloquent

| Model | Relasi |
|---|---|
| User | `hasMany(Transaction)`, `hasMany(Activity)`, `hasMany(ActivityDocument, 'uploaded_by')`, `hasMany(ActivityLog)` |
| Member | `hasMany(Transaction)` |
| Category | `hasMany(Transaction)` |
| Transaction | `belongsTo(Category)`, `belongsTo(Member)`, `belongsTo(Activity)`, `belongsTo(User)`, `hasMany(TransactionLog)` |
| Activity | `hasMany(ActivityDocument)`, `hasMany(Transaction)`, `belongsTo(User)` |
| ActivityDocument | `belongsTo(Activity)`, `belongsTo(User, 'uploaded_by')` |
| TransactionLog | `belongsTo(Transaction)`, `belongsTo(User)` |
| ActivityLog | `belongsTo(User)` |

## 4. Perhitungan Saldo

```sql
-- saldo selalu dihitung, tidak pernah disimpan manual
SELECT COALESCE(SUM(CASE WHEN type='income'  THEN amount END), 0)
     - COALESCE(SUM(CASE WHEN type='expense' THEN amount END), 0)
       AS saldo
FROM transactions
WHERE status = 'active';
```

## 5. Urutan Pembuatan Migration (urutan FK)

1. users (ubah tabel bawaan Laravel: tambah `role`, `is_active`)
2. members
3. categories
4. activities
5. transactions
6. activity_documents
7. transaction_logs
8. activity_logs

## 6. Data Awal (Seeder)

- **UsersSeeder**: 1 admin + 1 bendahara (akun demo, password via bcrypt, dicantumkan di README).
- **CategoriesSeeder**: 4 kategori income (Iuran Anggota, Sumbangan, Dana Bantuan, Pendapatan Kegiatan) + 5 kategori expense (Konsumsi, Transportasi, Perlengkapan, Operasional, Dokumentasi).
- **DemoSeeder**: ~50 transaksi (factory), 10 anggota, 3 kegiatan + dokumentasi, log transaksi.
