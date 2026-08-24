# PLAN.md — SimpleFun Restaurant OS

> Blueprint pengembangan aplikasi Restaurant Operating System berbasis SaaS yang menyatukan operasional restoran, bahan baku, produksi, inventory, waste, POS, order meja, CRM, keuangan, akuntansi, pajak, kontrol internal, multi-outlet, dan business intelligence dalam pengalaman pengguna yang sederhana.

## 0. Status Dokumen

- **Status:** Final blueprint berdasarkan diskusi dan keputusan terakhir
- **Tanggal baseline:** 24 Agustus 2026
- **Nama kerja produk:** `SimpleFun Restaurant OS`
- **Model produk:** SaaS multi-company, multi-brand, multi-outlet
- **Prinsip produk:** backend lengkap seperti ERP, frontend sesederhana aplikasi kerja harian
- **Target perangkat:** desktop web, tablet POS/KDS, mobile responsive, PWA
- **Target pengguna:** restoran independen, coffee shop, bakery, cloud kitchen, multi-outlet restaurant, central kitchen, dan bisnis F&B sejenis

---

# 1. Tujuan Produk

SimpleFun Restaurant OS harus menjadi satu sistem kerja restoran dari awal sampai akhir:

```text
Supplier
   ↓
Purchasing
   ↓
Receiving
   ↓
Raw Material Inventory
   ↓
Prep / Central Kitchen / Production
   ↓
Semi Finished / Finished Goods
   ↓
Order
   ↓
Kitchen Display System
   ↓
Serve / Takeaway / Delivery
   ↓
Payment / POS
   ↓
Inventory Consumption
   ↓
Accounting & Tax
   ↓
CRM
   ↓
Owner Dashboard & Intelligence
```

Produk tidak diposisikan hanya sebagai aplikasi kasir, tetapi sebagai:

> **Restaurant Profit & Operations Management System**

Sistem harus membantu menjawab pertanyaan owner:

- Berapa omzet hari ini?
- Berapa gross profit dan net profit?
- Food cost aktual berapa?
- Bahan apa yang paling banyak menyerap biaya?
- Berapa nilai waste?
- Apakah stok aktual sesuai stok sistem?
- Outlet mana yang paling sehat?
- Menu mana paling populer dan paling menguntungkan?
- Supplier mana paling baik?
- Apakah ada kebocoran kas, void, diskon, stok, atau waste?
- Apa yang perlu dilakukan hari ini?
- Mengapa laba naik atau turun?

---

# 2. Prinsip Produk

## 2.1 SimpleFun

SimpleFun bukan berarti sistem sedikit fitur.

Prinsipnya:

```text
COMPLEX BACKEND
      ↓
SMART AUTOMATION
      ↓
SIMPLE USER EXPERIENCE
```

Pengguna tidak perlu memahami ERP, ledger, jurnal, costing, atau procurement terminology untuk melakukan pekerjaan sehari-hari.

Contoh:

**User melakukan:**
> Terima Ayam 29,5 kg

**Sistem otomatis:**
- membuat goods receipt;
- memperbarui inventory ledger;
- membuat batch;
- mencatat harga beli;
- memperbarui average cost;
- mencatat hutang supplier bila kredit;
- mempersiapkan jurnal akuntansi;
- mencatat audit trail;
- memperbarui dashboard.

## 2.2 One Action = Many Records

Satu tindakan operasional harus otomatis menghasilkan seluruh pencatatan turunannya.

Contoh pembayaran order:

```text
PAY ORDER
   ├── Sales transaction
   ├── Payment transaction
   ├── Tax calculation
   ├── Inventory consumption
   ├── COGS
   ├── Accounting journal
   ├── Customer history
   ├── Loyalty
   └── Analytics
```

## 2.3 Role-Aware UI

User hanya melihat pekerjaan yang relevan dengan perannya.

## 2.4 Exception-Driven Management

Manager dan owner tidak dipaksa membaca seluruh transaksi.

Sistem memunculkan exception:

- food cost naik;
- stok minus;
- waste abnormal;
- selisih kas;
- void tinggi;
- purchase price naik;
- expiry segera;
- margin menu menurun;
- supplier terlambat;
- tugas opening belum selesai.

## 2.5 Ledger First

Data penting tidak boleh hanya disimpan sebagai saldo terakhir.

Gunakan immutable/append-style ledger untuk:

- inventory;
- cash;
- accounting;
- loyalty;
- approval/audit.

Saldo dapat dicache, tetapi sumber kebenaran tetap ledger.

## 2.6 Configurable, Not Hard-Coded

Hal-hal berikut harus configurable:

- pajak;
- service charge;
- approval limit;
- shift;
- numbering;
- costing settings;
- inventory policy;
- outlet scope;
- promo;
- loyalty;
- payment method;
- waste reason;
- account mapping.

---

# 3. Keputusan Arsitektur Final

## 3.1 Backend

- Laravel 13.x
- PHP 8.5
- Modular Monolith
- REST/JSON API internal untuk POS, QR order, PWA, dan integration layer
- Domain service + action/service pattern
- Event-driven internal workflow untuk transaksi lintas modul
- Laravel Queue untuk proses asynchronous
- Laravel Horizon untuk monitoring queue
- Laravel Reverb/WebSocket untuk realtime

## 3.2 Database

- PostgreSQL 18.x
- UUIDv7 / ULID untuk identifier global
- `numeric/decimal` untuk nilai uang dan quantity presisi
- JSONB hanya untuk data fleksibel, bukan menggantikan relasi inti
- Index berdasarkan tenant, outlet, tanggal, status, foreign key
- Partial index untuk data aktif/queue/status bila diperlukan
- Database transaction untuk operasi finansial dan inventory kritis

## 3.3 Cache / Queue / Session

- Redis 8.x
- cache
- session
- queue
- locks
- rate limiting
- realtime presence bila diperlukan

## 3.4 Frontend

- Inertia.js
- Vue 3
- TypeScript
- Tailwind CSS
- component-driven UI
- PWA
- IndexedDB untuk local/offline queue POS
- responsive mobile-first
- tablet optimized untuk POS/KDS
- desktop optimized untuk management/backoffice

## 3.5 Authentication

- Laravel Sanctum
- email/password
- PIN cepat untuk staff POS/KDS
- optional passkey/SSO pada fase enterprise
- MFA untuk owner/admin/finance dapat diaktifkan

## 3.6 Storage

Gunakan S3-compatible object storage untuk:

- invoice;
- foto waste;
- attachment PO;
- receipt;
- product/menu image;
- complaint evidence;
- maintenance evidence;
- export/report.

## 3.7 Deployment

Baseline:

```text
Nginx
  ↓
Laravel App
  ├── PHP-FPM
  ├── Queue Workers
  ├── Scheduler
  ├── Reverb
  └── Horizon
       ↓
PostgreSQL
Redis
Object Storage
```

Modular monolith dipilih agar development, debugging, deployment, dan transaksi lintas domain tetap sederhana. Microservice belum diperlukan pada fase awal.

---

# 4. Struktur Tenant dan Organisasi

Hierarki utama:

```text
PLATFORM
   ↓
COMPANY / TENANT
   ↓
BRAND
   ↓
AREA / REGION
   ↓
OUTLET
   ├── POS Device
   ├── Kitchen Station
   ├── Floor / Table
   └── Outlet Warehouse

COMPANY
   ├── Central Warehouse
   └── Central Kitchen
```

## 4.1 Company / Tenant

Satu customer SaaS adalah satu company/tenant.

Company memiliki:

- profile;
- legal data;
- tax configuration;
- timezone;
- currency;
- brands;
- users;
- accounting settings;
- subscription plan.

## 4.2 Brand

Company dapat memiliki satu atau lebih brand.

Contoh:

```text
PT Kuliner Nusantara
├── Brand: Kopi Kita
└── Brand: Ayam Nusantara
```

## 4.3 Outlet

Setiap outlet memiliki:

- outlet profile;
- location;
- tax rule;
- service charge;
- menu/pricing;
- warehouse;
- POS;
- kitchen stations;
- floors/tables;
- cash registers;
- employees;
- shift;
- report.

