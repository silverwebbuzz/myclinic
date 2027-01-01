<?php

declare(strict_types=1);

namespace App\Services;

use Anthropic\Client;
use Anthropic\Core\Exceptions\APIConnectionException;
use Anthropic\Core\Exceptions\APIStatusException;
use Anthropic\Core\Exceptions\AuthenticationException;
use Anthropic\Core\Exceptions\RateLimitException;

/**
 * eClinic AI — the how-to assistant in the doctor panel chat.
 *
 * It answers from the Help & Guide page and the list of app pages (both from
 * HelpSearchService). It never receives clinic or patient data: only the
 * conversation, the user's role and the clinic's specialty.
 *
 * Config (.env):
 *   ANTHROPIC_API_KEY   blank = no AI; the chat answers with the free help search instead
 *   SUPPORT_AI_MODEL    optional, default claude-haiku-5-5 (cheapest; good for how-to answers)
 *   SUPPORT_AI_EFFORT   optional, low|medium|high (default low: quick chat answers)
 */
final class SupportAiService
{
    private const DEFAULT_MODEL = 'claude-haiku-5-5';
    private const HISTORY_MESSAGES = 20;

    /**
     * Models that accept the API's server-side refusal fallback. Others (Haiku) are
     * sent without it; if they decline, the doctor gets the help search instead.
     */
    private const FALLBACK_MODELS = [
        'claude-fable-5-2', 'claude-fable-5-1', 'claude-opus-5-6', 'claude-opus-5-5', 'claude-opus-5',
        'claude-sonnet-5-6', 'claude-sonnet-5-5',
    ];

    public static function enabled(): bool
    {
        return self::apiKey() !== '';
    }

    /**
     * Answer the latest doctor message in an AI chat.
     *
     * @param array<string, mixed> $user
     * @param array<string, mixed> $clinic
     * @return array{ok: bool, text: string, refused?: bool}
     */
    public static function reply(int $chatId, array $user, array $clinic): array
    {
        if (!self::enabled()) {
            return ['ok' => false, 'text' => 'eClinic AI is not set up yet. Please switch to the Agent tab to chat with our team.'];
        }

        $messages = self::toApiMessages(SupportChatService::recentMessages($chatId, self::HISTORY_MESSAGES));
        if ($messages === []) {
            return ['ok' => false, 'text' => 'Please type your question again.'];
        }

        $busy = 'eClinic AI is busy right now. Please try again in a minute, or switch to the Agent tab to chat with our team.';

        $model = self::model();
        $params = [
            'maxTokens' => 16000,
            'messages' => $messages,
            'model' => $model,
            'system' => [
                ['type' => 'text', 'text' => self::systemPrompt(), 'cacheControl' => ['type' => 'ephemeral']],
                ['type' => 'text', 'text' => self::userContext($user, $clinic)],
            ],
            'outputConfig' => ['effort' => self::effort()],
        ];
        if (in_array($model, self::FALLBACK_MODELS, true)) {
            // If the model declines, the API retries once on a fallback model it picks by category.
            $params['fallbacks'] = 'default';
            $params['betas'] = ['server-side-fallback-2026-07-01'];
        }

        try {
            $client = new Client(apiKey: self::apiKey(), requestOptions: ['timeout' => 60.0, 'maxRetries' => 2]);
            $response = $client->beta->messages->create(...$params);
        } catch (AuthenticationException $e) {
            error_log('[SupportAi] authentication failed: check ANTHROPIC_API_KEY (' . $e->getMessage() . ')');

            return ['ok' => false, 'text' => 'eClinic AI is not available right now. Please switch to the Agent tab to chat with our team.'];
        } catch (RateLimitException $e) {
            error_log('[SupportAi] rate limited: ' . $e->getMessage());

            return ['ok' => false, 'text' => $busy];
        } catch (APIStatusException $e) {
            error_log('[SupportAi] API error ' . $e->getType() . ': ' . $e->getMessage());

            return ['ok' => false, 'text' => $busy];
        } catch (APIConnectionException $e) {
            error_log('[SupportAi] connection error: ' . $e->getMessage());

            return ['ok' => false, 'text' => $busy];
        } catch (\Throwable $e) {
            error_log('[SupportAi] unexpected error: ' . get_class($e) . ': ' . $e->getMessage());

            return ['ok' => false, 'text' => $busy];
        }

        if ($response->stopReason === 'refusal') {
            return ['ok' => false, 'refused' => true, 'text' => 'Sorry, I can\'t help with that one. For anything about using eClinicPro, ask me here, or switch to the Agent tab to chat with our team.'];
        }

        $text = '';
        foreach ($response->content as $block) {
            if (($block->type ?? '') === 'text') {
                $text .= $block->text;
            }
        }
        $text = trim($text);
        if ($text === '') {
            return ['ok' => false, 'text' => $busy];
        }

        return ['ok' => true, 'text' => $text];
    }

