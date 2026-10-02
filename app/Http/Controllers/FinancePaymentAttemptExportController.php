<?php

namespace App\Http\Controllers;

use App\Exports\FinancePaymentAttemptExport;
use App\Filament\App\Resources\FinancePaymentAttempts\FinancePaymentAttemptResource;
use App\Models\User;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class FinancePaymentAttemptExportController extends Controller
{
    public function __invoke(Request $request): BinaryFileResponse
    {
        $user = auth()->user();

        abort_unless($user instanceof User && FinancePaymentAttemptResource::canViewAny(), 403);

        $filters = $request->validate([
            'filters' => ['nullable', 'array'],
            'filters.status.value' => ['nullable', 'in:pending,paid,failed,expired,cancelled'],
        ]);

        $query = FinancePaymentAttemptResource::getEloquentQuery();
        $status = data_get($filters, 'filters.status.value');

        if (is_string($status) && in_array($status, ['pending', 'paid', 'failed', 'expired', 'cancelled'], true)) {
            $query->where('status', $status);
        }

        return Excel::download(new FinancePaymentAttemptExport($query, $user), 'riwayat-verifikasi-pembayaran.xlsx');
    }
}