## 4.4 Warehouse

Tipe:

- central warehouse;
- outlet warehouse;
- kitchen storage;
- dry storage;
- cold storage;
- freezer;
- virtual/in-transit warehouse.

## 4.5 Central Kitchen

Central kitchen dapat:

- menerima bahan;
- memproduksi semi-finished goods;
- menyimpan batch;
- mendistribusikan ke outlet;
- mencatat yield;
- mencatat waste;
- menghasilkan transfer dan costing.

---

# 5. Role, Permission, Scope, dan Approval

Akses tidak boleh hanya berdasarkan menu.

Model akses final:

```text
USER
 ├── ROLE
 ├── PERMISSION
 ├── SCOPE
 │    ├── Company
 │    ├── Brand
 │    ├── Area
 │    ├── Outlet
 │    ├── Warehouse
 │    └── Central Kitchen
 ├── APPROVAL LIMIT
 └── DATA SENSITIVITY
      ├── Cost
      ├── Profit
      ├── Payroll
      └── Financial
```

## 5.1 Default Role

1. Platform Super Admin
2. Owner
3. Director / General Manager
4. Area Manager
5. Outlet Manager
6. Supervisor
7. Cashier
8. Waiter / Service
9. Kitchen
10. Kitchen Lead
11. Warehouse / Inventory
12. Purchasing
13. Finance / Accounting
14. HR / Admin
15. Auditor
16. Viewer / External Accountant

Role boleh dikustomisasi oleh tenant.

## 5.2 Permission Granular

Contoh inventory:

- `inventory.view`
- `inventory.view_cost`
- `inventory.receive`
- `inventory.transfer`
- `inventory.adjust`
- `inventory.stock_take`
- `inventory.approve_adjustment`
- `inventory.export`

Contoh POS:

- `pos.open_shift`
- `pos.create_order`
- `pos.pay`
- `pos.discount`
- `pos.void`
- `pos.refund`
- `pos.close_shift`
- `pos.view_cash_variance`

## 5.3 Scope

Permission selalu dipadukan dengan scope.

Contoh:

```text
User: Manager A
Role: Outlet Manager
Scope:
- Outlet Bengkulu 1
- Outlet Bengkulu 2
```

User tidak boleh mengakses resource di luar scope meskipun mengetahui URL/ID.

## 5.4 Field-Level Sensitivity

Contoh:

Kitchen dapat melihat:

- stok quantity;
- expiry;
- bahan.

Kitchen belum tentu boleh melihat:

- purchase price;
- inventory valuation;
- margin;
- payroll.

## 5.5 Maker–Checker

Transaksi penting mendukung pemisahan:

```text
Maker → Checker / Approver → Executor
```

Contoh:

```text
Purchasing → buat PO
Manager → approve PO
Warehouse → receive
Finance → bayar
```

## 5.6 Approval Matrix

Configurable berdasarkan:

- transaction type;
- nominal;
- outlet;
- role;
- user;
- category.

Contoh:

```text
Waste <= 100.000      → Kitchen Lead
Waste 100k–1 juta     → Supervisor
Waste > 1 juta        → Outlet Manager

PO <= 500 ribu        → Supervisor
PO <= 5 juta          → Outlet Manager
PO > 5 juta           → Owner/GM
```

## 5.7 Delegation

Support temporary delegation:

- start date;
- end date;
- delegated permission;
- delegated scope;
- reason;
- audit trail.

---

# 6. UX / UI SimpleFun

## 6.1 Prinsip

- task-oriented;
- sedikit klik;
- bahasa manusia;
- progressive disclosure;
- mobile friendly;
- feedback instan;
- status visual;
- tidak menampilkan modul yang tidak relevan;
- dashboard berdasarkan role;
- exception muncul lebih dahulu daripada laporan panjang.

## 6.2 Navigasi Mobile

Bottom navigation maksimum 5 item:

```text
Hari Ini | Kerja | + | Insight | Akun
```

`+` = Quick Action.

Quick Action menyesuaikan role.

Contoh Kitchen:

- Catat Waste
- Buat Prep
- Lapor Stok
- Lapor Masalah

Contoh Warehouse:

- Barang Datang
- Transfer
- Stock Opname
- Adjustment

## 6.3 Desktop

Sidebar:

- Hari Ini
- Operasional
- Manajemen
- Keuangan
- Insight
- Pengaturan

Submenu hanya tampil berdasarkan permission.

## 6.4 Bahasa Antarmuka

Contoh:

| Istilah Backend | Label User |
|---|---|
| Purchase Requisition | Minta Beli Barang |
| Goods Receipt | Terima Barang |
| Inventory Adjustment | Sesuaikan Stok |
| Production Yield | Hasil Produksi |
| Stock Transfer | Pindah Stok |
| Stock Take | Hitung Stok |
| Waste Transaction | Catat Waste |
| Account Receivable | Piutang |
| Account Payable | Hutang Supplier |

## 6.5 Visual Status

Gunakan status semantics:

- normal;
- perlu perhatian;
- kritis;
- selesai;
- tertunda;
- butuh approval.

Jangan bergantung hanya pada warna; sertakan icon/label agar accessible.

## 6.6 Backoffice Tables

Untuk halaman data administratif:

- server-side pagination/filter/search;
- kolom pertama `No.`;
- kolom paling kanan `Aksi`;
- aksi menggunakan icon + tooltip;
- responsive column priority;
- saved filters;
- export berdasarkan permission;
- bulk action bila aman.

---

# 7. Modul 1 — Master Data

## 7.1 Organization

- company;
- brand;
- region/area;
- outlet;
- warehouse;
- central kitchen;
- floor;
- table;
- kitchen station;
- POS device/register.

## 7.2 Product & Ingredient

- raw material;
- semi-finished;
- finished goods;
- retail/non-food item;
- packaging;
- menu item;
- modifier;
- add-on;
- category;
- tags.

## 7.3 Units

- unit;
- conversion;
- purchase unit;
- stock unit;
- recipe unit;
- serving unit.

Contoh:

```text
1 carton = 6 pouch
1 pouch = 2 liter
1 liter = 1000 ml
```

Semua conversion harus eksplisit dan version-aware bila conversion berubah.

## 7.4 Supplier

- profile;
- contact;
- payment terms;
- lead time;
- minimum order;
- tax info;
- bank details;
- products supplied;
- historical price;
- performance rating.

## 7.5 Menu

- menu code;
- name;
- description;
- category;
- image;
- outlet availability;
- channel availability;
- base price;
- tax;
- service;
- recipe;
- modifier groups;
- allergens;
- dietary labels;
- station routing.

---

# 8. Modul 2 — Recipe / BOM / Costing

Recipe adalah jantung hubungan penjualan dengan inventory.

## 8.1 Recipe

Setiap menu dapat memiliki:

- ingredients;
- quantity;
- unit;
- wastage factor;
- preparation loss;
- optional ingredient;
- modifier effect;
- output quantity;
- recipe version;
- effective date.

## 8.2 Multi-Level BOM

Support:

```text
Raw Material
   ↓
Semi Finished
   ↓
Semi Finished
   ↓
Menu
```

Contoh:

```text
Cabai + Bawang + Minyak
         ↓
      Sambal
         ↓
Ayam + Sambal + Beras
         ↓
    Nasi Ayam
```

## 8.3 Recipe Versioning

Tidak boleh overwrite recipe lama.

Field:

- version;
- effective_from;
- effective_until;
- status draft/active/archived;
- approved_by.

Historical sales menggunakan recipe/version yang berlaku saat transaksi.

## 8.4 Costing

Hitung:

- ingredient cost;
- packaging cost;
- direct food cost;
- recipe cost;
- portion cost;
- food cost percentage;
- gross margin;
- contribution margin.

Harga bahan berasal dari costing policy perusahaan.

Default rekomendasi:

- inventory valuation: moving weighted average;
- physical picking: FEFO bila expiry tersedia, FIFO bila tidak;
- batch costing disimpan untuk traceability.

## 8.5 Pricing Simulator

Input:

- perubahan bahan;
- target food cost;
- target margin;
- selling price.

Output:

