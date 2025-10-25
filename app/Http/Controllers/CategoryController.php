<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Category;
use Illuminate\Support\Facades\Validator;

class CategoryController extends Controller
{
    public function index()
    {
        return response()->json(Category::all());
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|unique:categories,name|max:255'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $cat = Category::create(['name' => $request->name]);

        return response()->json(['message' => 'Kategori dibuat', 'data' => $cat], 201);
    }

    public function show($id)
    {
        $cat = Category::findOrFail($id);
        return response()->json($cat);
    }

    public function update(Request $request, $id)
    {
        $cat = Category::findOrFail($id);

        $request->validate([
            'name' => 'required|string|unique:categories,name,'.$id.'|max:255'
        ]);

        $cat->update(['name' => $request->name]);

        return response()->json(['message' => 'Kategori diupdate', 'data' => $cat]);
    }

    public function destroy($id)
    {
        $cat = Category::findOrFail($id);
        // Optional: cek relasi file => jika pake kebijakan, bisa tolak hapus
        $cat->delete();

        return response()->json(['message' => 'Kategori dihapus']);
    }
}