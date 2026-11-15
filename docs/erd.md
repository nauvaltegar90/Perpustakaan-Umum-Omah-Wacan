# ERD Omah Wacan

Delapan tabel aplikasi (Modul Bagian 9). Tabel bawaan framework tidak digambar.
Diagram di bawah dirender otomatis oleh GitHub. Gambar untuk laporan: salin isi blok
`mermaid` ke <https://mermaid.live>, lalu Actions, PNG, dan simpan sebagai `docs/erd.png`.

```mermaid
erDiagram
    users ||--o| members : "punya profil"
    users ||--o{ loans : "menyerahkan"
    users ||--o{ loan_items : "menerima"
    users ||--o{ fines : "menerima bayar"
    members ||--o{ loans : "mengajukan"
    categories ||--o{ books : "mengelompokkan"
    books ||--o{ loan_items : "dipinjam dalam"
    loans ||--|{ loan_items : "berisi"
    loan_items ||--o{ fines : "menimbulkan"

    users {
        bigint id PK
        string name
        string email UK
        string password
        enum role "admin|librarian|member"
        timestamp created_at
        timestamp updated_at
    }
    members {
        bigint id PK
        bigint user_id FK "unique"
        string member_number UK "AGT-0001"
        string phone
        text address
        enum status "active|inactive"
    }
    categories {
        bigint id PK
        string name UK
    }
    books {
        bigint id PK
        bigint category_id FK
        string title
        string author
        string publisher
        smallint published_year
        string isbn UK "nullable"
        string shelf_location
        text description
        enum print_status "in_print|out_of_print"
        int total_copies
        int available_copies
    }
    loans {
        bigint id PK
        bigint member_id FK
        bigint handed_over_by FK "nullable"
        datetime reserved_at
        datetime pickup_deadline
        date borrowed_at "nullable"
        date due_date "nullable"
        date completed_at "nullable"
        enum status "reserved|borrowed|returned|expired|cancelled"
    }
    loan_items {
        bigint id PK
        bigint loan_id FK
        bigint book_id FK
        date returned_at "nullable"
        enum condition "good|damaged|lost, nullable"
        bigint received_by FK "nullable"
        date settled_at "nullable"
        enum settlement "returned|paid|replaced, nullable"
    }
    fines {
        bigint id PK
        bigint loan_item_id FK
        enum type "late|damaged|lost"
        int late_days
        int amount
        enum payment_status "unpaid|paid|waived"
        datetime paid_at "nullable"
        bigint received_by FK "nullable"
    }
    settings {
        bigint id PK
        string setting_key UK
        string setting_value
    }
```
