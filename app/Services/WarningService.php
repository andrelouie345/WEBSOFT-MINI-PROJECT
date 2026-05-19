<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;

class WarningService
{
    public function checkStorageCapacity(): array
    {
        $disk = Storage::disk(config('filesystems.default', 'local'));
        $totalSpace = disk_free_space(storage_path());
        $usedSpace = disk_total_space(storage_path()) - $totalSpace;
        $totalDiskSpace = disk_total_space(storage_path());
        
        if ($totalDiskSpace > 0) {
            $usagePercentage = ($usedSpace / $totalDiskSpace) * 100;
            
            if ($usagePercentage >= 85) {
                return [
                    'warning' => true,
                    'type' => 'critical',
                    'message' => "Storage capacity is at {$usagePercentage}% (≥85%). Please free up space.",
                    'percentage' => $usagePercentage,
                ];
            } elseif ($usagePercentage >= 70) {
                return [
                    'warning' => true,
                    'type' => 'warning',
                    'message' => "Storage capacity is at {$usagePercentage}%. Consider freeing up space soon.",
                    'percentage' => $usagePercentage,
                ];
            }
        }
        
        return ['warning' => false];
    }

    public function getSessionTimeoutWarning(int $sessionLifetime): array
    {
        $sessionExpiresAt = session()->get('last_activity', time()) + $sessionLifetime;
        $timeRemaining = $sessionExpiresAt - time();
        
        if ($timeRemaining <= 300) { // 5 minutes
            return [
                'warning' => true,
                'type' => 'warning',
                'message' => 'Your session will expire in ' . ceil($timeRemaining / 60) . ' minutes.',
                'seconds_remaining' => $timeRemaining,
            ];
        }
        
        return ['warning' => false];
    }
}
