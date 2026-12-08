<?php

if (! function_exists('rupiah')) {
    function rupiah(int|float|string $amount): string
    {
        return 'Rp' . number_format((float) $amount, 0, ',', '.');
    }
}

if (! function_exists('rak_label')) {
    /**
     * Label "rak" untuk stok: [teks, kelas]. Habis = 0, Tipis = 1..5, selain itu Aman.
     */
    function rak_label(int $stock): array
    {
        if ($stock <= 0) {
            return ['Habis', 'out'];
        }
        if ($stock <= \App\Models\ProductModel::LOW_STOCK) {
            return ['Rak tipis', 'low'];
        }

        return ['Aman', 'ok'];
    }
}

if (! function_exists('product_image_url')) {
    function product_image_url(?string $file): ?string
    {
        return $file ? base_url('uploads/products/' . $file) : null;
    }
}
