<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\RequestContext;
use App\Http\Request;
use App\Http\Response;
use App\Services\HelpSearchService;
use App\Services\MailService;
use App\Services\SupportAiService;
use App\Services\SupportChatService;

/**
 * Doctor panel chat window (views/components/support_chat.php).
 * JSON only, under /api/v1/support-chat — every signed-in staff role may use it.
 */
final class SupportChatController
{
    /** sender_name on answers from the free help search (the chat shows it above the bubble). */
    private const SEARCH_NAME = 'Help search';

    /** GET /api/v1/support-chat — both tabs' state when the window opens. */
    public function state(Request $request): Response
    {
        [$clinicId, $userId] = $this->who();
        if ($clinicId === 0) {
            return $this->unauthorised();
        }

        $ai = SupportChatService::current($clinicId, $userId, 'ai');
        $agent = SupportChatService::latestAgentChat($clinicId, $userId);

        return Response::json([
            // 'ai' = eClinic AI answers; 'search' = no API key, the free help search answers.
            'ai_mode' => SupportAiService::enabled() ? 'ai' : 'search',
            'ai' => [
                'chat' => SupportChatService::presentChat($ai),
                'messages' => $ai !== null ? SupportChatService::messages((int) $ai['id']) : [],
            ],
            'agent' => [
                'chat' => SupportChatService::presentChat($agent),
                'messages' => $agent !== null ? SupportChatService::messages((int) $agent['id']) : [],
            ],
        ]);
    }

    /**
     * POST /api/v1/support-chat/ai {message} — ask eClinic AI.
     *
     * Falls back to the free help search (HelpSearchService) when there is no API key,
     * when the hourly/daily AI limit is used up, and when the AI call fails, so the
     * doctor always gets an answer with links.
     */
    public function sendAi(Request $request): Response
    {
        [$clinicId, $userId] = $this->who();
        if ($clinicId === 0) {
            return $this->unauthorised();
        }
        $text = $this->message($request);
        if ($text === '') {
            return Response::json(['error' => 'Please type a message.'], 422);
        }
        $user = (array) RequestContext::user();

        // Checked before this question is stored: the limit counts questions already asked.
        $limit = SupportAiService::enabled() ? SupportChatService::aiLimitReached($clinicId, $userId) : null;

        $chat = SupportChatService::openAiChat($clinicId, $userId);
        $mine = SupportChatService::addMessage((int) $chat['id'], 'doctor', $text, (string) ($user['name'] ?? ''));

        if (!SupportAiService::enabled()) {
            $answer = HelpSearchService::answer($text, $user);
            $sender = self::SEARCH_NAME;
        } elseif ($limit !== null) {
            $answer = HelpSearchService::answer($text, $user, $limit . ' Meanwhile, here is what I found in the Help & Guide:');
            $sender = self::SEARCH_NAME;
        } else {
            $ai = SupportAiService::reply((int) $chat['id'], $user, (array) RequestContext::clinic());
            if ($ai['ok'] || !empty($ai['refused'])) {
                $answer = $ai['text'];
                $sender = 'eClinic AI';
            } else {
                $answer = HelpSearchService::answer($text, $user, 'eClinic AI can\'t answer right now, so here is what I found in the Help & Guide:');
                $sender = self::SEARCH_NAME;
            }
        }
        $reply = SupportChatService::addMessage((int) $chat['id'], 'ai', $answer, $sender);

        return Response::json(['chat' => SupportChatService::presentChat($chat), 'messages' => [$mine, $reply]]);
    }

    /** POST /api/v1/support-chat/ai/new — start a fresh AI conversation. */
    public function newAi(Request $request): Response
    {
        [$clinicId, $userId] = $this->who();
        if ($clinicId === 0) {
            return $this->unauthorised();
        }
        SupportChatService::closeAiChat($clinicId, $userId);

        return Response::json(['ok' => true]);
    }

