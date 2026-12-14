<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class PurgeSoftDeletes extends BaseCommand
{
    protected $group       = 'Maintenance';
    protected $name        = 'maintenance:purge-deleted';
    protected $description = 'Hard delete records that have been soft deleted for more than a specified number of days (default 30).';
    protected $usage       = 'maintenance:purge-deleted [days] [--days number]';
    protected $arguments   = [
        'days' => 'Days a record must have been soft deleted before it is purged. Optional, default 30. Can also be passed as --days=number',
    ];

    public function run(array $params)
    {
        // List all model classes that use soft deletes.
        $models = [
            \App\Models\UserModel::class,
            \App\Models\AturanModel::class,
            \App\Models\DiagnosisModel::class,
            \App\Models\FaqModel::class,
            \App\Models\GejalaModel::class,
            \App\Models\PenyakitModel::class,
            // Add other soft-deleting models here if needed
        ];

        // Age in days before a soft-deleted row is permanently deleted
        // Precedence: positional argument > CLI option > default of 30
        $ageInDays = isset($params[0]) ? (int) $params[0] : (int) (CLI::getOption('days') ?? 30);
        if ($ageInDays < 0) {
            CLI::error('Invalid number of days. It must be 0 or more.');
            return;
        }
        $totalPurged = 0;

        foreach ($models as $modelClass) {
            if (!class_exists($modelClass)) {
                CLI::error("Model {$modelClass} not found, skipped.");
                continue;
            }

            /** @var \CodeIgniter\Model $model */
            $model = new $modelClass();

            if (!property_exists($model, 'useSoftDeletes') || $model->useSoftDeletes !== true) {
                CLI::write("Model {$modelClass} does not use soft deletes, skipped.");
                continue;
            }

            // Count the rows that will be purged first
            $countPurged = $model->builder()
                                 ->where('deleted_at IS NOT NULL')
                                 ->where('deleted_at <', date('Y-m-d H:i:s', strtotime("-{$ageInDays} days")))
                                 ->countAllResults(false);

            // Run the purge
            $model->purgeDeleted($ageInDays);

            $totalPurged += $countPurged;
            CLI::write("{$countPurged} rows permanently deleted from {$modelClass}.");
        }

        CLI::write("\nPurge finished. Rows permanently deleted: {$totalPurged}");
    }
}
