<?php

namespace App\Controllers;

use App\Models\CategoryModel;
use App\Models\ProductImageModel;
use App\Models\ProductModel;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\Files\UploadedFile;
use Throwable;

/**
 * ProductController — "Rak" di Dapur ShopEase: CRUD produk, unggah gambar,
 * galeri, dan ubah stok cepat. Rute: /dapur/produk/* (admin & operator).
 */
class ProductController extends BaseController
{
    private const MAX_IMAGES = 5;
    private const UPLOAD_DIR = 'uploads/products/';

    private ProductModel $products;
    private CategoryModel $categories;
    private ProductImageModel $images;

    public function __construct()
    {
        $this->products   = new ProductModel();
        $this->categories = new CategoryModel();
        $this->images     = new ProductImageModel();
    }

    /* ---------------------------------------------------------------- daftar */

    public function index(): string
    {
        $filter = [
            'q'        => trim((string) $this->request->getGet('q')),
            'kategori' => (string) $this->request->getGet('kategori'),
            'stok'     => (string) $this->request->getGet('stok'),
        ];

        $rows = $this->products->listing($filter)->paginate(ProductModel::PER_PAGE);

        return view('staff/products/index', [
            'title'      => 'Rak Produk — Dapur ShopEase',
            'active'     => 'staff',
            'sub'        => 'produk',
            'products'   => $rows,
            'pager'      => $this->products->pager,
            'filter'     => $filter,
            'categories' => $this->categories->orderBy('name')->findAll(),
            'summary'    => $this->products->summary(),
        ]);
    }

    /* ----------------------------------------------------------------- tambah */

    public function create(): string
    {
        return view('staff/products/form', $this->formData(null));
    }

