<?php

namespace App\Services\Mcp;

use App\Models\ChartOfAccount;
use App\Models\LedgerEntry;
use App\Models\Party;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\Purchase;
use App\Models\RepairOrder;
use App\Models\Sale;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Payments MCP tools: list payments/unpaid invoices and safely create validated
 * customer/vendor/direct payments with double-entry ledger & FIFO invoice allocations.
 */
class McpPaymentTools
{
    public function __construct(protected McpSupport $support)
    {
    }

    /**
     * List recent payments and optionally a party's unpaid invoices/repairs ready for allocation.
     *
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    public function handleGetPayments(array $args, User $user): array
    {
        $validated = $this->support->validateArgs($args, [
            'party_id' => 'nullable|integer|exists:parties,id',
            'party_name' => 'nullable|string|max:120',
            'payment_type' => 'nullable|in:all,received,paid',
            'from_date' => 'nullable|date',
            'to_date' => 'nullable|date',
            'include_pending_invoices' => 'nullable|boolean',
            'limit' => 'nullable|integer|min:1|max:50',
        ]);

        $limit = (int) ($validated['limit'] ?? 20);
        $party = null;
        if (!empty($validated['party_id']) || !empty($validated['party_name'])) {
            $party = $this->support->resolveParty($validated, ['customer', 'vendor', 'both', 'cargo'], 'party_name');
        }

        $query = Payment::with(['party', 'account', 'warehouse', 'allocations']);
        if ($user->warehouse_id) {
            $query->where('warehouse_id', $user->warehouse_id);
        }
        if ($party) {
            $query->where('party_id', $party->id);
        }
        if (!empty($validated['payment_type']) && $validated['payment_type'] !== 'all') {
            $query->where('payment_type', $validated['payment_type']);
        }
        if (!empty($validated['from_date'])) {
            $query->whereDate('date', '>=', $validated['from_date']);
        }
        if (!empty($validated['to_date'])) {
            $query->whereDate('date', '<=', $validated['to_date']);
        }

        $payments = $query->orderByDesc('date')->orderByDesc('id')->limit($limit)->get()->map(fn (Payment $p) => [
            'id' => $p->id,
            'date' => Carbon::parse($p->date)->toDateString(),
            'payment_type' => $p->payment_type,
            'is_direct_payment' => (bool) $p->is_direct_payment,
            'party_id' => $p->party_id,
            'party_name' => $p->party?->name ?? 'Direct Account Entry',
            'account_id' => $p->from_account_id,
            'account_name' => $p->account?->name,
            'warehouse_name' => $p->warehouse?->name,
            'amount' => (float) $p->amount,
            'allocations_count' => $p->allocations->count(),
            'note' => $p->note,
        ])->values();

        $pendingInvoices = null;
        if ($party && ($validated['include_pending_invoices'] ?? true)) {
            $type = $party->type === 'customer' ? 'received' : 'paid';
            if (!empty($validated['payment_type']) && in_array($validated['payment_type'], ['received', 'paid'], true)) {
                $type = $validated['payment_type'];
            }
            $pendingInvoices = $this->collectPendingInvoices($party->id, $type)->map(fn ($item) => [
                'type' => $item['type'],
                'id' => $item['model']->id,
                'reference' => $item['reference'],
                'date' => $item['sort_date'],
                'due_amount' => round($item['due'], 2),
            ])->values();
        }

        return [
            'currency' => $this->support->currency(),
            'count' => $payments->count(),
            'payments' => $payments,
            'party_summary' => $party ? [
                'id' => $party->id,
                'name' => $party->name,
                'type' => $party->type,
                'current_balance' => round((float) $party->getCurrentBalance(), 2),
                'pending_invoices' => $pendingInvoices,
            ] : null,
        ];
    }

    /**
     * Create a validated Party or Direct Account Payment with double-entry ledger,
     * FIFO or explicit invoice allocations, preview confirmation, and detailed operation report.
     *
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    public function handleCreatePayment(array $args, User $user): array
    {
        $isDirect = (bool) ($args['is_direct_payment'] ?? false);

        $validated = $this->support->validateArgs($args, [
            'is_direct_payment' => 'nullable|boolean',
            'party_id' => 'nullable|integer|exists:parties,id',
            'party_name' => 'nullable|string|max:255',
            'from_account_id' => 'nullable|integer|exists:chart_of_accounts,id',
            'from_account_name' => 'nullable|string|max:255',
            'warehouse_id' => 'nullable|integer|exists:warehouses,id',
            'salesman_id' => 'nullable|integer|exists:salesmen,id',
            'payment_type' => 'required|in:received,paid',
            'amount' => 'required|numeric|min:0.01',
            'date' => 'nullable|date|after_or_equal:2020-01-01|before_or_equal:today',
            'note' => 'nullable|string|max:500',
            'auto_allocate_fifo' => 'nullable|boolean',
            'confirm' => 'nullable|boolean',
            'allocations' => 'nullable|array',
            'allocations.*.type' => 'required_with:allocations|in:sale,purchase,repair',
            'allocations.*.id' => 'required_with:allocations|integer|min:1',
            'allocations.*.amount' => 'required_with:allocations|numeric|min:0.01',
        ], [
            'date.before_or_equal' => 'Payment date cannot be in the future.',
            'date.after_or_equal' => 'Payment date must be on or after 2020-01-01.',
        ]);

        $paymentType = $validated['payment_type'];
        $amount = round((float) $validated['amount'], 2);
        $date = !empty($validated['date']) ? Carbon::parse($validated['date'])->toDateString() : now()->toDateString();
        $warehouseId = $this->support->resolveWarehouseId(isset($validated['warehouse_id']) ? (int) $validated['warehouse_id'] : null, $user);
        $warehouseName = Warehouse::find($warehouseId)?->name ?? "#{$warehouseId}";
        $account = $this->support->resolveCashAccount($args);
        $autoFifo = array_key_exists('auto_allocate_fifo', $validated) ? (bool) $validated['auto_allocate_fifo'] : true;
        $confirm = (bool) ($validated['confirm'] ?? false);

        $party = null;
        if (!$isDirect) {
            $party = $this->support->resolveParty($args, ['customer', 'vendor', 'both', 'cargo'], 'party_name');
        } elseif (!empty($args['allocations'])) {
            throw new \InvalidArgumentException('Direct payments cannot allocate to party invoices.');
        }

        // Validate explicit allocations if provided
        $manualAllocations = $validated['allocations'] ?? [];
        if (!empty($manualAllocations)) {
            $this->validateExplicitAllocations($manualAllocations, $party, $paymentType, $amount);
        }

        // Compute before/after snapshots and projected FIFO allocations
        $accountBalanceBefore = round((float) $account->getBalance(), 2);
        $accountBalanceAfter = round($accountBalanceBefore + ($paymentType === 'received' ? $amount : -$amount), 2);

        $partyBalanceBefore = $party ? round((float) $party->getCurrentBalance(), 2) : null;
        $partyBalanceAfter = $party
            ? round($partyBalanceBefore + ($paymentType === 'received' ? -$amount : $amount), 2)
            : null;

        $allocationPreview = $party
            ? $this->previewAllocations($party->id, $paymentType, $amount, $manualAllocations, $autoFifo)
            : [];

        $cur = $this->support->currency();
        $targetLabel = $isDirect ? 'Direct Account Payment' : "{$party->name} ({$party->type})";

        if (!$confirm) {
            return $this->support->previewResponse(
                'create_payment',
                "Record {$paymentType} payment of {$cur} {$amount} via '{$account->name}' for {$targetLabel} on {$date}",
                [
                    'is_direct_payment' => $isDirect,
                    'payment_type' => $paymentType,
                    'amount' => $amount,
                    'date' => $date,
                    'warehouse' => ['id' => $warehouseId, 'name' => $warehouseName],
                    'account' => [
                        'id' => $account->id,
                        'name' => $account->name,
                        'balance_before' => $accountBalanceBefore,
                        'projected_balance_after' => $accountBalanceAfter,
                    ],
                    'party' => $party ? [
                        'id' => $party->id,
                        'name' => $party->name,
                        'type' => $party->type,
                        'balance_before' => $partyBalanceBefore,
                        'projected_balance_after' => $partyBalanceAfter,
                    ] : null,
                    'projected_invoice_allocations' => $allocationPreview,
                    'note' => $validated['note'] ?? null,
                ]
            );
        }

        $created = DB::transaction(function () use (
            $isDirect, $party, $warehouseId, $user, $account, $amount, $paymentType, $date, $validated, $manualAllocations, $autoFifo
        ) {
            $note = trim((string) ($validated['note'] ?? ''));
            $storedNote = $note !== '' ? "{$note} [Created via MCP]" : 'Created via MCP';

            $payment = Payment::create([
                'party_id' => $isDirect ? null : $party->id,
                'is_direct_payment' => $isDirect,
                'warehouse_id' => $warehouseId,
                'salesman_id' => $validated['salesman_id'] ?? $party?->salesman_id ?? null,
                'from_account_id' => $account->id,
                'amount' => $amount,
                'payment_type' => $paymentType,
                'date' => $date,
                'note' => $storedNote,
            ]);

            $ledgerDescriptions = $this->postPaymentLedgers($payment, $account, $party, $warehouseId);
            $appliedAllocations = [];
            if (!$isDirect && $party) {
                $appliedAllocations = $this->applyPaymentAllocations($payment, $manualAllocations, $autoFifo);
            }

            return [
                'payment' => $payment,
                'ledgers' => $ledgerDescriptions,
                'allocations' => $appliedAllocations,
            ];
        });

        /** @var Payment $payment */
        $payment = $created['payment'];
        $actualAccountAfter = round((float) $account->fresh()->getBalance(), 2);
        $actualPartyAfter = $party ? round((float) $party->fresh()->getCurrentBalance(), 2) : null;

