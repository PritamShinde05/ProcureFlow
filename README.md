# ProcureFlow — Multi-Tenant Enterprise Procurement Management System

**ProcureFlow** is a complete Laravel 11, Blade, Tailwind CSS, Alpine.js, and MySQL 8.0 enterprise procurement platform implementing the full **Purchase Requisition → Approval & Budget Control → Sealed-Bid RFQ → Atomic PO Award & PDF → Goods Receipt Note → Automated Three-Way Invoice Matching** workflow, plus a dedicated **External Vendor Portal** and **Sanctum REST API (`/api/v1/`)**.

---

## 1. Tech Stack

- **Backend**: PHP ^8.2, Laravel 11, Eloquent ORM, Form Requests, Policies, Service Classes
- **Frontend**: Laravel Blade, Tailwind CSS v4, Alpine.js 3 (compiled locally via Vite)
- **Database**: MySQL 8.0 (InnoDB, foreign keys, composite indexes, `DECIMAL(14,2)` monetary columns)
- **Authentication**: Dual session guards (`web` for organization staff, `vendor` for external suppliers) + Laravel Sanctum (`/api/v1/`)
- **PDF & Background Jobs**: `barryvdh/laravel-dompdf`, Laravel Database Queue (`QUEUE_CONNECTION=database`), Laravel Scheduler (`CloseExpiredRfqs` every minute)
- **Automated Tests**: Pest 3 (`php artisan test`)

---

## 2. Windows 10/11 Local Setup Instructions

### Prerequisites Verification
Open **Windows PowerShell** or **Command Prompt** and verify the required tools are installed:

```powershell
php -v          # Expect PHP 8.2 or 8.3+ (with pdo_mysql, mbstring, bcmath, gd, fileinfo, openssl, zip enabled)
composer -V     # Expect Composer 2.x
mysql --version # Expect MySQL 8.0+
node -v         # Expect Node.js 20+
npm -v          # Expect npm 10+
```

> **If any tool is missing on Windows:**
> - Install **PHP 8.2/8.3** (e.g., via Laragon, XAMPP, or `winget install PHP.PHP.8.3`) and ensure `extension=pdo_mysql`, `extension=bcmath`, `extension=gd`, `extension=mbstring`, `extension=fileinfo`, `extension=openssl`, `extension=zip` are uncommented in `php.ini`.
> - Install **Composer**: `winget install Composer.Composer` or download `Composer-Setup.exe`.
> - Install **Node.js LTS**: `winget install OpenJS.NodeJS.LTS`.
> - Ensure your existing local **MySQL 8.0** service is running (verify in **Services** or **MySQL Workbench**).

### Step 1: Create Local MySQL Databases
In **MySQL Workbench** or the MySQL CLI (`mysql -u root -p`), execute:

```sql
CREATE DATABASE IF NOT EXISTS procureflow_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS procureflow_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### Step 2: Install PHP & Frontend Dependencies
In the project root directory:

```powershell
composer install
npm install
npm run build
```

### Step 3: Configure Environment
Copy `.env.example` to `.env` and update your local MySQL username/password (leave `DB_DATABASE=procureflow_db`):

```powershell
copy .env.example .env
php artisan key:generate
```

Verify key `.env` settings for local execution:
```ini
APP_URL=http://127.0.0.1:8000
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=procureflow_db
DB_USERNAME=root
DB_PASSWORD=your_mysql_password

QUEUE_CONNECTION=database
MAIL_MAILER=log
```

### Step 4: Run Migrations and Seed Demo Data

```powershell
php artisan migrate --seed
```

### Step 5: Start Application, Queue Worker & Scheduler
Open **3 separate PowerShell/CMD terminals** in the project root:

**Terminal 1 — Web Server (`http://127.0.0.1:8000`):**
```powershell
php artisan serve --host=127.0.0.1 --port=8000
```

**Terminal 2 — Database Queue Worker (PDF generation, notifications, 3-way matching):**
```powershell
php artisan queue:work --tries=3
```

**Terminal 3 — Task Scheduler (automatically closes expired RFQs every minute):**
```powershell
php artisan schedule:work
```

*(For local testing without running a separate queue worker, you may temporarily set `QUEUE_CONNECTION=sync` in `.env`, though `database` is recommended for production parity.)*

---

## 3. Demo Credentials (Local Development Only)

> **Security Warning:** All seeded demo accounts use a shared development password. Change or disable seeded accounts before deploying to any shared or production environment.