- projected cost;
- projected margin;
- suggested price;
- impact per menu;
- impact outlet/company.

---

# 9. Modul 3 — Procurement

Workflow:

```text
Purchase Request
      ↓
Approval
      ↓
Purchase Order
      ↓
Supplier
      ↓
Goods Receipt
      ↓
Supplier Invoice
      ↓
Accounts Payable
      ↓
Payment
```

## 9.1 Purchase Request

Sumber PR:

- manual;
- minimum stock;
- reorder recommendation;
- production requirement;
- sales forecast.

Field:

- requester;
- outlet/warehouse;
- item;
- required quantity;
- required date;
- reason;
- priority;
- suggested supplier.

## 9.2 Purchase Order

- supplier;
- items;
- price;
- tax;
- discount;
- terms;
- expected delivery;
- attachment;
- approval status.

## 9.3 Goods Receipt

Mendukung:

- full receipt;
- partial receipt;
- over/under delivery;
- rejection;
- batch;
- expiry;
- actual quantity;
- actual unit;
- quality check;
- photo;
- receiver.

## 9.4 Supplier Invoice

- invoice number;
- invoice date;
- due date;
- PO reference;
- receipt reference;
- tax;
- amount;
- attachment;
- payment status.

## 9.5 Supplier Performance

Metric:

- price competitiveness;
- on-time delivery;
- fill rate;
- rejection rate;
- quality incident;
- price volatility.

---

# 10. Modul 4 — Inventory

Inventory menggunakan ledger.

## 10.1 Inventory Ledger Event Types

Minimal:

- `OPENING_BALANCE`
- `PURCHASE_RECEIPT`
- `PURCHASE_RETURN`
- `SALE_CONSUMPTION`
- `PRODUCTION_ISSUE`
- `PRODUCTION_OUTPUT`
- `WASTE`
- `TRANSFER_OUT`
- `TRANSFER_IN`
- `STOCK_ADJUSTMENT`
- `STOCK_TAKE_ADJUSTMENT`
- `CUSTOMER_RETURN`
- `SUPPLIER_RETURN`
- `STAFF_MEAL`
- `COMPLIMENTARY`

## 10.2 Inventory Balance

Cache/snapshot per:

```text
tenant + warehouse + item + batch
```

Tetapi sumber kebenaran adalah inventory ledger.

## 10.3 Batch & Expiry

Field:

- batch/lot;
- manufacturing date;
- received date;
- best before;
- expiry date;
- supplier;
- cost;
- quantity.

## 10.4 FEFO/FIFO

Default:

- FEFO untuk item dengan expiry;
- FIFO untuk item tanpa expiry.

## 10.5 Stock Opname

Jenis:

- daily;
- weekly;
- monthly;
- ad hoc;
- cycle count.

Support blind count.

Workflow:

```text
Create Count
   ↓
Assign Counter
   ↓
Blind Input
   ↓
Submit
   ↓
System Compare
   ↓
Recount if needed
   ↓
Approval
   ↓
Adjustment Ledger
```

## 10.6 Transfer

Support:

- warehouse to warehouse;
- central warehouse to outlet;
- outlet to outlet;
- central kitchen to outlet.

Status:

- draft;
- requested;
- approved;
- packed;
- dispatched;
- in transit;
- received;
- discrepancy;
- completed.

## 10.7 Stock Alert

- minimum stock;
- days of stock;
- stockout risk;
- negative stock;
- nearing expiry;
- dead stock;
- abnormal variance.

## 10.8 Theoretical vs Actual

```text
Theoretical Stock
- Actual Stock
= Variance
```

Dashboard menampilkan:

- quantity variance;
- value variance;
- variance %;
- top variance item;
- recurring variance.

---

# 11. Modul 5 — Production & Central Kitchen

Workflow:

```text
Production Plan
     ↓
Material Requirement
     ↓
Issue Ingredients
     ↓
Production
     ↓
Actual Output
     ↓
Yield
     ↓
Finished / Semi Finished Stock
```

## 11.1 Production Order

- recipe;
- version;
- target quantity;
- target date;
- station/kitchen;
- expected materials;
- actual materials;
- actual output;
- assigned team.

## 11.2 Yield

```text
Expected Output
Actual Output
Yield %
Variance
```

Harus mendukung:

- normal process loss;
- abnormal loss;
- trimming;
- rejected batch.

## 11.3 Prep Task

Untuk operasional harian:

- prep item;
- target qty;
- due time;
- station;
- assignee;
- progress;
- result.

## 11.4 Traceability

Sistem harus dapat melacak:

```text
Supplier Batch
→ Warehouse
→ Production Batch
→ Outlet
→ Menu/Sales
```

dan arah sebaliknya bila terjadi masalah kualitas.

---

# 12. Modul 6 — Waste & Loss Control

## 12.1 Waste Categories

Default:

- expired;
- spoiled;
- overproduction;
- preparation loss;
- trimming;
- kitchen error;
- burnt/overcooked;
- customer return;
- breakage;
- staff meal;
- complimentary;
- quality rejection;
- inventory discrepancy;
- other.

## 12.2 Waste Record

- item/menu;
- quantity;
- unit;
- cost;
- category;
- reason;
- outlet;
- station;
- employee;
- photo;
- timestamp;
- approval.

## 12.3 Waste Analytics

- waste value;
- waste / sales %;
- waste by item;
- waste by category;
- waste by station;
- waste by shift;
- waste trend;
- abnormal waste alerts.

---

# 13. Modul 7 — Order Engine & POS

Satu Order Engine melayani semua channel.

```text
Waiter
QR Table
Cashier
Takeaway
Website
Delivery
Marketplace
WhatsApp Integration
       ↓
   ORDER ENGINE
       ↓
      KDS
```

## 13.1 Order Types

- dine-in;
- takeaway;
- delivery;
- pickup;
- complimentary;
- staff meal.

## 13.2 Order Status

- draft;
- submitted;
- confirmed;
- preparing;
- ready;
- served;
- billed;
- paid;
- cancelled;
- refunded.

Item memiliki status sendiri agar multi-station dapat berjalan independen.

## 13.3 POS Capability

- open shift;
- create order;
- search menu;
- modifier;
- note;
- table;
- customer;
- split bill;
- split item;
- merge bill;
- move table;
- partial payment;
- multi payment;
- discount;
- voucher;
- service charge;
- tax;
- tip optional;
- void;
- refund;
- reprint receipt;
- cash in/out;
- close shift.

## 13.4 Payment Methods

- cash;
- QRIS;
- bank transfer;
- debit/credit card;
- e-wallet;
- voucher;
- loyalty credit;
- account/credit customer;
- custom payment method.

## 13.5 Offline POS

POS harus tetap dapat melayani cash transaction ketika jaringan lokal/internet tidak stabil.

Local PWA menyimpan:

- menu cache;
- price cache;
- table;
- tax settings;
- pending orders;
- pending cash payments.

Gunakan:

- client UUID;
- idempotency key;
- local queue;
- sync state;
- conflict state.

Status:

```text
LOCAL_PENDING
SYNCING
SYNCED
CONFLICT
FAILED
```

Catatan:

- QRIS/payment provider tetap membutuhkan validasi online;
- transaksi offline yang mempengaruhi stock dianggap provisional sampai sync;
- server wajib idempotent agar retry tidak menggandakan transaksi;
- invoice/order identifier dibuat collision-safe per outlet/device.

## 13.6 Cash Shift

Workflow:

```text
Open Shift
→ Opening Cash
→ Sales
→ Cash In/Out
→ Closing Count
→ Expected Cash
→ Actual Cash
→ Variance
→ Approval if required
```

---

# 14. Modul 8 — QR Table & Digital Menu

## 14.1 QR Table

Setiap meja memiliki token/QR aman.

Customer:

1. scan QR;
2. lihat menu;
3. pilih item;
4. modifier;
5. catatan;
6. cart;
7. submit;
8. order masuk ke KDS;
9. lihat status;
10. tambah order bila diperbolehkan;
11. request bill;
12. bayar sesuai metode yang tersedia.

## 14.2 Digital Menu