        $this->support->recordDomainActivity($user, 'Created Payment (MCP)', 'Payments', $payment->id, null, [
            'payment' => $payment->toArray(),
            'allocations' => $created['allocations'],
            'account_balance_before' => $accountBalanceBefore,
            'account_balance_after' => $actualAccountAfter,
            'party_balance_before' => $partyBalanceBefore,
            'party_balance_after' => $actualPartyAfter,
        ]);

        $whatDone = [
            "Created Payment #{$payment->id} ({$paymentType}) for {$cur} {$amount} on {$date} in '{$warehouseName}'",
            "Updated Cash/Bank account '{$account->name}': {$cur} {$accountBalanceBefore} -> {$cur} {$actualAccountAfter}",
        ];
        if ($party) {
            $whatDone[] = "Updated Party '{$party->name}' ledger balance: {$cur} {$partyBalanceBefore} -> {$cur} {$actualPartyAfter}";
        }
        foreach ($created['ledgers'] as $l) {
            $whatDone[] = $l;
        }
        foreach ($created['allocations'] as $alloc) {
            $whatDone[] = "Allocated {$cur} {$alloc['allocated_amount']} to {$alloc['reference']} (Due remaining: {$cur} {$alloc['remaining_due_after']})";
        }
        if ($party && empty($created['allocations'])) {
            $whatDone[] = 'No unpaid invoices existed to allocate; full amount sits on party account ledger.';
        }
        $whatDone[] = 'Recorded audit trail in Payments module.';

