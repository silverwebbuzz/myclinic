<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Portal-side door to the patient app's push queue in /partials/app_push.php
 * (rules and wording live there). Best effort: these never throw, so a push
 * problem can't break a booking or an order.
 */
final class AppPush
{
    private static function db(): \PDO
    {
        require_once dirname(__DIR__, 3) . '/partials/app_push.php';   // app/app/Services → repo root

        return Database::connection();
    }

    /** @param string $event booked | moved | cancelled */
    public static function appointment(int $appointmentId, string $event): void
    {
        self::safely(static fn () => \ecp_push_appointment(self::db(), $appointmentId, $event));
    }

    public static function requestConfirmed(int $leadId): void
    {
        self::safely(static fn () => \ecp_push_request(self::db(), $leadId, 'confirmed'));
    }

    /** @param array<string, mixed> $order store_orders row */
    public static function order(array $order, string $event, string $ref): void
    {
        self::safely(static fn () => \ecp_push_order(self::db(), $order, $event, $ref));
    }

    private static function safely(callable $fn): void
    {
        try {
            $fn();
        } catch (\Throwable $e) {
            error_log('[AppPush] ' . $e->getMessage());   // e.g. partials/app_push.php not uploaded yet
        }
    }
}
