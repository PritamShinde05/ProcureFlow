<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\RfqQuote;
use App\Models\RfqQuoteItem;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditService
{
    private const REDACTED_KEYS = [
        'password',
        'remember_token',
        'token',
        'plain_text_token',
        'api_token',
        'secret',
    ];

    public static function record(
        User|Vendor|null $actor,
        string $event,
        Model $auditable,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?int $organizationId = null,
    ): AuditLog {
        $resolvedActor = $actor ?? self::resolveAuthenticatedActor();

        $orgId = $organizationId
            ?? ($auditable->organization_id ?? null)
            ?? ($resolvedActor instanceof User ? $resolvedActor->organization_id : null);

        $actorType = match (true) {
            $resolvedActor instanceof User => 'USER',
            $resolvedActor instanceof Vendor => 'VENDOR',
            default => 'SYSTEM',
        };

        return AuditLog::create([
            'organization_id' => $orgId,
            'user_id' => $resolvedActor instanceof User ? $resolvedActor->id : null,
            'actor_type' => $actorType,
            'actor_id' => $resolvedActor?->id,
            'event' => $event,
            'auditable_type' => $auditable::class,
            'auditable_id' => $auditable->getKey(),
            'old_values' => self::sanitize($auditable, $oldValues),
            'new_values' => self::sanitize($auditable, $newValues),
            'ip_address' => request()?->ip(),
        ]);
    }

    private static function resolveAuthenticatedActor(): User|Vendor|null
    {
        if (Auth::guard('web')->hasUser()) {
            $user = Auth::guard('web')->user();
            if ($user instanceof User) {
                return $user;
            }
        }

        if (Auth::guard('vendor')->hasUser()) {
            $vendor = Auth::guard('vendor')->user();
            if ($vendor instanceof Vendor) {
                return $vendor;
            }
        }

        $sanctumUser = Auth::guard('sanctum')->user();
        if ($sanctumUser instanceof User || $sanctumUser instanceof Vendor) {
            return $sanctumUser;
        }

        return null;
    }

    private static function sanitize(Model $auditable, ?array $values): ?array
    {
        if ($values === null) {
            return null;
        }

        $clean = [];
        foreach ($values as $key => $value) {
            if (in_array(strtolower((string) $key), self::REDACTED_KEYS, true)) {
                continue;
            }

            // FR-12: Prevent sealed-bid price leaks in audit logs before RFQ deadline
            if (($auditable instanceof RfqQuote || $auditable instanceof RfqQuoteItem)
                && in_array($key, ['total', 'unit_price', 'line_total'], true)
            ) {
                $rfq = $auditable instanceof RfqQuote
                    ? $auditable->rfq
                    : $auditable->quote?->rfq;

                if ($rfq && $rfq->isSealed()) {
                    $clean[$key] = '[SEALED]';
                    continue;
                }
            }

            $clean[$key] = $value;
        }

        return $clean;
    }
}