- category;
- image;
- availability;
- sold out;
- modifier;
- allergens;
- dietary label;
- recommendation;
- promo;
- multilingual-ready.

## 14.3 86 / Sold Out

Bila bahan kritis habis, sistem dapat:

- memberi alert;
- merekomendasikan menu terdampak;
- menandai menu sold out otomatis/manual sesuai policy.

---

# 15. Modul 9 — Kitchen Display System

## 15.1 Station

Contoh:

- main kitchen;
- grill;
- beverage;
- bar;
- dessert;
- pastry;
- packing.

Menu item dirouting ke station.

## 15.2 KDS Ticket

Menampilkan:

- order;
- table/channel;
- elapsed time;
- item;
- modifier;
- note;
- allergy warning;
- priority;
- status.

## 15.3 KDS Status

- new;
- accepted;
- preparing;
- ready;
- served/picked up.

## 15.4 Realtime

Gunakan WebSocket.

Event:

- new order;
- order update;
- cancelled item;
- priority change;
- ready;
- served;
- sold out.

Fallback polling bila websocket gagal.

---

# 16. Modul 10 — Table, Floor, Reservation

## 16.1 Floor Management

- floors;
- zones;
- table;
- capacity;
- status.

Status:

- available;
- reserved;
- occupied;
- ordering;
- dining;
- billing;
- cleaning.

## 16.2 Reservation

- customer;
- date/time;
- pax;
- table;
- deposit;
- special request;
- reminder;
- check-in;
- no-show;
- cancelled.

## 16.3 Waiting List

- customer;
- pax;
- queue;
- estimated wait;
- notification;
- seated.

---

# 17. Modul 11 — CRM, Loyalty, Promotion

## 17.1 Customer

Minimal:

- name;
- phone/WhatsApp;
- email optional;
- birthday optional;
- consent;
- first visit;
- last visit;
- visit count;
- spend;
- favorite items;
- outlet preference.

Customer tidak wajib login untuk dine-in biasa.

## 17.2 Segmentation

Default:

- new;
- active;
- regular;
- VIP;
- high spender;
- dormant;
- birthday;
- at risk.

## 17.3 Loyalty

Configurable:

- points;
- stamps;
- tiers;
- rewards;
- store credit.

Ledger-based.

## 17.4 Promotion Engine

Support:

- percentage discount;
- nominal discount;
- bundle;
- buy X get Y;
- happy hour;
- member price;
- voucher;
- birthday;
- minimum spend;
- product/category restriction;
- outlet restriction;
- channel restriction;
- schedule;
- quota.

Promotion harus memiliki validation engine dan stacking rule.

## 17.5 Feedback

Customer dapat memberi:

- overall rating;
- food;
- service;
- cleanliness;
- speed;
- comment.

Rating buruk dapat otomatis membuat recovery task.

## 17.6 Complaint

- order reference;
- customer;
- category;
- item;
- description;
- evidence;
- severity;
- assigned team;
- resolution;
- compensation;
- cost;
- SLA;
- status.

---

# 18. Modul 12 — Finance & Accounting

Accounting menjadi konsekuensi transaksi operasional, bukan pekerjaan input ulang.

## 18.1 Chart of Accounts

Template awal dapat disediakan tetapi tenant boleh menyesuaikan.

Kelompok:

- Assets;
- Liabilities;
- Equity;
- Revenue;
- COGS;
- Operating Expenses;
- Other Income/Expense.

## 18.2 Accounting Dimensions

Jurnal dapat memiliki dimension:

- company;
- brand;
- outlet;
- department;
- cost center;
- channel;
- project optional.

## 18.3 Journal Engine

Transaksi operasional mengirim domain event.

Accounting mapping menentukan debit/credit.

Jurnal memiliki:

- journal number;
- date;
- source module;
- source transaction;
- lines;
- account;
- debit;
- credit;
- dimension;
- status;
- posted_by;
- reversal reference.

## 18.4 Automatic Journal Mapping

### Penjualan Tunai

```text
Dr Cash/Bank
    Cr Sales Revenue
    Cr Tax Payable
```

### HPP Penjualan

```text
Dr Cost of Goods Sold
    Cr Inventory
```

### Pembelian Kredit

```text
Dr Inventory
    Cr Accounts Payable
```

### Pembayaran Supplier

```text
Dr Accounts Payable
    Cr Cash/Bank
```

### Waste

```text
Dr Waste / Inventory Loss Expense
    Cr Inventory
```

### Expense Tunai

```text
Dr Operating Expense
    Cr Cash/Bank
```

Mapping harus configurable.

## 18.5 Cash & Bank

- cash account;
- bank account;
- cash movement;
- bank movement;
- transfer;
- reconciliation;
- petty cash.

## 18.6 AP / Hutang

- supplier invoice;
- aging;
- due date;
- partial payment;
- payment;
- settlement.

## 18.7 AR / Piutang

Untuk corporate/customer credit:

- invoice;
- due date;
- aging;
- payment;
- settlement.

## 18.8 Expense

Kategori:

- payroll;
- rent;
- utilities;
- gas;
- internet;
- marketing;
- maintenance;
- cleaning;
- transport;
- platform fee;
- merchant fee;
- delivery fee;
- other.

Classify:

- COGS;
- OPEX;
- CAPEX.

## 18.9 Financial Reports

- General Ledger;
- Trial Balance;
- Profit & Loss;
- Balance Sheet;
- Cash Flow;
- AP Aging;
- AR Aging;
- outlet P&L;
- brand P&L;
- consolidated P&L.

## 18.10 Period Close

- accounting period;
- lock date;
- closing checklist;
- adjustment;
- approval;
- reopen with authorization.

---

# 19. Modul 13 — Tax

Tax tidak hard-coded.

Gunakan configurable tax rule engine.

## 19.1 Tax Rule

- tax name;
- tax type;
- jurisdiction;
- rate;
- effective date;
- inclusive/exclusive;
- scope;
- account mapping;
- rounding policy.

## 19.2 Scope

- company;
- outlet;
- menu/category;
- sales channel;
- transaction type.

## 19.3 Tax Features

- PBJT/pajak restoran sesuai konfigurasi lokal;
- PPN bila relevan;
- withholding/pajak transaksi tertentu bila dibutuhkan;
- tax summary;
- taxable base;
- journal tax;
- export;
- supporting documents.

Aplikasi membantu perhitungan dan rekonsiliasi; konfigurasi final wajib mengikuti ketentuan perpajakan yang berlaku untuk tenant dan wilayahnya.

---

# 20. Modul 14 — Workforce & Operational Checklist

Tidak perlu menjadi HRIS penuh pada MVP.

## 20.1 Employee

- profile;
- position;
- outlet;
- status;
- role;
- PIN;
- cost center.

## 20.2 Shift

- shift template;
- employee assignment;
- clock-in/out;
- lateness;
- overtime optional.

## 20.3 Labor Cost

- payroll allocation;
- labor cost per outlet;
- labor cost / sales;
- labor productivity.

## 20.4 Checklist

Template:

- opening;
- closing;
- cleaning;
- food safety;
- equipment;
- stock;
- handover.

Item:

- required;
- optional;
- photo;
- numeric reading;
- note;
- approval.

Home menampilkan progress:

```text
Opening Kitchen
8 / 10 selesai
```

---

# 21. Modul 15 — Asset & Maintenance

## 21.1 Assets

- category;
- acquisition date;
- acquisition value;
- location;
- outlet;
- PIC;
- serial;
- warranty;
- condition;
- depreciation policy.

## 21.2 Maintenance

- preventive;
- corrective;
- ticket;
- priority;
- technician/vendor;
- cost;
- parts;
- downtime;
- resolution;
- attachment.

## 21.3 Accounting

Asset acquisition dan depreciation dapat terhubung ke accounting.

---

# 22. Modul 16 — Food Safety & Compliance

Fase growth/advanced, tetapi struktur data disiapkan sejak awal.

- temperature log;
- chiller/freezer check;
- cleaning checklist;
- sanitation;
- expiry control;
- allergen;
- incident;
- traceability;
- recall support;
- HACCP-style checkpoints bila diperlukan.

---

# 23. Modul 17 — Delivery & Marketplace Reconciliation

