<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\File;
use App\Models\Folder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class FileController extends Controller
{
    // List semua file user, optional folder_id filter, pagination support
    public function index(Request $request)
    {
        $userId = auth('api')->id();
        $folderId = $request->query('folder_id');

        $query = File::where('user_id', $userId);
        if ($folderId !== null) {
            $query->where('folder_id', $folderId);
        }

        $files = $query->orderBy('created_at', 'desc')->get();

        return response()->json($files);
    }

    // Upload file
    public function store(Request $request)
    {
        $userId = auth('api')->id();

        $validator = Validator::make($request->all(), [
            'file' => 'required|file|max:51200', // max 50MB, sesuaikan
            'folder_id' => 'nullable|exists:folders,id',
            'category_id' => 'nullable|exists:categories,id'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // validasi folder -> pastikan milik user
        if ($request->filled('folder_id')) {
            $folder = Folder::where('id', $request->folder_id)->where('user_id', $userId)->first();
            if (!$folder) {
                return response()->json(['error' => 'Folder tidak ditemukan atau bukan milik Anda'], 404);
            }
        }

        $upload = $request->file('file');
        $originalName = $upload->getClientOriginalName();
        $storedName = time() . '_' . preg_replace('/\s+/', '_', $originalName);
        $relativePath = "users/{$userId}/files/{$storedName}";

        // simpan ke storage/app/users/{id}/files
        $path = $upload->storeAs("users/{$userId}/files", $storedName);

        $file = File::create([
            'user_id' => $userId,
            'folder_id' => $request->folder_id,
            'category_id' => $request->category_id,
            'filename' => $originalName,
            'stored_name' => $storedName,
            'mime_type' => $upload->getClientMimeType(),
            'size' => $upload->getSize(),
            'path' => $path,
        ]);

        return response()->json(['message' => 'File diupload', 'data' => $file], 201);
    }

    // Download file (hanya owner atau shared — shared logic belum ditambahkan, sekarang owner only)
    public function download($id)
    {
        $userId = auth('api')->id();
        $file = File::where('id', $id)->firstOrFail();

        if ($file->user_id !== $userId) {
            return response()->json(['error' => 'Akses ditolak'], 403);
        }

        if (!Storage::exists($file->path)) {
            return response()->json(['error' => 'File tidak ditemukan di storage'], 404);
        }

        return Storage::download($file->path, $file->filename);
    }

    // Hapus file
    public function destroy($id)
    {
        $userId = auth('api')->id();
        $file = File::where('id', $id)->where('user_id', $userId)->firstOrFail();

        if (Storage::exists($file->path)) {
            Storage::delete($file->path);
        }

        $file->delete();

        return response()->json(['message' => 'File dihapus']);
    }

    // Pindah file ke folder lain (move)
    public function move(Request $request, $id)
    {
        $userId = auth('api')->id();
        $file = File::where('id', $id)->where('user_id', $userId)->firstOrFail();

        $request->validate([
            'folder_id' => 'nullable|exists:folders,id'
        ]);

        if ($request->filled('folder_id')) {
            $folder = Folder::where('id', $request->folder_id)->where('user_id', $userId)->first();
            if (!$folder) {
                return response()->json(['error' => 'Folder tujuan tidak ditemukan atau bukan milik Anda'], 404);
            }
        }

        $file->folder_id = $request->folder_id;
        $file->save();

        return response()->json(['message' => 'File dipindah', 'data' => $file]);
    }
}