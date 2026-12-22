<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Support\Paginacao;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class AuditLogController extends Controller
{
    public function index(Request $request): Response
    {
        $eventos = AuditLog::query()->distinct()->orderBy('event')->pluck('event');
        $data = (string) $request->query('data', '');

        $filtros = [
            'busca' => trim((string) $request->query('busca', '')),
            'evento' => $eventos->contains($request->query('evento')) ? (string) $request->query('evento') : '',
            'usuario' => ctype_digit((string) $request->query('usuario')) ? (string) $request->query('usuario') : '',
            'data' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $data) ? $data : '',
        ];

        $registros = AuditLog::query()
            ->with('user:id,name')
            ->when($filtros['busca'] !== '', fn ($q) => $q->where('description', 'like', '%'.$filtros['busca'].'%'))
            ->when($filtros['evento'] !== '', fn ($q) => $q->where('event', $filtros['evento']))
            ->when($filtros['usuario'] !== '', fn ($q) => $q->where('user_id', (int) $filtros['usuario']))
            ->when($filtros['data'] !== '', function ($q) use ($filtros) {
                $dia = Carbon::createFromFormat('Y-m-d', $filtros['data']);
                $q->whereBetween('created_at', [$dia->copy()->startOfDay(), $dia->copy()->endOfDay()]);
            })
            ->latest('created_at')
            ->latest('id')
            ->paginate(Paginacao::porPagina($request))
            ->onEachSide(1)
            ->withQueryString()
            ->through(fn (AuditLog $log) => [
                'id' => $log->id,
                'quando' => $log->created_at?->format('d/m/Y H:i:s'),
                'usuario' => $log->user?->name,
                'event' => $log->event,
                'event_label' => $log->eventLabel(),
                'description' => $log->description,
                'registro' => $log->auditableLabel(),
                'ip' => $log->ip_address,
                'changes' => $log->changes ?: null,
            ]);

        return Inertia::render('audit-logs/index', [
            'registros' => $registros,
            'filtros' => $filtros,
            'opcoes' => [
                'eventos' => $eventos->map(fn ($e) => ['value' => $e, 'label' => AuditLog::EVENT_LABELS[$e] ?? $e])->values(),
                'usuarios' => User::orderBy('name')->get(['id', 'name'])->map(fn (User $u) => ['value' => $u->id, 'label' => $u->name]),
            ],
        ]);
    }
}
