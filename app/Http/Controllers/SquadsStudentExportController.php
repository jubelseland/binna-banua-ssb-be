<?php

namespace App\Http\Controllers;

use App\Exports\SquadsStudentExport;
use App\Filament\App\Resources\Squads\SquadResource;
use App\Models\User;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class SquadsStudentExportController extends Controller
{
    public function __invoke(Request $request): BinaryFileResponse
    {
        $user = auth()->user();
        abort_unless($user instanceof User
            && $user->tenant_id !== null
            && ($user->hasRole('admin') || $user->hasPermission('squad.view')), 403);

        $filters = $request->validate([
            'filters' => ['nullable', 'array'],
            'filters.age_class_id.value' => ['nullable', 'string'],
            'filters.is_active.value' => ['nullable', 'in:0,1'],
            'squads' => ['nullable', 'array'],
            'squads.*' => ['string'],
        ]);

        $requestedIds = collect($request->input('squads', []))
            ->filter(fn (mixed $id): bool => is_string($id) && filled($id))
            ->values();

        $query = SquadResource::applyFilters(
            SquadResource::getEloquentQuery(),
            $filters['filters'] ?? [],
        )->select(['id', 'tenant_id', 'code', 'name']);

        if ($requestedIds->isNotEmpty()) {
            $query->whereIn('id', $requestedIds->all());
        }

        $squads = $query->get();
        abort_if($squads->isEmpty(), 422, 'Tidak ada Tim yang dapat diekspor.');

        return Excel::download(
            new SquadsStudentExport($user, $squads),
            $requestedIds->isEmpty() ? 'siswa-semua-tim.xlsx' : 'siswa-tim-terpilih.xlsx',
        );
    }
}
