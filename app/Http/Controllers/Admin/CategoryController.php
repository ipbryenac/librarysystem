<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category; // <--- Ensure this is correctly imported
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException; // For explicit validation error catching

class CategoryController extends Controller
{
    public function index()
    {
        $categories = Category::latest()->get();
        return view('admin.category.index', compact('categories'));
    }

    public function create()
    {
        return view('admin.category.create');
    }

    public function store(Request $request)
    {
        try {
            // FIX: Validate only user input. Add unique rule.
            $validated = $request->validate([
                'name' => 'required|string|max:255|unique:categories,name',
            ]);

            Category::create($validated);

            if ($request->input('return_to') === 'catalog3d') {
                return redirect()->route('catalog3d')->with('success', 'Category Added Successfully');
            }

            return redirect()->route('category.index')->with('success', 'Category Added Successfully');
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to add category: ' . $e->getMessage())->withInput();
        }
    }

    public function edit($id)
    {
        $category = Category::findOrFail($id);
        return view('admin.category.edit', compact('category'));
    }

    public function update(Request $request, $id)
    {
        try {
            // FIX: Add unique rule, ignoring the current category's ID
            $validated = $request->validate([
                'name' => 'required|string|max:255|unique:categories,name,' . $id,
            ]);

            $category = Category::findOrFail($id);
            $category->update($validated);

            return redirect()->route('category.index')->with('success', 'Category Updated Successfully');
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to update category: ' . $e->getMessage())->withInput();
        }
    }

    public function destroy(string $id)
    {
        try {
            $category = Category::findOrFail($id);

            // Data Integrity Check: Check if category has any books (assuming 'books()' relationship exists)
            if ($category->books()->exists()) {
                return back()->with('error', 'Cannot delete category. It has books associated with it.');
            }

            $category->delete();

            return redirect()->route('category.index')
                ->with('success', 'Category deleted successfully.');
        } catch (\Exception $e) {
            // Catches QueryException for any unexpected constraint
            return back()->with('error', 'Failed to delete category: ' . $e->getMessage());
        }
    }
}