    public function store(): RedirectResponse
    {
        $files = $this->incomingFiles();

        if (! $this->validate($this->rules($files), $this->messages())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        if (count($files) > self::MAX_IMAGES) {
            return redirect()->back()->withInput()->with('errors', ['images' => 'Maksimal ' . self::MAX_IMAGES . ' gambar per produk.']);
        }

        $db    = db_connect();
        $moved = [];
        try {
            $db->transStart();

            $this->products->insert($this->productFields() + ['slug' => 'tmp-' . bin2hex(random_bytes(6))]);
            $id = (int) $this->products->getInsertID();
            // slug unik = nama-{id}; id menjamin tidak bentrok (bukan time())
            $this->products->update($id, ['slug' => url_title($this->request->getPost('name'), '-', true) . '-' . $id]);

            $this->storeImages($id, $files, $moved);
            $this->images->ensurePrimary($id);

            $db->transComplete();
            if ($db->transStatus() === false) {
                throw new \RuntimeException('Transaksi database gagal.');
            }
        } catch (Throwable $e) {
            $db->transRollback();
            $this->removeFiles($moved);                     // bersihkan berkas yang sempat tersimpan
            log_message('error', 'Simpan produk gagal: ' . $e->getMessage());

            return redirect()->back()->withInput()->with('error', 'Produk gagal disimpan. Tidak ada data yang berubah.');
        }

        return redirect()->to('/dapur/produk')->with('success', 'Produk "' . $this->request->getPost('name') . '" tersimpan di rak.');
    }

    /* ------------------------------------------------------------------- ubah */

    public function edit(int $id)
    {
        $product = $this->products->detail($id);
        if ($product === null) {
            return redirect()->to('/dapur/produk')->with('error', 'Produk tidak ditemukan.');
        }

        return view('staff/products/form', $this->formData($product));
    }

    public function update(int $id): RedirectResponse
    {
        $product = $this->products->find($id);
        if ($product === null) {
            return redirect()->to('/dapur/produk')->with('error', 'Produk tidak ditemukan.');
        }

        $files = $this->incomingFiles();
        if (! $this->validate($this->rules($files), $this->messages())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $room = self::MAX_IMAGES - count($this->images->ofProduct($id));
        if (count($files) > $room) {
            return redirect()->back()->withInput()->with('errors', [
                'images' => 'Produk ini sudah punya ' . (self::MAX_IMAGES - $room) . ' gambar; sisa slot hanya ' . max($room, 0) . '.',
            ]);
        }

        $db    = db_connect();
        $moved = [];
        try {
            $db->transStart();
            $this->products->update($id, $this->productFields() + [
                'slug' => url_title($this->request->getPost('name'), '-', true) . '-' . $id,
            ]);
            $this->storeImages($id, $files, $moved);
            $this->images->ensurePrimary($id);
            $db->transComplete();
            if ($db->transStatus() === false) {
                throw new \RuntimeException('Transaksi database gagal.');
            }
        } catch (Throwable $e) {
            $db->transRollback();
            $this->removeFiles($moved);
            log_message('error', 'Ubah produk gagal: ' . $e->getMessage());

            return redirect()->back()->withInput()->with('error', 'Perubahan gagal disimpan.');
        }

        return redirect()->to('/dapur/produk/' . $id . '/ubah')->with('success', 'Perubahan produk tersimpan.');
    }

    /* ------------------------------------------------------------------ hapus */

    public function delete(int $id): RedirectResponse
    {
        $product = $this->products->find($id);
        if ($product === null) {
            return redirect()->to('/dapur/produk')->with('error', 'Produk tidak ditemukan.');
        }

        $files = array_column($this->images->ofProduct($id), 'image');   // catat dulu sebelum baris hilang (CASCADE)

        if (! $this->products->delete($id)) {
            return redirect()->to('/dapur/produk')->with('error', 'Produk gagal dihapus.');
        }
        $this->removeFiles($files);

        return redirect()->to('/dapur/produk')->with('success', '"' . $product['name'] . '" dihapus beserta ' . count($files) . ' gambarnya.');
    }

    /* ------------------------------------------------------------------- stok */

    public function stock(int $id): RedirectResponse
    {
        if ($this->products->find($id) === null) {
            return redirect()->to('/dapur/produk')->with('error', 'Produk tidak ditemukan.');
        }
        if (! $this->validate(['stock' => 'required|is_natural|less_than[1000000]'], [
            'stock' => ['required' => 'Stok wajib diisi.', 'is_natural' => 'Stok harus bilangan bulat 0 atau lebih.', 'less_than' => 'Stok terlalu besar.'],
        ])) {
            return redirect()->back()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $this->products->update($id, ['stock' => (int) $this->request->getPost('stock')]);

        return redirect()->back()->with('success', 'Stok diperbarui menjadi ' . (int) $this->request->getPost('stock') . '.');
    }

    /* ----------------------------------------------------------------- galeri */

    public function makePrimary(int $id, int $imageId): RedirectResponse
    {
        $ok = $this->images->makePrimary($id, $imageId);

        return redirect()->to('/dapur/produk/' . $id . '/ubah')
            ->with($ok ? 'success' : 'error', $ok ? 'Gambar utama diganti.' : 'Gambar tidak ditemukan pada produk ini.');
    }

    public function deleteImage(int $id, int $imageId): RedirectResponse
    {
        $image = $this->images->where(['id_image' => $imageId, 'id_product' => $id])->first();
        if ($image === null) {
            return redirect()->to('/dapur/produk/' . $id . '/ubah')->with('error', 'Gambar tidak ditemukan pada produk ini.');
        }

        $this->images->delete($imageId);
        $this->removeFiles([$image['image']]);
        $this->images->ensurePrimary($id);          // kalau yang utama dihapus, angkat gambar lain

        return redirect()->to('/dapur/produk/' . $id . '/ubah')->with('success', 'Gambar dihapus.');
    }

    /* ---------------------------------------------------------------- helper */

    private function formData(?array $product): array
    {
        return [
            'title'      => ($product ? 'Ubah Produk' : 'Tambah Produk') . ' — Dapur ShopEase',
            'active'     => 'staff',
            'sub'        => 'produk',
            'product'    => $product,
            'gallery'    => $product ? $this->images->ofProduct((int) $product['id_product']) : [],
            'categories' => $this->categories->orderBy('name')->findAll(),
            'maxImages'  => self::MAX_IMAGES,
        ];
    }

    /** Kolom produk dari POST (slug diatur terpisah). */
    private function productFields(): array
    {
        return [
            'id_category' => (int) $this->request->getPost('id_category'),
            'name'        => trim((string) $this->request->getPost('name')),
            'description' => trim((string) $this->request->getPost('description')) ?: null,
            'price'       => $this->request->getPost('price'),
            'stock'       => (int) $this->request->getPost('stock'),
            'status'      => $this->request->getPost('status'),
        ];
    }

    /** @return UploadedFile[] hanya berkas yang benar-benar dipilih. */
    private function incomingFiles(): array
    {
        $out = [];
        foreach ($this->request->getFileMultiple('images') ?: [] as $file) {
            if ($file->getError() !== UPLOAD_ERR_NO_FILE) {
                $out[] = $file;
            }
        }

        return $out;
    }

    private function rules(array $files): array
    {
        $rules = [
            'id_category' => 'required|is_natural_no_zero|is_not_unique[categories.id_category]',
            'name'        => 'required|min_length[3]|max_length[150]',
            'description' => 'permit_empty|max_length[2000]',
            'price'       => 'required|decimal|greater_than_equal_to[0]|less_than[10000000000]',
            'stock'       => 'required|is_natural|less_than[1000000]',
            'status'      => 'required|in_list[tersedia,tidak_tersedia]',
        ];
        if ($files) {
            $rules['images'] = 'uploaded[images]|is_image[images]|mime_in[images,image/jpg,image/jpeg,image/png,image/webp]'
                             . '|ext_in[images,jpg,jpeg,png,webp]|max_size[images,2048]';
        }

        return $rules;
    }

    private function messages(): array
    {
        return [
            'id_category' => ['required' => 'Pilih kategori dulu.', 'is_natural_no_zero' => 'Kategori tidak valid.', 'is_not_unique' => 'Kategori yang dipilih tidak ada.'],
            'name'        => ['required' => 'Nama produk wajib diisi.', 'min_length' => 'Nama produk minimal 3 karakter.', 'max_length' => 'Nama produk maksimal 150 karakter.'],
            'description' => ['max_length' => 'Deskripsi maksimal 2000 karakter.'],
            'price'       => ['required' => 'Harga wajib diisi.', 'decimal' => 'Harga harus berupa angka.', 'greater_than_equal_to' => 'Harga tidak boleh negatif.', 'less_than' => 'Harga terlalu besar.'],
            'stock'       => ['required' => 'Stok wajib diisi.', 'is_natural' => 'Stok harus bilangan bulat 0 atau lebih.', 'less_than' => 'Stok terlalu besar.'],
            'status'      => ['required' => 'Status wajib dipilih.', 'in_list' => 'Status harus Tersedia atau Tidak tersedia.'],
            'images'      => [
                'uploaded'  => 'Berkas gambar gagal diunggah.',
                'is_image'  => 'Berkas harus berupa gambar asli.',
                'mime_in'   => 'Gambar harus berformat JPG, PNG, atau WEBP.',
                'ext_in'    => 'Ekstensi gambar harus jpg, jpeg, png, atau webp.',
                'max_size'  => 'Ukuran tiap gambar maksimal 2 MB.',
            ],
        ];
    }

    /**
     * Pindahkan berkas ke public/uploads/products dengan nama acak, lalu catat di DB.
     * Nama berkas yang sudah terpindah dititipkan lewat $moved agar bisa dibersihkan bila transaksi gagal.
     *
     * @param UploadedFile[] $files
     */
    private function storeImages(int $idProduct, array $files, array &$moved): void
    {
        $dir = FCPATH . self::UPLOAD_DIR;
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $hasPrimary = $this->images->where(['id_product' => $idProduct, 'is_primary' => 1])->countAllResults() > 0;

        foreach ($files as $file) {
            $name = bin2hex(random_bytes(16)) . '.' . $file->guessExtension();   // ekstensi dari isi berkas, bukan dari klien
            $file->move($dir, $name);
            $moved[] = $name;

            $this->images->insert([
                'id_product' => $idProduct,
                'image'      => $name,
                'is_primary' => $hasPrimary ? 0 : 1,
            ]);
            $hasPrimary = true;
        }
    }

    /** @param string[] $names */
    private function removeFiles(array $names): void
    {
        foreach ($names as $name) {
            $path = FCPATH . self::UPLOAD_DIR . basename($name);   // basename: cegah path traversal
            if (is_file($path)) {
                @unlink($path);
            }
        }
    }
}
