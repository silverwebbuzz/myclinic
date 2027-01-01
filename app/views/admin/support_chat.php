<?php
/** @var array<string,mixed> $chat      SupportChatService::adminDetail() */
/** @var list<array<string,mixed>> $messages   presented messages */
/** @var list<array<string,mixed>> $aiMessages raw rows from the AI chat before the request */
/** @var array<string,mixed> $me        signed-in platform admin */
$boot = [
    'id' => (int) $chat['id'],
    'status' => (string) $chat['status'],
    'agentName' => $chat['agent_name'] ?? null,
    'agentAdminId' => $chat['agent_admin_id'] !== null ? (int) $chat['agent_admin_id'] : null,
    'meId' => (int) ($me['id'] ?? 0),
    'messages' => $messages,
    'csrf' => (string) $csrf,
];
$roleLabel = ucwords(str_replace('_', ' ', (string) ($chat['user_role'] ?? '')));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Chat with <?= htmlspecialchars((string) ($chat['user_name'] ?? 'doctor')) ?> — Support chats</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-slate-100">
<?php require __DIR__ . '/_nav.php'; ?>
<main class="mx-auto max-w-5xl p-6" x-data="agentChat(<?= htmlspecialchars(json_encode($boot, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG), ENT_QUOTES) ?>)" x-init="init()">
    <a href="/admin/support-chats?status=<?= htmlspecialchars((string) $chat['status'] === 'closed' ? 'closed' : ((string) $chat['status'] === 'active' ? 'active' : 'waiting')) ?>" class="text-sm text-slate-500 hover:text-slate-800">← All support chats</a>

    <div class="mt-3 grid gap-5 lg:grid-cols-[1fr_300px]">
        <!-- Conversation -->
        <section class="flex h-[calc(100vh-10rem)] min-h-[480px] flex-col overflow-hidden rounded-xl border bg-white">
            <header class="flex items-center justify-between gap-3 border-b px-4 py-3">
                <div class="min-w-0">
                    <p class="truncate font-semibold text-slate-900"><?= htmlspecialchars((string) ($chat['user_name'] ?? 'Doctor')) ?> · <?= htmlspecialchars((string) ($chat['clinic_name'] ?? '')) ?></p>
                    <p class="text-xs" :class="statusClass()" x-text="statusText()"></p>
                </div>
                <div class="flex shrink-0 items-center gap-2">
                    <button type="button" x-show="status === 'waiting'" @click="join()" :disabled="busy"
                            class="rounded-lg bg-emerald-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-emerald-700 disabled:opacity-50">Join chat</button>
                    <button type="button" x-show="status !== 'closed'" @click="end()" :disabled="busy"
                            class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-rose-50 hover:text-rose-700 disabled:opacity-50">End chat</button>
                </div>
            </header>

            <div x-ref="list" class="flex-1 space-y-2.5 overflow-y-auto bg-slate-50 px-4 py-4 text-sm">
                <template x-for="m in messages" :key="m.id">
                    <div>
                        <template x-if="m.sender === 'system'">
                            <p class="text-center text-xs text-slate-400" x-text="m.body"></p>
                        </template>
                        <template x-if="m.sender !== 'system'">
                            <div class="flex" :class="m.sender === 'agent' ? 'justify-end' : ''">
                                <div class="max-w-[75%]">
                                    <p class="mb-0.5 px-1 text-[11px] font-medium text-slate-400" :class="m.sender === 'agent' ? 'text-right' : ''"
                                       x-text="m.sender === 'agent' ? (m.sender_name || 'Agent') : <?= htmlspecialchars(json_encode((string) ($chat['user_name'] ?? 'Doctor')), ENT_QUOTES) ?>"></p>
                                    <div class="whitespace-pre-wrap break-words rounded-2xl px-3 py-2"
                                         :class="m.sender === 'agent' ? 'rounded-tr-sm bg-emerald-600 text-white' : 'rounded-tl-sm border border-slate-200 bg-white text-slate-800'"
                                         x-text="m.body"></div>
                                    <p class="mt-0.5 px-1 text-[10.5px] text-slate-400" :class="m.sender === 'agent' ? 'text-right' : ''" x-text="time(m.created_at)"></p>
                                </div>
                            </div>
                        </template>
                    </div>
                </template>
            </div>

            <form @submit.prevent="send()" class="border-t px-3 py-3" x-show="status !== 'closed'">
                <p x-show="error" x-text="error" class="mb-2 rounded border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs text-rose-700"></p>
                <div class="flex items-end gap-2">
                    <textarea x-ref="input" x-model="draft" rows="2" maxlength="2000"
                              @keydown.enter="if (!$event.shiftKey) { $event.preventDefault(); send(); }"
                              :placeholder="status === 'waiting' ? 'Type a reply. Sending it joins you to the chat.' : 'Type a reply…'"
                              class="flex-1 resize-none rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-emerald-600 focus:outline-none focus:ring-1 focus:ring-emerald-600"></textarea>
                    <button type="submit" :disabled="busy || !draft.trim()"
                            class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-700 disabled:opacity-50">Send</button>
                </div>
                <p class="mt-1 text-[11px] text-slate-400">Enter sends · Shift+Enter for a new line · The doctor sees your first name</p>
            </form>
            <p x-show="status === 'closed'" x-cloak class="border-t px-4 py-3 text-center text-sm text-slate-500">This chat has ended.</p>
        </section>

        <!-- Who is asking -->
        <aside class="space-y-4">
            <section class="rounded-xl border bg-white p-4 text-sm">
                <h2 class="text-xs font-semibold uppercase tracking-wide text-slate-400">Doctor</h2>
                <p class="mt-2 font-medium text-slate-900"><?= htmlspecialchars((string) ($chat['user_name'] ?? '—')) ?></p>
                <p class="text-xs text-slate-500"><?= htmlspecialchars($roleLabel) ?></p>
                <?php if (!empty($chat['user_email'])): ?>
                    <p class="mt-2"><a class="text-emerald-700 hover:underline" href="mailto:<?= htmlspecialchars((string) $chat['user_email']) ?>"><?= htmlspecialchars((string) $chat['user_email']) ?></a></p>
                <?php endif; ?>
                <?php if (!empty($chat['user_phone'])): ?>
                    <p><a class="text-emerald-700 hover:underline" href="tel:<?= htmlspecialchars((string) $chat['user_phone']) ?>"><?= htmlspecialchars((string) $chat['user_phone']) ?></a></p>
                <?php endif; ?>
            </section>
            <section class="rounded-xl border bg-white p-4 text-sm">
                <h2 class="text-xs font-semibold uppercase tracking-wide text-slate-400">Clinic</h2>
                <p class="mt-2 font-medium text-slate-900"><?= htmlspecialchars((string) ($chat['clinic_name'] ?? '—')) ?></p>
                <p class="text-xs text-slate-500">Plan: <?= htmlspecialchars(ucfirst((string) ($chat['clinic_plan'] ?? '—'))) ?></p>
                <?php if (!empty($chat['clinic_phone'])): ?>
                    <p class="mt-2"><a class="text-emerald-700 hover:underline" href="tel:<?= htmlspecialchars((string) $chat['clinic_phone']) ?>"><?= htmlspecialchars((string) $chat['clinic_phone']) ?></a></p>
                <?php endif; ?>
                <a class="mt-3 inline-block text-xs font-medium text-emerald-700 hover:underline" href="/admin/clinics/<?= (int) $chat['clinic_id'] ?>">Open clinic in admin →</a>
            </section>
            <?php if ($aiMessages !== []): ?>
            <section class="rounded-xl border bg-white p-4 text-sm" x-data="{ openAi: false }">
                <button type="button" @click="openAi = !openAi" class="flex w-full items-center justify-between text-left">
                    <span class="text-xs font-semibold uppercase tracking-wide text-slate-400">Before this: chat with eClinic AI</span>
                    <span class="text-xs text-slate-500" x-text="openAi ? 'Hide' : 'Show (<?= count($aiMessages) ?>)'"></span>
                </button>
                <div x-show="openAi" x-cloak class="mt-3 max-h-96 space-y-2 overflow-y-auto">
                    <?php foreach ($aiMessages as $m): ?>
                        <div class="rounded-lg px-2.5 py-1.5 <?= ($m['sender'] ?? '') === 'doctor' ? 'bg-slate-100 text-slate-800' : 'border border-slate-200 text-slate-600' ?>">
                            <p class="text-[10.5px] font-medium text-slate-400"><?= ($m['sender'] ?? '') === 'doctor' ? 'Doctor' : 'eClinic AI' ?></p>
                            <p class="whitespace-pre-wrap break-words text-xs"><?= htmlspecialchars((string) ($m['body'] ?? '')) ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php endif; ?>
        </aside>
    </div>
