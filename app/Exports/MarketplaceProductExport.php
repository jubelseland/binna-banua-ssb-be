<?php

namespace App\Exports;

use App\Exports\Concerns\HasProfessionalExcelPresentation;
use App\Models\MarketplaceProduct;
use App\Models\MarketplaceProductVariant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;

/** @implements FromCollection<int, array<int, mixed>> */
final class MarketplaceProductExport extends SafeExcelValueBinder implements FromCollection, WithHeadings, WithStyles
{
    use HasProfessionalExcelPresentation;

    /** @param Builder<MarketplaceProduct> $query */
    public function __construct(private readonly Builder $query) {}

    /** @return Collection<int, array<int, mixed>> */
    public function collection(): Collection
    {
        return $this->query
            ->with([
                'category:id,name',
                'sizes:id,marketplace_product_id,size,stock_quantity,is_active',
                'variants:id,marketplace_product_id,name,sku,is_active',
                'variants.sizes:id,marketplace_product_variant_id,size,stock_quantity,is_active',
            ])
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
            $this->availableStockQuantity($product),
            $product->sizes->pluck('size')->implode(', ') ?: 'All Size',
            $product->variants
                ->map(fn (MarketplaceProductVariant $variant): string => $variant->name . ' (' . $variant->sku . ')')
                ->implode(', ') ?: '-',
            $product->variants->where('is_active', true)->sum(fn (MarketplaceProductVariant $variant): int => (int) $variant->sizes
                ->where('is_active', true)
                ->sum('stock_quantity')),
            $product->is_active ? 'Aktif' : 'Nonaktif',
        ];
    }

    private function availableStockQuantity(MarketplaceProduct $product): int
    {
        $activeSizes = $product->sizes->where('is_active', true);

        if ($activeSizes->isNotEmpty()) {
            return (int) $activeSizes->sum('stock_quantity');
        }

        if ($product->variants->where('is_active', true)->isNotEmpty()) {
            return (int) $product->variants->where('is_active', true)->sum(fn (MarketplaceProductVariant $variant): int => (int) $variant->sizes
                ->where('is_active', true)
                ->sum('stock_quantity'));
        }

        return (int) $product->stock_quantity;
    }
}
