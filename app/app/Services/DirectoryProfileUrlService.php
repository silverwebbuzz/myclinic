<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\QueryBuilder;

/**
 * Public directory profile URLs for tenant clinics (marketing site).
 */
final class DirectoryProfileUrlService
{
    /** Patient-facing booking entry point: profile #book or direct /book/{slug}. */
    public static function publicBookingUrlForTenant(int $tenantId, string $tenantSlug): string
    {
        $site = self::siteBase();
        $path = self::profilePathForTenant($tenantId);

        if ($path !== null) {
            return $site . $path . '#book';
        }

        // Signed-up clinic without a directory profile yet — still bookable.
        $slug = strtolower(trim($tenantSlug));
        if ($tenantId > 0 && $slug !== '' && preg_match('/^[a-z0-9-]+$/', $slug) === 1) {
            return $site . '/book/' . rawurlencode($slug);
        }

        return $site . '/find-a-doctor';
    }

    /** True when the clinic has a public directory profile page. */
    public static function hasPublicProfile(int $tenantId): bool
    {
        return self::profilePathForTenant($tenantId) !== null;
    }

    public static function publicBookingUrlForTenantSlug(string $tenantSlug): string
    {
        $tenantSlug = strtolower(trim($tenantSlug));
        if ($tenantSlug === '') {
            return self::siteBase() . '/find-a-doctor';
        }

        $clinic = PublicBookingService::clinicBySlug($tenantSlug);

        return self::publicBookingUrlForTenant(
            $clinic !== null ? (int) $clinic['id'] : 0,
            $tenantSlug,
        );
    }

    public static function profilePathForTenant(int $tenantId): ?string
    {
        if ($tenantId <= 0 || !Database::ping()) {
            return null;
        }

        $row = QueryBuilder::table('directory_doctors')
            ->where('claimed_tenant_id', '=', $tenantId)
            ->where('is_claimed', '=', 1)
            ->where('is_active', '=', 1)
            ->first();

        if ($row === null) {
            $tenant = QueryBuilder::table('tenants')->where('id', '=', $tenantId)->first();
            $dirId = (int) ($tenant['directory_doctor_id'] ?? 0);
            if ($dirId > 0) {
                $row = QueryBuilder::table('directory_doctors')
                    ->where('id', '=', $dirId)
                    ->where('is_active', '=', 1)
                    ->first();
            }
        }

        if ($row === null) {
            return null;
        }

        return self::profilePathFromRow($row);
    }

    /** @param array<string, mixed> $row */
    public static function profilePathFromRow(array $row): ?string
    {
        // Renamed after being claimed: the original URL is kept.
        $fixed = (string) ($row['public_path'] ?? '');
        if (preg_match('#^/[a-z0-9-]+/(clinic|doctor)/[a-z0-9-]+$#', $fixed) === 1) {
            return $fixed;
        }

        $city = trim((string) ($row['city'] ?? ''));
        if ($city === '') {
            return null;
        }

        $entityType = self::entityType($row);
        $listingSlug = self::listingSlug($row, $entityType);

        if ($listingSlug === '') {
            return null;
        }

        return '/' . self::slug($city) . '/' . $entityType . '/' . $listingSlug;
    }

    /**
     * Save a listing's current URL so a later change of name or city doesn't
     * break links and QR codes already shared. Call it BEFORE the change, with
     * the full directory_doctors row. No-op when already saved, or when
     * 2027_01_01_directory_public_path.sql has not been run.
     *
     * @param array<string, mixed> $row
     */
    public static function keepCurrentUrl(array $row): void
    {
        if (!array_key_exists('public_path', $row) || !empty($row['public_path'])) {
            return;
        }
        $path = self::profilePathFromRow($row);
        if ($path === null || strlen($path) > 500) {
            return;
        }

        $db = Database::connection();
        $taken = $db->prepare('SELECT 1 FROM directory_doctors WHERE public_path = :path LIMIT 1');
        $taken->execute(['path' => $path]);
        if ($taken->fetchColumn()) {
            return;
        }
        $db->prepare('UPDATE directory_doctors SET public_path = :path WHERE id = :id AND public_path IS NULL')
            ->execute(['path' => $path, 'id' => (int) $row['id']]);
    }

    /**
     * Same, for a clinic's own listing(s), only when one of the values the URL
     * is built from (name, doctor_name, city) is really about to change.
     *
     * @param array<string, string|null> $newValues
     */
    public static function keepUrlIfChanging(int $clinicId, array $newValues): void
    {
        $rows = QueryBuilder::table('directory_doctors')
            ->where('claimed_tenant_id', '=', $clinicId)
            ->where('is_active', '=', 1)
            ->get();
        foreach ($rows as $row) {
            foreach ($newValues as $column => $value) {
                if (trim((string) ($row[$column] ?? '')) !== trim((string) $value)) {
                    self::keepCurrentUrl($row);
                    break;
                }
            }
        }
    }

    /** @param array<string, mixed> $row */
    public static function publicProfileUrlFromRow(array $row): ?string
    {
        $path = self::profilePathFromRow($row);

        return $path !== null ? self::siteBase() . $path : null;
    }

    /** @param array<string, mixed> $row */
    private static function entityType(array $row): string
    {
        $stored = strtolower(trim((string) ($row['entity_type'] ?? '')));
        if ($stored === 'clinic' || $stored === 'doctor') {
            return $stored;
        }

        $name = strtolower((string) ($row['name'] ?? ''));
        foreach (['clinic', 'hospital', 'care', 'centre', 'center', 'polyclinic', 'nursing home', 'dispensary'] as $kw) {
            if (str_contains($name, $kw)) {
                return 'clinic';
            }
        }

        $types = json_decode((string) ($row['types'] ?? '[]'), true);

        return is_array($types) && in_array('doctor', $types, true) ? 'doctor' : 'clinic';
    }

    /** @param array<string, mixed> $row */
    private static function listingSlug(array $row, string $entityType): string
    {
        $stored = strtolower(trim((string) ($row['listing_slug'] ?? '')));
        if ($stored !== '') {
            return $stored;
        }

        if ($entityType === 'clinic') {
            $base = preg_replace('/\s*[-–|]\s*Dr\.?\s.*$/i', '', (string) ($row['name'] ?? '')) ?: (string) ($row['name'] ?? '');
            $area = trim((string) ($row['area'] ?? ''));

            return self::slug($area !== '' ? trim($base) . ' ' . $area : trim($base));
        }

        $doctorName = trim((string) ($row['doctor_name'] ?? ''));

        return self::slug($doctorName !== '' ? $doctorName : (string) ($row['name'] ?? ''));
    }

    private static function slug(string $raw): string
    {
        $s = strtolower(trim($raw));
        if (function_exists('iconv')) {
            $t = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s);
            if ($t !== false) {
                $s = $t;
            }
        }
        $s = preg_replace('/[^a-z0-9]+/', '-', $s) ?? $s;

        return trim($s, '-');
    }

    private static function siteBase(): string
    {
        return rtrim((string) ($_ENV['SITE_URL'] ?? 'https://eclinicpro.com'), '/');
    }
}
