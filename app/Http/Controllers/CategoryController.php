<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\OpenAiContext;
use App\Models\ContextCategory;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class CategoryController extends Controller
{
    /**
     * Display a listing of categories
     */
    public function index(): JsonResponse
    {
        try {
            $categories = Category::orderBy('name', 'asc')->get();
            
            return response()->json([
                'success' => true,
                'data' => $categories
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error retrieving category list: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Store a newly created category
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'name' => 'required|string|max:255|unique:categories,name',
                'status' => 'boolean'
            ]);

            $category = Category::create([
                'name' => $request->name,
                'status' => $request->status ?? 1
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Category created successfully',
                'data' => $category
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error creating category: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update the specified category
     */
    public function update(Request $request, $id): JsonResponse
    {
        try {
            $category = Category::findOrFail($id);
            
            $request->validate([
                'name' => 'required|string|max:255|unique:categories,name,' . $id,
                'status' => 'boolean'
            ]);

            $category->update([
                'name' => $request->name,
                'status' => $request->status ?? $category->status
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Category updated successfully',
                'data' => $category
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error updating category: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified category
     */
    public function destroy($id): JsonResponse
    {
        try {
            $category = Category::findOrFail($id);
            
            // Check if the category is being used
            $contextCount = ContextCategory::where('category_id', $id)->count();
            
            if ($contextCount > 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot delete this category because it is used by ' . $contextCount . ' context(s)'
                ], 400);
            }

            $category->delete();

            return response()->json([
                'success' => true,
                'message' => 'Category deleted successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error deleting category: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get contexts by category
     */
    public function getContextsByCategory($categoryId): JsonResponse
    {
        try {
            $category = Category::findOrFail($categoryId);
            
            $contexts = OpenAiContext::whereHas('categories', function($query) use ($categoryId) {
                $query->where('category_id', $categoryId);
            })->orderBy('created_at', 'desc')->get();

            return response()->json([
                'success' => true,
                'data' => [
                    'category' => $category,
                    'contexts' => $contexts
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error retrieving context list: ' . $e->getMessage()
            ], 500);
        }
    }
}
