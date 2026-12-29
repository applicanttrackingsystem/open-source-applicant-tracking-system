<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ApiRecords;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * Lets an AI assistant look things up over the Model Context Protocol
 * (streamable HTTP, JSON answers only). Reading only: it can change nothing.
 */
class McpController extends Controller
{
    private const VERSIONS = ['2025-06-18', '2025-03-26'];

    public function __invoke(Request $request): JsonResponse|Response
    {
        $id = $request->input('id');
        $method = $request->input('method');

        // Notifications carry no id and expect no answer.
        if ($id === null) {
            return response()->noContent(202);
        }

        $asked = $request->input('params.protocolVersion');

        return match ($method) {
            'initialize' => $this->result($id, [
                'protocolVersion' => in_array($asked, self::VERSIONS, true) ? $asked : self::VERSIONS[0],
                'capabilities' => ['tools' => (object) []],
                'serverInfo' => ['name' => 'open-ats', 'version' => '1.0.0'],
            ]),
            'ping' => $this->result($id, (object) []),
            'tools/list' => $this->result($id, ['tools' => $this->tools()]),
            'tools/call' => $this->call($id, (string) $request->input('params.name'), (array) $request->input('params.arguments', [])),
            default => response()->json(['jsonrpc' => '2.0', 'id' => $id, 'error' => ['code' => -32601, 'message' => 'Method not found']]),
        };
    }

    /** @return array<int, array<string, mixed>> */
    private function tools(): array
    {
        $about = [
            'candidates' => 'Search candidates by name, email, job title, location or skill.',
            'jobs' => 'Search jobs by title, reference or location.',
            'clients' => 'Search clients by name or location.',
            'matches' => 'List which candidates are on which jobs and at what stage. Search by candidate name.',
        ];

        return collect($about)->map(fn (string $text, string $type) => [
            'name' => "search_{$type}",
            'description' => $text.' Leave search empty for the newest 25.',
            'inputSchema' => ['type' => 'object', 'properties' => ['search' => ['type' => 'string'], 'page' => ['type' => 'integer', 'minimum' => 1]]],
            'annotations' => ['readOnlyHint' => true],
        ])->values()->all();
    }

    private function call(mixed $id, string $name, array $arguments): JsonResponse
    {
        $type = str_starts_with($name, 'search_') ? substr($name, 7) : '';

        try {
            $search = $arguments['search'] ?? null;
            $page = ApiRecords::query($type, is_string($search) ? mb_substr($search, 0, 100) : null)
                ->orderByDesc('id')->paginate(25, page: max(1, (int) ($arguments['page'] ?? 1)));
            $text = json_encode(['total' => $page->total(), 'page' => $page->currentPage(), 'results' => collect($page->items())->map(fn ($record) => ApiRecords::present($record))->all()], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $failed = false;
        } catch (HttpExceptionInterface $exception) {
            $text = $exception->getMessage() ?: 'Unknown tool.';
            $failed = true;
        }

        return $this->result($id, ['content' => [['type' => 'text', 'text' => $text]], 'isError' => $failed]);
    }

    private function result(mixed $id, mixed $result): JsonResponse
    {
        return response()->json(['jsonrpc' => '2.0', 'id' => $id, 'result' => $result]);
    }
}