        return $this->support->committedResponse(
            "Payment #{$payment->id} ({$paymentType}) of {$cur} {$amount} recorded successfully.",
            $whatDone,
            [
                'payment_id' => $payment->id,
                'payment_type' => $payment->payment_type,
                'amount' => (float) $payment->amount,
                'date' => $date,
                'account' => [
                    'id' => $account->id,
                    'name' => $account->name,
                    'balance_before' => $accountBalanceBefore,
                    'balance_after' => $actualAccountAfter,
                ],
                'party' => $party ? [
                    'id' => $party->id,
                    'name' => $party->name,
                    'balance_before' => $partyBalanceBefore,
                    'balance_after' => $actualPartyAfter,
                ] : null,
                'allocations' => $created['allocations'],
                'view_url' => route('payments.show', $payment),
            ]
        );
    }

    protected function postPaymentLedgers(Payment $payment, ChartOfAccount $account, ?Party $party, int $warehouseId): array
    {
        $cur = $this->support->currency();
        $amount = (float) $payment->amount;
        $logs = [];

        if ($payment->is_direct_payment) {
            if ($payment->payment_type === 'received') {
                $balancingAcc = ChartOfAccount::firstOrCreate(
                    ['name' => 'Direct Payments / Other Receipts'],
                    ['type' => 'Income', 'status' => true]
                );

                LedgerEntry::create([
                    'account_id' => $account->id,
                    'party_id' => null,
                    'warehouse_id' => $warehouseId,
                    'debit' => $amount,
                    'credit' => 0,
                    'date' => $payment->date,
                    'reference_type' => 'payment',
                    'reference_id' => $payment->id,
                    'note' => $payment->note ?: 'Direct Payment Received into Account',
                ]);
                LedgerEntry::create([
                    'account_id' => $balancingAcc->id,
                    'party_id' => null,
                    'warehouse_id' => $warehouseId,
                    'debit' => 0,
                    'credit' => $amount,
                    'date' => $payment->date,
                    'reference_type' => 'payment',
                    'reference_id' => $payment->id,
                    'note' => $payment->note ?: 'Direct Payment Received',
                ]);
                $logs[] = "Posted double-entry ledger: Debit {$account->name} {$cur} {$amount} | Credit {$balancingAcc->name} {$cur} {$amount}";
            } else {
                $balancingAcc = ChartOfAccount::where('name', 'Operating Expenses')->first()
                    ?: ChartOfAccount::firstOrCreate(
                        ['name' => 'Direct Payments / Expenses'],
                        ['type' => 'Expense', 'status' => true]
                    );

                LedgerEntry::create([
                    'account_id' => $balancingAcc->id,
                    'party_id' => null,
                    'warehouse_id' => $warehouseId,
                    'debit' => $amount,
                    'credit' => 0,
                    'date' => $payment->date,
                    'reference_type' => 'payment',
                    'reference_id' => $payment->id,
                    'note' => $payment->note ?: 'Direct Payment Paid from Account',
                ]);
                LedgerEntry::create([
                    'account_id' => $account->id,
                    'party_id' => null,
                    'warehouse_id' => $warehouseId,
                    'debit' => 0,
                    'credit' => $amount,
                    'date' => $payment->date,
                    'reference_type' => 'payment',
                    'reference_id' => $payment->id,
                    'note' => $payment->note ?: 'Direct Payment Paid',
                ]);
                $logs[] = "Posted double-entry ledger: Debit {$balancingAcc->name} {$cur} {$amount} | Credit {$account->name} {$cur} {$amount}";
            }
            return $logs;
        }

        $receivableAcc = ChartOfAccount::firstOrCreate(
            ['name' => 'Accounts Receivable'],
            ['type' => 'Asset', 'opening_balance' => 0, 'balance_type' => 'debit', 'status' => true]
        );
        $payableAcc = ChartOfAccount::firstOrCreate(
            ['name' => 'Accounts Payable'],
            ['type' => 'Liability', 'opening_balance' => 0, 'balance_type' => 'credit', 'status' => true]
        );

        $partyAccount = ($party->type === 'customer') ? $receivableAcc : $payableAcc;

        if ($payment->payment_type === 'received') {
            LedgerEntry::create([
                'account_id' => $account->id,
                'party_id' => null,
                'warehouse_id' => $warehouseId,
                'debit' => $amount,
                'credit' => 0,
                'date' => $payment->date,
                'reference_type' => 'payment',
                'reference_id' => $payment->id,
                'note' => $payment->note ?: 'Payment Received',
            ]);
            LedgerEntry::create([
                'account_id' => $partyAccount->id,
                'party_id' => $party->id,
                'warehouse_id' => $warehouseId,
                'debit' => 0,
                'credit' => $amount,
                'date' => $payment->date,
                'reference_type' => 'payment',
                'reference_id' => $payment->id,
                'note' => $payment->note ?: 'Payment Received from Party',
            ]);
            $logs[] = "Posted double-entry ledger: Debit {$account->name} {$cur} {$amount} | Credit {$partyAccount->name} ({$party->name}) {$cur} {$amount}";
        } else {
            LedgerEntry::create([
                'account_id' => $partyAccount->id,
                'party_id' => $party->id,
                'warehouse_id' => $warehouseId,
                'debit' => $amount,
                'credit' => 0,
                'date' => $payment->date,
                'reference_type' => 'payment',
                'reference_id' => $payment->id,
                'note' => $payment->note ?: 'Payment Paid to Party',
            ]);
            LedgerEntry::create([
                'account_id' => $account->id,
                'party_id' => null,
                'warehouse_id' => $warehouseId,
                'debit' => 0,
                'credit' => $amount,
                'date' => $payment->date,
                'reference_type' => 'payment',
                'reference_id' => $payment->id,
                'note' => $payment->note ?: 'Payment Paid',
            ]);
            $logs[] = "Posted double-entry ledger: Debit {$partyAccount->name} ({$party->name}) {$cur} {$amount} | Credit {$account->name} {$cur} {$amount}";
        }

        return $logs;
    }

    /**
     * @param  array<int, array<string, mixed>>  $allocations
     */
    protected function validateExplicitAllocations(array $allocations, Party $party, string $paymentType, float $paymentAmount): void
    {
        $sum = 0.0;
        foreach ($allocations as $alloc) {
            $type = $alloc['type'];
            $id = (int) $alloc['id'];
            $amt = (float) $alloc['amount'];
            $sum += $amt;

            if ($paymentType === 'received' && !in_array($type, ['sale', 'repair'], true)) {
                throw new \InvalidArgumentException("Allocation type '{$type}' is invalid for received payments (allowed: sale, repair).");
            }
            if ($paymentType === 'paid' && $type !== 'purchase') {
                throw new \InvalidArgumentException("Allocation type '{$type}' is invalid for paid payments (allowed: purchase).");
            }

            if ($type === 'sale') {
                $sale = Sale::where('id', $id)->where('party_id', $party->id)->first();
                if (!$sale) {
                    throw new \InvalidArgumentException("Sale #{$id} not found for party {$party->name}.");
                }
                $due = max(0, ((float) $sale->total_amount - (float) $sale->discount_amount) - (float) $sale->paid_amount);
                if ($amt > $due + 0.01) {
                    throw new \InvalidArgumentException("Allocation {$amt} exceeds due {$due} on Sale #{$id}.");
                }
            } elseif ($type === 'repair') {
                $repair = RepairOrder::where('id', $id)->where('party_id', $party->id)->first();
                if (!$repair) {
                    throw new \InvalidArgumentException("RepairOrder #{$id} not found for party {$party->name}.");
                }
                if ($amt > (float) $repair->balance_amount + 0.01) {
                    throw new \InvalidArgumentException("Allocation {$amt} exceeds due {$repair->balance_amount} on Repair {$repair->order_no}.");
                }
            } elseif ($type === 'purchase') {
                $purchase = Purchase::where('id', $id)->where('party_id', $party->id)->first();
                if (!$purchase) {
                    throw new \InvalidArgumentException("Purchase #{$id} not found for party {$party->name}.");
                }
                $due = max(0, ((float) $purchase->total_amount - (float) $purchase->discount_amount) - (float) $purchase->paid_amount);
                if ($amt > $due + 0.01) {
                    throw new \InvalidArgumentException("Allocation {$amt} exceeds due {$due} on Purchase #{$id}.");
                }
            }
        }

        if ($sum > $paymentAmount + 0.01) {
            throw new \InvalidArgumentException("Total explicit allocations ({$sum}) cannot exceed payment amount ({$paymentAmount}).");
        }
    }

    /**
     * @return Collection<int, array{type: string, reference: string, sort_date: string, due: float, model: mixed}>
     */
    protected function collectPendingInvoices(int $partyId, string $paymentType, bool $lock = false): Collection
    {
        $combined = collect();

        if ($paymentType === 'received') {
            $repairQuery = RepairOrder::where('party_id', $partyId)
                ->where('balance_amount', '>', 0)
                ->orderBy('received_date', 'asc')
                ->orderBy('id', 'asc');
            if ($lock) {
                $repairQuery->lockForUpdate();
            }
            foreach ($repairQuery->get() as $r) {
                $combined->push([
                    'type' => 'repair',
                    'reference' => $r->order_no ?? "REP-{$r->id}",
                    'sort_date' => $r->received_date ? $r->received_date->toDateTimeString() : $r->created_at->toDateTimeString(),
                    'due' => (float) $r->balance_amount,
                    'model' => $r,
                ]);
            }

            $saleQuery = Sale::where('party_id', $partyId)
                ->whereRaw('paid_amount < (total_amount - discount_amount)')
                ->orderBy('date', 'asc')
                ->orderBy('id', 'asc');
            if ($lock) {
                $saleQuery->lockForUpdate();
            }
            foreach ($saleQuery->get() as $s) {
                $due = max(0, ((float) $s->total_amount - (float) $s->discount_amount) - (float) $s->paid_amount);
                if ($due <= 0) {
                    continue;
                }
                $combined->push([
                    'type' => 'sale',
                    'reference' => 'INV-' . str_pad((string) $s->id, 5, '0', STR_PAD_LEFT),
                    'sort_date' => $s->date ? $s->date . ' 00:00:00' : $s->created_at->toDateTimeString(),
                    'due' => $due,
                    'model' => $s,
                ]);
            }

            return $combined->sortBy('sort_date')->values();
        }

        $purchaseQuery = Purchase::where('party_id', $partyId)
            ->whereRaw('paid_amount < (total_amount - discount_amount)')
            ->orderBy('date', 'asc')
            ->orderBy('id', 'asc');
        if ($lock) {
            $purchaseQuery->lockForUpdate();
        }
        foreach ($purchaseQuery->get() as $p) {
            $due = max(0, ((float) $p->total_amount - (float) $p->discount_amount) - (float) $p->paid_amount);
            if ($due <= 0) {
                continue;
            }
            $combined->push([
                'type' => 'purchase',
                'reference' => 'BILL-' . str_pad((string) $p->id, 5, '0', STR_PAD_LEFT),
                'sort_date' => $p->date ? $p->date . ' 00:00:00' : $p->created_at->toDateTimeString(),
                'due' => $due,
                'model' => $p,
            ]);
        }

        return $combined->values();
    }

    /**
     * @param  array<int, array<string, mixed>>  $manualAllocations
     * @return array<int, array<string, mixed>>
     */
    protected function previewAllocations(int $partyId, string $paymentType, float $amount, array $manualAllocations, bool $autoFifo): array
    {
        $unallocated = $amount;
        $preview = [];
        $usedKeys = [];

        foreach ($manualAllocations as $alloc) {
            $amt = min((float) $alloc['amount'], $unallocated);
            if ($amt <= 0) {
                continue;
            }
            $key = $alloc['type'] . ':' . $alloc['id'];
            $usedKeys[$key] = ($usedKeys[$key] ?? 0) + $amt;
            $preview[] = [
                'mode' => 'manual',
                'type' => $alloc['type'],
                'id' => (int) $alloc['id'],
                'will_allocate' => round($amt, 2),
            ];
            $unallocated = round($unallocated - $amt, 2);
        }

        if ($autoFifo && $unallocated > 0) {
            foreach ($this->collectPendingInvoices($partyId, $paymentType) as $item) {
                if ($unallocated <= 0) {
                    break;
                }
                $key = $item['type'] . ':' . $item['model']->id;
                $remainingDue = max(0, $item['due'] - ($usedKeys[$key] ?? 0));
                if ($remainingDue <= 0) {
                    continue;
                }
                $alloc = round(min($unallocated, $remainingDue), 2);
                $preview[] = [
                    'mode' => 'fifo',
                    'type' => $item['type'],
                    'id' => $item['model']->id,
                    'reference' => $item['reference'],
                    'due_before' => round($remainingDue, 2),
                    'will_allocate' => $alloc,
                    'due_after' => round(max(0, $remainingDue - $alloc), 2),
                ];
                $unallocated = round($unallocated - $alloc, 2);
            }
        }

        return $preview;
    }

    /**
     * @param  array<int, array<string, mixed>>  $manualAllocations
     * @return array<int, array<string, mixed>>
     */
    protected function applyPaymentAllocations(Payment $payment, array $manualAllocations, bool $autoFifo): array
    {
        $unallocated = (float) $payment->amount;
        $applied = [];

        foreach ($manualAllocations as $alloc) {
            if ($unallocated <= 0) {
                break;
            }
            $amtToApply = min((float) $alloc['amount'], $unallocated);
            $res = $this->allocateToRecord($payment, $alloc['type'], (int) $alloc['id'], $amtToApply);
            if ($res) {
                $applied[] = $res;
                $unallocated = round($unallocated - $res['allocated_amount'], 2);
            }
        }

        if ($autoFifo && $unallocated > 0) {
            foreach ($this->collectPendingInvoices((int) $payment->party_id, $payment->payment_type, true) as $item) {
                if ($unallocated <= 0) {
                    break;
                }
                $allocAmt = round(min($unallocated, $item['due']), 2);
                if ($allocAmt <= 0) {
                    continue;
                }
                $res = $this->allocateToRecord($payment, $item['type'], $item['model']->id, $allocAmt);
                if ($res) {
                    $applied[] = $res;
                    $unallocated = round($unallocated - $res['allocated_amount'], 2);
                }
            }
        }

        return $applied;
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function allocateToRecord(Payment $payment, string $type, int $targetId, float $amountToApply): ?array
    {
        if ($type === 'repair') {
            $repair = RepairOrder::where('id', $targetId)->where('party_id', $payment->party_id)->lockForUpdate()->first();
            if (!$repair || (float) $repair->balance_amount <= 0) {
                return null;
            }
            $actual = round(min($amountToApply, (float) $repair->balance_amount), 2);
            $repair->advance_amount = round((float) $repair->advance_amount + $actual, 2);
            $repair->balance_amount = round(max(0, (float) $repair->total_amount - (float) $repair->advance_amount), 2);
            $repair->save();

            PaymentAllocation::create([
                'payment_id' => $payment->id,
                'allocatable_type' => RepairOrder::class,
                'allocatable_id' => $repair->id,
                'amount' => $actual,
            ]);

            return [
                'type' => 'repair',
                'id' => $repair->id,
                'reference' => $repair->order_no ?? "REP-{$repair->id}",
                'allocated_amount' => $actual,
                'remaining_due_after' => (float) $repair->balance_amount,
            ];
        }

        if ($type === 'sale') {
            $sale = Sale::where('id', $targetId)->where('party_id', $payment->party_id)->lockForUpdate()->first();
            if (!$sale) {
                return null;
            }
            $due = max(0, ((float) $sale->total_amount - (float) $sale->discount_amount) - (float) $sale->paid_amount);
            if ($due <= 0) {
                return null;
            }
            $actual = round(min($amountToApply, $due), 2);
            $sale->paid_amount = round((float) $sale->paid_amount + $actual, 2);
            $sale->save();

            PaymentAllocation::create([
                'payment_id' => $payment->id,
                'allocatable_type' => Sale::class,
                'allocatable_id' => $sale->id,
                'amount' => $actual,
            ]);

            return [
                'type' => 'sale',
                'id' => $sale->id,
                'reference' => 'INV-' . str_pad((string) $sale->id, 5, '0', STR_PAD_LEFT),
                'allocated_amount' => $actual,
                'remaining_due_after' => round(max(0, $due - $actual), 2),
            ];
        }

        if ($type === 'purchase') {
            $purchase = Purchase::where('id', $targetId)->where('party_id', $payment->party_id)->lockForUpdate()->first();
            if (!$purchase) {
                return null;
            }
            $due = max(0, ((float) $purchase->total_amount - (float) $purchase->discount_amount) - (float) $purchase->paid_amount);
            if ($due <= 0) {
                return null;
            }
            $actual = round(min($amountToApply, $due), 2);
            $purchase->paid_amount = round((float) $purchase->paid_amount + $actual, 2);
            $purchase->save();

            PaymentAllocation::create([
                'payment_id' => $payment->id,
                'allocatable_type' => Purchase::class,
                'allocatable_id' => $purchase->id,
                'amount' => $actual,
            ]);

            return [
                'type' => 'purchase',
                'id' => $purchase->id,
                'reference' => 'BILL-' . str_pad((string) $purchase->id, 5, '0', STR_PAD_LEFT),
                'allocated_amount' => $actual,
                'remaining_due_after' => round(max(0, $due - $actual), 2),
            ];
        }

        return null;
    }
}
