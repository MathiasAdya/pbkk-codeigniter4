<?php

namespace App\Controllers\Admin;

use App\Models\EventCategoryModel;

/** Kategori acara (FR-012). */
class CategoryController extends AdminController
{
    public function index(): string
    {
        return view('admin/categories', ['title' => 'Kategori Acara', 'categories' => (new EventCategoryModel())->withEventCount()]);
    }

    private function rules(int $id = 0): array
    {
        return [
            'category_name' => ['label' => 'Nama kategori', 'rules' => "required|min_length[3]|max_length[80]|is_unique[event_categories.category_name,id,{$id}]"],
            'icon'          => ['label' => 'Ikon', 'rules' => 'permit_empty|regex_match[/^bi-[a-z0-9-]+$/]'],
            'description'   => ['label' => 'Deskripsi', 'rules' => 'permit_empty|max_length[255]'],
        ];
    }

    private function data(): array
    {
        $name = trim((string) $this->request->getPost('category_name'));

        return ['category_name' => $name, 'slug' => url_title($name, '-', true),
            'icon' => $this->request->getPost('icon') ?: 'bi-ticket-perforated', 'description' => $this->request->getPost('description')];
    }

    public function store()
    {
        if (! $this->validate($this->rules())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        (new EventCategoryModel())->insert($this->data());

        return redirect()->back()->with('success', 'Kategori ditambahkan.');
    }

    public function update(int $id)
    {
        if (! $this->validate($this->rules($id))) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        (new EventCategoryModel())->update($id, $this->data());

        return redirect()->back()->with('success', 'Kategori diperbarui.');
    }

    public function delete(int $id)
    {
        $n = db_connect()->table('events')->where('category_id', $id)->where('deleted_at', null)->countAllResults();
        if ($n > 0) {
            return redirect()->back()->with('error', "Kategori masih dipakai {$n} acara dan tidak dapat dihapus.");
        }
        (new EventCategoryModel())->delete($id);

        return redirect()->back()->with('success', 'Kategori dihapus.');
    }
}