Shared Password for all demo accounts: **`Password123!`**

### Internal Organization Portal (`/login` — Acme Manufacturing Ltd.)
| Role | Email | Notes |
| --- | --- | --- |
| `ORG_ADMIN` | `admin@acme.test` | Org settings, departments, users, vendor KYC, audit logs, failed jobs |
| `EMPLOYEE` | `employee@acme.test` | Engineering requester; creates PRs & records GRNs on own POs |
| `DEPARTMENT_APPROVER` | `approver@acme.test` | Engineering approver (`<= $5,000.00`) |
| `DEPARTMENT_APPROVER` | `approver.ops@acme.test` | Operations approver (`<= $3,500.00`) |
| `FINANCE_CONTROLLER` | `finance@acme.test` | Above-threshold approvals, budget overview, discrepancy hold resolution |
| `PROCUREMENT_OFFICER` | `procurement@acme.test` | Approved PR → RFQ, post-deadline comparison, PO award & issuance |

### Second Tenant Organization (`/login` — Globex Aerospace Corp)
| Role | Email | Notes |
| --- | --- | --- |
| `ORG_ADMIN` | `admin@globex.test` | Isolated tenant for verifying zero cross-org visibility |
| `EMPLOYEE` | `employee@globex.test` | Isolated tenant requester |

### External Vendor Portal (`/vendor/login`)
| Company | Email | KYC Status (Acme) |
| --- | --- | --- |
| Apex Industrial Supply | `vendor1@supply.test` | `VERIFIED` (has active PO & held invoice) |
| Beacon Precision Parts | `vendor2@supply.test` | `VERIFIED` (has completed PO & approved invoice) |
| Crestline Logistics & Hardware | `vendor3@supply.test` | `VERIFIED` |
| Delta Lab & Instrumentation | `vendor4@supply.test` | `VERIFIED` |
| Evergreen Safety Equipment | `vendor5@supply.test` | `PENDING` KYC review |

---

## 4. Running Automated Tests (Pest)

Ensure `procureflow_test` exists in MySQL and configure database credentials in `.env` (or `phpunit.xml`), then run:

```powershell
php artisan test
```

Test suites included:
- `tests/Unit/FiscalQuarterAndBudgetTest.php`
- `tests/Feature/TenancyIsolationTest.php`
- `tests/Feature/RequisitionAndApprovalTest.php`
- `tests/Feature/VendorKycTest.php`
- `tests/Feature/RfqSealedBidTest.php`
- `tests/Feature/AwardAndPurchaseOrderTest.php`
- `tests/Feature/GoodsReceiptAndThreeWayMatchTest.php`
- `tests/Feature/AuditAndVendorApiTest.php`

---

## 5. PRD Ambiguity Resolutions & Design Decisions

1. **Six Explicit Roles**: Kept `ORG_ADMIN`, `EMPLOYEE`, `DEPARTMENT_APPROVER`, `FINANCE_CONTROLLER`, `PROCUREMENT_OFFICER`, and `VENDOR` strictly distinct (`App\Enums\UserRole`).
2. **PR Exceeding Remaining Department Budget**: Reject submission with explicit validation error (`RequisitionService::submit` & `approve`); no override path in v1.
3. **Budget Double-Counting Prevention**: Remaining budget = `quarterly_budget - (sum of non-cancelled PO totals + sum of APPROVED/RFQ_CREATED PR totals that do not yet have a PO)` in the current fiscal quarter (`BudgetService::summary`).
4. **Self-Approval Ban**: Requesters can never approve their own PRs (`PurchaseRequisitionPolicy::approve`); auto-routes to a peer `DEPARTMENT_APPROVER` or falls back to `FINANCE_CONTROLLER`.
5. **Three-Way Matching Precision**: Uses integer cents (`bcmul`) and integer basis points (`matching_tolerance * 100`) to avoid floating-point rounding drift. Cumulative billed quantity across non-rejected invoices can never exceed accepted (`qty_intact`) GRN quantity; damaged units (`qty_damaged`) are excluded. Recording a new GRN automatically re-runs three-way matching on pending/held invoices for that PO.

---

## 6. Additional Documentation

- **Database ER Diagram**: `docs/ER_DIAGRAM.md`
- **Vendor REST API Docs**: `docs/API_DOCUMENTATION.md`
- **Postman Collection**: `docs/ProcureFlow_Postman_Collection.json`
