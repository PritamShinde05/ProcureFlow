<?php

namespace Database\Seeders;

use App\Enums\EmailStatus;
use App\Enums\GrnType;
use App\Enums\InvoiceStatus;
use App\Enums\KycDocumentStatus;
use App\Enums\KycStatus;
use App\Enums\PoStatus;
use App\Enums\PrStatus;
use App\Enums\QuoteStatus;
use App\Enums\RfqStatus;
use App\Enums\UserRole;
use App\Models\Department;
use App\Models\GoodsReceiptNote;
use App\Models\KycDocument;
use App\Models\Organization;
use App\Models\OrganizationVendor;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequisition;
use App\Models\Rfq;
use App\Models\RfqQuote;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorInvoice;
use App\Services\AuditService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        // Demo-only shared password documented in README.md for local evaluation.
        $demoPassword = Hash::make('Password123!');

        // ====================================================================
        // ORGANIZATION 1: Acme Manufacturing Ltd.
        // ====================================================================
        $acme = Organization::create([
            'name' => 'Acme Manufacturing Ltd.',
            'slug' => 'acme-manufacturing',
            'timezone' => 'America/New_York',
            'fiscal_quarter_start_month' => 1,
            'matching_tolerance' => 2.00,
            'contact_email' => 'procurement@acme.test',
            'address' => '450 Industrial Parkway, Pittsburgh, PA 15219',
        ]);

        $quarter = $acme->currentFiscalQuarter();

        $eng = Department::create([
            'organization_id' => $acme->id,
            'name' => 'Engineering',
            'code' => 'ENG',
            'quarterly_budget' => 120000.00,
            'approval_threshold' => 5000.00,
        ]);

        $ops = Department::create([
            'organization_id' => $acme->id,
            'name' => 'Operations',
            'code' => 'OPS',
            'quarterly_budget' => 85000.00,
            'approval_threshold' => 3500.00,
        ]);

        $mkt = Department::create([
            'organization_id' => $acme->id,
            'name' => 'Marketing',
            'code' => 'MKT',
            'quarterly_budget' => 40000.00,
            'approval_threshold' => 2000.00,
        ]);

        $admin = User::create([
            'organization_id' => $acme->id,
            'department_id' => $ops->id,
            'name' => 'Elena Vance',
            'email' => 'admin@acme.test',
            'password' => $demoPassword,
            'role' => UserRole::ORG_ADMIN,
            'is_active' => true,
            'notification_preferences' => ['email_enabled' => true],
        ]);

        $employee = User::create([
            'organization_id' => $acme->id,
            'department_id' => $eng->id,
            'name' => 'Marcus Chen',
            'email' => 'employee@acme.test',
            'password' => $demoPassword,
            'role' => UserRole::EMPLOYEE,
            'is_active' => true,
            'notification_preferences' => ['email_enabled' => true],
        ]);

        $approver = User::create([
            'organization_id' => $acme->id,
            'department_id' => $eng->id,
            'name' => 'Priya Nair',
            'email' => 'approver@acme.test',
            'password' => $demoPassword,
            'role' => UserRole::DEPARTMENT_APPROVER,
            'is_active' => true,
            'notification_preferences' => ['email_enabled' => true],
        ]);

        $opsApprover = User::create([
            'organization_id' => $acme->id,
            'department_id' => $ops->id,
            'name' => 'David Morales',
            'email' => 'approver.ops@acme.test',
            'password' => $demoPassword,
            'role' => UserRole::DEPARTMENT_APPROVER,
            'is_active' => true,
            'notification_preferences' => ['email_enabled' => true],
        ]);

        $finance = User::create([
            'organization_id' => $acme->id,
            'department_id' => $ops->id,
            'name' => 'Claire Sterling',
            'email' => 'finance@acme.test',
            'password' => $demoPassword,
            'role' => UserRole::FINANCE_CONTROLLER,
            'is_active' => true,
            'notification_preferences' => ['email_enabled' => true],
        ]);

        $officer = User::create([
            'organization_id' => $acme->id,
            'department_id' => $ops->id,
            'name' => 'Jordan Mercer',
            'email' => 'procurement@acme.test',
            'password' => $demoPassword,
            'role' => UserRole::PROCUREMENT_OFFICER,
            'is_active' => true,
            'notification_preferences' => ['email_enabled' => true],
        ]);

        // ====================================================================
        // EXTERNAL VENDORS & KYC
        // ====================================================================
        $vendorsData = [
            ['Apex Industrial Supply', 'Hannah Brooks', 'vendor1@supply.test', 'TAX-84-1102931', KycStatus::VERIFIED],
            ['Beacon Precision Parts', 'Liam O\'Connor', 'vendor2@supply.test', 'TAX-72-4490122', KycStatus::VERIFIED],
            ['Crestline Logistics & Hardware', 'Sofia Alvarez', 'vendor3@supply.test', 'TAX-91-3004815', KycStatus::VERIFIED],
            ['Delta Lab & Instrumentation', 'Noah Takahashi', 'vendor4@supply.test', 'TAX-65-8821044', KycStatus::VERIFIED],
            ['Evergreen Safety Equipment', 'Maya Lin', 'vendor5@supply.test', 'TAX-53-7741209', KycStatus::PENDING],
        ];

        $vendors = [];
        foreach ($vendorsData as $index => [$company, $contact, $email, $taxId, $kycStatus]) {
            $vendor = Vendor::create([
                'company_name' => $company,
                'contact_name' => $contact,
                'email' => $email,
                'password' => $demoPassword,
                'tax_id' => $taxId,
                'phone' => '+1-555-01'.str_pad((string) ($index + 10), 2, '0', STR_PAD_LEFT),
                'address' => (100 + $index * 25).' Commerce Way, Cleveland, OH 44114',
                'is_active' => true,
                'notification_preferences' => ['email_enabled' => true],
            ]);

            $orgVendor = OrganizationVendor::create([
                'organization_id' => $acme->id,
                'vendor_id' => $vendor->id,
                'kyc_status' => $kycStatus,
                'invited_by' => $admin->id,
                'verified_by' => $kycStatus === KycStatus::VERIFIED ? $admin->id : null,
                'verified_at' => $kycStatus === KycStatus::VERIFIED ? now()->subDays(15) : null,
                'rating_notes' => $kycStatus === KycStatus::VERIFIED ? 'ISO-9001 verified supplier.' : null,
            ]);

            $samplePath = "kyc/{$orgVendor->id}/sample-w9.txt";
            Storage::disk('private')->put($samplePath, "Sample KYC Tax Certificate for {$company}");

            KycDocument::create([
                'organization_vendor_id' => $orgVendor->id,
                'type' => 'TAX_REGISTRATION',
                'original_filename' => strtolower(str_replace(' ', '-', $company)).'-w9.txt',
                'file_path' => $samplePath,
                'status' => $kycStatus === KycStatus::VERIFIED ? KycDocumentStatus::APPROVED : KycDocumentStatus::PENDING,
            ]);

            $vendors[] = $vendor;
        }

        // ====================================================================
        // PR WORKFLOW EXAMPLES (Draft, Pending Dept, Pending Finance, Approved)
        // ====================================================================
        $prDraft = PurchaseRequisition::create([
            'organization_id' => $acme->id,
            'department_id' => $eng->id,
            'requester_id' => $employee->id,
            'number' => 'PR-'.now()->format('Y').'-0001',
            'title' => 'Calibration Bench Sensors (Draft)',
            'justification' => 'Quarterly replacement of optical alignment sensors for Line B test bench.',
            'status' => PrStatus::DRAFT,
            'total' => 1450.00,
            'fiscal_year' => $quarter['year'],
            'fiscal_quarter' => $quarter['quarter'],
        ]);
        $prDraft->items()->create([
            'description' => 'Optical Laser Alignment Sensor v2',
            'specifications' => '24VDC, IP67 housing, M12 connector',
            'quantity' => 5,
            'est_unit_price' => 290.00,
            'line_total' => 1450.00,
        ]);

        $prDeptPending = PurchaseRequisition::create([
            'organization_id' => $acme->id,
            'department_id' => $eng->id,
            'requester_id' => $employee->id,
            'approver_id' => $approver->id,
            'number' => 'PR-'.now()->format('Y').'-0002',
            'title' => 'Torque Wrench & Socket Calibration Kit',
            'justification' => 'Required for annual ISO assembly torque compliance.',
            'status' => PrStatus::SUBMITTED,
            'total' => 3200.00,
            'fiscal_year' => $quarter['year'],
            'fiscal_quarter' => $quarter['quarter'],
            'submitted_at' => now()->subHours(6),
        ]);
        $prDeptPending->items()->create([
            'description' => 'Digital Torque Wrench 10-200 Nm',
            'specifications' => 'Includes NIST calibration certificate',
            'quantity' => 4,
            'est_unit_price' => 800.00,
            'line_total' => 3200.00,
        ]);

        $prFinancePending = PurchaseRequisition::create([
            'organization_id' => $acme->id,
            'department_id' => $eng->id,
            'requester_id' => $employee->id,
            'approver_id' => $finance->id,
            'number' => 'PR-'.now()->format('Y').'-0003',
            'title' => 'CNC Spindle Upgrade Assembly',
            'justification' => 'Exceeds $5,000 dept threshold; eliminates thermal drift on 5-axis mill.',
            'status' => PrStatus::SUBMITTED,
            'total' => 12800.00,
            'fiscal_year' => $quarter['year'],
            'fiscal_quarter' => $quarter['quarter'],
            'submitted_at' => now()->subHours(3),
        ]);
        $prFinancePending->items()->create([
            'description' => 'High-Speed Ceramic Spindle Cartridge',
            'specifications' => '24,000 RPM liquid-cooled HSK-A63',
            'quantity' => 2,
            'est_unit_price' => 6400.00,
            'line_total' => 12800.00,
        ]);

        $prReadyForRfq = PurchaseRequisition::create([
            'organization_id' => $acme->id,
            'department_id' => $ops->id,
            'requester_id' => $opsApprover->id,
            'approver_id' => $finance->id,
            'number' => 'PR-'.now()->format('Y').'-0004',
            'title' => 'Warehouse Barcode Scanners & Thermal Labels',
            'justification' => 'Approved replenishment for receiving dock stations.',
            'status' => PrStatus::APPROVED,
            'total' => 4200.00,
            'fiscal_year' => $quarter['year'],
            'fiscal_quarter' => $quarter['quarter'],
            'submitted_at' => now()->subDays(2),
            'decided_at' => now()->subDay(),
        ]);
        $prReadyForRfq->items()->createMany([
            [
                'description' => 'Rugged 2D Handheld Barcode Scanner',
                'specifications' => 'USB + Bluetooth cradle',
                'quantity' => 10,
                'est_unit_price' => 320.00,
                'line_total' => 3200.00,
            ],
            [
                'description' => 'Industrial Thermal Shipping Labels (Case of 12)',
                'specifications' => '4x6 inch direct thermal',
                'quantity' => 20,
                'est_unit_price' => 50.00,
                'line_total' => 1000.00,
            ],
        ]);

        // ====================================================================
        // OPEN SEALED-BID RFQ (Deadline +3 days, 2 sealed quotes submitted)
        // ====================================================================
        $prOpenRfq = PurchaseRequisition::create([
            'organization_id' => $acme->id,
            'department_id' => $eng->id,
            'requester_id' => $employee->id,
            'approver_id' => $approver->id,
            'number' => 'PR-'.now()->format('Y').'-0005',
            'title' => 'Cleanroom ESD Workstations',
            'justification' => 'Expanding PCB inspection cell in Bay 4.',
            'status' => PrStatus::RFQ_CREATED,
            'total' => 4800.00,
            'fiscal_year' => $quarter['year'],
            'fiscal_quarter' => $quarter['quarter'],
            'submitted_at' => now()->subDays(4),
            'decided_at' => now()->subDays(3),
        ]);
        $openItem = $prOpenRfq->items()->create([
            'description' => 'ESD-Safe Stainless Laminate Workbench 60x30',
            'specifications' => 'Grounding kit + overhead LED task bar',
            'quantity' => 6,
            'est_unit_price' => 800.00,
            'line_total' => 4800.00,
        ]);

        $openRfq = Rfq::create([
            'organization_id' => $acme->id,
            'purchase_requisition_id' => $prOpenRfq->id,
            'created_by' => $officer->id,
            'number' => 'RFQ-'.now()->format('Y').'-0001',
            'title' => 'Cleanroom ESD Workstations',
            'specifications' => 'Must include UL-listed power strip and grounding wrist-strap terminals.',
            'delivery_terms' => 'FOB Pittsburgh Dock, Net 30',
            'deadline_at' => now()->addDays(3),
            'status' => RfqStatus::OPEN,
        ]);
        $openRfq->vendors()->attach([
            $vendors[0]->id => ['invited_at' => now()->subDays(2)],
            $vendors[1]->id => ['invited_at' => now()->subDays(2)],
            $vendors[2]->id => ['invited_at' => now()->subDays(2)],
        ]);

        foreach ([0 => 760.00, 1 => 745.00] as $vIdx => $price) {
            $line = bcmul('6', number_format($price, 2, '.', ''), 2);
            $q = RfqQuote::create([
                'rfq_id' => $openRfq->id,
                'vendor_id' => $vendors[$vIdx]->id,
                'total' => $line,
                'delivery_days' => 10 + $vIdx * 2,
                'validity_days' => 30,
                'notes' => 'Sealed quote submitted prior to deadline.',
                'status' => QuoteStatus::SUBMITTED,
                'submitted_at' => now()->subHours(5),
            ]);
            $q->items()->create([
                'pr_item_id' => $openItem->id,
                'unit_price' => $price,
                'quantity' => 6,
                'line_total' => $line,
            ]);
        }

        // ====================================================================
        // CLOSED RFQ READY FOR COMPARISON & AWARD (Deadline -2 hours, 3 quotes)
        // ====================================================================
        $prClosedRfq = PurchaseRequisition::create([
            'organization_id' => $acme->id,
            'department_id' => $mkt->id,
            'requester_id' => $employee->id,
            'approver_id' => $finance->id,
            'number' => 'PR-'.now()->format('Y').'-0006',
            'title' => 'Trade Show Modular Display Booths',
            'justification' => 'Q3 regional manufacturing expo booth hardware.',
            'status' => PrStatus::RFQ_CREATED,
            'total' => 6000.00,
            'fiscal_year' => $quarter['year'],
            'fiscal_quarter' => $quarter['quarter'],
            'submitted_at' => now()->subDays(6),
            'decided_at' => now()->subDays(5),
        ]);
        $closedItem = $prClosedRfq->items()->create([
            'description' => '10x10 Aluminum Tension-Fabric Booth Frame + Cases',
            'specifications' => 'Tool-less snap assembly with wheeled hard case',
            'quantity' => 3,
            'est_unit_price' => 2000.00,
            'line_total' => 6000.00,
        ]);

        $closedRfq = Rfq::create([
            'organization_id' => $acme->id,
            'purchase_requisition_id' => $prClosedRfq->id,
            'created_by' => $officer->id,
            'number' => 'RFQ-'.now()->format('Y').'-0002',
            'title' => 'Trade Show Modular Display Booths',
            'specifications' => 'Include spare tension pins and 2-year frame warranty.',
            'delivery_terms' => 'DDP Pittsburgh, Net 30',
            'deadline_at' => now()->subHours(2),
            'status' => RfqStatus::CLOSED,
        ]);
        $closedRfq->vendors()->attach([
            $vendors[0]->id => ['invited_at' => now()->subDays(4)],
            $vendors[1]->id => ['invited_at' => now()->subDays(4)],
            $vendors[2]->id => ['invited_at' => now()->subDays(4)],
        ]);

        $closedBids = [
            0 => ['price' => 1850.00, 'days' => 14, 'notes' => 'Standard freight included.'],
            1 => ['price' => 1920.00, 'days' => 6, 'notes' => 'Expedited air freight available.'],
            2 => ['price' => 1790.00, 'days' => 11, 'notes' => 'Lowest total bid with bulk discount.'],
        ];
        foreach ($closedBids as $vIdx => $bid) {
            $line = bcmul('3', number_format($bid['price'], 2, '.', ''), 2);
            $q = RfqQuote::create([
                'rfq_id' => $closedRfq->id,
                'vendor_id' => $vendors[$vIdx]->id,
                'total' => $line,
                'delivery_days' => $bid['days'],
                'validity_days' => 45,
                'notes' => $bid['notes'],
                'status' => QuoteStatus::SUBMITTED,
                'submitted_at' => now()->subDay(),
            ]);
            $q->items()->create([
                'pr_item_id' => $closedItem->id,
                'unit_price' => $bid['price'],
                'quantity' => 3,
                'line_total' => $line,
            ]);
        }

        // ====================================================================
        // AWARDED PO #1 -> PARTIAL GRN (18 intact, 2 damaged) -> DISCREPANCY HOLD INVOICE
        // ====================================================================
        $prPo1 = PurchaseRequisition::create([
            'organization_id' => $acme->id,
            'department_id' => $eng->id,
            'requester_id' => $employee->id,
            'approver_id' => $approver->id,
            'number' => 'PR-'.now()->format('Y').'-0007',
            'title' => 'Pneumatic Actuator Valves (20 Units)',
            'justification' => 'Assembly Line 2 preventive maintenance stock.',
            'status' => PrStatus::PO_CREATED,
            'total' => 4000.00,
            'fiscal_year' => $quarter['year'],
            'fiscal_quarter' => $quarter['quarter'],
            'submitted_at' => now()->subDays(12),
            'decided_at' => now()->subDays(11),
        ]);
        $prPo1Item = $prPo1->items()->create([
            'description' => '3/4" Brass Pneumatic Solenoid Valve',
            'specifications' => '24VDC coil, Viton seals',
            'quantity' => 20,
            'est_unit_price' => 200.00,
            'line_total' => 4000.00,
        ]);

        $rfqPo1 = Rfq::create([
            'organization_id' => $acme->id,
            'purchase_requisition_id' => $prPo1->id,
            'created_by' => $officer->id,
            'number' => 'RFQ-'.now()->format('Y').'-0003',
            'title' => 'Pneumatic Actuator Valves (20 Units)',
            'delivery_terms' => 'FOB Destination, Net 30',
            'deadline_at' => now()->subDays(8),
            'status' => RfqStatus::AWARDED,
            'awarded_at' => now()->subDays(7),
        ]);
        $rfqPo1->vendors()->attach([
            $vendors[0]->id => ['invited_at' => now()->subDays(10)],
            $vendors[1]->id => ['invited_at' => now()->subDays(10)],
            $vendors[2]->id => ['invited_at' => now()->subDays(10)],
        ]);

        $winQuote1 = RfqQuote::create([
            'rfq_id' => $rfqPo1->id,
            'vendor_id' => $vendors[0]->id,
            'total' => 3800.00,
            'delivery_days' => 5,
            'validity_days' => 30,
            'status' => QuoteStatus::AWARDED,
            'submitted_at' => now()->subDays(9),
        ]);
        $winQuote1->items()->create([
            'pr_item_id' => $prPo1Item->id,
            'unit_price' => 190.00,
            'quantity' => 20,
            'line_total' => 3800.00,
        ]);

        $po1 = PurchaseOrder::create([
            'organization_id' => $acme->id,
            'rfq_id' => $rfqPo1->id,
            'rfq_quote_id' => $winQuote1->id,
            'vendor_id' => $vendors[0]->id,
            'created_by' => $officer->id,
            'number' => 'PO-'.now()->format('Y').'-0001',
            'total' => 3800.00,
            'status' => PoStatus::PARTIALLY_RECEIVED,
            'expected_delivery_date' => now()->subDays(2)->toDateString(),
            'delivery_terms' => 'FOB Destination, Net 30',
            'email_status' => EmailStatus::SENT,
            'emailed_at' => now()->subDays(7),
        ]);
        $po1Item = $po1->items()->create([
            'pr_item_id' => $prPo1Item->id,
            'description' => '3/4" Brass Pneumatic Solenoid Valve',
            'quantity' => 20,
            'unit_price' => 190.00,
            'line_total' => 3800.00,
        ]);

        $grn1 = GoodsReceiptNote::create([
            'organization_id' => $acme->id,
            'purchase_order_id' => $po1->id,
            'received_by' => $officer->id,
            'number' => 'GRN-'.now()->format('Y').'-0001',
            'type' => GrnType::RECEIPT,
            'received_at' => now()->subDays(2)->toDateString(),
            'notes' => '18 units passed inspection; 2 units arrived with cracked housings.',
            'is_posted' => true,
        ]);
        $grn1->items()->create([
            'po_item_id' => $po1Item->id,
            'qty_intact' => 18,
            'qty_damaged' => 2,
            'notes' => '2 housings damaged in transit.',
        ]);

        $heldInvoice = VendorInvoice::create([
            'organization_id' => $acme->id,
            'purchase_order_id' => $po1->id,
            'vendor_id' => $vendors[0]->id,
            'invoice_number' => 'INV-ACME-101',
            'total' => 3800.00,
            'status' => InvoiceStatus::DISCREPANCY_HOLD,
            'discrepancy_reason' => '3/4" Brass Pneumatic Solenoid Valve: Billed quantity (20 cumulative) exceeds accepted GRN quantity (18) (2 damaged units excluded).',
            'match_details' => [[
                'po_item_id' => $po1Item->id,
                'description' => $po1Item->description,
                'po_qty' => 20,
                'grn_accepted_qty' => 18,
                'grn_damaged_qty' => 2,
                'prior_billed_qty' => 0,
                'invoice_qty' => 20,
                'po_unit_price' => '190.00',
                'invoice_unit_price' => '190.00',
                'passed' => false,
                'issues' => ['Billed quantity (20 cumulative) exceeds accepted GRN quantity (18) (2 damaged units excluded).'],
            ]],
        ]);
        $heldInvoice->items()->create([
            'po_item_id' => $po1Item->id,
            'quantity' => 20,
            'unit_price' => 190.00,
            'line_total' => 3800.00,
            'discrepancy_note' => 'Billed quantity (20 cumulative) exceeds accepted GRN quantity (18) (2 damaged units excluded).',
        ]);

        // ====================================================================
        // AWARDED PO #2 -> FULLY RECEIVED -> APPROVED FOR PAYMENT INVOICE
        // ====================================================================
        $prPo2 = PurchaseRequisition::create([
            'organization_id' => $acme->id,
            'department_id' => $ops->id,
            'requester_id' => $opsApprover->id,
            'approver_id' => $finance->id,
            'number' => 'PR-'.now()->format('Y').'-0008',
            'title' => 'Heavy-Duty Steel Shelving Racks',
            'justification' => 'Warehouse Zone C expansion.',
            'status' => PrStatus::PO_CREATED,
            'total' => 4500.00,
            'fiscal_year' => $quarter['year'],
            'fiscal_quarter' => $quarter['quarter'],
            'submitted_at' => now()->subDays(18),
            'decided_at' => now()->subDays(17),
        ]);
        $prPo2Item = $prPo2->items()->create([
            'description' => '72x48x24 Industrial Steel Rack (5-Shelf)',
            'specifications' => 'Powder-coated gray, 2000 lb/shelf',
            'quantity' => 10,
            'est_unit_price' => 450.00,
            'line_total' => 4500.00,
        ]);

        $rfqPo2 = Rfq::create([
            'organization_id' => $acme->id,
            'purchase_requisition_id' => $prPo2->id,
            'created_by' => $officer->id,
            'number' => 'RFQ-'.now()->format('Y').'-0004',
            'title' => 'Heavy-Duty Steel Shelving Racks',
            'delivery_terms' => 'FOB Destination',
            'deadline_at' => now()->subDays(14),
            'status' => RfqStatus::AWARDED,
            'awarded_at' => now()->subDays(13),
        ]);
        $rfqPo2->vendors()->attach([
            $vendors[0]->id => ['invited_at' => now()->subDays(16)],
            $vendors[1]->id => ['invited_at' => now()->subDays(16)],
            $vendors[2]->id => ['invited_at' => now()->subDays(16)],
        ]);

        $winQuote2 = RfqQuote::create([
            'rfq_id' => $rfqPo2->id,
            'vendor_id' => $vendors[1]->id,
            'total' => 4300.00,
            'delivery_days' => 4,
            'validity_days' => 30,
            'status' => QuoteStatus::AWARDED,
            'submitted_at' => now()->subDays(15),
        ]);
        $winQuote2->items()->create([
            'pr_item_id' => $prPo2Item->id,
            'unit_price' => 430.00,
            'quantity' => 10,
            'line_total' => 4300.00,
        ]);

        $po2 = PurchaseOrder::create([
            'organization_id' => $acme->id,
            'rfq_id' => $rfqPo2->id,
            'rfq_quote_id' => $winQuote2->id,
            'vendor_id' => $vendors[1]->id,
            'created_by' => $officer->id,
            'number' => 'PO-'.now()->format('Y').'-0002',
            'total' => 4300.00,
            'status' => PoStatus::FULLY_RECEIVED,
            'expected_delivery_date' => now()->subDays(9)->toDateString(),
            'delivery_terms' => 'FOB Destination',
            'email_status' => EmailStatus::SENT,
            'emailed_at' => now()->subDays(13),
        ]);
        $po2Item = $po2->items()->create([
            'pr_item_id' => $prPo2Item->id,
            'description' => '72x48x24 Industrial Steel Rack (5-Shelf)',
            'quantity' => 10,
            'unit_price' => 430.00,
            'line_total' => 4300.00,
        ]);

        $grn2 = GoodsReceiptNote::create([
            'organization_id' => $acme->id,
            'purchase_order_id' => $po2->id,
            'received_by' => $officer->id,
            'number' => 'GRN-'.now()->format('Y').'-0002',
            'type' => GrnType::RECEIPT,
            'received_at' => now()->subDays(8)->toDateString(),
            'notes' => 'All 10 racks received intact.',
            'is_posted' => true,
        ]);
        $grn2->items()->create([
            'po_item_id' => $po2Item->id,
            'qty_intact' => 10,
            'qty_damaged' => 0,
        ]);

        $approvedInvoice = VendorInvoice::create([
            'organization_id' => $acme->id,
            'purchase_order_id' => $po2->id,
            'vendor_id' => $vendors[1]->id,
            'invoice_number' => 'INV-BEACON-204',
            'total' => 4300.00,
            'status' => InvoiceStatus::APPROVED_FOR_PAYMENT,
            'match_details' => [[
                'po_item_id' => $po2Item->id,
                'description' => $po2Item->description,
                'po_qty' => 10,
                'grn_accepted_qty' => 10,
                'grn_damaged_qty' => 0,
                'prior_billed_qty' => 0,
                'invoice_qty' => 10,
                'po_unit_price' => '430.00',
                'invoice_unit_price' => '430.00',
                'passed' => true,
                'issues' => [],
            ]],
        ]);
        $approvedInvoice->items()->create([
            'po_item_id' => $po2Item->id,
            'quantity' => 10,
            'unit_price' => 430.00,
            'line_total' => 4300.00,
        ]);

        AuditService::record($admin, 'organization.seeded', $acme, null, ['name' => $acme->name], $acme->id);

        // ====================================================================
        // ORGANIZATION 2: Globex Aerospace Corp (Multi-Tenancy Verification)
        // ====================================================================
        $globex = Organization::create([
            'name' => 'Globex Aerospace Corp',
            'slug' => 'globex-aerospace',
            'timezone' => 'UTC',
            'fiscal_quarter_start_month' => 1,
            'matching_tolerance' => 1.50,
            'contact_email' => 'ops@globex.test',
            'address' => '900 Orbital Way, Huntsville, AL 35805',
        ]);

        $globexDept = Department::create([
            'organization_id' => $globex->id,
            'name' => 'Avionics',
            'code' => 'AVX',
            'quarterly_budget' => 90000.00,
            'approval_threshold' => 4000.00,
        ]);

        User::create([
            'organization_id' => $globex->id,
            'department_id' => $globexDept->id,
            'name' => 'Arthur Pendelton',
            'email' => 'admin@globex.test',
            'password' => $demoPassword,
            'role' => UserRole::ORG_ADMIN,
            'is_active' => true,
        ]);

        $globexEmp = User::create([
            'organization_id' => $globex->id,
            'department_id' => $globexDept->id,
            'name' => 'Nina Kapoor',
            'email' => 'employee@globex.test',
            'password' => $demoPassword,
            'role' => UserRole::EMPLOYEE,
            'is_active' => true,
        ]);

        $globexPr = PurchaseRequisition::create([
            'organization_id' => $globex->id,
            'department_id' => $globexDept->id,
            'requester_id' => $globexEmp->id,
            'number' => 'PR-'.now()->format('Y').'-0001',
            'title' => 'Avionics Harness Testing Rig',
            'justification' => 'Isolated tenant sample requisition for Globex.',
            'status' => PrStatus::DRAFT,
            'total' => 2500.00,
            'fiscal_year' => $globex->currentFiscalQuarter()['year'],
            'fiscal_quarter' => $globex->currentFiscalQuarter()['quarter'],
        ]);
        $globexPr->items()->create([
            'description' => 'MIL-STD Continuity Analyzer',
            'quantity' => 1,
            'est_unit_price' => 2500.00,
            'line_total' => 2500.00,
        ]);
    }
}
