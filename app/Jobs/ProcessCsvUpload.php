<?php

namespace App\Jobs;

use App\Models\Upload;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use League\Csv\Reader;
use Exception;

class ProcessCsvUpload implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $upload;
    protected $chunkSize = 500; // Define the batch size for processing

    public function __construct(Upload $upload)
    {
        $this->upload = $upload;
    }

    public function handle()
    {
        $this->upload->update(['status' => 'processing']);

        $path = Storage::path($this->upload->file_path); // Use Storage facade to get path

        try {
            $csv = Reader::createFromPath($path, 'r');
            $csv->setHeaderOffset(0);

            // Get all records as an array and chunk it
            $records = $csv->getRecords();

            $chunkCount = 0;
            // Batch process the records
            foreach (collect($records)->chunk($this->chunkSize) as $chunk) {
                DB::beginTransaction();
                try {
                    foreach ($chunk as $record) {
                        // Laravel's DB connection and Eloquent typically handle UTF-8 conversion/cleaning
                        // if the database and connection are correctly configured for UTF-8.
                        // The custom cleanUtf8 method is removed.
                        
                        $uniqueKey = $record['UNIQUE_KEY'] ?? null;
                        $productTitle = $record['PRODUCT_TITLE'] ?? null;
                        $productDescription = $record['PRODUCT_DESCRIPTION'] ?? null;
                        $style = $record['STYLE#'] ?? null;
                        $color = $record['SANMAR_MAINFRAME_COLOR'] ?? null;
                        $size = $record['SIZE'] ?? null;
                        $colorName = $record['COLOR_NAME'] ?? null;
                        $piecePrice = $record['PIECE_PRICE'] ?? null;

                        DB::table('products')->updateOrInsert(
                            ['unique_key' => $uniqueKey],
                            [
                                'product_title' => $productTitle,
                                'product_description' => $productDescription,
                                'style' => $style,
                                'color' => $color,
                                'size' => $size,
                                'color_name' => $colorName,
                                'piece_price' => $piecePrice,
                                'updated_at' => now(),
                            ]
                        );
                    }
                    DB::commit();
                    $chunkCount++;
                    // Optional: Update status/progress after each chunk
                } catch (\Throwable $e) {
                    DB::rollBack();
                    throw $e; // Re-throw to be caught by the main catch block
                }
            }

            $this->upload->update(['status' => 'completed']);
        } catch (Exception $e) {
            $this->upload->update(['status' => 'failed']);
            \Log::error('CSV processing failed for file ' . $this->upload->file_name . ': ' . $e->getMessage());
        }
    }
}