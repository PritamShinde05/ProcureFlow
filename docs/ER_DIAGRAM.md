# ProcureFlow — Database Entity Relationship Diagram

All 19 domain tables use InnoDB with explicit foreign keys, composite tenant indexes, unique business constraints, and `DECIMAL(14,2)` monetary columns.

```mermaid
erDiagram
    organizations ||--o{ departments : has
    organizations ||--o{ users : employs
    organizations ||--o{ organization_vendor : onboards
    organizations ||--o{ purchase_requisitions : scopes
    organizations ||--o{ rfqs : scopes
    organizations ||--o{ purchase_orders : scopes
    organizations ||--o{ goods_receipt_notes : scopes
    organizations ||--o{ vendor_invoices : scopes
    organizations ||--o{ audit_logs : tracks

    departments ||--o{ users : contains
    departments ||--o{ purchase_requisitions : budgets

    vendors ||--o{ organization_vendor : links
    organization_vendor ||--o{ kyc_documents : stores

    users ||--o{ purchase_requisitions : requests
    users ||--o{ purchase_requisitions : approves
    purchase_requisitions ||--o{ pr_items : contains
    purchase_requisitions ||--o| rfqs : converts_to

    rfqs ||--o{ rfq_vendor : invites
    vendors ||--o{ rfq_vendor : invited_to
    rfqs ||--o{ rfq_quotes : receives
    vendors ||--o{ rfq_quotes : submits
    rfq_quotes ||--o{ rfq_quote_items : prices
    pr_items ||--o{ rfq_quote_items : quoted_as

    rfqs ||--o| purchase_orders : awards
    rfq_quotes ||--o| purchase_orders : generates
    vendors ||--o{ purchase_orders : fulfills
    purchase_orders ||--o{ po_items : contains

    purchase_orders ||--o{ goods_receipt_notes : receives
    goods_receipt_notes ||--o{ goods_receipt_notes : adjusts
    goods_receipt_notes ||--o{ grn_items : records
    po_items ||--o{ grn_items : delivered_in

    purchase_orders ||--o{ vendor_invoices : billed_by
    vendors ||--o{ vendor_invoices : bills
    vendor_invoices ||--o{ invoice_items : details
    po_items ||--o{ invoice_items : matched_to
```

## Table Summary

| Table | Primary Isolation / Key Constraints |
| --- | --- |
| `organizations` | `slug` unique; `timezone`, `fiscal_quarter_start_month`, `matching_tolerance` |
| `departments` | `(organization_id, code)` unique; `quarterly_budget`, `approval_threshold` |
| `users` | `email` unique; `organization_id` FK; `role` enum |
| `vendors` | `email` unique; external guard `vendor`, Sanctum `HasApiTokens` |
| `organization_vendor` | `(organization_id, vendor_id)` unique; per-org `kyc_status` |
| `kyc_documents` | `organization_vendor_id` FK; `file_path` on private disk |
| `purchase_requisitions` | `(organization_id, number)` unique; `fiscal_year`, `fiscal_quarter` |
| `pr_items` | `purchase_requisition_id` FK |
| `rfqs` | `purchase_requisition_id` unique (1:1 PR→RFQ); `(organization_id, number)` unique |
| `rfq_vendor` | `(rfq_id, vendor_id)` unique |
| `rfq_quotes` | `(rfq_id, vendor_id)` unique (1 quote per vendor per RFQ, upserted before deadline) |
| `rfq_quote_items` | `(rfq_quote_id, pr_item_id)` unique |
| `purchase_orders` | `rfq_id` unique, `rfq_quote_id` unique, `(organization_id, number)` unique |
| `po_items` | `purchase_order_id` FK |
| `goods_receipt_notes` | `(organization_id, number)` unique; `parent_grn_id` self-FK for immutable adjustments |
| `grn_items` | `grn_id` FK, `po_item_id` FK (`qty_intact`, `qty_damaged`) |
| `vendor_invoices` | `(vendor_id, invoice_number)` unique; `match_details` JSON, `resubmission_of_id` |
| `invoice_items` | `vendor_invoice_id` FK, `po_item_id` FK |
| `audit_logs` | Append-only audit stream indexed by `(organization_id, created_at)` and `(auditable_type, auditable_id)` |
