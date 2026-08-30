<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Carbon\Carbon;
use App\Models\User;
use Filament\Actions\Action;
use Illuminate\Console\Command;
use App\Services\NotifiableAlert;
use App\Models\Production\Process;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use Filament\Support\Icons\Heroicon;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Notifications\DatabaseNotification;

final class CheckStuckLots extends Command
{
    protected $signature = 'lots:check-stuck';

    protected $description = 'Check for material stuck beyond process time limits, one notification per receipt';

    public function handle(): void
    {
        $processes = Process::whereNotNull('time_limit')->get();

        if ($processes->isEmpty()) {
            $this->info('No processes have a time limit set.');
            return;
        }

        $admins = User::role('super_admin')->get();

        // Collect ALL overdue stage-hits across ALL processes first, grouped by receipt
        $overdueByReceipt = collect();

        foreach ($processes as $process) {
            $materialTypeIds = $process->from_material_type ?? [];

            if (empty($materialTypeIds)) {
                continue;
            }

            $stuckPerReceipt = DB::table('lot_balances')
                ->join('materials', 'materials.id', '=', 'lot_balances.material_id')
                ->join('lots', 'lots.id', '=', 'lot_balances.lot_id')
                ->join('outsource_job_receipt_items', 'outsource_job_receipt_items.id', '=', 'lots.outsource_job_receipt_item_id')
                ->join('outsource_job_receipts', 'outsource_job_receipts.id', '=', 'outsource_job_receipt_items.outsource_job_receipt_id')
                ->whereIn('materials.material_type_id', $materialTypeIds)
                ->select([
                    'outsource_job_receipts.id as receipt_id',
                    'outsource_job_receipts.reference_number',
                ])
                ->selectRaw('SUM(lot_balances.qty) as balance')
                ->selectRaw('MIN(lot_balances.date) as entered_date')
                ->groupBy('outsource_job_receipts.id', 'outsource_job_receipts.reference_number')
                ->havingRaw('SUM(lot_balances.qty) > 0.001')
                ->get();

            foreach ($stuckPerReceipt as $row) {
                $ageDays = Carbon::parse($row->entered_date)->diffInDays(now());

                if ($ageDays <= $process->time_limit) {
                    continue;
                }

                $overdueByReceipt->push([
                    'receipt_id' => $row->receipt_id,
                    'reference_number' => $row->reference_number,
                    'process_name' => $process->name,
                    'balance' => (float) $row->balance,
                    'age_days' => $ageDays,
                    'time_limit' => $process->time_limit,
                    'overdue_by' => $ageDays - $process->time_limit,
                ]);
            }
        }

        // Group everything by RECEIPT — one notification per receipt covering all stuck stages
        $grouped = $overdueByReceipt->groupBy('receipt_id');

        foreach ($grouped as $receiptId => $hits) {
            $referenceNumber = $hits->first()['reference_number'];
            $lines = $hits->map(function ($hit) {
                return sprintf(
                    '• %s qty waiting %d days for %s (limit: %d) — %d days overdue',
                    number_format($hit['balance'], 2),
                    round($hit['age_days']),
                    $hit['process_name'],
                    $hit['time_limit'],
                    round($hit['overdue_by']),
                );
            })->implode('<br>');

            $worstOverdue = round($hits->max('overdue_by'));

            $notification = Notification::make()
                ->title("Stuck Lot — {$referenceNumber} ({$worstOverdue}d worst overdue)")
                ->body($lines)
                ->danger()
                ->icon(Heroicon::ExclamationTriangle)
                ->actions([
                    Action::make('markAsRead')
                        ->label('Mark as Read')
                        ->button()
                        ->markAsRead(),

                    $this->snoozeAction(),
                ]);

            NotifiableAlert::send(
                notification: $notification,
                recipients: $admins,
            );
        }

        $this->info('Stuck lot check completed. ' . $grouped->count() . ' receipt(s) notified.');
    }

    protected function snoozeAction(): Action
    {
        return Action::make('snooze')
            ->label('Notify again after')
            ->schema([
                TextInput::make('minutes')
                    ->numeric()
                    ->default(60)
                    ->suffix('minutes')
                    ->required(),
            ])
            ->action(function (array $data, DatabaseNotification $notification) {
                $notification->update([
                    'read_at' => now(),
                    'notify_again_after' => (int) $data['minutes'],
                    'next_notify_at' => now()->addMinutes((int) $data['minutes']),
                ]);
            })
            ->button();
    }
}
