<?php

namespace App\Http\Controllers\Api\V1\Concerns;

use App\Exceptions\ApiException;
use App\Http\Resources\EmployeeResource;
use App\Models\EmployeeAttendanceEntry;
use App\Models\EmployeeLeaveRequest;
use App\Models\User;
use App\Services\EmployeeLeaveService;
use App\Support\DocumentStorage;
use App\Support\EmployeePhotoStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;

trait EmployeePwaEndpoints
{
    public function employeeMe(Request $request): JsonResponse
    {
        [$user, $employee] = $this->employeeActor($request);

        return $this->success(new EmployeeResource($employee));
    }

    public function updateActorPassword(Request $request): JsonResponse
    {
        $user = $this->pwaUser($request);

        return $this->changePassword($request, $user);
    }

    public function updateCoachPassword(Request $request): JsonResponse
    {
        [$user] = $this->coachActor($request);

        return $this->changePassword($request, $user);
    }

    public function updateEmployeePassword(Request $request): JsonResponse
    {
        [$user] = $this->employeeActor($request);

        return $this->changePassword($request, $user);
    }

    private function changePassword(Request $request, User $user): JsonResponse
    {
        $data = $request->validate(['current_password' => ['required', 'current_password:sanctum'], 'password' => ['required', 'confirmed', 'min:8']]);
        $user->update(['password' => Hash::make($data['password'])]);

        return $this->success(null, 'Password berhasil diperbarui');
    }

    public function updateEmployeeMe(Request $request): JsonResponse
    {
        [, $employee] = $this->employeeActor($request);
        $data = $request->validate(['full_name' => ['sometimes', 'string', 'max:150'], 'phone' => ['sometimes', 'nullable', 'string', 'max:30'], 'address' => ['sometimes', 'nullable', 'string']]);
        $employee->update($data);

        return $this->success(new EmployeeResource($employee->refresh()));
    }

    public function updateEmployeePhoto(Request $request): JsonResponse
    {
        [, $employee] = $this->employeeActor($request);
        $request->validate([
            'photo' => ['sometimes', 'nullable', 'file', 'max:5120', 'mimetypes:image/jpeg,image/png,image/gif,image/webp'],
        ]);
        $previousPath = $employee->photo_path;
        $photo = $request->file('photo');
        $newPath = $photo instanceof UploadedFile
            ? EmployeePhotoStorage::store($photo)
            : ($request->exists('photo') ? null : $previousPath);
        $employee->update(['photo_path' => $newPath]);

        if ($previousPath !== $newPath) {
            EmployeePhotoStorage::delete($previousPath);
        }

        return $this->success(new EmployeeResource($employee->refresh()), 'Foto profil employee berhasil diperbarui');
    }

    public function employeeAttendanceToday(Request $request): JsonResponse
    {
        [$user, $employee] = $this->employeeActor($request);
        $record = EmployeeAttendanceEntry::query()->where('tenant_id', $user->tenant_id)->where('employee_id', $employee->id)->whereDate('attendance_date', $this->localNow($user)->toDateString())->first();

        return $this->success($record?->toArray());
    }

    public function employeeAttendance(Request $request): JsonResponse
    {
        [$user, $employee] = $this->employeeActor($request);
        $query = EmployeeAttendanceEntry::query()->where('tenant_id', $user->tenant_id)->where('employee_id', $employee->id);

        return $this->success($this->paginateOrGet($query, $request));
    }

    public function employeeCheckIn(Request $request): JsonResponse
    {
        [$user, $employee] = $this->employeeActor($request);
        $this->ensureWeekday($user);
        $date = $this->localNow($user)->toDateString();
        $entry = EmployeeAttendanceEntry::query()
            ->where('tenant_id', $user->tenant_id)
            ->where('employee_id', $employee->id)
            ->whereDate('attendance_date', $date)
            ->first();

        if ($entry?->check_in_at !== null) {
            throw new ApiException('ALREADY_CHECKED_IN', 'Employee sudah check-in hari ini', 409);
        }

        $data = $this->attendanceInput($request);
        $distance = $this->validateLocation($user, $data);
        $entry ??= new EmployeeAttendanceEntry([
            'tenant_id' => $user->tenant_id,
            'employee_id' => $employee->id,
            'attendance_date' => $date,
        ]);
        $entry->fill([
            'status' => $this->attendanceStatus($user),
            'check_in_at' => now(),
            'check_in_latitude' => $data['latitude'],
            'check_in_longitude' => $data['longitude'],
            'check_in_distance_meters' => $distance,
            'check_in_radius_snapshot' => $this->radius($user),
            'check_in_selfie_path' => $this->selfiePath($request),
        ])->save();

        return $this->success($entry->toArray());
    }

    public function employeeCheckOut(Request $request): JsonResponse
    {
        [$user, $employee] = $this->employeeActor($request);
        $this->ensureWeekday($user);
        $date = $this->localNow($user)->toDateString();
        $entry = EmployeeAttendanceEntry::query()->where('tenant_id', $user->tenant_id)->where('employee_id', $employee->id)->whereDate('attendance_date', $date)->first();
        if ($entry === null) {
            throw new ApiException('ATTENDANCE_NOT_STARTED', 'Employee belum check-in', 422);
        }
        if ($entry->check_out_at !== null) {
            throw new ApiException('ALREADY_CHECKED_OUT', 'Employee sudah check-out hari ini', 409);
        }
        $data = $this->attendanceInput($request);
        $distance = $this->validateLocation($user, $data);
        $entry->update(['check_out_at' => now(), 'check_out_latitude' => $data['latitude'], 'check_out_longitude' => $data['longitude'], 'check_out_distance_meters' => $distance, 'check_out_radius_snapshot' => $this->radius($user), 'check_out_selfie_path' => $this->selfiePath($request)]);

        return $this->success($entry->refresh()->toArray());
    }

    public function employeeLeaves(Request $request): JsonResponse
    {
        [$user, $employee] = $this->employeeActor($request);
        $query = EmployeeLeaveRequest::query()->where('tenant_id', $user->tenant_id)->where('employee_id', $employee->id);

        return $this->success($this->paginateOrGet($query, $request));
    }

    public function storeEmployeeLeave(Request $request): JsonResponse
    {
        [$user, $employee] = $this->employeeActor($request);
        $data = $request->validate([
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['required', 'string'],
            'attachment' => ['nullable', 'file', 'max:' . DocumentStorage::MAX_SIZE_KB, 'mimetypes:' . implode(',', DocumentStorage::acceptedMimeTypes())],
        ]);
        $leave = app(EmployeeLeaveService::class)->createForPwa($user, [
            ...$data,
            'employee_id' => $employee->id,
        ]);

        return $this->success($leave->toArray(), 'Izin Employee berhasil diajukan', 201);
    }

    public function employeeLeave(Request $request, string $leave): JsonResponse
    {
        [$user, $employee] = $this->employeeActor($request);
        $record = EmployeeLeaveRequest::query()->where('tenant_id', $user->tenant_id)->where('employee_id', $employee->id)->whereKey($leave)->first();
        if ($record === null) {
            throw $this->notFound('Izin Employee tidak ditemukan');
        }

        return $this->success($record->toArray());
    }
}
