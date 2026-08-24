<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreTournamentParticipantRequest;
use App\Http\Requests\Api\V1\StoreTournamentRequest;
use App\Http\Requests\Api\V1\StoreTournamentResultRequest;
use App\Http\Requests\Api\V1\TournamentIndexRequest;
use App\Http\Requests\Api\V1\TournamentResultIndexRequest;
use App\Http\Resources\TournamentParticipantResource;
use App\Http\Resources\TournamentResource;
use App\Http\Resources\TournamentResultResource;
use App\Http\Traits\ApiResponse;
use App\Models\User;
use App\Services\TournamentService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;

class TournamentController extends Controller
{
    use ApiResponse;

    public function __construct(private TournamentService $tournaments) {}

    public function index(TournamentIndexRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $tournaments = $this->tournaments->paginate($user, $request->validated());

        return $this->success(
            data: TournamentResource::collection($tournaments)->resolve(),
            message: 'Data turnamen berhasil diambil',
            meta: $this->paginationMeta($tournaments),
            links: $this->paginationLinks($tournaments),
        );
    }

    public function store(StoreTournamentRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $tournament = $this->tournaments->create($user, $request->validated());

        return $this->success(data: new TournamentResource($tournament), message: 'Turnamen berhasil dibuat', status: 201);
    }

    public function storeParticipant(StoreTournamentParticipantRequest $request, string $id): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $participant = $this->tournaments->assignParticipant($user, $id, $request->validated());

        return $this->success(data: new TournamentParticipantResource($participant), message: 'Siswa berhasil diikutkan ke turnamen', status: 201);
    }

    public function results(TournamentResultIndexRequest $request, string $id): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $results = $this->tournaments->paginateResults($user, $id, $request->validated());

        return $this->success(
            data: TournamentResultResource::collection($results)->resolve(),
            message: 'Hasil turnamen berhasil diambil',
            meta: $this->paginationMeta($results),
            links: $this->paginationLinks($results),
        );
    }

    public function storeResult(StoreTournamentResultRequest $request, string $id): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $result = $this->tournaments->recordResult($user, $id, $request->validated());

        return $this->success(data: new TournamentResultResource($result), message: 'Hasil turnamen berhasil dicatat', status: 201);
    }

    /** @return array<string, int> */
    /**
     * @param  LengthAwarePaginator<int, mixed>  $paginator
     * @return array{current_page: int, per_page: int, total: int, last_page: int}
     */
    private function paginationMeta(LengthAwarePaginator $paginator): array
    {
        return [
            'current_page' => $paginator->currentPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
            'last_page' => $paginator->lastPage(),
        ];
    }

    /** @return array<string, string|null> */
    /**
     * @param  LengthAwarePaginator<int, mixed>  $paginator
     * @return array{first: string, last: string, prev: string|null, next: string|null}
     */
    private function paginationLinks(LengthAwarePaginator $paginator): array
    {
        return [
            'first' => $paginator->url(1),
            'last' => $paginator->url($paginator->lastPage()),
            'prev' => $paginator->previousPageUrl(),
            'next' => $paginator->nextPageUrl(),
        ];
    }
}