Integration adapter harus memungkinkan integrasi channel eksternal.

## 23.1 Omnichannel

Target adapter:

- website order;
- WhatsApp;
- delivery platform;
- marketplace food;
- external POS/import.

## 23.2 Settlement Reconciliation

```text
Gross Sales
- Promotion
- Platform Commission
- Ads
- Service Fee
- Refund
= Expected Settlement
```

Bandingkan:

```text
Expected Settlement
vs
Actual Bank Settlement
```

Hasil:

- matched;
- underpaid;
- overpaid;
- pending;
- dispute.

---

# 24. Modul 18 — Owner Command Center

Owner tidak perlu membuka semua menu.

Default dashboard:

## 24.1 Hari Ini

- sales;
- transactions;
- average order value;
- gross profit;
- food cost;
- waste;
- cash variance;
- active orders;
- stock alerts.

## 24.2 Perlu Perhatian

Contoh:

- Food cost +4,2%;
- stock variance ayam -6 kg;
- cash variance Rp350.000;
- supplier telat 3 kali;
- waste outlet B +28%;
- 4 PO menunggu approval;
- 2 complaint belum selesai.

## 24.3 Bisnis

- P&L;
- outlet comparison;
- sales trend;
- margin;
- COGS;
- labor cost;
- OPEX;
- net profit;
- menu engineering;
- supplier performance;
- inventory turnover.

---

# 25. Modul 19 — Analytics & Business Intelligence

## 25.1 Core KPIs

### Sales
- gross sales;
- net sales;
- order count;
- average order value;
- sales/hour;
- sales/channel;
- sales/outlet.

### Profitability
- gross profit;
- gross margin;
- net profit;
- net margin;
- contribution margin.

### Food Cost
- theoretical food cost;
- actual food cost;
- food cost %;
- variance.

### Inventory
- inventory value;
- stock turn;
- days on hand;
- stockout;
- expiry;
- variance.

### Waste
- waste value;
- waste % sales;
- waste by reason;
- waste trend.

### Operations
- order preparation time;
- table turnover;
- order cancellation;
- complaint rate.

### Customer
- repeat rate;
- frequency;
- LTV;
- dormant customers;
- loyalty redemption.

### Workforce
- labor cost %;
- sales/employee-hour;
- attendance.

## 25.2 Menu Engineering

Quadrant:

- Star;
- Plowhorse;
- Puzzle;
- Dog.

Berdasarkan:

- popularity;
- contribution margin.

## 25.3 Comparative Analytics

- outlet vs outlet;
- current vs previous;
- actual vs budget;
- actual vs target;
- weekday;
- shift;
- channel.

---

# 26. Modul 20 — AI & Intelligence

AI ditempatkan sebagai advisory layer, bukan sumber kebenaran transaksi.

## 26.1 AI Owner Assistant

Contoh pertanyaan:

> Kenapa laba minggu ini turun?

AI mengambil data terstruktur dan memberikan:

- faktor utama;
- evidence;
- impact;
- recommendation.

Contoh output:

```text
Food cost naik 3,8 poin.

Kontributor:
1. harga ayam +7,4%;
2. waste ayam Rp1,2 juta;
3. portion variance +8,7%.

Rekomendasi:
- review Supplier A;
- audit portion Nasi Ayam;
- kurangi prep Sabtu 8%.
```

## 26.2 Forecasting

- sales forecast;
- item demand forecast;
- ingredient requirement;
- production requirement;
- reorder suggestion.

## 26.3 Anomaly Detection

Flag, bukan tuduhan fraud.

Deteksi:

- void berlebihan;
- refund abnormal;
- diskon abnormal;
- complimentary tinggi;
- waste spike;
- stock variance;
- cash discrepancy;
- purchase price anomaly;
- unusual late transaction.

## 26.4 Predictive Purchasing

```text
Forecast Demand
+ Recipe Requirement
+ Safety Stock
- Current Stock
- Confirmed Incoming
= Suggested Purchase
```

## 26.5 Guardrail AI

AI tidak boleh langsung:

- memposting jurnal;
- mengubah stok;
- membayar invoice;
- mengubah harga;
- menyetujui PO;

tanpa action eksplisit dan permission/approval yang sesuai.

---

# 27. Critical Workflows

## 27.1 Purchase to Pay

```text
Need Detected
→ PR
→ Approval
→ PO
→ Goods Receipt
→ Batch/Stock
→ Supplier Invoice
→ AP
→ Payment
→ Accounting
```

## 27.2 Order to Cash

```text
Order
→ KDS
→ Prepare
→ Ready
→ Served
→ Bill
→ Payment
→ Inventory Consumption
→ COGS
→ Accounting
→ CRM
```

## 27.3 Production

```text
Production Plan
→ Issue Materials
→ Produce
→ Actual Output
→ Yield
→ Semi Finished Stock
→ Costing
```

## 27.4 Waste

```text
Waste Identified
→ Record Qty/Reason
→ Photo if required
→ Approval
→ Inventory Ledger
→ Waste Expense
→ Analytics
```

## 27.5 Stock Transfer

```text
Request
→ Approval
→ Pick
→ Dispatch
→ In Transit
→ Receive
→ Difference
→ Close
```

## 27.6 Stock Opname

```text
Schedule
→ Blind Count
→ Submit
→ Compare
→ Recount
→ Approve
→ Adjustment
→ Variance Analytics
```

## 27.7 Closing Cashier

```text
End Shift
→ Count Cash
→ Expected Calculation
→ Difference
→ Reason
→ Supervisor Approval
→ Close
→ Accounting/Reconciliation
```

---

# 28. Domain Events

Gunakan domain events agar modul tidak saling tergantung secara berlebihan.

Contoh:

- `PurchaseOrderApproved`
- `GoodsReceived`
- `SupplierInvoicePosted`
- `SupplierPaymentCompleted`
- `StockAdjusted`
- `StockTransferred`
- `ProductionCompleted`
- `WasteApproved`
- `OrderSubmitted`
- `OrderPaid`
- `OrderVoided`
- `RefundCompleted`
- `CashShiftClosed`
- `CustomerCreated`
- `LoyaltyEarned`
- `ComplaintCreated`

Listeners dapat:

- update projection;
- create journal;
- trigger notification;
- update analytics;
- dispatch queue job.

---

# 29. Queue / Background Jobs

Gunakan queue untuk pekerjaan yang tidak harus memblokir user.

Queue categories:

## `critical`
- journal posting;
- inventory projection;
- payment reconciliation.

## `default`
- notification;
- analytics aggregation;
- report preparation.

## `integration`
- external API;
- WhatsApp;
- marketplace sync;
- payment provider.

## `exports`
- PDF/Excel/CSV;
- large reports.

## `ai`
- forecasting;
- anomaly detection;
- AI summaries.

Jobs harus:

- idempotent;
- retryable;
- observable;
- mempunyai timeout;
- mempunyai dead-letter/failed jobs handling.

---

# 30. Realtime Events

WebSocket digunakan untuk:

- KDS order;
- table status;
- waiter notification;
- POS order update;
- kitchen ready;
- stock critical alert;
- approval notification;
- dashboard live metrics bila diperlukan.

Channels wajib tenant/outlet scoped.

---

# 31. Notification Center

Channel:

- in-app;
- push PWA;
- email;
- WhatsApp adapter optional.

Jenis:

- approval;
- low stock;
- expiry;
- cash variance;
- complaint;
- reservation;
- production;
- stock discrepancy;
- maintenance;
- anomaly.

User dapat mengatur preferensi notifikasi sesuai role.

---

# 32. Database Design — Core Tables

Nama tabel final dapat disesuaikan saat implementasi, tetapi domain berikut wajib tersedia.

## 32.1 Tenant & Organization

- `tenants`
- `companies`
- `brands`
- `regions`
- `outlets`
- `warehouses`
- `central_kitchens`
- `floors`
- `tables`
- `kitchen_stations`
- `devices`
- `cash_registers`

## 32.2 Users & Access

