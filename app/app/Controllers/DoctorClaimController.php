<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\RequestContext;
use App\Http\Request;
use App\Http\Response;
use App\Services\CsrfService;
use App\Services\DoctorClaimService;
use App\Support\SpecialtyCatalog;
use App\Support\View;

/**
 * Admin-side moderation of doctor claim + new-listing requests.
 * Mounted under /admin/claims (superadmin middleware).
 */
final class DoctorClaimController
{
    public function index(Request $request): Response
    {
        return Response::html(View::render('admin/claims', [
            'admin'             => RequestContext::superAdmin(),
            'csrf'              => CsrfService::token(),
            'claims'            => DoctorClaimService::pending(),
            'pendingClaimCount' => DoctorClaimService::pendingCount(),
            'outdated'          => DoctorClaimService::approvedWithOldDetails(),
            'message'           => $request->query['message'] ?? null,
            'error'             => $request->query['error'] ?? null,
            'notify'            => $request->query['notify'] ?? null,
        ]));
    }

    public function show(Request $request, string $id): Response
    {
        $claim = DoctorClaimService::find((int) $id);
        if ($claim === null) {
            return Response::redirect('/admin/claims?message=not_found');
        }

        return Response::html(View::render('admin/claim_detail', [
            'admin'             => RequestContext::superAdmin(),
            'csrf'              => CsrfService::token(),
            'claim'             => $claim,
            'final'             => DoctorClaimService::finalDetails($claim),
            'specialties'       => SpecialtyCatalog::all(),
            'pendingClaimCount' => DoctorClaimService::pendingCount(),
            'error'             => $request->query['error'] ?? null,
        ]));
    }

    public function approve(Request $request): Response
    {
        $admin = RequestContext::superAdmin();
        $id    = (int) ($request->post['claim_id'] ?? 0);
        $notes = trim((string) ($request->post['notes'] ?? '')) ?: null;
        if ($admin === null || $id <= 0) {
            return Response::redirect('/admin/claims?message=invalid');
        }
        $result = DoctorClaimService::approve($id, (int) $admin['id'], $notes, self::edits($request));
        if ($result['ok']) {
            // Surface the per-channel notification outcome (email / SMS /
            // WhatsApp) so the admin knows what fired and what was skipped.
            $notes = $result['notifications'] ?? [];
            $query = $notes !== []
                ? '?message=approved&notify=' . rawurlencode(implode("\n", $notes))
                : '?message=approved';
            return Response::redirect('/admin/claims' . $query);
        }
        $error = $result['error'] ?? 'Approval failed for an unknown reason.';
        return Response::redirect('/admin/claims/' . $id . '?error=' . rawurlencode($error));
    }

    /** Correct the public details of a claim that was approved earlier. */
    public function apply(Request $request): Response
    {
        $id = (int) ($request->post['claim_id'] ?? 0);
        if (RequestContext::superAdmin() === null || $id <= 0) {
            return Response::redirect('/admin/claims?message=invalid');
        }
        $result = DoctorClaimService::applyToApproved($id, self::edits($request));

        return Response::redirect($result['ok']
            ? '/admin/claims?message=details_updated'
            : '/admin/claims/' . $id . '?error=' . rawurlencode($result['error'] ?? 'Could not update the details.'));
    }

    /** @return array<string, mixed> the reviewer's corrections from the claim page */
    private static function edits(Request $request): array
    {
        return array_intersect_key($request->post, array_flip(['clinic_name', 'doctor_name', 'specialty', 'city', 'state']));
    }

    public function reject(Request $request): Response
    {
        $admin = RequestContext::superAdmin();
        $id    = (int) ($request->post['claim_id'] ?? 0);
        $notes = trim((string) ($request->post['notes'] ?? '')) ?: null;
        if ($admin === null || $id <= 0) {
            return Response::redirect('/admin/claims?message=invalid');
        }
        DoctorClaimService::reject($id, (int) $admin['id'], $notes);
        return Response::redirect('/admin/claims?message=rejected');
    }

    public function markDuplicate(Request $request): Response
    {
        $admin = RequestContext::superAdmin();
        $id    = (int) ($request->post['claim_id'] ?? 0);
        $notes = trim((string) ($request->post['notes'] ?? '')) ?: null;
        if ($admin === null || $id <= 0) {
            return Response::redirect('/admin/claims?message=invalid');
        }
        DoctorClaimService::markDuplicate($id, (int) $admin['id'], $notes);
        return Response::redirect('/admin/claims?message=duplicate');
    }
}
