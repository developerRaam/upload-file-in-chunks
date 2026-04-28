<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class UploadController extends Controller
{
    public function process(Request $request)
    {
        $id = (string) Str::uuid();

        Storage::disk('public')->makeDirectory("chunks/$id");

        return response($id, 200)
            ->header('Content-Type', 'text/plain');
    }

    public function uploadChunk(Request $request, $id)
    {
        $path = storage_path("app/public/chunks/$id");

        if (!file_exists($path)) {
            mkdir($path, 0777, true);
        }

        $offset = $request->header('Upload-Offset', 0);
        $length = $request->header('Upload-Length');

        //  FilePond sends RAW binary body here
        $data = $request->getContent();

        if ($data === null || $data === '') {
            return response()->json([
                'error' => 'Empty chunk received'
            ], 400);
        }

        file_put_contents("$path/$offset", $data);

        // check progress
        $uploaded = collect(glob("$path/*"))
            ->sum(fn($f) => filesize($f));

        if ($length && $uploaded >= (int)$length) {
            $this->mergeChunks($id);
        }

        return response()->noContent();
    }

    private function mergeChunks($id)
    {
        $chunkPath = storage_path("app/public/chunks/$id");
        $finalDir = storage_path("app/public/videos");

        if (!file_exists($finalDir)) {
            mkdir($finalDir, 0777, true);
        }

        
        $fileName = $id . '.mp4';
        $finalPath = "$finalDir/$fileName";

        $files = glob("$chunkPath/*");
        sort($files, SORT_NATURAL);

        $out = fopen($finalPath, 'ab');

        foreach ($files as $file) {
            $in = fopen($file, 'rb');
            stream_copy_to_stream($in, $out);
            fclose($in);
        }

        fclose($out);

        array_map('unlink', $files);
        rmdir($chunkPath);

        // Save to DB
        // DB::table('videos')
        //     ->update([
        //         'video' => $fileName
        //     ]);
    }

    public function revert(Request $request)
    {
        $uuid = $request->getContent();

        Storage::disk('public')->deleteDirectory("chunks/$uuid");

        return response()->noContent();
    }
}
