<?php

namespace App\Http\Controllers;

use App\Models\McpToken;
use App\Services\Mcp\McpToolRegistry;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Validation\Rule;

class McpTokenController extends Controller implements HasMiddleware
{
    public function __construct(protected McpToolRegistry $registry)
    {
    }

    public static function middleware(): array
    {
        return [
            new Middleware('permission:manage settings|manage users|access ai assistant'),
        ];
    }

    public function index(Request $request)
    {
        $query = McpToken::with('user')->latest();
        if (!auth()->user()->hasRole('Super Admin') && !auth()->user()->can('manage users')) {
            $query->where('user_id', auth()->id());
        }
        $tokens = $query->get();
        $baseUrl = $request->getSchemeAndHttpHost();
        $availableTools = $this->registry->getCatalogForUi();

        return view('mcp.index', compact('tokens', 'baseUrl', 'availableTools'));
    }

    public function store(Request $request)
    {
        $catalog = collect($this->registry->getCatalogForUi());
        $validNames = $catalog->pluck('name')->all();

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'mode' => 'required|in:readonly,readwrite_draft',
            'expires_days' => 'nullable|integer|min:1|max:3650',
            'tool_scope' => 'nullable|in:all,custom',
            'allowed_tools' => 'nullable|array',
            'allowed_tools.*' => ['string', Rule::in($validNames)],
        ]);

        $allowedTools = $this->resolveAllowedToolsPayload(
            $validated['mode'],
            $validated['tool_scope'] ?? 'all',
            $validated['allowed_tools'] ?? [],
            $catalog
        );

        $pair = McpToken::generateTokenPair();

        McpToken::create([
            'user_id' => auth()->id(),
            'name' => $validated['name'],
            'token_prefix' => $pair['prefix'],
            'token_hash' => $pair['hash'],
            'mode' => $validated['mode'],
            'allowed_tools' => $allowedTools,
            'is_active' => true,
            'expires_at' => !empty($validated['expires_days'])
                ? now()->addDays((int) $validated['expires_days'])
                : null,
        ]);

        return redirect()->route('mcp-tokens.index')
            ->with('plain_mcp_token', $pair['plain'])
            ->with('success', 'MCP Connector Token generated! Copy it now — it will not be shown again.');
    }

    public function updateTools(Request $request, McpToken $mcpToken)
    {
        if ($mcpToken->user_id !== auth()->id() && !auth()->user()->hasRole('Super Admin') && !auth()->user()->can('manage users')) {
            abort(403);
        }

        $catalog = collect($this->registry->getCatalogForUi());
        $validNames = $catalog->pluck('name')->all();

        $validated = $request->validate([
            'mode' => 'required|in:readonly,readwrite_draft',
            'tool_scope' => 'required|in:all,custom',
            'allowed_tools' => 'nullable|array',
            'allowed_tools.*' => ['string', Rule::in($validNames)],
        ]);

        $allowedTools = $this->resolveAllowedToolsPayload(
            $validated['mode'],
            $validated['tool_scope'],
            $validated['allowed_tools'] ?? [],
            $catalog
        );

        $mcpToken->update([
            'mode' => $validated['mode'],
            'allowed_tools' => $allowedTools,
        ]);

        return back()->with('success', "Updated allowed tools and mode for '{$mcpToken->name}'.");
    }

    public function toggle(McpToken $mcpToken)
    {
        if ($mcpToken->user_id !== auth()->id() && !auth()->user()->hasRole('Super Admin') && !auth()->user()->can('manage users')) {
            abort(403);
        }

        $mcpToken->update(['is_active' => !$mcpToken->is_active]);

        return back()->with('success', 'MCP token status updated.');
    }

    public function destroy(McpToken $mcpToken)
    {
        if ($mcpToken->user_id !== auth()->id() && !auth()->user()->hasRole('Super Admin') && !auth()->user()->can('manage users')) {
            abort(403);
        }

        $mcpToken->delete();

        return back()->with('success', 'MCP token revoked and deleted.');
    }

    /**
     * Resolve allowed_tools payload: null means all mode-permitted tools; array restricts to chosen tools.
     *
     * @param  array<int, string>  $selected
     * @param  \Illuminate\Support\Collection<int, array<string, mixed>>  $catalog
     * @return array<int, string>|null
     */
    protected function resolveAllowedToolsPayload(string $mode, string $scope, array $selected, $catalog): ?array
    {
        if ($scope !== 'custom') {
            return null;
        }

        $readOnlyNames = $catalog->where('is_write', false)->pluck('name')->all();
        $filtered = array_values(array_unique(array_filter($selected, function ($name) use ($mode, $readOnlyNames) {
            if ($mode === 'readonly') {
                return in_array($name, $readOnlyNames, true);
            }
            return true;
        })));

        if (empty($filtered)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'allowed_tools' => 'Custom tool selection requires at least one permitted tool for the chosen Access Mode.',
            ]);
        }

        return $filtered;
    }
}
