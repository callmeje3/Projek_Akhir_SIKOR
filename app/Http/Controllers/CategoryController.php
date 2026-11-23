<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $type = $request->query('type');

        $categories = Category::query()
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where('name', 'like', "%{$search}%");
            })
            ->when(in_array($type, ['income', 'expense'], true), function (Builder $query) use ($type): void {
                $query->where('type', $type);
            })
            ->orderBy('type')
            ->orderBy('name')
            ->withCount('transactions')
            ->paginate(10)
            ->withQueryString();

        return view('categories.index', compact('categories', 'search', 'type'));
    }

    public function create(): View
    {
        return view('categories.form', ['category' => new Category]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('categories')->where(fn ($query) => $query->where('type', $request->input('type')))],
            'type' => ['required', Rule::in(['income', 'expense'])],
            'description' => ['nullable', 'string'],
            'is_active' => ['required', 'boolean'],
        ]);

        $category = Category::query()->create($data);
        $this->recordActivity($request, 'created', 'category', "Kategori {$category->name} ditambahkan.");

        return redirect()->route('categories.index')->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function edit(Category $category): View
    {
        $category->loadCount('transactions');

        return view('categories.form', compact('category'));
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('categories')->where(fn ($query) => $query->where('type', $request->input('type')))->ignore($category->id)],
            'type' => ['required', Rule::in(['income', 'expense'])],
            'description' => ['nullable', 'string'],
            'is_active' => ['required', 'boolean'],
        ]);

        if ($category->transactions()->exists() && $data['type'] !== $category->type) {
            return back()->withErrors(['type' => 'Jenis kategori tidak dapat diubah setelah dipakai transaksi.'])->withInput();
        }

        $category->update($data);
        $this->recordActivity($request, 'updated', 'category', "Kategori {$category->name} diperbarui.");

        return redirect()->route('categories.index')->with('success', 'Kategori berhasil diperbarui.');
    }

    public function destroy(Request $request, Category $category): RedirectResponse
    {
        if ($category->transactions()->exists()) {
            return back()->withErrors(['category' => 'Kategori yang sudah dipakai transaksi tidak dapat dihapus.']);
        }

        $name = $category->name;
        $category->delete();
        $this->recordActivity($request, 'deleted', 'category', "Kategori {$name} dihapus.");

        return redirect()->route('categories.index')->with('success', 'Kategori berhasil dihapus.');
    }
}
