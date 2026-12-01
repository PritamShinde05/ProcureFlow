# ProcureFlow Vendor REST API (`/api/v1`)

Base URL: `http://127.0.0.1:8000/api/v1`

Authentication uses **Laravel Sanctum Bearer tokens** issued to external vendors (`App\Models\Vendor`). Internal staff accounts do not use the vendor API.

## Token Abilities
- `rfqs:read` — Read invited open RFQs and own submitted quotes
- `quotes:write` — Submit or update sealed quotes prior to deadline
- `orders:read` — List Purchase Orders issued to the authenticated vendor
- `invoices:write` — Submit invoices and view three-way matching status

---

## Endpoints

### 1. Issue API Token
`POST /api/v1/auth/token` (rate-limited: 5 failures / minute)

**Request:**
```json
{
  "email": "vendor1@supply.test",
  "password": "Password123!",
  "device_name": "erp-sync",
  "abilities": ["rfqs:read", "quotes:write", "orders:read", "invoices:write"]
}
```

**Response (`200 OK`):**
```json
{
  "token": "1|plainTextSanctumTokenHere...",
  "token_type": "Bearer",
  "abilities": ["rfqs:read", "quotes:write", "orders:read", "invoices:write"],
  "vendor": {
    "id": 1,
    "company_name": "Apex Industrial Supply",
    "email": "vendor1@supply.test"
  }
}
```

---

### 2. Revoke Current Token
`DELETE /api/v1/auth/token`  
Headers: `Authorization: Bearer <token>`

**Response (`200 OK`):**
```json
{ "message": "Token revoked." }
```

---

### 3. List Invited Open RFQs
`GET /api/v1/rfqs` (`rfqs:read`)  
Returns only `OPEN` RFQs where the authenticated vendor is invited and deadline is still in the future. Never exposes competitor quotes.

---

### 4. View Invited RFQ Details
`GET /api/v1/rfqs/{id}` (`rfqs:read`)  
Returns RFQ line items (`pr_items`) and `my_quote` (only the authenticated vendor's own quote, if any). Returns `403` if not invited.

---

### 5. Submit or Update Sealed Quote
`PUT /api/v1/rfqs/{id}/quote` (`quotes:write`)

**Request:**
```json
{
  "delivery_days": 7,
  "validity_days": 30,
  "notes": "Includes standard freight",
  "items": [
    { "pr_item_id": 5, "unit_price": 740.00 }
  ]
}
```
- **200 OK**: Quote recorded/updated.
- **403 Forbidden**: Vendor not invited or missing `quotes:write` ability.
- **422 Unprocessable Entity**: Deadline passed (`RFQ deadline has passed`) or missing/invalid line items.

---

### 6. List Own Quotes
`GET /api/v1/quotes` (`rfqs:read`)

---

### 7. List Own Purchase Orders
`GET /api/v1/purchase-orders` (`orders:read`)

---

### 8. Submit Invoice Against PO
`POST /api/v1/purchase-orders/{id}/invoices` (`invoices:write`)

Accepts `application/json` or `multipart/form-data` (with optional `invoice_pdf` file, max 10MB PDF).

**Request:**
```json
{
  "invoice_number": "INV-2026-0091",
  "items": [
    { "po_item_id": 1, "quantity": 10, "unit_price": 190.00 }
  ]
}
```

**Response (`201 Created`):** Returns invoice resource (`SUBMITTED` / matched status).

---

### 9. Check Invoice Status & Three-Way Match Details
`GET /api/v1/invoices/{id}` (`invoices:write` or `orders:read`)

Returns current status (`SUBMITTED`, `APPROVED_FOR_PAYMENT`, `DISCREPANCY_HOLD`, `REJECTED`), `discrepancy_reason`, `match_details`, and `resolution_note`.
