<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Modules\Pos\Models\Sale;
use App\Modules\Pos\Models\Payment;
use App\Models\CashStore;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class SyncCashStoreWithSales extends Command
{
    protected $signature = 'cash-store:sync-sales';
    protected $description = 'Sync existing sales with cash store balances';

    public function handle()
    {
        $this->info('Syncing sales with cash store...');

        // Use first admin user or system user
        $systemUser = User::first();
        if (!$systemUser) {
            $this->error('No users found. Please create a user first.');
            return 1;
        }

        // Temporarily set auth user for the sync
        Auth::login($systemUser);

        $cashStore = CashStore::getInstance();
        $sales = Sale::whereNull('voided_at')
            ->with('payments')
            ->get();

        $processed = 0;
        $skipped = 0;

        DB::beginTransaction();
        try {
            foreach ($sales as $sale) {
                foreach ($sale->payments as $payment) {
                    if ($payment->status !== 'paid') {
                        continue;
                    }

                    // Check if already synced
                    $exists = \App\Models\CashStoreHistory::where('reference_type', Sale::class)
                        ->where('reference_id', $sale->id)
                        ->where('type', 'add')
                        ->where('amount', $payment->amount)
                        ->exists();

                    if ($exists) {
                        $skipped++;
                        continue;
                    }

                    // Map payment method to cash store method
                    $storeMethod = match ($payment->method) {
                        'cash' => 'store_cash',
                        'card' => 'bank',
                        'mfs' => 'mfs',
                        default => null,
                    };

                    if ($storeMethod) {
                        $cashStore->addBalance(
                            $storeMethod,
                            $payment->amount,
                            "Sale: {$sale->invoice_no} (Synced)",
                            Sale::class,
                            $sale->id,
                            $systemUser->id
                        );
                        $processed++;
                    }
                }
            }

            DB::commit();
            $this->info("Successfully synced {$processed} payments. Skipped {$skipped} already synced.");
        } catch (\Exception $e) {
            DB::rollBack();
            $this->error('Error syncing: ' . $e->getMessage());
            return 1;
        }

        return 0;
    }
}










