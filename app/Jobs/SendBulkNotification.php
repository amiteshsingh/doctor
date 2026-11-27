<?php

namespace App\Jobs;

use App\Services\FirebaseNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

class SendBulkNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 600;
    public int $tries   = 1;

    public function __construct(
        private array  $tokens,
        private string $title,
        private string $message,
        private array  $data,
        private int    $logId
    ) {}

    public function handle(): void
    {
        $result = FirebaseNotification::sendBulk($this->tokens, $this->title, $this->message, $this->data);

        DB::table('notification_logs')->where('id', $this->logId)->update([
            'sent_count'   => $result['sent'],
            'failed_count' => $result['failed'],
            'updated_at'   => now(),
        ]);
    }
}
