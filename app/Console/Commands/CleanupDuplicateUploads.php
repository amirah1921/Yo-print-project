<?php

namespace App\Console\Commands;

use App\Models\Upload; // **<-- IMPORTANT: Replace 'Upload' with your actual Model name**
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class CleanupDuplicateUploads extends Command
{
    protected $signature = 'uploads:cleanup-duplicates';
    protected $description = 'Remove duplicate uploaded files in storage/app/uploads and database';

    public function handle()
    {
        $disk = Storage::disk('local');
        $directory = 'uploads';

        if (!$disk->exists($directory)) {
            $this->warn("Uploads directory not found.");
            return 0;
        }

        // 1. Get all file records from the database
        // **<-- IMPORTANT: Adjust the query to match your cleanup logic**
        $csvRecords = Upload::where('file_name', 'like', '%.csv')->get(); 

        $deletedCount = 0;

        foreach ($csvRecords as $record) {
            $filePath = $directory . '/' . $record->file_name;

            // 2. Delete the physical file
            if ($disk->exists($filePath)) {
                $disk->delete($filePath);
                $this->info("Deleted file: " . $record->file_name);
            } else {
                $this->warn("File not found in storage: " . $record->file_name);
            }

            // 3. Delete the database record
            $record->delete(); 
            $this->info("Deleted DB record for: " . $record->file_name);
            $deletedCount++;
        }

        $this->info("Total CSV records (file and DB) deleted: {$deletedCount}");

        return 0;
    }
}