<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class McpToken extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'token_prefix',
        'token_hash',
        'mode',
        'allowed_tools',
        'is_active',
        'last_used_at',
        'last_used_ip',
        'expires_at',
    ];

    protected $hidden = [
        'token_hash',
    ];

    protected $casts = [
        'allowed_tools' => 'array',
        'is_active' => 'boolean',
        'last_used_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Generate a plain token string and its prefix + SHA-256 hash.
     *
     * @return array{plain: string, prefix: string, hash: string}
     */
    public static function generateTokenPair(): array
    {
        $plain = 'inv_mcp_' . Str::random(40);
        return [
            'plain' => $plain,
            'prefix' => substr($plain, 0, 14),
            'hash' => hash('sha256', $plain),
        ];
    }

    /**
     * Locate an MCP token record from a raw Bearer token string.
     */
    public static function findByPlainToken(?string $plain): ?self
    {
        if (empty($plain)) {
            return null;
        }
        return static::with('user')
            ->where('token_hash', hash('sha256', trim($plain)))
            ->first();
    }

    /**
     * Check whether this token is active and not expired.
     */
    public function isUsable(): bool
    {
        if (!$this->is_active || !$this->user) {
            return false;
        }
        if ($this->expires_at && $this->expires_at->isPast()) {
            return false;
        }
        return true;
    }

    /**
     * Check whether this token permits draft write tools.
     */
    public function allowsWriteDrafts(): bool
    {
        return $this->mode === 'readwrite_draft';
    }

    /**
     * Check whether this token permits a specific MCP tool name.
     * When allowed_tools is null, all tools permitted by token mode & user permissions are allowed.
     */
    public function allowsTool(string $toolName): bool
    {
        if (!is_array($this->allowed_tools)) {
            return true;
        }
        return in_array($toolName, $this->allowed_tools, true);
    }

    public function hasCustomToolRestriction(): bool
    {
        return is_array($this->allowed_tools);
    }
}
