<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Folder;
use Illuminate\Support\Facades\Validator;

class FolderController extends Controller
{
    // List semua folder milik user (option: parent_id untuk nested)
    public function index(Request $request)
    {
        $userId = auth('api')->id();
        $parentId = $request->query('parent_id');

        $query = Folder::where('user_id', $userId);
        if ($parentId !== null) {
            $query->where('parent_id', $parentId);
        } else {
            $query->whereNull('parent_id');
        }

        $folders = $query->with('children')->get();

        return response()->json($folders);
    }

    // Buat folder baru
    public function store(Request $request)
    {
        $userId = auth('api')->id();

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'parent_id' => 'nullable|exists:folders,id'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // pastikan parent folder milik user jika ada
        if ($request->filled('parent_id')) {
            $parent = Folder::where('id', $request->parent_id)->where('user_id', $userId)->first();
            if (!$parent) {
                return response()->json(['error' => 'Parent folder tidak ditemukan atau bukan milik Anda'], 404);
            }
        }

        $folder = Folder::create([
            'user_id' => $userId,
            'parent_id' => $request->parent_id,
            'name' => $request->name,
        ]);

        return response()->json(['message' => 'Folder dibuat', 'data' => $folder], 201);
    }

    // Detail folder
    public function show($id)
    {
        $userId = auth('api')->id();
        $folder = Folder::where('id', $id)->where('user_id', $userId)->with('children','files')->firstOrFail();
        return response()->json($folder);
    }

    // Update nama folder
    public function update(Request $request, $id)
    {
        $userId = auth('api')->id();
        $folder = Folder::where('id', $id)->where('user_id', $userId)->firstOrFail();

        $request->validate([
            'name' => 'required|string|max:255'
        ]);

        $folder->update(['name' => $request->name]);

        return response()->json(['message' => 'Folder diupdate', 'data' => $folder]);
    }

    // Hapus folder (beserta child dan file karena onDelete cascade di migration)
    public function destroy($id)
    {
        $userId = auth('api')->id();
        $folder = Folder::where('id', $id)->where('user_id', $userId)->firstOrFail();
        $folder->delete();

        return response()->json(['message' => 'Folder dihapus']);
    }
}