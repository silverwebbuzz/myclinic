<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use PDO;

/**
 * Support chat (doctor panel chat button).
 *
 * Two channels per doctor/staff user:
 *   - ai:    one open conversation with eClinic AI (SupportAiService answers).
 *   - agent: a request to the eClinicPro team. waiting -> active (an admin joined) -> closed.
 */
final class SupportChatService
{
    public const MAX_MESSAGE_CHARS = 2000;

    /** AI messages a user may send per hour, and a whole clinic per day (cost guard). */
    public const AI_PER_USER_HOUR = 30;
    public const AI_PER_CLINIC_DAY = 200;

    private static function db(): PDO
    {
        return Database::connection();
    }

    /** @return array<string, mixed>|null */
    public static function find(int $chatId): ?array
    {
        $st = self::db()->prepare('SELECT * FROM support_chats WHERE id = ?');
        $st->execute([$chatId]);
        $row = $st->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /** The user's current (not closed) chat on a channel. @return array<string, mixed>|null */
    public static function current(int $clinicId, int $userId, string $channel): ?array
    {
        $st = self::db()->prepare(
            "SELECT * FROM support_chats
              WHERE clinic_id = ? AND user_id = ? AND channel = ? AND status <> 'closed'
              ORDER BY id DESC LIMIT 1"
        );
        $st->execute([$clinicId, $userId, $channel]);
        $row = $st->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /** The user's most recent agent chat, closed or not (so a just-ended chat stays visible). @return array<string, mixed>|null */
    public static function latestAgentChat(int $clinicId, int $userId): ?array
    {
        $st = self::db()->prepare(
            "SELECT * FROM support_chats
              WHERE clinic_id = ? AND user_id = ? AND channel = 'agent'
              ORDER BY id DESC LIMIT 1"
        );
        $st->execute([$clinicId, $userId]);
        $row = $st->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /** @return array<string, mixed> */
    public static function openAiChat(int $clinicId, int $userId): array
    {
        $chat = self::current($clinicId, $userId, 'ai');
        if ($chat !== null) {
            return $chat;
        }
        $id = self::insertChat($clinicId, $userId, 'ai', 'open');

        return (array) self::find($id);
    }

    public static function closeAiChat(int $clinicId, int $userId): void
    {
        self::db()->prepare(
            "UPDATE support_chats SET status = 'closed', closed_at = NOW(), closed_by = 'doctor'
              WHERE clinic_id = ? AND user_id = ? AND channel = 'ai' AND status <> 'closed'"
        )->execute([$clinicId, $userId]);
    }

    /**
     * Open an agent request (or return the one already waiting/active).
     *
     * @return array{chat: array<string, mixed>, created: bool}
     */
    public static function openAgentChat(int $clinicId, int $userId): array
    {
        $chat = self::current($clinicId, $userId, 'agent');
        if ($chat !== null) {
            return ['chat' => $chat, 'created' => false];
        }
        $ai = self::current($clinicId, $userId, 'ai');
        $id = self::insertChat($clinicId, $userId, 'agent', 'waiting', $ai !== null ? (int) $ai['id'] : null);

        return ['chat' => (array) self::find($id), 'created' => true];
    }

    /** @return array<string, mixed> the stored message */
    public static function addMessage(int $chatId, string $sender, string $body, ?string $senderName = null): array
    {
        $body = self::clean($body);
        self::db()->prepare('INSERT INTO support_chat_messages (chat_id, sender, sender_name, body) VALUES (?, ?, ?, ?)')
            ->execute([$chatId, $sender, $senderName, $body]);
        $id = (int) self::db()->lastInsertId();
        self::db()->prepare('UPDATE support_chats SET last_message_at = NOW() WHERE id = ?')->execute([$chatId]);

        $st = self::db()->prepare('SELECT * FROM support_chat_messages WHERE id = ?');
        $st->execute([$id]);

        return self::present((array) $st->fetch(PDO::FETCH_ASSOC));
    }

    /** @return list<array<string, mixed>> */
    public static function messages(int $chatId, int $afterId = 0, int $limit = 200): array
    {
        $st = self::db()->prepare(
            'SELECT * FROM support_chat_messages WHERE chat_id = ? AND id > ? ORDER BY id ASC LIMIT ' . max(1, min($limit, 500))
        );
        $st->execute([$chatId, $afterId]);

        return array_map([self::class, 'present'], $st->fetchAll(PDO::FETCH_ASSOC));
    }

    /** Last $n messages, oldest first (AI conversation context). @return list<array<string, mixed>> */
    public static function recentMessages(int $chatId, int $n): array
    {
        $st = self::db()->prepare('SELECT * FROM support_chat_messages WHERE chat_id = ? ORDER BY id DESC LIMIT ' . max(1, $n));
        $st->execute([$chatId]);

        return array_reverse($st->fetchAll(PDO::FETCH_ASSOC));
    }

    /** Has this user / clinic used up the AI allowance? Returns a message to show, or null when OK. */
    public static function aiLimitReached(int $clinicId, int $userId): ?string
    {
        $st = self::db()->prepare(
            "SELECT COUNT(*) FROM support_chat_messages m JOIN support_chats c ON c.id = m.chat_id
              WHERE c.clinic_id = ? AND c.user_id = ? AND c.channel = 'ai' AND m.sender = 'doctor'
                AND m.created_at >= NOW() - INTERVAL 1 HOUR"
        );
        $st->execute([$clinicId, $userId]);
        if ((int) $st->fetchColumn() >= self::AI_PER_USER_HOUR) {
            return 'You have asked a lot of questions in the last hour. Please try again a little later, or switch to the Agent tab to talk to our team.';
        }
        $st = self::db()->prepare(
            "SELECT COUNT(*) FROM support_chat_messages m JOIN support_chats c ON c.id = m.chat_id
              WHERE c.clinic_id = ? AND c.channel = 'ai' AND m.sender = 'doctor'
                AND m.created_at >= NOW() - INTERVAL 1 DAY"
        );
        $st->execute([$clinicId]);
        if ((int) $st->fetchColumn() >= self::AI_PER_CLINIC_DAY) {
            return 'Your clinic has reached today\'s limit for eClinic AI. Please switch to the Agent tab to talk to our team.';
        }

        return null;
    }

    // ---- Agent side (admin) -------------------------------------------------

    /** An admin joins a waiting chat. Returns false when someone else already took it. */
    public static function join(int $chatId, array $admin): bool
    {
        $name = self::agentName($admin);
        $st = self::db()->prepare(
            "UPDATE support_chats SET status = 'active', agent_admin_id = ?, agent_name = ?, joined_at = NOW()
              WHERE id = ? AND channel = 'agent' AND status = 'waiting'"
        );
        $st->execute([(int) ($admin['id'] ?? 0), $name, $chatId]);
        if ($st->rowCount() === 0) {
            return false;
        }
        self::addMessage($chatId, 'system', $name . ' from eClinicPro joined the chat.');

        return true;
    }

    public static function close(int $chatId, string $by, ?string $byName = null): bool
    {
        $st = self::db()->prepare(
            "UPDATE support_chats SET status = 'closed', closed_at = NOW(), closed_by = ?
              WHERE id = ? AND channel = 'agent' AND status <> 'closed'"
        );
        $st->execute([$by, $chatId]);
        if ($st->rowCount() === 0) {
            return false;
        }
        $who = match ($by) {
            'doctor' => 'The doctor',
            'agent' => ($byName ?: 'Our team'),
            default => 'eClinicPro',
        };
        self::addMessage($chatId, 'system', $who . ' ended the chat.');

        return true;
    }

    public static function agentName(array $admin): string
    {
        $name = trim((string) ($admin['name'] ?? ''));
        if ($name === '' || strcasecmp($name, 'Platform Admin') === 0) {
            return 'Support team';
        }
        // First name only, like most support desks.
        return (string) (preg_split('/\s+/', $name)[0] ?? $name);
    }

    /** @return array{waiting: int, active: int, newest_waiting_id: int} */
    public static function queueCounts(): array
    {
        try {
            $row = self::db()->query(
                "SELECT SUM(status = 'waiting') AS waiting, SUM(status = 'active') AS active,
                        MAX(CASE WHEN status = 'waiting' THEN id END) AS newest
                   FROM support_chats WHERE channel = 'agent' AND status IN ('waiting','active')"
            )->fetch(PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable) {
            return ['waiting' => 0, 'active' => 0, 'newest_waiting_id' => 0];   // before the patch is run
        }

        return [
            'waiting' => (int) ($row['waiting'] ?? 0),
            'active' => (int) ($row['active'] ?? 0),
            'newest_waiting_id' => (int) ($row['newest'] ?? 0),
        ];
    }

    /**
     * Agent chats for the admin list.
     *
     * @return list<array<string, mixed>>
     */
    public static function adminList(string $status, int $limit = 100): array
    {
        $where = match ($status) {
            'active' => "c.status = 'active'",
            'closed' => "c.status = 'closed'",
            default => "c.status = 'waiting'",
        };
        $order = $status === 'closed' ? 'c.closed_at DESC' : 'c.requested_at ASC';
        $sql = "SELECT c.*, t.name AS clinic_name, t.slug AS clinic_slug, u.name AS user_name, u.role AS user_role,
                       (SELECT body FROM support_chat_messages m WHERE m.chat_id = c.id AND m.sender = 'doctor' ORDER BY m.id ASC LIMIT 1) AS first_message,
                       (SELECT COUNT(*) FROM support_chat_messages m WHERE m.chat_id = c.id AND m.sender <> 'system') AS message_count
                  FROM support_chats c
             LEFT JOIN tenants t ON t.id = c.clinic_id
             LEFT JOIN users u ON u.id = c.user_id
                 WHERE c.channel = 'agent' AND $where
              ORDER BY $order
                 LIMIT " . max(1, min($limit, 500));

        return self::db()->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Chat + who it belongs to, for the admin conversation page. @return array<string, mixed>|null */
    public static function adminDetail(int $chatId): ?array
    {
        $st = self::db()->prepare(
            "SELECT c.*, t.name AS clinic_name, t.slug AS clinic_slug, t.phone AS clinic_phone, t.plan AS clinic_plan,
                    u.name AS user_name, u.role AS user_role, u.email AS user_email, u.phone AS user_phone
               FROM support_chats c
          LEFT JOIN tenants t ON t.id = c.clinic_id
          LEFT JOIN users u ON u.id = c.user_id
              WHERE c.id = ? AND c.channel = 'agent'"
        );
        $st->execute([$chatId]);
        $row = $st->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /** Public shape of a chat for the doctor widget. @return array<string, mixed>|null */
    public static function presentChat(?array $chat): ?array
    {
        if ($chat === null) {
            return null;
        }

        return [
            'id' => (int) $chat['id'],
            'status' => (string) $chat['status'],
            'agent_name' => $chat['agent_name'] !== null ? (string) $chat['agent_name'] : null,
        ];
    }

    /** @param array<string, mixed> $m @return array<string, mixed> */
    private static function present(array $m): array
    {
        return [
            'id' => (int) ($m['id'] ?? 0),
            'sender' => (string) ($m['sender'] ?? ''),
            'sender_name' => $m['sender_name'] ?? null,
            'body' => (string) ($m['body'] ?? ''),
            'created_at' => (string) ($m['created_at'] ?? ''),
        ];
    }

    private static function insertChat(int $clinicId, int $userId, string $channel, string $status, ?int $aiChatId = null): int
    {
        self::db()->prepare(
            'INSERT INTO support_chats (clinic_id, user_id, channel, status, ai_chat_id, requested_at, last_message_at)
             VALUES (?, ?, ?, ?, ?, CASE WHEN ? = \'agent\' THEN NOW() END, NOW())'
        )->execute([$clinicId, $userId, $channel, $status, $aiChatId, $channel]);

        return (int) self::db()->lastInsertId();
    }

    public static function clean(string $text): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $text = preg_replace('/[^\P{C}\n\t]/u', '', $text) ?? '';   // drop control characters, keep newlines/tabs
        $text = trim($text);

        return mb_substr($text, 0, self::MAX_MESSAGE_CHARS);
    }
}
