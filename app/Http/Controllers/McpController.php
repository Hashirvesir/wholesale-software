<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\McpToken;
use App\Services\Mcp\McpToolRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Stateless MCP JSON-RPC 2.0 & OpenAPI REST gateway for Claude, ChatGPT, and Gemini.
 */
class McpController extends Controller
{
    public function __construct(protected McpToolRegistry $registry)
    {
    }

    /**
     * Handle MCP Streamable HTTP / JSON-RPC 2.0 requests (POST /mcp) and discovery (GET /mcp).
     */
    public function handle(Request $request)
    {
        $token = $this->authenticate($request);
        if (!$token) {
            return response()->json([
                'jsonrpc' => '2.0',
                'id' => $request->input('id'),
                'error' => [
                    'code' => -32001,
                    'message' => 'Unauthorized: Invalid, inactive, or expired MCP Bearer token.',
                ],
            ], 401);
        }

        if ($request->isMethod('delete')) {
            return response()->noContent();
        }

        if ($request->isMethod('get')) {
            return response()->json([
                'server' => 'invenco-wholesaler-mcp',
                'version' => '1.0.0',
                'protocol' => '2024-11-05',
                'token_mode' => $token->mode,
                'user' => $token->user->name,
                'tools_count' => count($this->registry->listToolsForToken($token)),
            ]);
        }

        $payload = $request->json()->all();
        $id = $payload['id'] ?? null;
        $method = $payload['method'] ?? '';
        $params = $payload['params'] ?? [];

        try {
            return match ($method) {
                'initialize' => $this->rpcResult($id, [
                    'protocolVersion' => '2024-11-05',
                    'capabilities' => [
                        'tools' => ['listChanged' => false],
                        'resources' => ['subscribe' => false, 'listChanged' => false],
                        'prompts' => ['listChanged' => false],
                    ],
                    'serverInfo' => [
                        'name' => 'invenco-wholesaler-mcp',
                        'version' => '1.1.0',
                    ],
                    'instructions' => 'For any write operation (products, categories, brands, purchase orders, GRN receiving, payments, quotation drafts): ALWAYS call with confirm=false first to inspect and show the dry-run preview, obtain explicit user confirmation, then call with confirm=true. After every completed operation, explicitly list what_was_done, IDs, amounts, and before/after changes to the user.',
                ]),
                'notifications/initialized', 'ping' => $id !== null
                    ? $this->rpcResult($id, new \stdClass())
                    : response()->noContent(),
                'tools/list' => $this->rpcResult($id, [
                    'tools' => $this->registry->listToolsForToken($token),
                ]),
                'tools/call' => $this->handleToolCall($id, $params, $token, $request),
                'resources/list' => $this->rpcResult($id, ['resources' => []]),
                'prompts/list' => $this->rpcResult($id, ['prompts' => []]),
                default => $this->rpcError($id, -32601, "Method not found: {$method}"),
            };
        } catch (\Throwable $e) {
            return $this->rpcError($id, -32603, $e->getMessage());
        }
    }

    /**
     * Public OpenAPI 3.1 schema for ChatGPT Custom GPT Actions and Gemini Extensions.
     */
    public function openApi(Request $request): JsonResponse
    {
        return response()->json($this->registry->toOpenApiSpec($request->getSchemeAndHttpHost()));
    }

    /**
     * Direct REST action endpoint (/mcp/tools/{tool}) for OpenAPI clients (ChatGPT Actions).
     */
    public function executeToolRest(Request $request, string $tool): JsonResponse
    {
        $token = $this->authenticate($request);
        if (!$token) {
            return response()->json(['error' => 'Unauthorized MCP token'], 401);
        }

        try {
            $args = $request->all();
            $result = $this->registry->execute($tool, $args, $token);
            $this->recordMcpAudit($token, $tool, $args, $request);

            return response()->json([
                'success' => true,
                'tool' => $tool,
                'data' => $result,
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()], 422);
        } catch (\RuntimeException $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()], 403);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    protected function handleToolCall($id, array $params, McpToken $token, Request $request): JsonResponse
    {
        $toolName = (string) ($params['name'] ?? '');
        $arguments = is_array($params['arguments'] ?? null) ? $params['arguments'] : [];

        try {
            $result = $this->registry->execute($toolName, $arguments, $token);
            $this->recordMcpAudit($token, $toolName, $arguments, $request);

            return $this->rpcResult($id, [
                'content' => [
                    [
                        'type' => 'text',
                        'text' => json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
                    ],
                ],
                'isError' => false,
            ]);
        } catch (\Throwable $e) {
            return $this->rpcResult($id, [
                'content' => [
                    [
                        'type' => 'text',
                        'text' => json_encode(['error' => $e->getMessage()], JSON_UNESCAPED_UNICODE),
                    ],
                ],
                'isError' => true,
            ]);
        }
    }

    protected function authenticate(Request $request): ?McpToken
    {
        $plain = $request->bearerToken() ?: $request->header('X-MCP-Token');
        $token = McpToken::findByPlainToken($plain);

        if (!$token || !$token->isUsable()) {
            return null;
        }

        Auth::setUser($token->user);
        $token->forceFill([
            'last_used_at' => now(),
            'last_used_ip' => $request->ip(),
        ])->saveQuietly();

        return $token;
    }

    protected function recordMcpAudit(McpToken $token, string $toolName, array $arguments, Request $request): void
    {
        try {
            ActivityLog::create([
                'user_id' => $token->user_id,
                'activity' => "MCP Tool: {$toolName}",
                'module' => 'MCP Connector',
                'record_id' => $token->id,
                'old_payload' => null,
                'new_payload' => [
                    'token_name' => $token->name,
                    'mode' => $token->mode,
                    'arguments' => $arguments,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        } catch (\Throwable $e) {
            // Non-fatal audit logging failure
        }
    }

    protected function rpcResult($id, mixed $result): JsonResponse
    {
        return response()->json([
            'jsonrpc' => '2.0',
            'id' => $id,
            'result' => $result,
        ]);
    }

    protected function rpcError($id, int $code, string $message): JsonResponse
    {
        return response()->json([
            'jsonrpc' => '2.0',
            'id' => $id,
            'error' => [
                'code' => $code,
                'message' => $message,
            ],
        ]);
    }
}
