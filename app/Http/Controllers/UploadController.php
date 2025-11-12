<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Upload;
use App\Jobs\ProcessCsvUpload;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Hash;
use App\Events\FileUploaded; // Import the event

class UploadController extends Controller
{
    public function index()
    {
        $uploads = Upload::orderBy('created_at', 'desc')->get();
        return view('upload', compact('uploads'));
    }
    public function upload(Request $request)
    {
        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt',
        ]);

        $file = $request->file('csv_file');
        $fileName = time() . '_' . $file->getClientOriginalName();
        
        // 1. Calculate file content hash
        $fileHash = hash_file('sha256', $file->getRealPath());

        // 2. Check for duplicate file content
        $existingUpload = Upload::where('file_hash', $fileHash)->first();
        
        if ($existingUpload) {
            // Duplicate file detected, skip processing and return early
            return redirect()->back()->with('info', "File '{$existingUpload->file_name}' already uploaded and processed (Status: {$existingUpload->status}).");
        }

        // Store the uploaded file
        $filePath = $file->storeAs('uploads', $fileName);

        // Create Upload record with status pending and file hash
        $upload = Upload::create([
            'file_name' => $fileName,
            'file_path' => $filePath,
            'status' => 'pending',
            'file_hash' => $fileHash, // Store the hash
        ]);

        // Dispatch background job to process the CSV
        ProcessCsvUpload::dispatch($upload);
        
        // Broadcast the event to trigger real-time notification/UI update
        broadcast(new FileUploaded($upload->file_name))->toOthers();

        return redirect()->back()->with('success', 'File uploaded and processing started.');
    }

    // API endpoint to fetch upload statuses for polling (Good as a fallback/initial load data)
    public function apiUploads()
    {
        $uploads = Upload::orderBy('created_at', 'desc')->get();

        return response()->json([
            'uploads' => $uploads->map(function ($upload) {
                return [
                    'id' => $upload->id,
                    'file_name' => $upload->file_name,
                    'status' => ucfirst($upload->status),
                    'uploaded_at' => $upload->created_at->format('y-m-d g:ia'),
                    'time_ago' => $upload->created_at->diffForHumans(),
                ];
            }),
        ]);
    }
    public function destroy($id)
    {
        $upload = Upload::find($id);

        if (!$upload) {
            return redirect()->back()->with('error', 'Upload not found.');
        }

        Storage::delete($upload->file_path);
        $upload->delete();

        return redirect()->back()->with('success', 'File and record deleted successfully.');
    }
}