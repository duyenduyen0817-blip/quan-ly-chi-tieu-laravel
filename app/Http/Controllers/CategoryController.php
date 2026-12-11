<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class CategoryController extends Controller
{
    // Them nhanh danh muc (goi bang AJAX tu trang Them giao dich)
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'type' => 'nullable|in:income,expense',
        ]);

        $payload = [
            'user_id' => Auth::id(),
            'name' => $data['name'],
        ];

        // Chi gan "type" neu bang categories co cot nay
        if (Schema::hasColumn('categories', 'type')) {
            $payload['type'] = $data['type'] ?? 'expense';
        }

        $category = new Category();
        $category->forceFill($payload)->save();

        return response()->json([
            'id' => $category->id,
            'name' => $category->name,
        ], 201);
    }
}