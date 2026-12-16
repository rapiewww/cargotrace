# CargoTrace (Nusa Freight): Technical System Documentation & Architecture Specification

**Project Title:** CargoTrace (Nusa Freight): Global Multimodal Shipment Visibility & Logistics Operations Platform  
**System Version:** 1.1.0  
**Academic Context:** Individual Capstone Project &bull; Web Programming  
**Author:** Individual Engineering Implementation  
**Runtime Environment:** PHP 8.5 / Laravel 13.x, MySQL 8.4, Tailwind CSS v4, Vanilla JS ES Modules  

---

## Table of Contents
1. [Executive Overview & System Architecture](#1-executive-overview--system-architecture)
2. [Entity Relationship Diagram (ERD) & Schema Topography](#2-entity-relationship-diagram-erd--schema-topography)
3. [Comprehensive Data Dictionary](#3-comprehensive-data-dictionary)
4. [Deterministic Business Rules & Logic Engines](#4-deterministic-business-rules--logic-engines)
5. [Scenario Walkthrough](#5-scenario-walkthrough)
6. [API Specification & Authentication Lifecycle](#6-api-specification--authentication-lifecycle)
7. [System Boundaries, Limitations & Anti-Slop Adherence](#7-system-boundaries-limitations--anti-slop-adherence)
8. [Third-Party Services & Dependency Attributions](#8-third-party-services--dependency-attributions)

---

## 1. Executive Overview & System Architecture

### 1.1 Architecture Pattern
CargoTrace is architected on an **Enterprise N-Tier Service Layer Pattern** built upon Laravel 13. All core domain logic, external API integrations, currency computations, and audit logging are decoupled from HTTP controllers into dedicated, reusable services in `app/Services/`.

```mermaid
graph TD
    subgraph ClientLayer [Client & Presentation Layer]
        BrowserWeb["Desktop / Mobile Browser (Blade + Tailwind v4 + Vanilla JS)"]
        PostmanClient["REST API Clients (Postman v2.1 / Automated Test Harness)"]
    end

    subgraph HttpRouting [Routing & Middleware Guard]
        WebRouter["routes/web.php (Session Auth + CSRF)"]
        ApiRouter["routes/api.php (Sanctum Bearer Token)"]
        SecurityHeaders["SecurityHeadersMiddleware (HSTS, CSP, FrameOptions)"]
        RbacMiddleware["EnsureUserHasRole Middleware (admin, operator, customer)"]
        ThrottleGate["Rate Limiter (throttle:30,1 on Track, throttle:10,1 on Login)"]
    end

    subgraph ControllerLayer [Controller Layer]
        WebControllers["Web Controllers (Dashboard, Shipments, Import, Exceptions, Quotes, Invoices, Analytics)"]
        ApiControllers["API Controllers (ShipmentApi, TrackingApi, ExceptionApi, QuoteApi, InvoiceApi, WebhookApi, MasterApi, CurrencyApi)"]
        PolicyGate["Laravel Policies (ShipmentPolicy, FreightQuotePolicy, InvoicePolicy)"]
    end

    subgraph ServiceLayer [Application Service Layer (app/Services)]
        ShipmentSvc["ShipmentService (Waybill CRUD, Status Progression, Terminal Locks)"]
        EtaSvc["EtaService (Per-Mode Deterministic Delay Variance & Notification Dispatch)"]
        TrackingSvc["TrackingService (Milestones & Location Weather Snapping)"]
        ExceptionSvc["ExceptionService (Incident Logging, Investigation, Resolution)"]
        FreeTimeSvc["FreeTimeService (Container Free Days & Demurrage Countdown)"]
        ImportSvc["ShipmentCsvImportService (CSV Parsing, ISO 6346 Validation, Atomic Commit)"]
        AnalyticsSvc["AnalyticsService (SQL Aggregates, On-Time Rates, Delayed Lanes)"]
        QuoteSvc["FreightQuotationService (Distance-Based Tariff Estimation & Approval)"]
        InvoiceSvc["InvoiceService (Commercial Invoicing, FX Equivalents & Receipt PDF)"]
        PaymentSvc["PaymentGatewayService (Stripe & Midtrans Sandbox Checkout & Webhooks)"]
        WeatherSvc["WeatherService (Open-Meteo Atmospheric & Marine Wave Height API)"]
        CurrencySvc["CurrencyService (ExchangeRate-API & Frankfurter ECB Time-Series)"]
        NewsSvc["MaritimeNewsService (Multimodal Freight RSS Syndication)"]
        AuditSvc["AuditService (Immutable Audit Trail & Actor Attribution)"]
    end

    subgraph DataCacheLayer [Persistence & Caching Infrastructure]
        AppDb[("MySQL 8.4 Relational Storage (InnoDB Engine)")]
        CacheStore[("Cache Store (15m-30m TTL for External Weather, FX & RSS)")]
    end

    subgraph ExternalGateways [External Maritime & Open Data Gateways]
        OpenMeteo["Open-Meteo & Marine API (Atmospheric & Wave Heights)"]
        OpenERAPI["ExchangeRate-API & Frankfurter (Spot & ECB 30-Day Trends)"]
        NewsRSS["Maritime RSS Wire (gCaptain, Maritime Exec, Splash247, etc.)"]
        Nominatim["OpenStreetMap Nominatim (Seaport UN/LOCODE Geocoding)"]
    end

    BrowserWeb --> WebRouter
    PostmanClient --> ApiRouter

    WebRouter --> SecurityHeaders --> ThrottleGate --> RbacMiddleware --> WebControllers
    ApiRouter --> SecurityHeaders --> ThrottleGate --> RbacMiddleware --> ApiControllers

    WebControllers --> PolicyGate
    ApiControllers --> PolicyGate
    PolicyGate --> ServiceLayer

    ShipmentSvc --> AppDb
    ShipmentSvc --> AuditSvc
    ShipmentSvc --> EtaSvc
    ShipmentSvc --> FreeTimeSvc

    TrackingSvc --> AppDb
    TrackingSvc --> WeatherSvc

    ExceptionSvc --> AppDb
    ExceptionSvc --> AuditSvc

    ImportSvc --> AppDb
    ImportSvc --> AuditSvc

    AnalyticsSvc --> AppDb

    EtaSvc --> AppDb

    WeatherSvc --> CacheStore
    WeatherSvc -.->|Cache Miss| OpenMeteo

    CurrencySvc --> CacheStore
    CurrencySvc -.->|Cache Miss| OpenERAPI

    NewsSvc --> CacheStore
    NewsSvc -.->|Cache Miss| NewsRSS

    AuditSvc --> AppDb
```

### 1.2 Separation of Concerns Matrix
- **Controllers:** Restricted strictly to HTTP request payload reception, form request delegation, service invocation, and view/resource response rendering. Zero arithmetic or business condition checks are executed inside controllers.
- **Service Layer (`app/Services/`):** Contains 100% of the operational logic:
  - `ShipmentService`: Handles container registration, status progression, terminal status protection, item tallying, and total consignment weight/volume recalculations.
  - `EtaService`: Deterministically evaluates schedule variances, assigns `delay_severity` (`NONE`, `LOW`, `MEDIUM`, `HIGH`), and dispatches in-app notifications.
  - `TrackingService`: Records point-in-time milestones, binds geographic coordinates, and automatically snaps verified atmospheric weather.
  - `ExceptionService`: Tracks maritime anomalies (`PORT_CONGESTION`, `CUSTOMS_HOLD`, `WEATHER_DELAY`, etc.), escalates statuses, and records resolution notes.
  - `FreeTimeService`: Calculates container free-time dwell days remaining or days over limit based on arrival milestones and administrative thresholds.
  - `ShipmentCsvImportService`: Processes batch CSV consignment uploads with header validation, ISO 6346 container number checking, preview rendering, and atomic transaction commits.
  - `AnalyticsService`: Executes high-performance SQL aggregate queries to compute carrier on-time rates, average delay hours by lane, weekly consignment trends, and exception resolution times.
  - `FreightQuotationService`: Computes deterministic multimodal freight tariffs (distance-based freight, transit insurance, customs handling, DG surcharge) and manages quote approval workflows.
  - `InvoiceService`: Generates itemized commercial invoices and official receipts with multi-currency USD/IDR equivalents and PDF export via `CommercialPdfBuilder`.
  - `PaymentGatewayService`: Initiates Stripe and Midtrans sandbox checkout sessions and verifies cryptographic webhook signatures (`Stripe-Signature`, Midtrans SHA-512 `signature_key`).
  - `WeatherService`: Fetches and caches Open-Meteo atmospheric metrics (temperature, wind, visibility) and marine wave heights with STS crane wind advisories.
  - `CurrencyService`: Manages multi-currency spot conversions to USD and historical ECB 30-day time-series data.
  - `MaritimeNewsService`: Pools, de-duplicates, and caches RSS freight intelligence across Sea, Air, and Road sources.
  - `AuditService`: Persists JSON deltas of model modifications, user identities, and client IP addresses into `audit_logs`.

---

## 2. Entity Relationship Diagram (ERD) & Schema Topography (13 Tables)

```mermaid
erDiagram
    users ||--o{ shipments : "consigns / receives as customer"
    users ||--o{ notifications : "receives alerts"
    users ||--o{ audit_logs : "triggers actions"
    users ||--o{ tracking_events : "records milestones"
    users ||--o{ shipment_exceptions : "reports or resolves"
    users ||--o{ freight_quotes : "requests or reviews"
    users ||--o{ invoices : "billed or issues"
    users ||--o{ payment_transactions : "initiates settlement"
    users ||--o{ users : "verifies KYB (verified_by)"

    carriers ||--o{ shipments : "hauls multimodal consignment"
    carriers ||--o{ freight_quotes : "quoted carrier"

    locations ||--o{ shipments : "origin hub (origin_location_id)"
    locations ||--o{ shipments : "destination hub (destination_location_id)"
    locations ||--o{ shipments : "current checkpoint (current_location_id)"
    locations ||--o{ tracking_events : "occurs at facility"
    locations ||--o{ freight_quotes : "origin / destination hub"

    shipments ||--o{ shipment_items : "contains cargo line items"
    shipments ||--o{ tracking_events : "chronicles checkpoint history"
    shipments ||--o{ shipment_exceptions : "encounters operational disruptions"
    shipments ||--o{ notifications : "generates schedule alerts"
    shipments ||--o{ freight_quotes : "optional operational link"
    shipments ||--o{ invoices : "billed on commercial invoice"

    freight_quotes ||--o| invoices : "legacy invoice link"
    invoices ||--o{ payment_transactions : "settled via gateway"

    users {
        bigint id PK
        string name
        string email UK
        string password
        enum role "admin, operator, customer"
        string company_name
        string tax_id
        string country_code "ISO 3166-1 alpha-2"
        string business_type
        string phone
        string preferred_currency
        boolean is_active
        string trade_account_status "STANDARD, PENDING_VERIFICATION, VERIFIED, REJECTED"
        timestamp verified_at
        bigint verified_by FK "References users.id"
        text verification_notes
        timestamps created_at_updated_at
    }

    carriers {
        bigint id PK
        string code UK "e.g. MAEU, MSCU, GIA, DHL"
        string name "e.g. Maersk Line, Garuda Cargo"
        enum mode "SEA, AIR, ROAD, LAND, MULTIMODAL"
        string headquarters_country
        string contact_email
        string website
        boolean is_active
        timestamps created_at_updated_at
    }

    locations {
        bigint id PK
        string unlocode UK "e.g. SGSIN, NLRTM, IDJKT"
        string iata_code "e.g. CGK, KNO, CDG, JFK"
        string name "e.g. Port of Singapore"
        string city
        string country
        string country_code "ISO 3166-1 alpha-2"
        string currency_code "ISO 4217"
        enum type "SEAPORT, AIRPORT, DEPOT, BORDER, PORT, HUB, WAREHOUSE"
        decimal latitude "Precision 10,7"
        decimal longitude "Precision 10,7"
        string timezone
        json weather_snapshot
        json news_snapshot
        timestamps created_at_updated_at
    }

    shipments {
        bigint id PK
        string tracking_number UK "e.g. CTG-SEA-2026-00189"
        string transport_mode "SEA, AIR, ROAD"
        string reference_number "Shipper Reference"
        string container_number "ISO 6346 (SEA)"
        string bill_of_lading_number "B/L (SEA)"
        string awb_number "11-digit mod-7 AWB (AIR)"
        string vehicle_plate "Truck plate (ROAD)"
        string cmr_number "CMR note (ROAD)"
        bigint customer_id FK "References users.id"
        bigint carrier_id FK "References carriers.id"
        bigint origin_location_id FK "References locations.id"
        bigint destination_location_id FK "References locations.id"
        bigint current_location_id FK "References locations.id (Nullable)"
        string cargo_type "e.g. FCL, LCL, REEFER, AIR_FREIGHT, FTL"
        decimal total_weight_kg "Precision 12,2"
        decimal total_volume_cbm "Precision 10,2"
        decimal declared_value "Precision 15,2"
        string currency_code "Origin Currency (3 chars)"
        decimal shipping_cost "Precision 15,2"
        decimal exchange_rate_to_usd "Precision 15,6"
        decimal converted_value_usd "Precision 15,2"
        json currency_snapshot
        enum status "CREATED, BOOKED, PICKED_UP, IN_TRANSIT, DELIVERED"
        datetime expected_departure_at
        datetime expected_arrival_at
        datetime estimated_arrival_at
        datetime actual_arrival_at
        boolean is_delayed
        decimal delay_hours "Precision 8,2"
        enum delay_severity "NONE, LOW, MEDIUM, HIGH"
        string delay_reason
        json route_news_snapshot
        text notes
        timestamps created_at_updated_at
    }

    shipment_items {
        bigint id PK
        bigint shipment_id FK "References shipments.id (Cascade)"
        string container_number "ISO 6346 (e.g. MSKU 123456 7)"
        string sku
        string hs_code
        string description
        string packaging
        int quantity
        decimal unit_value "Precision 12,2"
        string currency_code "Precision 3"
        decimal weight_kg "Precision 10,2"
        decimal volume_cbm "Precision 10,2"
        boolean is_hazardous
        timestamps created_at_updated_at
    }

    tracking_events {
        bigint id PK
        bigint shipment_id FK "References shipments.id (Cascade)"
        bigint location_id FK "References locations.id (Null on Delete)"
        enum status "CREATED, BOOKED, PICKED_UP, IN_TRANSIT, DELIVERED"
        enum event_type "NORMAL, EXCEPTION, SYSTEM"
        string title
        text description
        decimal latitude "Precision 10,7"
        decimal longitude "Precision 10,7"
        json weather_snapshot
        datetime occurred_at
        bigint created_by FK "References users.id"
        timestamps created_at_updated_at
    }

    shipment_exceptions {
        bigint id PK
        bigint shipment_id FK "References shipments.id (Cascade)"
        enum exception_code "CUSTOMS_HOLD, WEATHER_DELAY, PORT_CONGESTION, DAMAGED, MISROUTED, DOCUMENTATION_ISSUE"
        enum severity "LOW, MEDIUM, HIGH"
        enum status "OPEN, INVESTIGATING, RESOLVED"
        string title
        text description
        string related_news_url
        text resolution_notes
        datetime detected_at
        datetime resolved_at
        bigint reported_by FK "References users.id"
        bigint resolved_by FK "References users.id"
        timestamps created_at_updated_at
    }

    audit_logs {
        bigint id PK
        bigint user_id FK "References users.id"
        string action "e.g. shipment.created, shipment.updated"
        string auditable_type "Polymorphic Model Class"
        bigint auditable_id "Polymorphic Record ID"
        json old_values
        json new_values
        string ip_address
        timestamp created_at
    }

    settings {
        bigint id PK
        string key UK "e.g. delay_low_threshold_hours"
        text value
        timestamps created_at_updated_at
    }

    notifications {
        bigint id PK
        bigint user_id FK "References users.id (Cascade)"
        bigint shipment_id FK "References shipments.id (Null on Delete)"
        string type "e.g. delay.escalated, exception.reported"
        string title
        text message
        datetime read_at
        timestamps created_at_updated_at
    }

    freight_quotes {
        bigint id PK
        string quote_number UK "e.g. QT-2026-10421"
        bigint customer_id FK "References users.id"
        bigint origin_location_id FK "References locations.id"
        bigint destination_location_id FK "References locations.id"
        bigint carrier_id FK "References carriers.id (Nullable)"
        bigint shipment_id FK "References shipments.id (Nullable)"
        string transport_mode "SEA, AIR, ROAD"
        string cargo_type
        string commodity_description
        decimal total_weight_kg
        decimal total_volume_cbm
        decimal total_amount
        string currency_code
        string status "SUBMITTED, APPROVED, REJECTED, CONVERTED"
        bigint reviewed_by FK "References users.id (Nullable)"
        timestamps created_at_updated_at
    }

    invoices {
        bigint id PK
        string invoice_number UK "e.g. INV-2026-20088"
        string receipt_number UK "e.g. RCP-2026-20088"
        bigint customer_id FK "References users.id"
        bigint freight_quote_id FK "References freight_quotes.id (Nullable)"
        bigint shipment_id FK "References shipments.id (Nullable)"
        bigint issued_by FK "References users.id (Nullable)"
        string currency_code
        decimal total_amount
        decimal usd_equivalent_amount
        decimal idr_equivalent_amount
        json line_items
        string status "ISSUED, PAID, VOID"
        date due_date
        timestamp paid_at
        timestamps created_at_updated_at
    }

    payment_transactions {
        bigint id PK
        bigint invoice_id FK "References invoices.id"
        bigint customer_id FK "References users.id"
        string transaction_reference UK
        string gateway "stripe, midtrans"
        string gateway_mode "LOCAL_SANDBOX"
        string idempotency_key UK
        string settlement_currency
        decimal settlement_amount
        string status "PENDING, SUCCEEDED, FAILED"
        boolean signature_verified
        timestamp paid_at
        timestamps created_at_updated_at
    }
```

---

## 3. Comprehensive Data Dictionary

### Table 1: `users`
Primary user repository managing role permissions and customer account credentials.
| Column | Type | Nullable | Default | Constraints / Enum | Purpose & Description |
|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | Auto | Primary Key | Unique user record identifier |
| `name` | `VARCHAR(255)` | No | None | - | Full legal name or representative name |
| `email` | `VARCHAR(255)` | No | None | Unique Index | Login email address |
| `email_verified_at` | `TIMESTAMP` | Yes | `NULL` | - | Timestamp when email verification occurred |
| `password` | `VARCHAR(255)` | No | None | - | Bcrypt-hashed authentication password |
| `role` | `ENUM` | No | `'customer'` | `'admin', 'operator', 'customer'` | RBAC permission classification |
| `company_name` | `VARCHAR(255)` | Yes | `NULL` | - | Corporate shipping / logistics firm name |
| `phone` | `VARCHAR(50)` | Yes | `NULL` | - | Operational emergency contact phone number |
| `preferred_currency` | `CHAR(3)` | No | `'USD'` | ISO 4217 | Preferred display currency for analytics |
| `is_active` | `TINYINT(1)` | No | `1` | Index | System active status toggle |
| `remember_token` | `VARCHAR(100)` | Yes | `NULL` | - | Web session remember token |
| `created_at` | `TIMESTAMP` | Yes | `NULL` | - | Creation timestamp |
| `updated_at` | `TIMESTAMP` | Yes | `NULL` | - | Modification timestamp |

---

### Table 2: `carriers`
Directory of multimodal freight carriers across Sea, Air, and Road corridors.
| Column | Type | Nullable | Default | Constraints / Enum | Purpose & Description |
|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | Auto | Primary Key | Carrier identifier |
| `code` | `VARCHAR(20)` | No | None | Unique Index | Carrier call sign / prefix (e.g., `MAEU`, `GIA`, `JNE`) |
| `name` | `VARCHAR(255)` | No | None | - | Commercial entity name (e.g., Maersk Line, Garuda Cargo) |
| `mode` | `ENUM` | No | `'SEA'` | `'SEA', 'AIR', 'ROAD', 'LAND', 'MULTIMODAL'` | Transport mode |
| `headquarters_country`| `VARCHAR(100)` | Yes | `NULL` | - | Domiciled sovereign country |
| `contact_email` | `VARCHAR(255)` | Yes | `NULL` | Email | Central operations dispatch email |
| `website` | `VARCHAR(255)` | Yes | `NULL` | URL | Official public corporate web portal |
| `is_active` | `TINYINT(1)` | No | `1` | Index | Active carrier status |
| `created_at` | `TIMESTAMP` | Yes | `NULL` | - | Record timestamp |
| `updated_at` | `TIMESTAMP` | Yes | `NULL` | - | Record timestamp |

---

### Table 3: `locations`
Standardized multimodal hub directory (seaports, airports, depots, and border crossings).
| Column | Type | Nullable | Default | Constraints / Enum | Purpose & Description |
|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | Auto | Primary Key | Unique location identifier |
| `unlocode` | `VARCHAR(10)` | Yes | `NULL` | Unique Index | UN/LOCODE (e.g., `SGSIN`, `NLRTM`, `IDJKT`) |
| `iata_code` | `VARCHAR(10)` | Yes | `NULL` | Index | 3-letter IATA airport code (e.g., `CGK`, `KNO`, `CDG`) |
| `name` | `VARCHAR(255)` | No | None | - | Hub / Terminal name |
| `city` | `VARCHAR(100)` | No | None | - | Municipal locality |
| `country` | `VARCHAR(100)` | No | None | - | Sovereign state name |
| `country_code` | `CHAR(2)` | No | None | ISO 3166-1 | Two-letter country code |
| `currency_code` | `CHAR(3)` | No | None | ISO 4217 | Sovereign billing currency code |
| `type` | `ENUM` | No | `'SEAPORT'` | `'SEAPORT', 'AIRPORT', 'DEPOT', 'BORDER', 'PORT', 'HUB', 'WAREHOUSE'` | Facility categorization |
| `latitude` | `DECIMAL(10,7)`| No | None | - | Latitude coordinate |
| `longitude` | `DECIMAL(10,7)`| No | None | - | Longitude coordinate |
| `timezone` | `VARCHAR(100)` | No | None | - | IANA standard timezone identifier |
| `weather_snapshot` | `JSON` | Yes | `NULL` | - | Cached Open-Meteo atmospheric observation |
| `news_snapshot` | `JSON` | Yes | `NULL` | - | Cached port traffic / strike news dispatch |
| `created_at` | `TIMESTAMP` | Yes | `NULL` | - | Record creation timestamp |
| `updated_at` | `TIMESTAMP` | Yes | `NULL` | - | Record update timestamp |

---

### Table 4: `shipments`
Central multimodal waybill record tracking cargo journeys across Sea, Air, and Road corridors.
| Column | Type | Nullable | Default | Constraints / Enum | Purpose & Description |
|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | Auto | Primary Key | Waybill record ID |
| `tracking_number` | `VARCHAR(50)` | No | None | Unique Index | Standardized tracking number (`CTG-SEA-...`, `CTG-AIR-...`, `CTG-ROAD-...`) |
| `transport_mode` | `VARCHAR(10)` | No | `'SEA'` | Index | `SEA`, `AIR`, or `ROAD` |
| `reference_number`| `VARCHAR(100)` | Yes | `NULL` | Index | Commercial / Customer reference |
| `container_number` / `bill_of_lading_number` | `VARCHAR(50)` | Yes | `NULL` | Index | Sea freight identifiers (ISO 6346 & B/L) |
| `awb_number` | `VARCHAR(50)` | Yes | `NULL` | Index | Air freight 11-digit mod-7 IATA Air Waybill |
| `vehicle_plate` / `cmr_number` | `VARCHAR(50)` | Yes | `NULL` | Index | Road freight identifiers |
| `customer_id` | `BIGINT UNSIGNED` | No | None | Foreign Key (`users.id`) | Consignee customer user |
| `carrier_id` | `BIGINT UNSIGNED` | No | None | Foreign Key (`carriers.id`) | Assigned container ocean carrier |
| `origin_location_id` | `BIGINT UNSIGNED` | No | None | Foreign Key (`locations.id`)| Origin loading seaport |
| `destination_location_id`| `BIGINT UNSIGNED` | No | None | Foreign Key (`locations.id`)| Final port of discharge |
| `current_location_id` | `BIGINT UNSIGNED`| Yes | `NULL` | Foreign Key (`locations.id`)| Current checkpoint seaport |
| `cargo_type` | `VARCHAR(50)` | No | None | - | Cargo form: `FCL`, `LCL`, `REEFER`, `HAZMAT` |
| `total_weight_kg` | `DECIMAL(12,2)` | No | `0.00` | - | Consolidated manifest weight in kg |
| `total_volume_cbm`| `DECIMAL(10,2)` | No | `0.00` | - | Consolidated cubic meters volume |
| `declared_value` | `DECIMAL(15,2)` | No | `0.00` | - | Declared valuation in origin currency |
| `currency_code` | `CHAR(3)` | No | `'USD'` | ISO 4217 | Declared cargo valuation currency |
| `shipping_cost` | `DECIMAL(15,2)` | No | `0.00` | - | Contracted freight fee |
| `exchange_rate_to_usd`| `DECIMAL(15,6)`| No | `1.000000` | - | Conversion multiplier to USD base |
| `converted_value_usd`| `DECIMAL(15,2)` | No | `0.00` | - | Normalized valuation in base currency USD |
| `currency_snapshot` | `JSON` | Yes | `NULL` | - | Snapshot of FX rates at booking time |
| `status` | `ENUM` | No | `'CREATED'` | `'CREATED', 'BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED'` | Finite state machine lifecycle stage |
| `expected_departure_at`| `DATETIME` | No | None | - | Scheduled departure from origin |
| `expected_arrival_at` | `DATETIME` | No | None | - | Original contractual baseline arrival |
| `estimated_arrival_at`| `DATETIME` | Yes | `NULL` | - | Revised dynamic estimated arrival time (ETA) |
| `actual_arrival_at` | `DATETIME` | Yes | `NULL` | - | Actual verified gate-in arrival timestamp |
| `is_delayed` | `TINYINT(1)` | No | `0` | Index | Boolean flag indicating schedule delay |
| `delay_hours` | `DECIMAL(8,2)` | No | `0.00` | - | Numeric variance in hours (`ETA - Expected`) |
| `delay_severity` | `ENUM` | No | `'NONE'` | `'NONE', 'LOW', 'MEDIUM', 'HIGH'` | Rule-based delay severity categorization |
| `delay_reason` | `VARCHAR(255)` | Yes | `NULL` | - | Operator-supplied explanation for variance |
| `route_news_snapshot` | `JSON` | Yes | `NULL` | - | Related news articles affecting corridor |
| `notes` | `TEXT` | Yes | `NULL` | - | Internal handling notes / manifests |
| `created_at` | `TIMESTAMP` | Yes | `NULL` | - | Record creation timestamp |
| `updated_at` | `TIMESTAMP` | Yes | `NULL` | - | Record modification timestamp |

---

### Table 5: `shipment_items`
Detailed line-item cargo inventory enclosed inside the ocean container.
| Column | Type | Nullable | Default | Constraints / Enum | Purpose & Description |
|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | Auto | Primary Key | Item identifier |
| `shipment_id` | `BIGINT UNSIGNED` | No | None | Foreign Key (`shipments.id` on delete cascade) | Parent shipment waybill |
| `container_number` | `VARCHAR(20)` | Yes | `NULL` | Index | ISO 6346 compliant container number (e.g. `MSKU 123456 7`) |
| `sku` | `VARCHAR(100)` | No | None | Index | Stock Keeping Unit / Part number |
| `description` | `VARCHAR(255)` | No | None | - | Description of commodity |
| `quantity` | `INT` | No | None | Minimum 1 | Unit count packed |
| `unit_value` | `DECIMAL(12,2)` | No | `0.00` | - | Commercial value per item unit |
| `currency_code` | `CHAR(3)` | No | `'USD'` | ISO 4217 | Currency of item valuation |
| `weight_kg` | `DECIMAL(10,2)` | No | None | - | Total item weight in kg |
| `volume_cbm` | `DECIMAL(10,2)` | No | None | - | Total item volume in cubic meters |
| `is_hazardous` | `TINYINT(1)` | No | `0` | - | Hazardous goods / IMO class indicator |
| `created_at` | `TIMESTAMP` | Yes | `NULL` | - | Record timestamp |
| `updated_at` | `TIMESTAMP` | Yes | `NULL` | - | Record timestamp |

---

### Table 6: `tracking_events`
Chronological milestone audit trail recording movements and checkpoints.
| Column | Type | Nullable | Default | Constraints / Enum | Purpose & Description |
|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | Auto | Primary Key | Milestone record identifier |
| `shipment_id` | `BIGINT UNSIGNED` | No | None | Foreign Key (`shipments.id` on delete cascade) | Associated shipment |
| `location_id` | `BIGINT UNSIGNED` | Yes | `NULL` | Foreign Key (`locations.id` on delete set null) | Port location where checkpoint occurred |
| `status` | `ENUM` | No | None | Same as `shipments.status` | Associated lifecycle state at milestone |
| `event_type` | `ENUM` | No | `'NORMAL'` | `'NORMAL', 'EXCEPTION', 'SYSTEM'` | Classification of checkpoint |
| `title` | `VARCHAR(255)` | No | None | - | Concise event title (e.g. Vessel Departed) |
| `description` | `TEXT` | Yes | `NULL` | - | Detailed checkpoint observations |
| `latitude` | `DECIMAL(10,7)`| Yes | `NULL` | - | Event geographic latitude coordinate |
| `longitude` | `DECIMAL(10,7)`| Yes | `NULL` | - | Event geographic longitude coordinate |
| `weather_snapshot` | `JSON` | Yes | `NULL` | - | Point-in-time Open-Meteo atmospheric observation |
| `occurred_at` | `DATETIME` | No | None | Index | Actual physical occurrence time |
| `created_by` | `BIGINT UNSIGNED` | Yes | `NULL` | Foreign Key (`users.id` on delete set null) | Operator who verified and logged event |
| `created_at` | `TIMESTAMP` | Yes | `NULL` | - | Record creation timestamp |
| `updated_at` | `TIMESTAMP` | Yes | `NULL` | - | Record modification timestamp |

---

### Table 7: `shipment_exceptions`
Disruptions, delays, damage, or legal holds logged against a shipment.
| Column | Type | Nullable | Default | Constraints / Enum | Purpose & Description |
|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | Auto | Primary Key | Exception identifier |
| `shipment_id` | `BIGINT UNSIGNED` | No | None | Foreign Key (`shipments.id` on delete cascade) | Targeted shipment |
| `exception_code` | `ENUM` | No | None | `'CUSTOMS_HOLD', 'WEATHER_DELAY', 'PORT_CONGESTION', 'DAMAGED', 'MISROUTED', 'DOCUMENTATION_ISSUE'` | Standardized logistics incident code |
| `severity` | `ENUM` | No | None | `'LOW', 'MEDIUM', 'HIGH'` | Severity classification |
| `status` | `ENUM` | No | `'OPEN'` | `'OPEN', 'INVESTIGATING', 'RESOLVED'` | Lifecycle resolution status |
| `title` | `VARCHAR(255)` | No | None | - | Incident heading |
| `description` | `TEXT` | No | None | - | Detailed incident report |
| `related_news_url`| `VARCHAR(500)` | Yes | `NULL` | URL | External advisory or port authority link |
| `resolution_notes`| `TEXT` | Yes | `NULL` | - | Resolution documentation |
| `detected_at` | `DATETIME` | No | None | - | When incident was detected |
| `resolved_at` | `DATETIME` | Yes | `NULL` | - | When incident was marked resolved |
| `reported_by` | `BIGINT UNSIGNED` | Yes | `NULL` | Foreign Key (`users.id` on delete set null) | Operator logging the incident |
| `resolved_by` | `BIGINT UNSIGNED` | Yes | `NULL` | Foreign Key (`users.id` on delete set null) | Operator resolving the incident |
| `created_at` | `TIMESTAMP` | Yes | `NULL` | - | Record creation timestamp |
| `updated_at` | `TIMESTAMP` | Yes | `NULL` | - | Record modification timestamp |

---

### Table 8: `audit_logs`
Immutable compliance ledger tracking data modifications across the system.
| Column | Type | Nullable | Default | Constraints / Enum | Purpose & Description |
|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | Auto | Primary Key | Audit log identifier |
| `user_id` | `BIGINT UNSIGNED` | Yes | `NULL` | Foreign Key (`users.id` on delete set null) | User who executed the action |
| `action` | `VARCHAR(100)` | No | None | Index | Action key (e.g. `shipment.created`) |
| `auditable_type` | `VARCHAR(255)` | No | None | Index composite | Eloquent Model class (e.g. `App\Models\Shipment`) |
| `auditable_id` | `BIGINT UNSIGNED` | No | None | Index composite | Record ID modified |
| `old_values` | `JSON` | Yes | `NULL` | - | JSON serialized attributes before update |
| `new_values` | `JSON` | Yes | `NULL` | - | JSON serialized attributes after update |
| `ip_address` | `VARCHAR(45)` | Yes | `NULL` | IPv4 / IPv6 | Client IP address originating the request |
| `created_at` | `TIMESTAMP` | Yes | `NULL` | Index | Timestamp action occurred |

---

### Table 9: `settings`
Key-value runtime configuration store for operations managers.
| Column | Type | Nullable | Default | Constraints / Enum | Purpose & Description |
|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | Auto | Primary Key | Setting identifier |
| `key` | `VARCHAR(100)` | No | None | Unique Index | Unique key identifier (e.g. `delay_low_threshold_hours`) |
| `value` | `TEXT` | Yes | `NULL` | - | String-serialized runtime configuration value |
| `created_at` | `TIMESTAMP` | Yes | `NULL` | - | Creation timestamp |
| `updated_at` | `TIMESTAMP` | Yes | `NULL` | - | Last modification timestamp |

---

### Table 10: `notifications`
In-app notification messages delivered to stakeholders.
| Column | Type | Nullable | Default | Constraints / Enum | Purpose & Description |
|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | Auto | Primary Key | Notification identifier |
| `user_id` | `BIGINT UNSIGNED` | No | None | Foreign Key (`users.id` on delete cascade) | Recipient user |
| `shipment_id` | `BIGINT UNSIGNED` | Yes | `NULL` | Foreign Key (`shipments.id` on delete set null) | Contextual shipment |
| `type` | `VARCHAR(100)` | No | None | Index | Category (e.g. `delay.escalated`, `status.delivered`) |
| `title` | `VARCHAR(255)` | No | None | - | Notification title |
| `message` | `TEXT` | No | None | - | Message body with contextual details |
| `read_at` | `DATETIME` | Yes | `NULL` | Index | Timestamp when user viewed notification |
| `created_at` | `TIMESTAMP` | Yes | `NULL` | - | Timestamp dispatched |
| `updated_at` | `TIMESTAMP` | Yes | `NULL` | - | Modification timestamp |

*(Note: `users` additionally includes `trade_account_status`, `tax_id`, `country_code`, `business_type`, `verified_at`, `verified_by`, and `verification_notes` from migration `2026_12_02_100001_add_b2b_trade_fields_to_users_table`.)*

---

### Table 11: `freight_quotes`
Customer freight rate quotation requests, deterministic tariff breakdowns, and operator review state.
| Column | Type | Nullable | Default | Constraints / Enum | Purpose & Description |
|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | Auto | Primary Key | Quote record identifier |
| `quote_number` | `VARCHAR(50)` | No | None | Unique Index | Human-readable quote code (`QT-2026-...`) |
| `customer_id` | `BIGINT UNSIGNED` | No | None | Foreign Key (`users.id`) | Requesting shipper user |
| `origin_location_id` | `BIGINT UNSIGNED` | No | None | Foreign Key (`locations.id`) | Origin hub |
| `destination_location_id` | `BIGINT UNSIGNED` | No | None | Foreign Key (`locations.id`) | Destination hub |
| `carrier_id` | `BIGINT UNSIGNED` | Yes | `NULL` | Foreign Key (`carriers.id`) | Optional assigned carrier |
| `shipment_id` | `BIGINT UNSIGNED` | Yes | `NULL` | Foreign Key (`shipments.id`) | Provisioned shipment after payment |
| `transport_mode` | `VARCHAR(20)` | No | None | Index | `SEA`, `AIR`, or `ROAD` |
| `cargo_type` | `VARCHAR(50)` | No | None | - | Service type (`FCL`, `LCL`, `REEFER`, `AIR_FREIGHT`, `FTL`) |
| `commodity_description` | `VARCHAR(255)` | No | None | - | Cargo commodity summary |
| `hs_code` | `VARCHAR(30)` | Yes | `NULL` | - | Harmonized System tariff code |
| `packaging` | `VARCHAR(80)` | Yes | `NULL` | - | Packaging specification |
| `quantity` | `INT UNSIGNED` | No | `1` | - | Package or unit count |
| `is_hazardous` | `TINYINT(1)` | No | `0` | - | Dangerous goods indicator |
| `total_weight_kg` | `DECIMAL(12,2)` | No | None | - | Gross cargo weight (kg) |
| `total_volume_cbm` | `DECIMAL(10,2)` | No | None | - | Cargo volume (cbm) |
| `declared_value` | `DECIMAL(15,2)` | No | `0.00` | - | Declared cargo value |
| `currency_code` | `VARCHAR(3)` | No | `'USD'` | ISO 4217 | Quote billing currency |
| `desired_departure_date` | `DATE` | No | None | - | Target departure date |
| `estimated_transit_days` | `SMALLINT UNSIGNED` | No | `7` | - | Estimated transit duration |
| `distance_km` | `DECIMAL(10,2)` | No | `0.00` | - | Haversine corridor distance |
| `base_freight_amount` | `DECIMAL(15,2)` | No | `0.00` | - | Base freight tariff component |
| `insurance_amount` | `DECIMAL(15,2)` | No | `0.00` | - | Transit insurance charge |
| `customs_handling_amount` | `DECIMAL(15,2)` | No | `0.00` | - | Customs & documentation charge |
| `hazmat_surcharge_amount` | `DECIMAL(15,2)` | No | `0.00` | - | Dangerous goods surcharge |
| `discount_amount` | `DECIMAL(15,2)` | No | `0.00` | - | Verified B2B trade discount |
| `total_amount` | `DECIMAL(15,2)` | No | `0.00` | - | Total quoted amount |
| `tariff_breakdown` | `JSON` | Yes | `NULL` | - | Deterministic tariff calculation metadata |
| `incoterms` | `VARCHAR(20)` | No | `'FOB'` | - | Commercial delivery terms (`FOB`, `CIF`, `EXW`, `DDP`, `CFR`) |
| `status` | `VARCHAR(30)` | No | `'SUBMITTED'` | Index | `SUBMITTED`, `APPROVED`, `REJECTED`, `CONVERTED` |
| `reviewed_by` | `BIGINT UNSIGNED` | Yes | `NULL` | Foreign Key (`users.id`) | Reviewing operator/admin |
| `reviewed_at` | `TIMESTAMP` | Yes | `NULL` | - | Review timestamp |
| `valid_until` | `TIMESTAMP` | Yes | `NULL` | - | Quote expiry timestamp |
| `created_at` / `updated_at` | `TIMESTAMP` | Yes | `NULL` | - | Record timestamps |

---

### Table 12: `invoices`
Commercial freight invoices and official receipts linked to shipments. The nullable quote reference supports legacy records.
| Column | Type | Nullable | Default | Constraints / Enum | Purpose & Description |
|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | Auto | Primary Key | Invoice identifier |
| `invoice_number` | `VARCHAR(50)` | No | None | Unique Index | Invoice number (`INV-2026-...`) |
| `receipt_number` | `VARCHAR(50)` | Yes | `NULL` | Unique | Paid receipt number (`RCP-2026-...`) |
| `customer_id` | `BIGINT UNSIGNED` | No | None | Foreign Key (`users.id`) | Billed customer |
| `freight_quote_id` | `BIGINT UNSIGNED` | Yes | `NULL` | Foreign Key (`freight_quotes.id`) | Source quotation |
| `shipment_id` | `BIGINT UNSIGNED` | Yes | `NULL` | Foreign Key (`shipments.id`) | Linked shipment |
| `issued_by` | `BIGINT UNSIGNED` | Yes | `NULL` | Foreign Key (`users.id`) | Issuing operator/admin |
| `currency_code` | `VARCHAR(3)` | No | `'USD'` | ISO 4217 | Invoice currency |
| `incoterms` | `VARCHAR(20)` | No | `'FOB'` | - | Applicable Incoterms |
| `subtotal_amount` / `tax_amount` / `total_amount` | `DECIMAL(15,2)` | No | `0.00` | - | Invoice financial totals |
| `usd_equivalent_amount` | `DECIMAL(15,2)` | No | `0.00` | - | Normalized USD equivalent |
| `idr_equivalent_amount` | `DECIMAL(18,2)` | No | `0.00` | - | Normalized IDR equivalent |
| `exchange_rate_snapshot` | `JSON` | Yes | `NULL` | - | FX rates captured at issuance |
| `line_items` | `JSON` | No | None | - | Itemized freight, insurance, and customs charges |
| `status` | `VARCHAR(30)` | No | `'ISSUED'` | Index | `ISSUED`, `PAID`, `VOID` |
| `due_date` | `DATE` | No | None | - | Payment due date |
| `paid_at` | `TIMESTAMP` | Yes | `NULL` | - | Settlement timestamp |
| `paid_gateway` / `paid_reference` | `VARCHAR` | Yes | `NULL` | - | Settling gateway & reference |
| `created_at` / `updated_at` | `TIMESTAMP` | Yes | `NULL` | - | Record timestamps |

---

### Table 13: `payment_transactions`
Sandbox settlement attempts and cryptographically verified webhook callbacks for commercial invoices.
| Column | Type | Nullable | Default | Constraints / Enum | Purpose & Description |
|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | Auto | Primary Key | Transaction identifier |
| `invoice_id` | `BIGINT UNSIGNED` | No | None | Foreign Key (`invoices.id`) | Parent invoice |
| `customer_id` | `BIGINT UNSIGNED` | No | None | Foreign Key (`users.id`) | Paying customer |
| `transaction_reference` | `VARCHAR(120)` | No | None | Unique Index | Internal payment reference |
| `gateway` | `VARCHAR(30)` | No | None | Index | `stripe` or `midtrans` |
| `gateway_mode` | `VARCHAR(30)` | No | `'LOCAL_SANDBOX'` | - | Sandbox execution mode |
| `gateway_session_id` / `gateway_transaction_id` | `VARCHAR(191)` | Yes | `NULL` | Index | Gateway session and charge IDs |
| `idempotency_key` | `VARCHAR(191)` | No | None | Unique | Replay-protection key |
| `payment_method_type` | `VARCHAR(60)` | Yes | `NULL` | - | e.g., `card`, `bca_va` |
| `settlement_currency` / `settlement_amount` | `VARCHAR(3)` / `DECIMAL(18,2)` | No | None | - | Gateway settlement currency & amount |
| `fx_rate_used` | `DECIMAL(18,6)` | No | `1` | - | FX multiplier applied at checkout |
| `checkout_url` | `TEXT` | Yes | `NULL` | - | Sandbox checkout redirect URL |
| `status` | `VARCHAR(30)` | No | `'PENDING'` | Index | `PENDING`, `SUCCEEDED`, `FAILED` |
| `signature_verified` | `TINYINT(1)` | No | `0` | - | Webhook signature verification flag |
| `gateway_payload` | `JSON` | Yes | `NULL` | - | Verified webhook payload snapshot |
| `paid_at` | `TIMESTAMP` | Yes | `NULL` | - | Completion timestamp |
| `created_at` / `updated_at` | `TIMESTAMP` | Yes | `NULL` | - | Record timestamps |

---

## 4. Deterministic Business Rules & Logic Engines

### 4.1 Deterministic ETA & Delay Variance Engine (`EtaService`)
CargoTrace explicitly rejects opaque, non-reproducible "AI black-box" delay predictions in favor of an **auditable, deterministic scheduling engine**.

#### Variance Calculation Formula:
$$\Delta t_{\text{hours}} = \max\left(0, \frac{\text{ETA} - \text{Expected Arrival}}{3600}\right)$$

Where:
- $\text{ETA}$ = `estimated_arrival_at` (revised estimated time of arrival).
- $\text{Expected Arrival}$ = `expected_arrival_at` (original contractual baseline arrival).

#### Severity Classification Matrix:
Threshold boundaries are dynamically retrieved from the `settings` table (with fallbacks to `.env` or application defaults):

| Condition | `is_delayed` | `delay_severity` | Action & Notification Trigger |
|---|---|---|---|
| $\Delta t_{\text{hours}} \le 0$ | `false` | `NONE` | Clears delay flag. Resolves warning indicators. |
| $0 < \Delta t_{\text{hours}} \le T_{\text{low}}$ (Default: 6.0h) | `true` | `LOW` | Marks shipment with Amber warning badge. |
| $T_{\text{low}} < \Delta t_{\text{hours}} \le T_{\text{med}}$ (Default: 24.0h) | `true` | `MEDIUM` | Triggers customer in-app notification. |
| $\Delta t_{\text{hours}} > T_{\text{med}}$ (Default: > 24.0h) | `true` | `HIGH` | Triggers high-priority escalation notification. |

> **Admin Recalibration Console:** The system administrator can adjust $T_{\text{low}}$ and $T_{\text{med}}$ in `/admin/settings` and trigger an automated bulk recalculation across all active shipments.

---

### 4.2 Waybill Finite State Machine Lifecycle (`ShipmentService`)
Shipments progress through five linear, irreversible operational milestones:
1. `CREATED`: Waybill record initiated in database; container manifest drafted.
2. `BOOKED`: Carrier vessel voyage allocated; container confirmed with line agent.
3. `PICKED_UP`: Gated in at origin terminal; export customs clearance lodged.
4. `IN_TRANSIT`: Ocean vessel departed origin berth; voyage underway on maritime sea lane.
5. `DELIVERED`: Discharged at destination port and released to consignee.

#### Strict Terminal Status Lock:
- Once a shipment reaches `DELIVERED`, the state is **permanently immutable**.
- Attempts to alter status, update ETA, add tracking events, or modify items on a `DELIVERED` shipment are rejected by `ShipmentPolicy` with a `403 Forbidden` response.

---

### 4.3 Role-Based Access Control (RBAC) Matrix

| Capability / Route | Admin | Operator | Customer |
|---|:---:|:---:|:---:|
| View Global Operational Dashboard | Yes | Yes | Scoped |
| View All Shipments | Yes | Yes | No (Own Only) |
| Create New Waybill (`POST /shipments`) | Yes | Yes | No |
| Update Status & ETA (`PUT /shipments/{id}`) | Yes | Yes | No |
| Delete Shipment (`DELETE /shipments/{id}`) | Yes | No | No |
| Log Checkpoint Event (`POST /shipments/{id}/tracking`) | Yes | Yes | No |
| Report Exception (`POST /shipments/{id}/exceptions`) | Yes | Yes | No |
| Resolve Exception (`PATCH /exceptions/{id}`) | Yes | Yes | No |
| Manage Carriers & Seaports (`/carriers`, `/locations`) | Yes | Read Only | Read Only |
| View System Audit Logs (`/audit-logs`) | Yes | No | No |
| Manage Users & System Settings (`/admin/users`, `/admin/settings`) | Yes | No | No |
| Export Filtered CSV Manifest | Yes | Yes | Scoped |

---

## 5. Scenario Walkthrough

For academic evaluation and multi-role testing in this individual university project, the following five end-to-end scenarios can be executed:

### Scenario A: End-to-End Maritime Booking & Checkpoint Progression
1. **Login as Operator:** Navigate to `/login`, click "Operator Demo".
2. **Create Waybill:** Go to `/shipments/create`.
   - Carrier: `Maersk Line (MAEU)`
   - Origin: `Port of Singapore (SGSIN)`
   - Destination: `Port of Rotterdam (NLRTM)`
   - Cargo Type: `FCL` (Full Container Load)
   - Value: `EUR 125,000.00`
   - Dates: Expected departure in 2 days; expected arrival in 18 days.
3. **Inspect Automatic FX Conversion:** Submit the form. Notice `converted_value_usd` is automatically converted using the live/cached exchange rate matrix.
4. **Log Milestones:** On the shipment detail page (`/shipments/{id}`), progress status from `BOOKED` &rarr; `PICKED_UP` &rarr; `IN_TRANSIT`.
   - Observe the Open-Meteo atmospheric snapshot automatically captured at Singapore seaport coordinates.

### Scenario B: Unannounced Severe Schedule Delay & Escalation
1. **Trigger Delay:** From `/shipments/{id}/edit`, update `estimated_arrival_at` to 48 hours after `expected_arrival_at`. Provide reason: *"Severe typhonic weather in Indian Ocean"*.
2. **Deterministic Evaluation:** The system computes $\Delta t = 48.0\text{ hours}$. Because $48 > 24$, `delay_severity` immediately escalates to `HIGH` (`is_delayed = true`).
3. **Notification Verification:**
   - Log in as Customer (`customer@cargotrace.test`).
   - Click the Bell icon in the header.
   - Verify the in-app notification: *"Shipment CTG-SEA-... experienced HIGH delay (+48.00 hours)"*.

### Scenario C: High-Severity Port Congestion Exception Lifecycle
1. **Report Incident:** As Operator, go to `/exceptions` and click "Report Exception".
   - Select Shipment, Exception Code: `PORT_CONGESTION`, Severity: `HIGH`.
   - Title: *"Container Gantry Maintenance Delay at Rotterdam"*.
2. **Investigate:** Change status to `INVESTIGATING`.
3. **Resolve:** Enter resolution notes: *"Berth 4 cleared; priority discharge scheduled"*, mark `RESOLVED`.
4. **Audit Trail:** Log in as Admin (`admin@cargotrace.test`) and visit `/audit-logs`. Confirm the immutable audit trail captures the user ID, previous values, new values, and client IP address.

### Scenario D: Multi-Tenant Customer Data Isolation Verification
1. **Customer 1 View:** Log in as `customer@cargotrace.test` (Pacific Electronics Trade). Verify they can only see shipments where `customer_id` belongs to them.
2. **Customer 2 Isolation:** Log in as `customer2@cargotrace.test` (Nordic Pharma Logistics). Verify Customer 1's shipments are strictly hidden.
3. **URL Tampering Defense:** Attempt to directly access Customer 1's shipment detail URL while logged in as Customer 2. Verify an immediate `403 Forbidden` response is returned by `ShipmentPolicy`.

---

## 6. API Specification & Authentication Lifecycle

CargoTrace exposes a comprehensive RESTful API under `/api` documented in `docs/CargoTrace.postman_collection.json`.

### 6.1 Authentication Mechanism
- Stateless **Bearer Token** authentication powered by **Laravel Sanctum**.
- **Login:** `POST /api/login` with `{"email": "...", "password": "..."}` returns:
  ```json
  {
    "status": "success",
    "message": "Authenticated successfully.",
    "token": "1|qXy...sanctum_plain_text_token...",
    "user": {
      "id": 1,
      "name": "CargoTrace Administrator",
      "role": "admin"
    }
  }
  ```
- Subsequent requests pass the header: `Authorization: Bearer {{sanctum_token}}`.

### 6.2 Complete REST API Endpoint Specification

All API endpoints are prefixed with `/api` (except the root `/up` healthcheck) and return standard JSON payloads.

| Method | Endpoint | Authentication / Middleware | Access Scope | Description & Payload |
|---|---|---|---|---|
| `GET` | `/up` | None | Public | Container healthcheck endpoint returning HTTP 200. |
| `POST` | `/api/register` | `throttle:10,1` | Guest | Customer self-registration with name, email, password, and company. |
| `POST` | `/api/login` | `throttle:10,1` | Guest | Authenticate user credentials; issues Sanctum personal access bearer token. |
| `POST` | `/api/logout` | `auth:sanctum` | Authenticated | Revoke caller's active personal access bearer token. |
| `GET` | `/api/user` | `auth:sanctum` | Authenticated | Retrieve authenticated user profile, role, and corporate affiliation. |
| `GET` | `/api/shipments` | `auth:sanctum` | Role-Scoped | Paginated consignments with filters (`status`, `is_delayed`, `carrier_id`, `search`). Customers automatically scoped to their consignments. |
| `POST` | `/api/shipments` | `auth:sanctum`, `role:admin,operator` | Admin, Operator | Create new ocean container consignment with ISO 6346 container validation. |
| `GET` | `/api/shipments/{shipment}` | `auth:sanctum` | Policy-Scoped | Retrieve detailed bill of lading with items, milestones, and exceptions. |
| `PUT\|PATCH` | `/api/shipments/{shipment}` | `auth:sanctum`, `role:admin,operator` | Admin, Operator | Revise consignment schedule, carrier, or status (triggers ETA delay evaluation). |
| `DELETE` | `/api/shipments/{shipment}` | `auth:sanctum`, `role:admin` | Admin only | Permanently delete consignment record and cascade associated items. |
| `GET` | `/api/shipments/{shipment}/tracking` | `auth:sanctum` | Policy-Scoped | Retrieve chronological milestone tracking history. |
| `POST` | `/api/shipments/{shipment}/tracking` | `auth:sanctum`, `role:admin,operator` | Admin, Operator | Record milestone event; automatically captures seaport atmospheric/marine weather snapshot. |
| `GET` | `/api/shipments/{shipment}/exceptions`| `auth:sanctum` | Policy-Scoped | Retrieve operational incidents logged against consignment. |
| `POST` | `/api/shipments/{shipment}/exceptions`| `auth:sanctum`, `role:admin,operator` | Admin, Operator | Log operational exception (`CUSTOMS_HOLD`, `WEATHER_DELAY`, `PORT_CONGESTION`, etc.). |
| `PATCH` | `/api/exceptions/{exception}` | `auth:sanctum`, `role:admin,operator` | Admin, Operator | Update exception resolution lifecycle (`INVESTIGATING`, `RESOLVED`) with resolution notes. |
| `GET` | `/api/carriers` | `auth:sanctum` | Authenticated | Retrieve directory of active ocean container carriers. |
| `POST` | `/api/carriers` | `auth:sanctum`, `role:admin` | Admin only | Register a new multimodal carrier (`SEA`, `AIR`, `ROAD`). |
| `GET` | `/api/locations` | `auth:sanctum` | Authenticated | Retrieve multimodal hub directory with UN/LOCODE, IATA code, coordinates, and timezones. |
| `POST` | `/api/locations` | `auth:sanctum`, `role:admin` | Admin only | Register a new seaport, airport, depot, or border checkpoint facility. |
| `PATCH` | `/api/user/trade-profile` | `auth:sanctum` | Authenticated | Update B2B company profile, tax ID, country code, and preferred currency. |
| `POST` | `/api/quotes/estimate` | `auth:sanctum` | Authenticated | Calculate deterministic freight tariff breakdown for a proposed corridor. |
| `GET` | `/api/quotes` | `auth:sanctum` | Policy-Scoped | List freight quotations (customers see own quotes only). |
| `POST` | `/api/quotes` | `auth:sanctum` | Authenticated | Submit a freight quotation request. |
| `GET` | `/api/quotes/{quote}` | `auth:sanctum` | Policy-Scoped | Retrieve detailed quote breakdown and tariff lines. |
| `POST` | `/api/quotes/{quote}/approve` | `auth:sanctum`, `role:admin,operator` | Admin, Operator | Approve a submitted estimate. This does not issue an invoice or create a shipment. |
| `POST` | `/api/quotes/{quote}/reject` | `auth:sanctum`, `role:admin,operator` | Admin, Operator | Reject quote with documented reason. |
| `GET` | `/api/invoices` | `auth:sanctum` | Policy-Scoped | List commercial invoices (scoped to customer for customer role). |
| `GET` | `/api/invoices/{invoice}` | `auth:sanctum` | Policy-Scoped | Retrieve invoice totals, line items, and payment transactions. |
| `POST` | `/api/shipments/{shipment}/invoices` | `auth:sanctum`, `role:admin,operator` | Admin, Operator | Issue commercial invoice for an existing shipment. |
| `POST` | `/api/invoices/{invoice}/checkout` | `auth:sanctum` | Policy-Scoped | Initiate sandbox Stripe or Midtrans checkout transaction. |
| `POST` | `/api/webhooks/stripe` | `throttle:60,1` (Signed) | Payment Webhook | Cryptographically verified Stripe webhook (`Stripe-Signature`) settling invoice & booking shipment. |
| `POST` | `/api/webhooks/midtrans` | `throttle:60,1` (Signed) | Payment Webhook | Cryptographically verified Midtrans webhook (SHA-512 `signature_key`) settling invoice. |
| `GET` | `/api/currency/currencies` | None | Public | List supported sovereign currencies with symbols, names, and codes. |
| `GET\|POST`| `/api/currency/convert` | None | Public | Live multi-currency conversion with rate multiplier and source attribution. |
| `GET` | `/api/currency/history` | None | Public | 30-day historical ECB reference rates time-series for currency pair. |
| `GET` | `/api/integrations/weather` | `auth:sanctum` | Authenticated | Live Open-Meteo atmospheric and marine wave telemetry by coordinates. |
| `GET` | `/api/integrations/currency` | `auth:sanctum` | Authenticated | Cached spot exchange rate matrix against USD base. |
| `GET` | `/api/integrations/news` | `auth:sanctum` | Authenticated | Multimodal freight logistics bulletins syndicated from verified RSS feeds. |

---

## 7. System Boundaries, Limitations & Anti-Slop Adherence

### 7.1 Multimodal Sea, Air & Road Operations Scope
CargoTrace (Nusa Freight) supports **three primary transport modes** across global logistics corridors: **SEA** (ISO 6346 containers & Bill of Lading across UN/LOCODE seaports), **AIR** (mod-7 11-digit IATA Air Waybills across IATA cargo airports), and **ROAD** (vehicle plates & CMR consignment notes across regional depots and border crossings). Commercial quotations, invoicing, and Stripe/Midtrans checkout operate strictly in **local sandbox mode** with cryptographic webhook verification for academic demonstration.

### 7.2 Academic Truthfulness & Telemetry Provenance
CargoTrace does not claim real-time satellite AIS tracking or artificial intelligence predictions. Checkpoint events are recorded through verified operator entry, and schedule variances are computed using deterministic mathematical formulas (per-mode thresholds: AIR 3h/12h, ROAD 6h/24h, SEA 12h/48h). External APIs feature explicit provenance badges:
- `LIVE`: Verified HTTP 200 payload directly from upstream third-party API.
- `CACHED`: Cache-stored response within TTL to respect upstream rate limits.
- `SIMULATED`: Deterministic offline fallback triggered if the network is disconnected or third-party quota is exhausted.

### 7.3 Curated Warm Stone & Deep Obsidian Editorial Design System
- Single curated editorial palette compliant with WCAG AA contrast standards (`DESIGN.md`):
  - Light workspace & editorial bands: Warm Stone `#F3F1EC`, elevated `#FAF8F4`, crisp white cards `#FFFFFF`, primary ink `#141413`, secondary `#4A4843`.
  - Dark stage & sidebar: Deep Obsidian `#141413` / `#0F0F0E`, surface `#1C1B19`, primary light text `#F3F1EC`, secondary `#B5B0A6`.
  - Accent: Warm Spice Amber `#9A4E1C` (light) / `#D4914A` (dark).
- Geospatial Cartography: Illuminated NASA Blue Marble 3D WebGL Globe (`earth-blue-marble.jpg`) and Warm Daylight OpenStreetMap 2D Leaflet cartography (`#B9CDD7` ocean canvas) with high-contrast route polylines.

---

## 8. Third-Party Services & Dependency Attributions

| Service / Library | Version / Source | License / Provider | Purpose in CargoTrace |
|---|---|---|---|
| **Laravel Framework** | 13.x | MIT License | Full-stack PHP framework, ORM, Service Container, Sanctum API auth |
| **Tailwind CSS** | v4.0 | MIT License | Utility-first CSS styling and curated editorial design tokens |
| **Leaflet.js** | 1.9.4 | BSD 2-Clause | Interactive geospatial mapping and Great-Circle geodesic arcs |
| **OpenStreetMap Tiles** | Standard Tile Server | ODbL / OpenStreetMap | Warm daylight base cartography tiles with required attribution |
| **Chart.js** | 4.6 | MIT License | Responsive consignment lifecycle, mode mix, and 30-day FX charts |
| **Globe.gl / Three.js** | 2.46 / 0.187 | MIT License | Illuminated 3D WebGL Freight Route Globe with local NASA textures |
| **Open-Meteo Weather & Marine API** | Latest | CC BY 4.0 | Live atmospheric conditions and oceanic wave height observations |
| **ExchangeRate-API & Frankfurter** | Open Access | open.er-api.com / ECB | Multi-currency FX conversion and 30-day historical ECB time-series |
| **Multimodal Freight RSS Feeds** | Active Feeds | Editorial Syndication | Sea, Air, and Road logistics headlines (gCaptain, Air Cargo News, FreightWaves, etc.) |
| **OpenStreetMap Nominatim** | Latest | ODbL | Geocoding fallback for hub coordinates |
| **Anti-Slop Design Community** | Latest | Open Source | Human-centric interface design guidelines (`.claude/skills/anti-slop/antislop.md`) |
| **Pexels & Unsplash Cargo Photography** | Pexels / Unsplash | Pexels & Unsplash Licenses | Pexels: Matthis Volquardsen (`corridor-sea.jpg`), Brett Sayles (`corridor-air.jpg`), Defrino Maasy (`corridor-road.jpg`), Lucas Agustín (`closing-multimodal-port.jpg`); Unsplash (`bg-dark.webp`, `hero-light.webp`) |

---

*CargoTrace Technical Documentation &bull; Generated for Academic Examination & Engineering Review.*

