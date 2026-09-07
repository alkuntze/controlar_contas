<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

/**
 * Registro de auditoria para ações sensíveis do sistema (autenticação,
 * ACL e CRUD financeiro). Consultável na tela Auditoria (Administrador).
 */
class Audit
{
    /**
     * Campos que nunca devem ser gravados em texto no log, mesmo que
     * façam parte do model (ex.: senha de usuário).
     */
    private const REDACTED_FIELDS = ['password', 'remember_token'];

    public static function created(Model $model, ?string $description = null): void
    {
        $changes = self::redact($model->getAttributes());
        unset($changes['id'], $changes['created_at'], $changes['updated_at']);

        static::record('created', $model, $description ?? class_basename($model).' criado(a)', $changes ?: null);
    }

    /**
     * Deve ser chamado logo após o save/update, com o snapshot original
     * (`$model->getOriginal()`) capturado ANTES da alteração.
     */
    public static function updated(Model $model, array $original, ?string $description = null): void
    {
        $changes = [];

        foreach ($model->getChanges() as $key => $newValue) {
            if (in_array($key, ['updated_at', ...self::REDACTED_FIELDS], true)) {
                continue;
            }

            $changes[$key] = ['old' => $original[$key] ?? null, 'new' => $newValue];
        }

        if (empty($changes)) {
            return;
        }

        static::record('updated', $model, $description ?? class_basename($model).' atualizado(a)', $changes);
    }

    public static function deleted(Model $model, ?string $description = null): void
    {
        $changes = self::redact($model->getAttributes());

        static::record('deleted', $model, $description ?? class_basename($model).' excluído(a)', $changes ?: null);
    }

    /**
     * Eventos sem um model "dono" direto (login, login_failed, logout).
     */
    public static function event(string $event, string $description, ?Model $subject = null, array $changes = []): void
    {
        static::record($event, $subject, $description, $changes ?: null);
    }

    private static function record(string $event, ?Model $subject, string $description, ?array $changes): void
    {
        AuditLog::create([
            'user_id' => auth()->id(),
            'event' => $event,
            'auditable_type' => $subject?->getMorphClass(),
            'auditable_id' => $subject?->getKey(),
            'description' => $description,
            'changes' => $changes,
            'ip_address' => request()->ip(),
            'user_agent' => substr((string) request()->userAgent(), 0, 255),
            'created_at' => now(),
        ]);
    }

    private static function redact(array $attributes): array
    {
        return collect($attributes)->except(self::REDACTED_FIELDS)->toArray();
    }
}
