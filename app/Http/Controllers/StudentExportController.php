<?php

namespace App\Http\Controllers;

use App\Exports\StudentExport;
use App\Filament\App\Resources\Students\StudentResource;
use App\Models\User;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class StudentExportController extends Controller
{
    public function __invoke(): BinaryFileResponse
    {
        $user = auth()->user();

        abort_unless($user instanceof User && StudentResource::canViewAny(), 403);

        return Excel::download(new StudentExport($user), 'data-siswa.xlsx');
    }
}