- `users`
- `roles`
- `permissions`
- `user_roles`
- `role_permissions`
- `user_scopes`
- `approval_rules`
- `approval_requests`
- `approval_actions`
- `delegations`
- `user_pins`
- `login_devices`

## 32.3 Product

- `items`
- `item_categories`
- `units`
- `unit_conversions`
- `menu_items`
- `menu_categories`
- `menu_prices`
- `modifier_groups`
- `modifiers`
- `menu_modifier_groups`
- `allergens`
- `item_allergens`

## 32.4 Recipe

- `recipes`
- `recipe_versions`
- `recipe_components`
- `recipe_outputs`
- `recipe_cost_snapshots`

## 32.5 Supplier & Procurement

- `suppliers`
- `supplier_items`
- `supplier_prices`
- `purchase_requests`
- `purchase_request_lines`
- `purchase_orders`
- `purchase_order_lines`
- `goods_receipts`
- `goods_receipt_lines`
- `supplier_invoices`
- `supplier_invoice_lines`
- `supplier_payments`

## 32.6 Inventory

- `inventory_batches`
- `inventory_ledgers`
- `inventory_balances`
- `stock_transfers`
- `stock_transfer_lines`
- `stock_takes`
- `stock_take_lines`
- `inventory_adjustments`
- `inventory_adjustment_lines`

## 32.7 Production

- `production_orders`
- `production_materials`
- `production_outputs`
- `production_batches`
- `prep_tasks`

## 32.8 Waste

- `waste_reasons`
- `waste_transactions`
- `waste_lines`

## 32.9 Orders & POS

- `orders`
- `order_items`
- `order_item_modifiers`
- `order_status_histories`
- `payments`
- `payment_methods`
- `refunds`
- `discounts`
- `promotions`
- `promotion_rules`
- `vouchers`
- `cash_shifts`
- `cash_movements`

## 32.10 CRM

- `customers`
- `customer_consents`
- `customer_segments`
- `customer_segment_members`
- `loyalty_accounts`
- `loyalty_ledgers`
- `feedback`
- `complaints`

## 32.11 Reservation

- `reservations`
- `reservation_tables`
- `waiting_lists`

## 32.12 Accounting

- `chart_of_accounts`
- `fiscal_periods`
- `journal_entries`
- `journal_lines`
- `accounting_mappings`
- `expenses`
- `receivables`
- `receivable_payments`
- `bank_accounts`
- `bank_transactions`
- `bank_reconciliations`
- `budgets`
- `budget_lines`

## 32.13 Tax

- `tax_rules`
- `tax_rates`
- `tax_transactions`
- `tax_summaries`

## 32.14 Workforce

- `employees`
- `positions`
- `shift_templates`
- `employee_shifts`
- `attendances`
- `operational_checklists`
- `checklist_runs`
- `checklist_answers`

## 32.15 Asset

- `assets`
- `asset_categories`
- `maintenance_tickets`
- `maintenance_activities`
- `depreciation_schedules`

## 32.16 Platform

- `audit_logs`
- `notifications`
- `attachments`
- `integration_connections`
- `integration_logs`
- `webhooks`
- `webhook_deliveries`
- `feature_flags`

---

# 33. Data Type Standards

## Money

Gunakan:

```text
numeric(20,2)
```

Untuk rate/cost per unit yang membutuhkan presisi tinggi:

```text
numeric(20,6)
```

## Quantity

```text
numeric(20,6)
```

## Percentage

```text
numeric(9,6)
```

## Date/Time

- simpan UTC;
- tampilkan sesuai timezone tenant/outlet.

## Soft Delete

Gunakan hanya untuk master/reference yang memang dapat dinonaktifkan.

Transaksi finansial/inventory tidak dihapus; gunakan:

- reverse;
- void;
- cancel;
- correction.

---

# 34. Numbering

Nomor human-readable dibuat per tenant/outlet.

Contoh:

```text
ORD-BKL01-20260824-000123
PO-BKL01-202608-00182
GR-BKL01-202608-00171
TRF-BKL01-202608-00034
WST-BKL01-202608-00019
JRN-202608-000983
```

ID internal tetap UUIDv7/ULID.

---

# 35. Idempotency dan Concurrency

Wajib pada:

- payment;
- order sync;
- inventory posting;
- journal posting;
- webhook;
- goods receipt;
- stock transfer receive.

Gunakan:

- idempotency keys;
- unique constraint;
- database transaction;
- row/advisory locks bila perlu;
- Redis distributed locks untuk job tertentu.

Tidak boleh ada double payment, double stock consumption, atau double journal akibat retry.

---

# 36. Audit Trail

Audit minimal menyimpan:

- tenant;
- user;
- role;
- outlet;
- device;
- IP;
- timestamp;
- action;
- entity;
- entity ID;
- before;
- after;
- reason;
- approval reference.

Aktivitas wajib audit:

- price change;
- recipe change;
- stock adjustment;
- stock take approval;
- waste;
- discount;
- void;
- refund;
- cash close;
- accounting adjustment;
- tax rule;
- role/permission;
- approval rule.

---

# 37. Security

## 37.1 Application

- CSRF;
- XSS protection;
- SQL parameterization;
- secure headers;
- password hashing;
- session rotation;
- rate limiting;
- signed URL/token;
- strict validation;
- authorization policy di backend;
- tenant scope middleware;
- secure file upload.

## 37.2 Sensitive Data

Encrypt bila diperlukan:

- bank data;
- integration credentials;
- API keys;
- tax identifiers;
- secrets.

## 37.3 Permission

Frontend hide bukan security.

Semua authorization harus divalidasi ulang di backend.

## 37.4 MFA

Recommended untuk:

- owner;
- super admin;
- finance;
- administrator.

## 37.5 Backup

- automated database backup;
- point-in-time recovery bila infra mendukung;
- object storage versioning;
- periodic restore test.

---

# 38. API Design

Prefix:

```text
/api/v1
```

Domain route contoh:

```text
/api/v1/auth/*
/api/v1/context/*
/api/v1/outlets/*
/api/v1/items/*
/api/v1/recipes/*
/api/v1/purchases/*
/api/v1/inventory/*
/api/v1/production/*
/api/v1/waste/*
/api/v1/orders/*
/api/v1/pos/*
/api/v1/kds/*
/api/v1/customers/*
/api/v1/promotions/*
/api/v1/accounting/*
/api/v1/tax/*
/api/v1/reports/*
/api/v1/approvals/*
/api/v1/integrations/*
```

Rules:

- versioned;
- consistent errors;
- request IDs;
- pagination;
- filter;
- sorting;
- idempotency;
- permission enforcement;
- OpenAPI documentation.

---

# 39. Integration Architecture

Gunakan adapter pattern.

Interface contoh:

```text
PaymentGatewayInterface
MessagingGatewayInterface
DeliveryChannelInterface
AccountingExportInterface
StorageInterface
```

Tujuan: vendor dapat diganti tanpa mengubah domain core.

Integration framework menyediakan:

- credentials;
- connection test;
- sync status;
- webhook;
- retry;
- log;
- error queue.

---

# 40. Search & Reporting

Gunakan PostgreSQL terlebih dahulu.

Tidak perlu Elasticsearch sejak MVP.

Implement:

- indexed search;
- trigram/full-text bila dibutuhkan;
- materialized view untuk laporan berat;
- aggregate tables untuk dashboard;
- scheduled refresh;
- caching.

Search engine eksternal baru ditambahkan jika skala sudah membuktikan kebutuhan.

---

# 41. Reporting & Export

Format:

- screen;
- PDF;
- XLSX;
- CSV.

Report besar dibuat via queue dan user mendapat notification saat siap.

Core reports:

- sales summary;
- sales detail;
- item sales;
- menu profitability;
- purchase;
- supplier;
- inventory card;
- stock balance;
- expiry;
- stock variance;
- waste;
- production;
- cash shift;
- payment;
- P&L;
- Balance Sheet;
- Cash Flow;
- GL;
- Trial Balance;
- AP/AR;
- tax summary;
- customer;
- promotion;
- complaint;
- audit.

---

# 42. Homepage Berdasarkan Role

## Cashier

- buka/tutup shift;
- transaksi;
- pesanan belum bayar;
- cash balance;
- alert supervisor.