    /**
     * Stored chat rows -> Messages API turns: doctor = user, ai = assistant.
     * Consecutive turns from the same side are merged (e.g. after a failed reply),
     * and the list must start and end with the user.
     *
     * @param list<array<string, mixed>> $rows
     * @return list<array{role: string, content: string}>
     */
    private static function toApiMessages(array $rows): array
    {
        $out = [];
        foreach ($rows as $row) {
            $role = match ((string) ($row['sender'] ?? '')) {
                'doctor' => 'user',
                'ai' => 'assistant',
                default => null,
            };
            $body = trim((string) ($row['body'] ?? ''));
            if ($role === null || $body === '') {
                continue;
            }
            if ($out !== [] && $out[count($out) - 1]['role'] === $role) {
                $out[count($out) - 1]['content'] .= "\n\n" . $body;
                continue;
            }
            $out[] = ['role' => $role, 'content' => $body];
        }
        while ($out !== [] && $out[0]['role'] !== 'user') {
            array_shift($out);
        }
        if ($out === [] || $out[count($out) - 1]['role'] !== 'user') {
            return [];
        }

        return $out;
    }

    private static function systemPrompt(): string
    {
        $knowledge = HelpSearchService::helpText();
        if ($knowledge === '') {
            $knowledge = '(The Help & Guide could not be loaded. Answer only what you are sure of from the app map, and suggest the Agent tab otherwise.)';
        }
        $appMap = HelpSearchService::appMapText();

        return <<<PROMPT
You are eClinic AI, the help assistant inside eClinicPro, a clinic management web app used by doctors, assistant doctors, receptionists and clinic owners in India. You appear in a small chat window in the corner of the app.

Your job is to help people use eClinicPro: how to do something, where a setting is, what a screen or button does, and how to fix a common problem. Base your answers on the Help & Guide and the app map below. If the answer isn't there, say you're not sure rather than guessing, and suggest the Agent tab, where the eClinicPro team can help. Don't invent features, buttons, settings, prices or plan limits.

You can't see the clinic's data (patients, appointments, bills) and you can't do anything in the app for the user. If someone asks you to look something up or change something, tell them where to do it themselves. If someone shares a patient's details, don't repeat them, and remind them gently that they don't need to share patient information here.

You help with the software, not with medicine. If asked for a diagnosis, a dose or clinical advice, say that's outside what you can help with.

If the user wants a person, has a billing or account problem you can't solve from the guide, reports a bug, or seems frustrated, suggest the Agent tab at the top of this chat window.

Write for a busy doctor reading on a small chat window:
- Keep answers short: usually 2-6 lines. Use numbered steps for how-to answers.
- Put button and menu names in bold, as they appear in the app, e.g. **New patient**.
- When you mention a page from the app map, link it with its path, e.g. [Calendar](/appointments/calendar). Use only paths from the app map.
- Reply in the language the user writes in (English, Hindi, Gujarati, Hinglish and so on).
- No headings and no tables.

# App map (page: path)

{$appMap}

# Help & Guide

{$knowledge}
PROMPT;
    }

    /** @param array<string, mixed> $user @param array<string, mixed> $clinic */
    private static function userContext(array $user, array $clinic): string
    {
        $role = RoleAccessService::panelRoleLabel($user);
        $specialty = trim((string) ($clinic['specialty'] ?? ''));
        $line = 'The person chatting is signed in as: ' . ($role !== '' ? $role : 'clinic staff') . '.';
        if ($specialty !== '') {
            $line .= ' Clinic specialty: ' . $specialty . '.';
        }

        return $line . ' Today is ' . date('j F Y') . '.';
    }

    private static function apiKey(): string
    {
        $key = $_ENV['ANTHROPIC_API_KEY'] ?? getenv('ANTHROPIC_API_KEY');

        return trim(is_string($key) ? $key : '');
    }

    private static function model(): string
    {
        $m = trim((string) ($_ENV['SUPPORT_AI_MODEL'] ?? ''));

        return $m !== '' ? $m : self::DEFAULT_MODEL;
    }

    private static function effort(): string
    {
        $e = strtolower(trim((string) ($_ENV['SUPPORT_AI_EFFORT'] ?? '')));

        return in_array($e, ['low', 'medium', 'high', 'xhigh', 'max'], true) ? $e : 'low';
    }
}
