<?php

namespace App\Http\Controllers;

use App\Exports\FinanceBillExport;
use App\Filament\App\Resources\FinanceBills\FinanceBillResource;
use App\Models\User;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class FinanceBillExportController extends Controller
{
    public function __invoke(Request $request): BinaryFileResponse
    {
        $user = auth()->user();

        abort_unless($user instanceof User && FinanceBillResource::canViewAny(), 403);

        $filters = $request->validate([
            'filters' => ['nullable', 'array'],
            'filters.status.value' => ['nullable', 'in:draft,issued,partially_paid,paid,overdue,cancelled'],
        ]);

        $query = FinanceBillResource::getEloquentQuery();
        $status = data_get($filters, 'filters.status.value');

        if (is_string($status) && in_array($status, ['draft', 'issued', 'partially_paid', 'paid', 'overdue', 'cancelled'], true)) {
            $query->where('status', $status);
        }

        return Excel::download(new FinanceBillExport($query), 'data-tagihan-siswa.xlsx');
    }
}
