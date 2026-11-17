# ERD — Entity Relationship Diagram
# SIKOR

> Diagram memakai sintaks Mermaid (bisa dirender GitHub). Rincian kolom ada di DATABASE.md.

## 1. Diagram Relasi Antar Tabel (Logis)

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

## 2. Penjelasan Relasi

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

## 3. Kardinalitas dalam Bentuk Sederhana

- 1 **user** memiliki banyak **transaction** (1:N)
- 1 **member** dapat memiliki banyak **transaction** terkait (1:N, opsional)
- 1 **category** memiliki banyak **transaction** (1:N)
- 1 **activity** memiliki banyak **activity_document** (1:N)
- 1 **activity** dapat memiliki banyak **transaction** (1:N, opsional)
- 1 **transaction** memiliki banyak **transaction_log** (1:N)

## 4. Cara Membaca / Merender ERD

- Simpan file ini di repo, GitHub otomatis merender blok ```mermaid``` saat file .md dibuka.
- ERD ini dibuat **sebelum** migration (sesuai ketentuan proyek). Perubahan desain database wajib memperbarui ERD ini dan DATABASE.md.
