<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Queue\SerializesModels;

class FileUploaded implements ShouldBroadcast
{
    use SerializesModels;

    public $filename;

    public function __construct($filename)
    {
        $this->filename = $filename;
    }

    public function broadcastOn()
    {
        return new Channel('uploads');
    }

    public function broadcastAs()
    {
        return 'file.uploaded';
    }
}