    /** GET /api/v1/support-chat/agent?after=ID — new agent messages + status (polled). */
    public function pollAgent(Request $request): Response
    {
        [$clinicId, $userId] = $this->who();
        if ($clinicId === 0) {
            return $this->unauthorised();
        }
        $chat = SupportChatService::latestAgentChat($clinicId, $userId);
        if ($chat === null) {
            return Response::json(['chat' => null, 'messages' => []]);
        }
        $after = max(0, (int) ($request->query['after'] ?? 0));

        return Response::json([
            'chat' => SupportChatService::presentChat($chat),
            'messages' => SupportChatService::messages((int) $chat['id'], $after),
        ]);
    }

    /** POST /api/v1/support-chat/agent {message} — message the team (the first one alerts them). */
    public function sendAgent(Request $request): Response
    {
        [$clinicId, $userId] = $this->who();
        if ($clinicId === 0) {
            return $this->unauthorised();
        }
        $text = $this->message($request);
        if ($text === '') {
            return Response::json(['error' => 'Please type a message.'], 422);
        }

        $user = (array) RequestContext::user();
        $clinic = (array) RequestContext::clinic();
        ['chat' => $chat, 'created' => $created] = SupportChatService::openAgentChat($clinicId, $userId);
        $chatId = (int) $chat['id'];
        $mine = SupportChatService::addMessage($chatId, 'doctor', $text, (string) ($user['name'] ?? ''));

        $out = [$mine];
        if ($created) {
            $out[] = SupportChatService::addMessage($chatId, 'system',
                'Thanks! We have let our team know. Someone will join this chat shortly. You can keep working; the chat button shows a dot when they reply.');
            $this->alertTeam($chatId, $user, $clinic, $text);
        }

        return Response::json(['chat' => SupportChatService::presentChat(SupportChatService::find($chatId)), 'messages' => $out]);
    }

    /** POST /api/v1/support-chat/agent/close — the doctor ends the chat. */
    public function closeAgent(Request $request): Response
    {
        [$clinicId, $userId] = $this->who();
        if ($clinicId === 0) {
            return $this->unauthorised();
        }
        $chat = SupportChatService::current($clinicId, $userId, 'agent');
        if ($chat !== null) {
            SupportChatService::close((int) $chat['id'], 'doctor');
        }

        return Response::json(['ok' => true]);
    }

    /** Email the support inbox. The admin panel also shows the request live (badge + sound). */
    private function alertTeam(int $chatId, array $user, array $clinic, string $firstMessage): void
    {
        $to = trim((string) ($_ENV['SUPPORT_CHAT_EMAIL'] ?? ''));
        if ($to === '') {
            $to = trim((string) ($_ENV['PLATFORM_ADMIN_EMAIL'] ?? ''));
        }
        if ($to === '') {
            return;
        }
        try {
            MailService::send($to, 'support_chat_request', [
                'user_name' => (string) ($user['name'] ?? 'A doctor'),
                'clinic_name' => (string) ($clinic['name'] ?? 'a clinic'),
                'message' => mb_strimwidth($firstMessage, 0, 300, '…'),
                'chat_url' => rtrim((string) ($_ENV['APP_URL'] ?? 'https://app.eclinicpro.com'), '/') . '/admin/support-chats/' . $chatId,
            ]);
        } catch (\Throwable $e) {
            error_log('[SupportChat] alert email failed: ' . $e->getMessage());
        }
    }

    /** @return array{0: int, 1: int} [clinicId, userId] (0s when not signed in) */
    private function who(): array
    {
        $user = RequestContext::user();
        $clinicId = (int) (RequestContext::clinicId() ?? 0);

        return $user === null ? [0, 0] : [$clinicId, (int) ($user['id'] ?? 0)];
    }

    private function message(Request $request): string
    {
        $raw = $request->post['message'] ?? null;
        if ($raw === null && $request->rawBody !== null) {
            $json = json_decode($request->rawBody, true);
            $raw = is_array($json) ? ($json['message'] ?? null) : null;
        }

        return is_string($raw) ? SupportChatService::clean($raw) : '';
    }

    private function unauthorised(): Response
    {
        return Response::json(['error' => 'Please sign in again.', 'code' => 'auth_required'], 401);
    }
}
