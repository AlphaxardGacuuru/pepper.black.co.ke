<?php

namespace App\Jobs;

use App\Http\Services\TemporaryUploadService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class DeleteStaleTemporaryUploadsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public function __construct() {}

    /**
     * Delete temporary uploads older than one day.
     */
    public function handle(TemporaryUploadService $temporaryUploadService): void
    {
        $temporaryUploadService->purgeStale();
    }
}