## Waiter

- meja;
- order;
- ready-to-serve;
- customer request.

## Kitchen

- queue;
- prep;
- stock critical;
- waste;
- checklist.

## Warehouse

- receiving;
- transfer;
- count;
- low stock;
- expiry.

## Purchasing

- suggested buy;
- PR;
- PO;
- deliveries;
- supplier due.

## Finance

- cash/bank;
- AP;
- AR;
- journals;
- reconciliation;
- close period.

## Outlet Manager

- today KPI;
- approvals;
- exception;
- opening/closing;
- cash variance;
- waste;
- complaint.

## Owner

- today;
- attention;
- business;
- consolidated performance;
- AI insights.

---

# 43. Daily Journey Reference

```text
06:30
System forecast kebutuhan & alert prep

07:00
Manager lihat opening tasks

07:10
Warehouse terima bahan
→ stock + batch + AP draft

08:00
Kitchen prep
→ bahan berkurang
→ semi-finished bertambah

10:00
Outlet buka
→ cash shift open

12:30
Customer scan QR
→ order → KDS

13:00
Order paid
→ payment + stock consumption + COGS + journal + CRM

15:00
Kitchen catat waste
→ stock + accounting + analytics

18:00
System alert stock kritis

22:00
Cashier close shift
→ cash variance

22:10
Manager closing checklist

22:15
Owner lihat:
Sales · Profit · Food Cost · Waste · Cash · Exception
```

---

# 44. MVP — Phase 1

Tujuan: seluruh core operational loop harus bekerja end-to-end.

## Wajib

### Foundation
- tenant/company;
- brand;
- outlet;
- users;
- roles;
- permission;
- scope;
- approval;
- audit.

### Master
- item;
- units;
- conversion;
- supplier;
- menu;
- recipe;
- modifier.

### Purchasing
- PR;
- PO;
- goods receipt;
- supplier invoice basic.

### Inventory
- ledger;
- batch;
- FEFO;
- balance;
- stock transfer;
- stock opname;
- adjustment;
- low stock.

### Production
- prep;
- production order;
- consumption;
- output;
- yield.

### Waste
- record;
- reason;
- approval;
- analytics basic.

### POS
- dine-in;
- takeaway;
- table;
- order;
- modifier;
- payment;
- split bill;
- void/refund;
- cash shift.

### QR Order
- menu;
- cart;
- table QR;
- submit;
- status.

### KDS
- station;
- queue;
- realtime status.

### Finance
- cash;
- expenses;
- AP basic;
- chart of accounts;
- automatic journal;
- GL;
- Trial Balance;
- P&L;
- Balance Sheet basic.

### Tax
- configurable sales tax/PBJT;
- tax summary;
- journal mapping.

### Dashboard
- sales;
- gross profit;
- food cost;
- waste;
- stock;
- cash;
- alerts.

---

# 45. Growth — Phase 2

- CRM;
- loyalty;
- promotion engine;
- reservation;
- waiting list;
- complaint;
- customer feedback;
- central warehouse;
- central kitchen enhanced;
- multi-brand;
- supplier intelligence;
- budgeting;
- AR;
- bank reconciliation;
- asset;
- maintenance;
- workforce;
- labor cost;
- operational checklist;
- advanced tax/export;
- marketplace settlement;
- online ordering.

---

# 46. Advanced — Phase 3

- sales forecast;
- ingredient forecast;
- auto replenishment;
- predictive purchasing;
- anomaly detection;
- menu engineering;
- pricing simulator;
- AI Owner Assistant;
- advanced food safety;
- traceability/recall;
- advanced BI;
- SSO;
- enterprise API;
- custom integration marketplace.

---

# 47. Implementation Order untuk Coding AI

Jangan membangun semua menu sekaligus.

Urutan:

## Sprint Foundation
1. Project setup
2. Tenant architecture
3. Authentication
4. Role/permission/scope
5. Audit
6. UI shell
7. Company/outlet context

## Sprint Master
8. Units
9. Items
10. Supplier
11. Menu
12. Recipe
13. Modifier

## Sprint Inventory
14. Inventory ledger engine
15. Batch
16. Balance projection
17. Adjustment
18. Stock take
19. Transfer

## Sprint Procurement
20. PR
21. PO
22. Receipt
23. Supplier invoice

## Sprint Production
24. Recipe execution
25. Production order
26. Yield
27. Prep
28. Waste

## Sprint Sales
29. Table
30. Order engine
31. KDS
32. POS
33. Payment
34. Cash shift
35. QR order

## Sprint Finance
36. COA
37. Accounting mapping
38. Journal engine
39. AP/cash/expense
40. Reports
41. Tax

## Sprint Command Center
42. KPI projections
43. Alerts
44. Owner dashboard
45. Manager dashboard

## Growth
46+. CRM, loyalty, HR, asset, marketplace, AI

---

# 48. Suggested Laravel Domain Structure

```text
app/
├── Domain/
│   ├── Tenant/
│   ├── Identity/
│   ├── Catalog/
│   ├── Recipe/
│   ├── Procurement/
│   ├── Inventory/
│   ├── Production/
│   ├── Waste/
│   ├── Sales/
│   ├── Kitchen/
│   ├── CRM/
│   ├── Finance/
│   ├── Tax/
│   ├── Workforce/
│   ├── Asset/
│   ├── Analytics/
│   └── Integration/
│
├── Application/
│   ├── Actions/
│   ├── DTO/
│   ├── Queries/
│   └── Services/
│
├── Http/
├── Jobs/
├── Events/
├── Listeners/
├── Policies/
└── Support/
```

Jangan membuat controller gemuk.

Controller:

1. validate request;
2. authorize;
3. call action/service;
4. return resource.

Business rules berada di domain/application layer.

---

# 49. Coding Standards

- PSR-12;
- strict types pada service/domain yang sesuai;
- PHP enums untuk bounded status;
- Form Request untuk validation;
- Policy/Gate untuk authorization;
- DTO untuk payload kompleks;
- DB transaction untuk command kritis;
- event setelah commit;
- no business logic in Vue;
- no business logic in controller;
- no raw SQL tanpa alasan;
- migration reversible;
- factories/seeders;
- feature tests untuk workflows;
- monetary calculation server-side;
- timezone explicit;
- never trust client price/cost/tax.

---

# 50. State Machines

Status kompleks harus menggunakan state transition rules.

Contoh PO:

```text
DRAFT
→ SUBMITTED
→ APPROVED
→ PARTIALLY_RECEIVED
→ RECEIVED
→ CLOSED
```

Tidak boleh:

```text
DRAFT → RECEIVED
```

tanpa workflow yang sah.

Terapkan konsep serupa pada:

- PO;
- transfer;
- production;
- order;
- reservation;
- complaint;
- approval;
- cash shift.

---

# 51. Testing Strategy

## 51.1 Unit Test

- unit conversion;
- recipe costing;
- tax calculation;
- promotion;
- approval decision;
- stock calculation;
- yield;
- accounting mapping.

## 51.2 Feature Test

- purchase-to-pay;
- order-to-cash;
- production;
- waste;
- stock transfer;
- stock opname;
- cash closing;
- refund;
- journal posting.

## 51.3 Concurrency Test

Wajib:

- double order payment;
- simultaneous stock consumption;
- transfer receive;
- duplicate webhook;
- offline sync retry.

## 51.4 Permission Test

Setiap critical endpoint diuji:

- allowed role;
- denied role;
- wrong outlet;
- wrong tenant;
- sensitive field.

## 51.5 E2E

Critical journeys:

- cashier;
- kitchen;
- warehouse;
- manager;
- owner;
- QR customer.

## 51.6 Load Test

Prioritas:

- lunch/dinner order burst;
- KDS realtime;
- POS payment;
- dashboard;
- bulk stock opname.

---

# 52. Performance Targets

Target awal:

- standard API p95 < 500 ms;
- POS action perceived response < 300 ms untuk local UI;
- KDS event propagation target < 2 sec;
- page initial interactive < 3 sec pada koneksi normal;
- report berat asynchronous;
- queue critical diproses prioritas tinggi.