</main>

<script>
function agentChat(boot) {
    return {
        id: boot.id,
        status: boot.status,
        agentName: boot.agentName,
        agentAdminId: boot.agentAdminId,
        meId: boot.meId,
        messages: boot.messages || [],
        draft: '',
        busy: false,
        error: '',
        timer: null,

        init() {
            this.$nextTick(() => this.scrollDown());
            this.tick();
        },
        tick() {
            clearTimeout(this.timer);
            if (this.status === 'closed') return;
            this.timer = setTimeout(async () => { if (!document.hidden) await this.poll(); this.tick(); }, 3000);
        },
        async call(method, url, body) {
            const opts = { method, credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-CSRF-Token': boot.csrf } };
            if (body !== undefined) { opts.headers['Content-Type'] = 'application/json'; opts.body = JSON.stringify(body); }
            const r = await fetch(url, opts);
            let data = {};
            try { data = await r.json(); } catch (e) {}
            if (r.status === 401 || r.status === 403 || r.redirected) throw new Error('Your admin session has ended. Please refresh the page and sign in.');
            return { ok: r.ok, status: r.status, data };
        },
        async poll() {
            const last = this.messages.length ? this.messages[this.messages.length - 1].id : 0;
            try {
                const { ok, data } = await this.call('GET', '/admin/support-chats/' + this.id + '/messages?after=' + last);
                if (!ok) return;
                const was = this.status;
                this.status = data.chat.status;
                this.agentName = data.chat.agent_name;
                this.agentAdminId = data.chat.agent_admin_id;
                const have = new Set(this.messages.map((m) => m.id));
                const fresh = (data.messages || []).filter((m) => !have.has(m.id));
                if (fresh.length) {
                    this.messages.push(...fresh);
                    this.$nextTick(() => this.scrollDown());
                    if (document.hidden || !document.hasFocus()) this.ping(fresh);
                }
                if (was !== 'closed' && this.status === 'closed') clearTimeout(this.timer);
            } catch (e) { this.error = e.message; }
        },
        async join() {
            this.busy = true; this.error = '';
            try {
                const { ok, data } = await this.call('POST', '/admin/support-chats/' + this.id + '/join', {});
                if (!ok) this.error = data.error || 'Could not join this chat.';
                await this.poll();
                this.$nextTick(() => this.$refs.input && this.$refs.input.focus());
            } catch (e) { this.error = e.message; }
            this.busy = false;
        },
        async send() {
            const text = this.draft.trim();
            if (!text || this.busy) return;
            this.busy = true; this.error = '';
            try {
                const { ok, data } = await this.call('POST', '/admin/support-chats/' + this.id + '/reply', { message: text });
                if (ok) { this.draft = ''; await this.poll(); }
                else this.error = data.error || 'Message not sent.';
            } catch (e) { this.error = e.message; }
            this.busy = false;
            this.$nextTick(() => this.$refs.input && this.$refs.input.focus());
        },
        async end() {
            if (!confirm('End this chat? The doctor will see that the chat has ended.')) return;
            this.busy = true;
            try { await this.call('POST', '/admin/support-chats/' + this.id + '/close', {}); await this.poll(); }
            catch (e) { this.error = e.message; }
            this.busy = false;
        },
        statusText() {
            if (this.status === 'waiting') return 'Waiting for someone to join';
            if (this.status === 'active') return (this.agentAdminId && this.agentAdminId === this.meId ? 'You are' : (this.agentName || 'An agent') + ' is') + ' in this chat';
            return 'Ended';
        },
        statusClass() {
            return this.status === 'waiting' ? 'text-amber-600' : (this.status === 'active' ? 'text-emerald-700' : 'text-slate-400');
        },
        time(at) {
            if (!at) return '';
            const d = new Date(at.replace(' ', 'T'));
            return isNaN(d) ? at : d.toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' });
        },
        scrollDown() { const el = this.$refs.list; if (el) el.scrollTop = el.scrollHeight; },
        ping(fresh) {
            const doc = fresh.filter((m) => m.sender === 'doctor').pop();
            if (!doc) return;
            if (window.ecpSupportBeep) window.ecpSupportBeep();
            if (window.Notification && Notification.permission === 'granted') {
                try { new Notification('New reply from the doctor', { body: doc.body.slice(0, 120), tag: 'ecp-chat-' + this.id }); } catch (e) {}
            }
        },
    };
}
</script>
</body>
</html>
