<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Candidate;
use App\Models\Job;
use App\Services\ApiRecords;
use App\Services\MatchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RecordsController extends Controller
{
    public function index(Request $request, string $type): JsonResponse
    {
        $data = $request->validate(['search' => 'nullable|string|max:100', 'per_page' => 'nullable|integer|min:1|max:100', 'job_id' => 'nullable|integer']);
        $page = ApiRecords::query($type, $data['search'] ?? null)
            ->when($type === 'matches' && isset($data['job_id']), fn ($query) => $query->where('job_id', $data['job_id']))
            ->orderByDesc('id')->paginate($data['per_page'] ?? 25);

        return response()->json([
            'data' => collect($page->items())->map(fn ($record) => ApiRecords::present($record))->all(),
            'page' => $page->currentPage(), 'per_page' => $page->perPage(), 'total' => $page->total(), 'last_page' => $page->lastPage(),
        ]);
    }

    public function show(string $type, int $id): JsonResponse
    {
        return response()->json(['data' => ApiRecords::present(ApiRecords::query($type)->findOrFail($id))]);
    }

    public function storeCandidate(Request $request): JsonResponse
    {
        $this->mayWrite($request, 'candidates.create');
        $data = $request->validate([
            'full_name' => 'required|string|max:255',
            'email' => ['nullable', 'email', 'max:254', Rule::unique('candidates', 'email')->where('account_id', auth()->user()->account_id)->whereNull('deleted_at')],
            'phone' => 'nullable|string|max:30', 'location' => 'nullable|string|max:255', 'current_position' => 'nullable|string|max:255',
            'current_company' => 'nullable|string|max:255', 'description' => 'nullable|string|max:20000',
        ]);
        $candidate = Candidate::query()->create($data + ['source' => 'API', 'owner_id' => auth()->id(), 'created_by' => auth()->id()]);

        return response()->json(['data' => ApiRecords::present($candidate->load('skills'))], 201);
    }

    public function storeMatch(Request $request, MatchService $matches): JsonResponse
    {
        $this->mayWrite($request, 'matches.create');
        $data = $request->validate(['candidate_id' => 'required|integer', 'job_id' => 'required|integer']);
        $candidate = Candidate::query()->findOrFail($data['candidate_id']);
        $match = $matches->addToJob($candidate->id, Job::query()->findOrFail($data['job_id']));

        return response()->json(['data' => ApiRecords::present($match->load(['candidate', 'job', 'stage']))], 201);
    }

    private function mayWrite(Request $request, string $permission): void
    {
        abort_unless($request->attributes->get('api_token')->can_write, 403, 'This API key is read only.');
        abort_unless(auth()->user()->hasPermission($permission), 403, 'You do not have permission to do this.');
    }
}
