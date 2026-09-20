<?php

namespace App\Http\Controllers;

use App\Exports\PlayerAchievementExport;
use App\Filament\App\Resources\PlayerAchievements\PlayerAchievementResource;
use App\Models\User;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class PlayerAchievementExportController extends Controller
{
    public function __invoke(Request $request): BinaryFileResponse
    {
        $user = auth()->user();

        abort_unless($user instanceof User && PlayerAchievementResource::canViewAny(), 403);

        $request->validate([
            'filters' => ['nullable', 'array'],
        ]);

        return Excel::download(
            new PlayerAchievementExport(PlayerAchievementResource::getEloquentQuery()),
            'data-prestasi.xlsx',
        );
    }
}
