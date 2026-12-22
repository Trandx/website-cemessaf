<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\HandlesContent;
use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    use HandlesContent;

    public function index(): View
    {
        $this->authorize('viewAny', Category::class);

        return view('admin.categories.index', ['categories' => Category::query()->withCount('posts')->orderBy('sort_order')->orderBy('name')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('manage-structure');
        $category = Category::create($this->validated($request));
        $this->audit('content.created', "Création de la catégorie « {$category->name} »", $category);

        return back()->with('success', 'Catégorie créée.');
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $this->authorize('update', $category);
        $category->update($this->validated($request, $category));
        $this->audit('content.updated', "Modification de la catégorie « {$category->name} »", $category);

        return back()->with('success', 'Catégorie mise à jour.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        $this->authorize('delete', $category);
        $category->delete(); // les publications liées sont conservées, sans catégorie
        $this->audit('content.deleted', "Suppression de la catégorie « {$category->name} »", $category);

        return back()->with('success', 'Catégorie supprimée.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Category $category = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique(Category::class)->ignore($category?->id)],
            'description' => ['nullable', 'string', 'max:500'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ], [], ['name' => 'nom']);
    }
}
