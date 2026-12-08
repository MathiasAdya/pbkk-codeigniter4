<?php

namespace App\Controllers;

use App\Models\CategoryModel;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * CategoryController — "Lorong" di Dapur: CRUD kategori.
 * Kategori yang masih dipakai produk tidak boleh dihapus.
 */
class CategoryController extends BaseController
{
    private CategoryModel $categories;

    public function __construct()
    {
        $this->categories = new CategoryModel();
    }

    public function index(): string
    {
        return view('staff/categories/index', [
            'title'      => 'Lorong Kategori — Dapur ShopEase',
            'active'     => 'staff',
            'sub'        => 'kategori',
            'categories' => $this->categories->withCounts(),
        ]);
    }

    public function store(): RedirectResponse
    {
        if (! $this->validate($this->rules(null), $this->messages())) {
            return redirect()->to('/dapur/kategori')->withInput()->with('errors', $this->validator->getErrors());
        }

        $this->categories->insert([
            'name'        => trim((string) $this->request->getPost('name')),
            'description' => trim((string) $this->request->getPost('description')) ?: null,
        ]);

        return redirect()->to('/dapur/kategori')->with('success', 'Kategori "' . trim((string) $this->request->getPost('name')) . '" ditambahkan.');
    }

    public function edit(int $id)
    {
        $category = $this->categories->find($id);
        if ($category === null) {
            return redirect()->to('/dapur/kategori')->with('error', 'Kategori tidak ditemukan.');
        }

        return view('staff/categories/edit', [
            'title'    => 'Ubah Kategori — Dapur ShopEase',
            'active'   => 'staff',
            'sub'      => 'kategori',
            'category' => $category,
        ]);
    }

    public function update(int $id): RedirectResponse
    {
        if ($this->categories->find($id) === null) {
            return redirect()->to('/dapur/kategori')->with('error', 'Kategori tidak ditemukan.');
        }
        if (! $this->validate($this->rules($id), $this->messages())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $this->categories->update($id, [
            'name'        => trim((string) $this->request->getPost('name')),
            'description' => trim((string) $this->request->getPost('description')) ?: null,
        ]);

        return redirect()->to('/dapur/kategori')->with('success', 'Kategori diperbarui.');
    }

    public function delete(int $id): RedirectResponse
    {
        $category = $this->categories->find($id);
        if ($category === null) {
            return redirect()->to('/dapur/kategori')->with('error', 'Kategori tidak ditemukan.');
        }

        $used = $this->categories->productCount($id);
        if ($used > 0) {
            return redirect()->to('/dapur/kategori')->with('error', 'Kategori "' . $category['name'] . '" masih dipakai ' . $used . ' produk. Pindahkan atau hapus produknya dulu.');
        }

        try {
            $this->categories->delete($id);
        } catch (\Throwable $e) {                 // jaring pengaman: FK RESTRICT di database
            return redirect()->to('/dapur/kategori')->with('error', 'Kategori tidak bisa dihapus karena masih terhubung ke data lain.');
        }

        return redirect()->to('/dapur/kategori')->with('success', 'Kategori "' . $category['name'] . '" dihapus.');
    }

    private function rules(?int $ignoreId): array
    {
        $unique = $ignoreId === null ? 'is_unique[categories.name]' : "is_unique[categories.name,id_category,{$ignoreId}]";

        return [
            'name'        => "required|min_length[3]|max_length[100]|{$unique}",
            'description' => 'permit_empty|max_length[500]',
        ];
    }

    private function messages(): array
    {
        return [
            'name' => [
                'required'   => 'Nama kategori wajib diisi.',
                'min_length' => 'Nama kategori minimal 3 karakter.',
                'max_length' => 'Nama kategori maksimal 100 karakter.',
                'is_unique'  => 'Nama kategori itu sudah ada.',
            ],
            'description' => ['max_length' => 'Deskripsi maksimal 500 karakter.'],
        ];
    }
}
