<x-app-layout>
    @php
        $readOnlyToolNames = collect($availableTools)->where('is_write', false)->pluck('name')->values()->toArray();
        $allToolNames = collect($availableTools)->pluck('name')->values()->toArray();
    @endphp

    <script>
        window.__mcpPageDefaults = {
            allCatalog: @json($availableTools),
            readOnlyNames: @json($readOnlyToolNames),
            allNames: @json($allToolNames),
            createMode: @json(old('mode', 'readonly')),
            createScope: @json(old('tool_scope', 'all')),
            createSelected: @json(old('allowed_tools', []))
        };
    </script>

    <div class="py-6 sm:py-10" x-data="{
        activeTab: 'claude',
        copied: '',
        allCatalog: window.__mcpPageDefaults.allCatalog,
        readOnlyNames: window.__mcpPageDefaults.readOnlyNames,
        allNames: window.__mcpPageDefaults.allNames,

        // Create form tool selector state
        createMode: window.__mcpPageDefaults.createMode,
        createScope: window.__mcpPageDefaults.createScope,
        createSelected: window.__mcpPageDefaults.createSelected,
        createDropdownOpen: false,
        createSearch: '',

        // Edit existing token modal state
        editOpen: false,
        editActionUrl: '',
        editTokenName: '',
        editMode: 'readonly',
        editScope: 'all',
        editSelected: [],
        editSearch: '',

        copyText(text, key) {
            navigator.clipboard.writeText(text).then(() => {
                this.copied = key;
                setTimeout(() => this.copied = '', 2000);
            });
        },
        filteredTools(searchStr) {
            const q = (searchStr || '').trim().toLowerCase();
            if (!q) return this.allCatalog;
            return this.allCatalog.filter(t =>
                t.name.toLowerCase().includes(q) ||
                t.label.toLowerCase().includes(q) ||
                t.group.toLowerCase().includes(q) ||
                t.description.toLowerCase().includes(q)
            );
        },
        isToolPermittedInMode(tool, mode) {
            return mode === 'readwrite_draft' || !tool.is_write;
        },
        toggleTool(target, name, isWrite) {
            const mode = target === 'create' ? this.createMode : this.editMode;
            if (isWrite && mode !== 'readwrite_draft') return;

            if (target === 'create') {
                this.createScope = 'custom';
                if (this.createSelected.includes(name)) {
                    this.createSelected = this.createSelected.filter(i => i !== name);
                } else {
                    this.createSelected = [...this.createSelected, name];
                }
            } else {
                this.editScope = 'custom';
                if (this.editSelected.includes(name)) {
                    this.editSelected = this.editSelected.filter(i => i !== name);
                } else {
                    this.editSelected = [...this.editSelected, name];
                }
            }
        },
        selectPreset(target, preset) {
            const mode = target === 'create' ? this.createMode : this.editMode;
            const permitted = mode === 'readwrite_draft' ? [...this.allNames] : [...this.readOnlyNames];
            let list = [];
            if (preset === 'all') {
                list = permitted;
            } else if (preset === 'readonly') {
                list = [...this.readOnlyNames];
            }
            if (target === 'create') {
                this.createScope = 'custom';
                this.createSelected = list;
            } else {
                this.editScope = 'custom';
                this.editSelected = list;
            }
        },
        onModeChange(target) {
            if (target === 'create' && this.createMode === 'readonly') {
                this.createSelected = this.createSelected.filter(n => this.readOnlyNames.includes(n));
            }
            if (target === 'edit' && this.editMode === 'readonly') {
                this.editSelected = this.editSelected.filter(n => this.readOnlyNames.includes(n));
            }
        },
        summaryLabel(scope, mode, selected) {
            if (scope === 'all') {
                const cnt = mode === 'readwrite_draft' ? this.allNames.length : this.readOnlyNames.length;
                return 'All Permitted Tools (' + cnt + ' tools)';
            }
            if (!selected || selected.length === 0) {
                return 'No tools selected (Pick tools below)';
            }
            if (selected.length <= 2) {
                return selected.length + ' Selected: ' + selected.join(', ');
            }
            return selected.length + ' Tools Selected';
        },
        openEditModalFromBtn(el) {
            const d = JSON.parse(el.getAttribute('data-token-config'));
            this.editActionUrl = d.url;
            this.editTokenName = d.name;
            this.editMode = d.mode;
            if (Array.isArray(d.allowedTools)) {
                this.editScope = 'custom';
                this.editSelected = [...d.allowedTools];
            } else {
                this.editScope = 'all';
                this.editSelected = [];
            }
            this.editSearch = '';
            this.editOpen = true;
        }
    }">
        <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8 space-y-6">

            <!-- Header -->
            <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700 p-5 sm:p-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2.5">
                        <span class="p-2 rounded-xl bg-indigo-100 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                            </svg>
                        </span>
                        <div>
                            <h2 class="text-xl font-black text-gray-900 dark:text-white flex items-center gap-2">
                                <span>MCP / External AI Connectors</span>
                                <span class="text-[10px] font-black uppercase px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300 border border-emerald-300 dark:border-emerald-700">
                                    Claude • ChatGPT • Gemini
                                </span>
                            </h2>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                                Connect external AI assistants securely via Bearer tokens with Spatie role permissions, custom per-token tool selection, warehouse locking, dry-run confirmations, and full audit logging.
                            </p>
                        </div>
                    </div>
                </div>
                <div class="flex items-center gap-2 text-xs">
                    <a href="{{ route('mcp.openapi') }}" target="_blank"
                        class="px-3 py-2 rounded-xl bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-200 font-bold transition">
                        View OpenAPI 3.1 Schema
                    </a>
                </div>
            </div>

            <!-- Alerts -->
            @if (session('success'))
                <div class="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-300 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 text-sm font-bold">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('plain_mcp_token'))
                <div class="p-5 rounded-2xl bg-amber-50 dark:bg-amber-950/50 border-2 border-amber-400 dark:border-amber-700 shadow-md">
                    <div class="text-xs font-black uppercase tracking-wider text-amber-800 dark:text-amber-300 mb-2">
                        Copy Your New Secret MCP Token Now (Shown Once Only):
                    </div>
                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                        <code class="flex-1 px-3 py-2.5 rounded-xl bg-white dark:bg-gray-900 border border-amber-300 dark:border-amber-800 font-mono text-xs font-bold text-gray-900 dark:text-emerald-300 break-all">
                            {{ session('plain_mcp_token') }}
                        </code>
                        <button type="button"
                            @click="copyText('{{ session('plain_mcp_token') }}', 'new_token')"
                            class="px-4 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-black uppercase tracking-wider transition shrink-0">
                            <span x-text="copied === 'new_token' ? 'Copied!' : 'Copy Token'"></span>
                        </button>
                    </div>
                </div>
            @endif

            @if ($errors->any())
                <div class="p-4 rounded-xl bg-rose-50 dark:bg-rose-950/50 border border-rose-300 dark:border-rose-800 text-rose-700 dark:text-rose-300 text-xs font-bold">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Left: Create Token Form & Security Rules -->
                <div class="space-y-6">
                    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700 p-5">
                        <h3 class="text-sm font-black uppercase tracking-wider text-gray-900 dark:text-gray-100 mb-4">
                            Generate New AI Token
                        </h3>
                        <form action="{{ route('mcp-tokens.store') }}" method="POST" class="space-y-4">
                            @csrf
                            <div>
                                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">Connector Name *</label>
                                <input type="text" name="name" value="{{ old('name') }}" required placeholder="e.g. Claude Desktop / ChatGPT Ops"
                                    class="w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 text-xs focus:ring-indigo-500 focus:border-indigo-500">
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">Access Mode *</label>
                                <select name="mode" x-model="createMode" @change="onModeChange('create')"
                                    class="w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 text-xs font-semibold focus:ring-indigo-500 focus:border-indigo-500">
                                    <option value="readonly">Read-Only Analytics (Safest / Recommended)</option>
                                    <option value="readwrite_draft">Read + Confirmed Operations (POs, GRN, Products, Categories, Brands, Payments, Quotations)</option>
                                </select>
                                <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-1">
                                    Write tools enforce Laravel validation, dry-run confirmation (confirm=true), warehouse lock, and double-entry ledger safety.
                                </p>
                            </div>

                            <!-- Interactive Multi-Select Tool Dropdown -->
                            <div class="relative" @click.outside="createDropdownOpen = false">
                                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">
                                    Select Allowed MCP Tools
                                </label>
                                <input type="hidden" name="tool_scope" :value="createScope">
                                <template x-if="createScope === 'custom'">
                                    <div>
                                        <template x-for="toolSlug in createSelected" :key="toolSlug">
                                            <input type="hidden" name="allowed_tools[]" :value="toolSlug">
                                        </template>
                                    </div>
                                </template>

                                <button type="button" @click="createDropdownOpen = !createDropdownOpen"
                                    class="w-full flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-left text-xs font-semibold text-gray-800 dark:text-gray-100 hover:border-indigo-400 focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                                    <span class="truncate" x-text="summaryLabel(createScope, createMode, createSelected)"></span>
                                    <span class="flex items-center gap-1.5 shrink-0">
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-black uppercase"
                                            :class="createScope === 'all' ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-indigo-100 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300'"
                                            x-text="createScope === 'all' ? 'ALL' : createSelected.length"></span>
                                        <svg class="w-4 h-4 text-gray-400 transition-transform" :class="createDropdownOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                        </svg>
                                    </span>
                                </button>

                                <!-- Dropdown Panel -->
                                <div x-show="createDropdownOpen" x-cloak x-transition
                                    class="mt-1.5 rounded-2xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 shadow-xl p-3 space-y-2.5 z-30">
                                    <!-- Scope Toggle -->
                                    <div class="grid grid-cols-2 gap-1.5 bg-gray-100 dark:bg-gray-800 p-1 rounded-xl text-[11px] font-bold">
                                        <button type="button" @click="createScope = 'all'"
                                            :class="createScope === 'all' ? 'bg-white dark:bg-gray-700 text-indigo-600 dark:text-indigo-300 shadow-sm' : 'text-gray-500 dark:text-gray-400'"
                                            class="py-1.5 px-2 rounded-lg transition text-center">
                                            All Tools in Mode
                                        </button>
                                        <button type="button" @click="createScope = 'custom'"
                                            :class="createScope === 'custom' ? 'bg-white dark:bg-gray-700 text-indigo-600 dark:text-indigo-300 shadow-sm' : 'text-gray-500 dark:text-gray-400'"
                                            class="py-1.5 px-2 rounded-lg transition text-center">
                                            Pick Specific Tools
                                        </button>
                                    </div>

                                    <!-- Search + Quick Presets -->
                                    <div class="space-y-2">
                                        <input type="text" x-model="createSearch" placeholder="Search tools (e.g. payment, product, po)..."
                                            class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100 text-xs py-1.5 px-2.5 focus:ring-indigo-500 focus:border-indigo-500">
                                        <div class="flex flex-wrap items-center gap-1.5 text-[10px] font-bold">
                                            <button type="button" @click="selectPreset('create', 'all')"
                                                class="px-2 py-1 rounded-md bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 hover:bg-indigo-100">
                                                Select All Permitted
                                            </button>
                                            <button type="button" @click="selectPreset('create', 'readonly')"
                                                class="px-2 py-1 rounded-md bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 hover:bg-emerald-100">
                                                Read-Only Only
                                            </button>
                                            <button type="button" @click="selectPreset('create', 'none')"
                                                class="px-2 py-1 rounded-md bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300 hover:bg-gray-200">
                                                Clear
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Tools Checkboxes -->
                                    <div class="max-h-64 overflow-y-auto divide-y divide-gray-100 dark:divide-gray-800 pr-1">
                                        <template x-for="tool in filteredTools(createSearch)" :key="tool.name">
                                            <label @click.prevent="toggleTool('create', tool.name, tool.is_write)"
                                                class="flex items-start gap-2.5 py-2 px-1.5 rounded-lg transition"
                                                :class="isToolPermittedInMode(tool, createMode) ? 'cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-800/70' : 'opacity-45 cursor-not-allowed'">
                                                <input type="checkbox"
                                                    :checked="createScope === 'all' ? isToolPermittedInMode(tool, createMode) : createSelected.includes(tool.name)"
                                                    :disabled="!isToolPermittedInMode(tool, createMode)"
                                                    class="mt-0.5 rounded border-gray-300 dark:border-gray-600 text-indigo-600 focus:ring-indigo-500">
                                                <div class="flex-1 min-w-0">
                                                    <div class="flex items-center gap-1.5 flex-wrap">
                                                        <span class="text-xs font-bold text-gray-900 dark:text-gray-100" x-text="tool.label"></span>
                                                        <span class="px-1.5 py-0.2 rounded text-[9px] font-black uppercase"
                                                            :class="tool.is_write ? 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300' : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300'"
                                                            x-text="tool.is_write ? 'Write' : 'Read'"></span>
                                                        <span class="text-[10px] font-mono text-gray-400" x-text="tool.name"></span>
                                                    </div>
                                                    <div class="text-[10px] text-gray-500 dark:text-gray-400 line-clamp-1" x-text="tool.group"></div>
                                                </div>
                                            </label>
                                        </template>
                                    </div>
                                    <div class="pt-1 border-t border-gray-100 dark:border-gray-800 flex justify-end">
                                        <button type="button" @click="createDropdownOpen = false"
                                            class="px-3 py-1 rounded-lg bg-indigo-600 text-white text-[11px] font-bold hover:bg-indigo-700">
                                            Done
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">Expiry (Days, optional)</label>
                                <input type="number" name="expires_days" value="{{ old('expires_days') }}" min="1" max="3650" placeholder="Never expires if left blank"
                                    class="w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 text-xs focus:ring-indigo-500 focus:border-indigo-500">
                            </div>

                            <button type="submit"
                                class="w-full py-2.5 px-4 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-black uppercase tracking-wider transition shadow-md">
                                Create MCP Token
                            </button>
                        </form>
                    </div>

                    <!-- Security Safeguards Box -->
                    <div class="bg-emerald-50/70 dark:bg-emerald-950/30 rounded-2xl border border-emerald-200 dark:border-emerald-800 p-5 text-xs space-y-2.5">
                        <div class="font-black uppercase tracking-wider text-emerald-800 dark:text-emerald-300">
                            Built-in Guardrails
                        </div>
                        <ul class="space-y-1.5 text-emerald-900/90 dark:text-emerald-200/90 list-disc list-inside">
                            <li><strong>Per-Token Tool Lock:</strong> Only tools you select in the dropdown are visible and executable.</li>
                            <li><strong>Zero Direct SQL:</strong> Only structured, Laravel-validated tools execute.</li>
                            <li><strong>Permission &amp; Warehouse Scoped:</strong> Enforces your Spatie role &amp; shop warehouse lock.</li>
                            <li><strong>No Destructive Ops:</strong> Delete Sale/Purchase/Payment, Ledger edits, and User/Settings edits are blocked.</li>
                            <li><strong>Full Audit Trail:</strong> Every external AI call is logged in Audit Logs.</li>
                        </ul>
                    </div>
                </div>

                <!-- Right: Tokens List & Connection Snippets -->
                <div class="lg:col-span-2 space-y-6">
                    <!-- Active Tokens Table -->
                    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden">
                        <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-700 flex items-center justify-between">
                            <h3 class="text-sm font-black uppercase tracking-wider text-gray-900 dark:text-gray-100">
                                Issued Connector Tokens
                            </h3>
                            <span class="text-xs font-mono text-gray-500">{{ $tokens->count() }} token(s)</span>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs divide-y divide-gray-200 dark:divide-gray-700">
                                <thead class="bg-gray-50 dark:bg-gray-900/60 text-gray-500 dark:text-gray-400 uppercase font-bold">
                                    <tr>
                                        <th class="px-4 py-3">Name &amp; Prefix</th>
                                        <th class="px-4 py-3">Owner</th>
                                        <th class="px-4 py-3">Mode &amp; Selected Tools</th>
                                        <th class="px-4 py-3">Last Used</th>
                                        <th class="px-4 py-3 text-right">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                    @forelse ($tokens as $tok)
                                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/40">
                                            <td class="px-4 py-3">
                                                <div class="font-bold text-gray-900 dark:text-gray-100">{{ $tok->name }}</div>
                                                <div class="text-[11px] font-mono text-gray-400">{{ $tok->token_prefix }}...</div>
                                            </td>
                                            <td class="px-4 py-3 text-gray-700 dark:text-gray-300 font-semibold">
                                                {{ $tok->user->name ?? 'User' }}
                                            </td>
                                            <td class="px-4 py-3 space-y-1">
                                                <div class="flex flex-wrap items-center gap-1">
                                                    @if ($tok->mode === 'readwrite_draft')
                                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase bg-indigo-100 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300">
                                                            Read + Confirmed Ops
                                                        </span>
                                                    @else
                                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300">
                                                            Read-Only
                                                        </span>
                                                    @endif
                                                    @if (!$tok->is_active)
                                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-gray-200 text-gray-600">Paused</span>
                                                    @endif
                                                </div>
                                                <div>
                                                    @if ($tok->hasCustomToolRestriction())
                                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300"
                                                            title="{{ implode(', ', $tok->allowed_tools ?? []) }}">
                                                            Custom: {{ count($tok->allowed_tools ?? []) }} tool(s)
                                                        </span>
                                                    @else
                                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-semibold bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300">
                                                            All Tools in Mode
                                                        </span>
                                                    @endif
                                                </div>
                                            </td>
                                            <td class="px-4 py-3 text-gray-500 dark:text-gray-400">
                                                @if ($tok->last_used_at)
                                                    <div>{{ $tok->last_used_at->diffForHumans() }}</div>
                                                    <div class="text-[10px] font-mono">{{ $tok->last_used_ip }}</div>
                                                @else
                                                    <span class="italic text-gray-400">Never used</span>
                                                @endif
                                            </td>
                                            <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                                                <button type="button"
                                                    data-token-config="{{ json_encode(['url' => route('mcp-tokens.update-tools', $tok), 'name' => $tok->name, 'mode' => $tok->mode, 'allowedTools' => $tok->allowed_tools]) }}"
                                                    @click="openEditModalFromBtn($el)"
                                                    class="text-xs font-bold text-amber-600 dark:text-amber-400 hover:underline">
                                                    Select Tools
                                                </button>
                                                <form action="{{ route('mcp-tokens.toggle', $tok) }}" method="POST" class="inline">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="text-xs font-bold text-indigo-600 hover:underline">
                                                        {{ $tok->is_active ? 'Pause' : 'Activate' }}
                                                    </button>
                                                </form>
                                                <form action="{{ route('mcp-tokens.destroy', $tok) }}" method="POST" class="inline"
                                                    onsubmit="return confirm('Revoke and delete this MCP token permanently?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="text-xs font-bold text-rose-600 hover:underline">
                                                        Revoke
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="px-4 py-8 text-center text-gray-500 italic">
                                                No MCP tokens issued yet. Create one on the left to connect Claude, ChatGPT, or Gemini.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Setup Guides for Claude, ChatGPT, Gemini -->
                    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700 p-5">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-4 border-b border-gray-100 dark:border-gray-700 pb-3">
                            <h3 class="text-sm font-black uppercase tracking-wider text-gray-900 dark:text-gray-100">
                                Connection Setup Guide
                            </h3>
                            <div class="flex gap-1.5 text-xs">
                                <button type="button" @click="activeTab = 'claude'"
                                    :class="activeTab === 'claude' ? 'bg-indigo-600 text-white' : 'bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300'"
                                    class="px-3 py-1 rounded-lg font-bold transition">Claude</button>
                                <button type="button" @click="activeTab = 'gemini'"
                                    :class="activeTab === 'gemini' ? 'bg-indigo-600 text-white' : 'bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300'"
                                    class="px-3 py-1 rounded-lg font-bold transition">Gemini / Antigravity</button>
                                <button type="button" @click="activeTab = 'chatgpt'"
                                    :class="activeTab === 'chatgpt' ? 'bg-indigo-600 text-white' : 'bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300'"
                                    class="px-3 py-1 rounded-lg font-bold transition">ChatGPT Actions</button>
                            </div>
                        </div>

                        <!-- Claude MCP JSON -->
                        <div x-show="activeTab === 'claude'" class="space-y-3 text-xs">
                            <p class="text-gray-600 dark:text-gray-300">
                                Add this remote MCP server in <strong>Claude Connectors</strong> or <code>claude_desktop_config.json</code> (via <code>mcp-remote</code> or Streamable HTTP):
                            </p>
                            <pre class="p-3.5 rounded-xl bg-gray-900 text-emerald-300 font-mono text-[11px] overflow-x-auto">{
  "mcpServers": {
    "invenco-erp": {
      "command": "npx",
      "args": [
        "-y",
        "mcp-remote",
        "{{ $baseUrl }}/mcp",
        "--header",
        "Authorization: Bearer YOUR_MCP_TOKEN"
      ]
    }
  }
}</pre>
                        </div>

                        <!-- Gemini / Antigravity MCP JSON -->
                        <div x-show="activeTab === 'gemini'" x-cloak class="space-y-3 text-xs">
                            <p class="text-gray-600 dark:text-gray-300">
                                Add this entry to your <strong>Gemini CLI / Antigravity</strong> <code>mcp_config.json</code>:
                            </p>
                            <pre class="p-3.5 rounded-xl bg-gray-900 text-sky-300 font-mono text-[11px] overflow-x-auto">{
  "mcpServers": {
    "invenco-erp": {
      "url": "{{ $baseUrl }}/mcp",
      "headers": {
        "Authorization": "Bearer YOUR_MCP_TOKEN"
      }
    }
  }
}</pre>
                        </div>

                        <!-- ChatGPT Custom GPT Actions -->
                        <div x-show="activeTab === 'chatgpt'" x-cloak class="space-y-3 text-xs">
                            <p class="text-gray-600 dark:text-gray-300">
                                In <strong>ChatGPT → Create Custom GPT → Configure → Actions</strong>:
                            </p>
                            <ol class="list-decimal list-inside space-y-1.5 text-gray-700 dark:text-gray-300">
                                <li>Click <strong>Import from URL</strong> and paste: <code class="px-1.5 py-0.5 bg-gray-100 dark:bg-gray-900 rounded font-mono text-indigo-600 dark:text-indigo-400">{{ $baseUrl }}/mcp/openapi.json</code></li>
                                <li>Set <strong>Authentication → API Key → Auth Type: Bearer</strong> and paste your MCP token.</li>
                                <li>Also works with ChatGPT MCP connectors via endpoint: <code class="px-1.5 py-0.5 bg-gray-100 dark:bg-gray-900 rounded font-mono">{{ $baseUrl }}/mcp</code></li>
                            </ol>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal: Edit Allowed Tools for Existing Token -->
        <div x-show="editOpen" x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm p-4">
            <div @click.outside="editOpen = false"
                class="w-full max-w-xl bg-white dark:bg-gray-800 rounded-2xl shadow-2xl border border-gray-200 dark:border-gray-700 overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-black uppercase tracking-wider text-gray-900 dark:text-white">
                            Select Tools for Token: <span class="text-indigo-600 dark:text-indigo-400" x-text="editTokenName"></span>
                        </h3>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400">
                            Changes take effect immediately without regenerating the Bearer token.
                        </p>
                    </div>
                    <button type="button" @click="editOpen = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 text-lg font-bold">&times;</button>
                </div>

                <form :action="editActionUrl" method="POST" class="p-5 space-y-4">
                    @csrf
                    @method('PATCH')

                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">Access Mode *</label>
                        <select name="mode" x-model="editMode" @change="onModeChange('edit')"
                            class="w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 text-xs font-semibold">
                            <option value="readonly">Read-Only Analytics</option>
                            <option value="readwrite_draft">Read + Confirmed Operations</option>
                        </select>
                    </div>

                    <input type="hidden" name="tool_scope" :value="editScope">
                    <template x-if="editScope === 'custom'">
                        <div>
                            <template x-for="toolSlug in editSelected" :key="toolSlug">
                                <input type="hidden" name="allowed_tools[]" :value="toolSlug">
                            </template>
                        </div>
                    </template>

                    <div class="space-y-2.5">
                        <div class="flex items-center justify-between">
                            <label class="text-xs font-bold text-gray-700 dark:text-gray-300">Tool Access Dropdown *</label>
                            <span class="text-[11px] font-bold text-indigo-600 dark:text-indigo-400" x-text="summaryLabel(editScope, editMode, editSelected)"></span>
                        </div>

                        <div class="grid grid-cols-2 gap-1.5 bg-gray-100 dark:bg-gray-900 p-1 rounded-xl text-[11px] font-bold">
                            <button type="button" @click="editScope = 'all'"
                                :class="editScope === 'all' ? 'bg-white dark:bg-gray-700 text-indigo-600 dark:text-indigo-300 shadow-sm' : 'text-gray-500'"
                                class="py-1.5 px-2 rounded-lg transition text-center">
                                All Tools in Mode
                            </button>
                            <button type="button" @click="editScope = 'custom'"
                                :class="editScope === 'custom' ? 'bg-white dark:bg-gray-700 text-indigo-600 dark:text-indigo-300 shadow-sm' : 'text-gray-500'"
                                class="py-1.5 px-2 rounded-lg transition text-center">
                                Pick Specific Tools
                            </button>
                        </div>

                        <input type="text" x-model="editSearch" placeholder="Search tools..."
                            class="w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 text-xs py-2 px-3">

                        <div class="flex flex-wrap gap-1.5 text-[10px] font-bold">
                            <button type="button" @click="selectPreset('edit', 'all')"
                                class="px-2.5 py-1 rounded-lg bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300">Select All Permitted</button>
                            <button type="button" @click="selectPreset('edit', 'readonly')"
                                class="px-2.5 py-1 rounded-lg bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300">Read-Only Only</button>
                            <button type="button" @click="selectPreset('edit', 'none')"
                                class="px-2.5 py-1 rounded-lg bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300">Clear</button>
                        </div>

                        <div class="max-h-64 overflow-y-auto border border-gray-200 dark:border-gray-700 rounded-xl divide-y divide-gray-100 dark:divide-gray-700 p-2">
                            <template x-for="tool in filteredTools(editSearch)" :key="'edit-' + tool.name">
                                <label @click.prevent="toggleTool('edit', tool.name, tool.is_write)"
                                    class="flex items-start gap-2.5 py-2 px-2 rounded-lg transition"
                                    :class="isToolPermittedInMode(tool, editMode) ? 'cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-700/40' : 'opacity-45 cursor-not-allowed'">
                                    <input type="checkbox"
                                        :checked="editScope === 'all' ? isToolPermittedInMode(tool, editMode) : editSelected.includes(tool.name)"
                                        :disabled="!isToolPermittedInMode(tool, editMode)"
                                        class="mt-0.5 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <span class="text-xs font-bold text-gray-900 dark:text-gray-100" x-text="tool.label"></span>
                                            <span class="px-1.5 py-0.2 rounded text-[9px] font-black uppercase"
                                                :class="tool.is_write ? 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300' : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300'"
                                                x-text="tool.is_write ? 'Write' : 'Read'"></span>
                                            <span class="text-[10px] font-mono text-gray-400" x-text="tool.name"></span>
                                        </div>
                                        <div class="text-[10px] text-gray-500 dark:text-gray-400" x-text="tool.group"></div>
                                    </div>
                                </label>
                            </template>
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-2 border-t border-gray-100 dark:border-gray-700">
                        <button type="button" @click="editOpen = false"
                            class="px-4 py-2 rounded-xl bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-200 text-xs font-bold">
                            Cancel
                        </button>
                        <button type="submit"
                            class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-black uppercase tracking-wider">
                            Save Tool Selection
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
