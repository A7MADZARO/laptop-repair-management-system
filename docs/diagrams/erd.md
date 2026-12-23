# Database model

This diagram follows the [domain tables](../../backend/database/migrations/2026_12_05_000001_create_domain_tables.php), [Sanctum tokens](../../backend/database/migrations/2026_12_05_000002_create_personal_access_tokens.php) and [notification language and status](../../backend/database/migrations/2026_12_17_000001_add_notification_language_and_status.php). The [original Phase 2 diagram](erd.png) is preserved for comparison.

The schema has 13 domain tables and one token table. The dashed link represents Sanctum's polymorphic owner, not a database foreign key. A null technician means the order is unassigned. A null history actor can represent scheduled expiry. Each order has at most one invoice. A notification keeps the status at the time of the change. Older rows without a snapshot use the current order status.

```mermaid
erDiagram
    users ||--o{ devices : customer_id
    devices ||--o{ repair_orders : device_id
    users ||--o{ repair_orders : created_by
    users |o--o{ repair_orders : technician_id
    repair_orders ||--o{ order_status_history : order_id
    users |o--o{ order_status_history : changed_by
    repair_orders ||--o{ order_notes : order_id
    users ||--o{ order_notes : technician_id
    repair_orders ||--o{ order_parts : order_id
    spare_parts ||--o{ order_parts : part_id
    repair_orders ||--o{ order_services : order_id
    services |o--o{ order_services : service_id
    users ||--o{ order_services : added_by
    repair_orders ||--o| invoices : order_id
    users ||--o{ invoices : issued_by
    users |o--o{ invoices : paid_by
    invoices ||--o{ invoice_items : invoice_id
    users ||--o{ email_notifications : user_id
    repair_orders |o--o{ email_notifications : order_id
    users ||..o{ personal_access_tokens : "tokenable (polymorphic)"

    users {
        bigint id PK
        string name
        string email UK "nullable"
        string phone "nullable"
        string password_hash "nullable"
        enum role
        boolean is_active
        timestamp email_verified_at "nullable"
        timestamp created_at
        string preferred_language "2 chars, default en"
    }
    devices {
        bigint id PK
        bigint customer_id FK
        string brand
        string model
        string serial_number UK
        timestamp created_at
    }
    repair_orders {
        bigint id PK
        string order_number UK
        bigint device_id FK
        bigint created_by FK
        bigint technician_id FK "nullable"
        enum status
        enum source
        text fault_description
        text cancel_reason "nullable"
        timestamp created_at
        timestamp received_at "nullable"
        timestamp updated_at "nullable"
    }
    order_status_history {
        bigint id PK
        bigint order_id FK
        string from_status "nullable"
        string to_status
        bigint changed_by FK "nullable"
        timestamp changed_at
    }
    order_notes {
        bigint id PK
        bigint order_id FK
        bigint technician_id FK
        text note
        timestamp created_at
    }
    spare_parts {
        bigint id PK
        string name UK
        int quantity
        decimal unit_price
        boolean is_active
    }
    order_parts {
        bigint id PK
        bigint order_id FK
        bigint part_id FK
        int quantity
        decimal unit_price
    }
    services {
        bigint id PK
        string name UK
        decimal approx_price
        boolean is_active
    }
    order_services {
        bigint id PK
        bigint order_id FK
        bigint service_id FK "nullable"
        string custom_name "nullable"
        decimal price
        text price_note "nullable"
        bigint added_by FK
    }
    invoices {
        bigint id PK
        string invoice_number UK
        bigint order_id FK, UK
        enum type
        decimal total_amount
        enum status
        bigint issued_by FK
        timestamp issued_at
        bigint paid_by FK "nullable"
        timestamp paid_at "nullable"
    }
    invoice_items {
        bigint id PK
        bigint invoice_id FK
        enum item_type
        string description
        int quantity
        decimal unit_price
    }
    email_notifications {
        bigint id PK
        bigint user_id FK
        bigint order_id FK "nullable"
        enum type
        enum status
        tinyint attempts
        timestamp sent_at "nullable"
        string order_status "nullable snapshot"
    }
    settings {
        string key PK
        string value
    }
    personal_access_tokens {
        bigint id PK
        string tokenable_type
        bigint tokenable_id
        string name
        string token UK
        text abilities "nullable"
        timestamp last_used_at "nullable"
        timestamp expires_at "nullable"
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }
```
