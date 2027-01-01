<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\RequestContext;
use App\Http\Request;
use App\Http\Response;
use App\Services\CsrfService;
use App\Services\SupportChatService;
use App\Support\View;

/** /admin/support-chats — the eClinicPro team answers doctors' chat requests. */
final class SupportChatAdminController
{
    /** GET /admin/support-chats?status=waiting|active|closed */
    public function index(Request $request): Response
    {
        $status = (string) ($request->query['status'] ?? 'waiting');
        if (!in_array($status, ['waiting', 'active', 'closed'], true)) {
            $status = 'waiting';
        }

        return Response::html(View::render('admin/support_chats', [
            'csrf' => CsrfService::token(),
            'status' => $status,
            'counts' => SupportChatService::queueCounts(),
            'chats' => SupportChatService::adminList($status),
        ]));
    }

    /** GET /admin/support-chats/{id} */
    public function show(Request $request, string $id): Response
    {
        $chat = SupportChatService::adminDetail((int) $id);
        if ($chat === null) {
            return Response::redirect('/admin/support-chats');
        }
        $aiMessages = !empty($chat['ai_chat_id']) ? SupportChatService::recentMessages((int) $chat['ai_chat_id'], 30) : [];

        return Response::html(View::render('admin/support_chat', [
            'csrf' => CsrfService::token(),
            'chat' => $chat,
            'messages' => SupportChatService::messages((int) $chat['id']),
            'aiMessages' => $aiMessages,
            'me' => RequestContext::superAdmin() ?? [],
        ]));
    }

    /** GET /admin/support-chats/pending — polled by every admin page (badge, sound, desktop alert). */
    public function pending(Request $request): Response
    {
        $counts = SupportChatService::queueCounts();
        $latest = null;
        if ($counts['newest_waiting_id'] > 0) {
            $row = SupportChatService::adminDetail($counts['newest_waiting_id']);
            if ($row !== null) {
                $first = SupportChatService::messages((int) $row['id'], 0, 5);
                $firstDoctor = array_values(array_filter($first, static fn ($m) => $m['sender'] === 'doctor'))[0]['body'] ?? '';
                $latest = [
                    'id' => (int) $row['id'],
                    'user_name' => (string) ($row['user_name'] ?? 'A doctor'),
                    'clinic_name' => (string) ($row['clinic_name'] ?? ''),
                    'message' => mb_strimwidth((string) $firstDoctor, 0, 120, '…'),
                ];
            }
        }

        return Response::json($counts + ['latest' => $latest]);
    }

    /** GET /admin/support-chats/{id}/messages?after=ID — polled by the conversation page. */
    public function messages(Request $request, string $id): Response
    {
        $chat = SupportChatService::find((int) $id);
        if ($chat === null || $chat['channel'] !== 'agent') {
            return Response::json(['error' => 'Not found'], 404);
        }

        return Response::json([
            'chat' => [
                'id' => (int) $chat['id'],
                'status' => (string) $chat['status'],
                'agent_name' => $chat['agent_name'],
                'agent_admin_id' => $chat['agent_admin_id'] !== null ? (int) $chat['agent_admin_id'] : null,
            ],
            'messages' => SupportChatService::messages((int) $chat['id'], max(0, (int) ($request->query['after'] ?? 0))),
        ]);
    }

    /** POST /admin/support-chats/{id}/join */
    public function join(Request $request, string $id): Response
    {
        $admin = RequestContext::superAdmin() ?? [];
        $ok = SupportChatService::join((int) $id, $admin);
        if (!$ok) {
            $chat = SupportChatService::find((int) $id);
            $msg = $chat !== null && $chat['status'] === 'active'
                ? ($chat['agent_name'] ?: 'Someone') . ' already joined this chat.'
                : 'This chat is no longer waiting.';

            return Response::json(['error' => $msg], 409);
        }

        return Response::json(['ok' => true]);
    }

    /** POST /admin/support-chats/{id}/reply {message} — joins first if nobody has. */
    public function reply(Request $request, string $id): Response
    {
        $chat = SupportChatService::find((int) $id);
        if ($chat === null || $chat['channel'] !== 'agent') {
            return Response::json(['error' => 'Not found'], 404);
        }
        if ($chat['status'] === 'closed') {
            return Response::json(['error' => 'This chat has ended.'], 409);
        }
        $raw = $request->post['message'] ?? null;
        if ($raw === null && $request->rawBody !== null) {
            $json = json_decode($request->rawBody, true);
            $raw = is_array($json) ? ($json['message'] ?? null) : null;
        }
        $text = is_string($raw) ? SupportChatService::clean($raw) : '';
        if ($text === '') {
            return Response::json(['error' => 'Please type a message.'], 422);
        }

        $admin = RequestContext::superAdmin() ?? [];
        if ($chat['status'] === 'waiting') {
            SupportChatService::join((int) $id, $admin);
        }
        SupportChatService::addMessage((int) $id, 'agent', $text, SupportChatService::agentName($admin));

        return Response::json(['ok' => true]);
    }

    /** POST /admin/support-chats/{id}/close */
    public function close(Request $request, string $id): Response
    {
        $admin = RequestContext::superAdmin() ?? [];
        SupportChatService::close((int) $id, 'agent', SupportChatService::agentName($admin));

        return Response::json(['ok' => true]);
    }
}