Gunakan profiling berdasarkan data nyata sebelum premature optimization.

---

# 53. Observability

Wajib:

- application logs;
- request ID;
- queue monitoring;
- failed jobs;
- DB slow query;
- error tracking;
- uptime;
- CPU/memory/disk;
- PostgreSQL connections;
- Redis;
- Reverb;
- external API latency/error.

Metrics bisnis jangan dicampur dengan infrastructure monitoring.

---

# 54. Backup & Disaster Recovery

Minimal:

- daily full backup;
- frequent incremental/PITR jika infra mendukung;
- backup encryption;
- offsite storage;
- retention policy;
- restore drill;
- documented recovery procedure.

Target RPO/RTO ditentukan berdasarkan paket pelanggan.

---

# 55. Seed / Demo Data

Sediakan demo tenant agar development dan sales mudah.

Contoh:

```text
Company: SimpleFun Demo Food
Brand: Resto Nusantara
Outlet:
- Resto Nusantara Sudirman
- Resto Nusantara Pantai Panjang

Warehouse:
- Central Warehouse
- Outlet Sudirman
- Outlet Pantai Panjang

Kitchen Stations:
- Main Kitchen
- Beverage
- Dessert
```

Sample ingredient:

- Beras;
- Ayam;
- Cabai;
- Bawang;
- Minyak;
- Gula;
- Susu;
- Kopi;
- Packaging.

Sample semi-finished:

- Sambal Matah;
- Ayam Marinasi;
- Simple Syrup.

Sample menu:

- Nasi Ayam Sambal Matah;
- Rice Bowl Ayam;
- Kopi Susu;
- Ice Tea.

Sample supplier dan transaksi harus cukup untuk menguji:

- purchasing;
- batch;
- recipe;
- production;
- sales;
- waste;
- accounting.

---

# 56. Acceptance Criteria Core Engine

## Inventory

- tidak ada perubahan saldo tanpa ledger;
- semua ledger mempunyai source;
- retry tidak menggandakan ledger;
- stock per warehouse/batch dapat direkonstruksi.

## Order

- semua channel memakai order engine yang sama;
- KDS menerima routing station;
- payment idempotent;
- cancelled/void memiliki alasan dan permission.

## Production

- bahan keluar;
- output masuk;
- yield tercatat;
- batch traceable.

## Accounting

- jurnal debit = kredit;
- source transaction tersedia;
- jurnal posted tidak diedit langsung;
- koreksi menggunakan reversal/adjustment.

## Access

- tenant isolation lolos test;
- outlet scope lolos test;
- approval limit bekerja;
- field sensitivity bekerja.

## Offline POS

- cash order dapat dibuat tanpa internet;
- retry aman;
- order tidak duplicate;
- conflict terlihat dan bisa ditangani.

---

# 57. Definition of Done per Feature

Feature dianggap selesai jika:

- migration;
- model/entity;
- validation;
- authorization;
- domain logic;
- API/action;
- UI desktop;
- UI mobile;
- loading/empty/error state;
- audit bila relevan;
- queue/realtime bila relevan;
- test;
- seed/demo update;
- documentation;
- no critical lint/static/test error.

---

# 58. Anti-Patterns yang Dilarang

- update stock langsung tanpa ledger;
- hard-delete transaksi finansial;
- hard-code tax;
- hard-code outlet;
- business logic di controller;
- business logic di frontend;
- journal yang tidak balance;
- permission hanya di frontend;
- mengandalkan satu role tanpa scope;
- satu user sharing password;
- blocking AI/API call di transaksi POS;
- external API tanpa retry/idempotency;
- laporan berat synchronous;
- recipe overwrite tanpa versioning;
- negative stock diam-diam tanpa alert/policy.

---

# 59. Prioritas Produk

Jika harus memilih apa yang paling membedakan produk dari POS biasa, prioritas nilai jual:

1. **Recipe/BOM terhubung langsung ke stok**
2. **Theoretical vs Actual Inventory**
3. **Production & Yield**
4. **Waste Management**
5. **Food Cost & Profitability**
6. **POS + QR Order + KDS terpadu**
7. **Automatic Accounting**
8. **Multi-Outlet / Central Kitchen**
9. **Exception-Based Owner Dashboard**
10. **AI Owner Assistant**

---

# 60. Final Product Positioning

SimpleFun Restaurant OS harus terasa berbeda untuk tiap user tetapi memakai data yang sama.

```text
WAITER
"Aplikasi order"

CASHIER
"Aplikasi kasir"

KITCHEN
"Aplikasi antrean & prep"

WAREHOUSE
"Aplikasi stok"

PURCHASING
"Aplikasi pembelian"

FINANCE
"Aplikasi accounting"

MANAGER
"Aplikasi kontrol outlet"

OWNER
"Aplikasi melihat bisnis"
```

Padahal seluruhnya adalah satu platform.

Prinsip final:

> **Backend = ERP lengkap.**
>
> **Frontend = aplikasi kerja yang sangat sederhana.**
>
> **Setiap tindakan operasional otomatis memperbarui stok, biaya, akuntansi, pajak, CRM, dan analitik tanpa input ulang.**
>
> **Owner hanya perlu melihat apa yang terjadi, apa yang bermasalah, mengapa terjadi, dan apa tindakan berikutnya.**

---

# 61. Baseline Stack Final

```text
Backend       : Laravel 13.x
Runtime       : PHP 8.5
Database      : PostgreSQL 18.x
Cache/Queue   : Redis 8.x
Realtime      : Laravel Reverb
Queue Monitor : Laravel Horizon
Frontend      : Inertia.js + Vue 3 + TypeScript
CSS           : Tailwind CSS
Auth/API      : Laravel Sanctum
PWA           : Service Worker + IndexedDB
Storage       : S3-compatible Object Storage
Web Server    : Nginx
Process       : PHP-FPM + Supervisor/systemd
```

Versi minor/patch harus mengikuti release stabil dan security update terbaru pada saat deployment.

---

# 62. Instruksi untuk AI Coding Agent

Saat file ini diberikan ke coding agent:

1. Jangan membangun semua modul sekaligus.
2. Ikuti urutan implementasi pada bagian 47.
3. Mulai dari tenant, identity, scope, permission, dan audit.
4. Inventory ledger harus selesai sebelum purchasing/production/sales mengubah stok.
5. Order engine harus tunggal untuk POS, waiter, QR, dan integration.
6. Accounting menggunakan event + mapping, bukan code debit/credit tersebar di controller.
7. Tax menggunakan rule engine configurable.
8. Semua transaksi kritis harus idempotent.
9. Semua query tenant harus tenant-scoped.
10. Semua action harus authorization-scoped.
11. UI mengikuti SimpleFun; jangan expose kompleksitas backend ke staff.
12. Setiap feature wajib desktop + mobile responsive.
13. POS/KDS wajib tablet friendly.
14. Jangan menambahkan microservice tanpa bottleneck yang terbukti.
15. Jangan menambah search engine eksternal sebelum PostgreSQL terbukti tidak cukup.
16. Setiap keputusan baru yang mengubah domain harus memperbarui `PLAN.md`.
17. Buat migrations, factories, seeders, tests, dan docs bersama fitur.
18. Prioritaskan correctness inventory dan finance di atas kosmetik UI.
19. Semua nominal, quantity, tax, dan costing dihitung server-side.
20. Jika ada konflik antara UI sederhana dan integritas data, integritas data menang; sederhanakan proses tanpa mengurangi kontrol.

---

# 63. End State

Ketika seluruh fase selesai, platform harus mampu menangani:

```text
Supplier & Purchasing
        ↓
Inventory & Batch
        ↓
Central Kitchen / Production
        ↓
Outlet Inventory
        ↓
Recipe / Menu
        ↓
POS / QR / Delivery
        ↓
KDS & Service
        ↓
Payment
        ↓
Waste / Variance / Control
        ↓
CRM
        ↓
Accounting & Tax
        ↓
Analytics
        ↓
Owner Command Center
        ↓
AI Recommendation
```

Semua berada dalam satu sumber data, satu audit trail, satu akses terkontrol, dan satu pengalaman SimpleFun.
