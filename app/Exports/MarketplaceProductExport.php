<?php

namespace App\Exports;

use App\Models\MarketplaceProduct;
use App\Models\MarketplaceProductVariant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

/** @implements FromCollection<int, array<int, mixed>> */
final class MarketplaceProductExport extends SafeExcelValueBinder implements FromCollection, ShouldAutoSize, WithHeadings
{
    /** @param Builder<MarketplaceProduct> $query */
    public function __construct(private readonly Builder $query) {}

    /** @return Collection<int, array<int, mixed>> */
    public function collection(): Collection
    {
        return $this->query
            ->with(['category', 'sizes', 'variants.sizes'])
            ->orderBy('marketplace_products.created_at')
            ->get()
            ->map(fn (MarketplaceProduct $product): array => $this->mapProduct($product));
    }

    public function headings(): array
    {
        return ['Nama produk', 'SKU', 'Kategori', 'Harga dasar', 'Stok dasar', 'Ukuran produk', 'Varian', 'Total stok varian', 'Status'];
    }

    /** @return array<int, mixed> */
    private function mapProduct(MarketplaceProduct $product): array
    {
        return [
            $product->name_id,
            $product->sku,
            $product->category?->name_id,
            $product->price,
            $product->sizes->isNotEmpty() ? $product->sizes->sum('stock_quantity') : $product->stock_quantity,
            $product->sizes->pluck('size')->implode(', ') ?: 'All Size',
            $product->variants
                ->map(fn (MarketplaceProductVariant $variant): string => $variant->name . ' (' . $variant->sku . ')')
                ->implode(', ') ?: '-',
            $product->variants->sum(fn (MarketplaceProductVariant $variant): int => (int) $variant->sizes->sum('stock_quantity')),
            $product->is_active ? 'Aktif' : 'Nonaktif',
        ];
    }
}
