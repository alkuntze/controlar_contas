<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    public const UPDATED_AT = null;

    public const EVENT_LABELS = [
        'login' => 'Login',
        'login_failed' => 'Login falhou',
        'logout' => 'Logout',
        'created' => 'Criação',
        'updated' => 'Atualização',
        'deleted' => 'Exclusão',
        'roles_changed' => 'Papéis alterados',
        'permissions_changed' => 'Permissões alteradas',
    ];

    public const EVENT_BADGE_CLASSES = [
        'login' => 'bg-green-100 text-green-800',
        'login_failed' => 'bg-red-100 text-red-800',
        'logout' => 'bg-gray-100 text-gray-700',
        'created' => 'bg-blue-100 text-blue-800',
        'updated' => 'bg-amber-100 text-amber-800',
        'deleted' => 'bg-red-100 text-red-800',
        'roles_changed' => 'bg-purple-100 text-purple-800',
        'permissions_changed' => 'bg-purple-100 text-purple-800',
    ];

    public function eventLabel(): string
    {
        return self::EVENT_LABELS[$this->event] ?? $this->event;
    }

    public function eventBadgeClass(): string
    {
        return self::EVENT_BADGE_CLASSES[$this->event] ?? 'bg-gray-100 text-gray-700';
    }

    public function auditableLabel(): ?string
    {
        return $this->auditable_type ? class_basename($this->auditable_type).' #'.$this->auditable_id : null;
    }

    protected $fillable = [
        'user_id',
        'event',
        'auditable_type',
        'auditable_id',
        'description',
        'changes',
        'ip_address',
        'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'changes' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
