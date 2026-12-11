<?php

namespace App\Console\Commands;

use App\Fine;
use App\FineStatus;
use Illuminate\Console\Command;

class SyncFineStatuses extends Command
{
    protected $signature = 'sync:fine-statuses';

    protected $description = 'Sync existing fines with fine statuses';

    public function handle(): void
    {
        $latestFineIds = Fine::query()
            ->selectRaw('MAX(id)')
            ->groupBy('student_matricNum');

        $latestFines = Fine::query()
            ->select('id', 'student_matricNum')
            ->whereIn('id', $latestFineIds)
            ->lazyById();

        foreach ($latestFines as $fine) {
            FineStatus::syncForStudent($fine->student_matricNum);
        }

        $this->info('Fine statuses synced successfully.');
    }
}
