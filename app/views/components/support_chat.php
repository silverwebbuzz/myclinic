<?php
/**
 * Chat button (bottom-left corner of the doctor panel) with two tabs:
 *   eClinic AI — how-to answers from the Help & Guide (default tab)
 *   Agent      — live chat with the eClinicPro team (/admin/support-chats)
 * Included once by layouts/base.php. Talks to /api/v1/support-chat/*.
 */
?>
<div x-data="supportChat()" x-init="init()" class="print:hidden">
    <!-- Launcher -->
    <button type="button" @click="toggle()" x-ref="launcher"
            class="fixed bottom-4 left-4 z-[60] flex h-12 items-center gap-2 rounded-full bg-brand pl-3.5 pr-4 text-white shadow-lg shadow-slate-900/20 transition hover:bg-brand-dark focus:outline-none focus:ring-2 focus:ring-offset-2 ring-brand"
            :aria-expanded="open.toString()" aria-controls="ecp-chat-panel" :aria-label="open ? 'Close chat' : 'Open chat'">
        <svg x-show="!open" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
        <svg x-show="open" x-cloak width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
        <span class="text-sm font-semibold" x-text="open ? 'Close' : 'Chat'"></span>
        <span x-show="unread && !open" x-cloak class="absolute -right-0.5 -top-0.5 h-3.5 w-3.5 rounded-full bg-rose-500 ring-2 ring-white" aria-label="New reply"></span>
    </button>

    <!-- Chat window -->
    <section id="ecp-chat-panel" x-show="open" x-cloak
             x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-100" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
             @keydown.escape.stop="close()"
             class="fixed bottom-20 left-4 z-[60] flex h-[min(580px,calc(100vh-7rem))] w-[min(390px,calc(100vw-2rem))] flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl shadow-slate-900/20"
             role="dialog" aria-label="Help and support chat">

        <!-- Header + tabs -->
        <div class="border-b border-slate-100 bg-brand-soft px-4 pb-0 pt-3">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-slate-900">Help &amp; support</p>
                    <p class="truncate text-xs text-slate-500" x-text="tab === 'ai' ? (aiMode === 'ai' ? 'eClinic AI answers from our Help & Guide' : 'Search our Help & Guide') : agentSubtitle()"></p>
                </div>
                <div class="flex shrink-0 items-center gap-1">
                    <button type="button" x-show="tab === 'ai' && ai.messages.length" @click="newAiChat()"
                            class="rounded-md px-2 py-1 text-xs font-medium text-slate-500 hover:bg-white hover:text-slate-800" title="Start a new conversation">New chat</button>
                    <button type="button" @click="close()" class="rounded-md p-1 text-slate-400 hover:bg-white hover:text-slate-700" aria-label="Close chat">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
                    </button>
                </div>
            </div>
            <div class="mt-3 flex gap-1" role="tablist">
                <button type="button" role="tab" @click="setTab('ai')" :aria-selected="(tab === 'ai').toString()"
                        :class="tab === 'ai' ? 'border-brand text-brand' : 'border-transparent text-slate-500 hover:text-slate-800'"
                        class="flex flex-1 items-center justify-center gap-1.5 border-b-2 px-3 pb-2 text-sm font-semibold">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9z"/><path d="M19 17l.8 2.2L22 20l-2.2.8L19 23l-.8-2.2L16 20l2.2-.8z"/></svg>
                    Ask eClinic AI
                </button>
                <button type="button" role="tab" @click="setTab('agent')" :aria-selected="(tab === 'agent').toString()"
                        :class="tab === 'agent' ? 'border-brand text-brand' : 'border-transparent text-slate-500 hover:text-slate-800'"
                        class="relative flex flex-1 items-center justify-center gap-1.5 border-b-2 px-3 pb-2 text-sm font-semibold">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    Agent
                    <span x-show="unread" x-cloak class="h-2 w-2 rounded-full bg-rose-500" aria-label="New reply"></span>
                </button>
            </div>
        </div>

        <!-- Messages -->
        <div x-ref="list" class="flex-1 space-y-2.5 overflow-y-auto bg-slate-50/60 px-3.5 py-3 text-sm" aria-live="polite">
            <template x-if="!loaded">
                <p class="py-10 text-center text-xs text-slate-400">Loading…</p>
            </template>

            <!-- AI tab -->
            <template x-if="loaded && tab === 'ai'">
                <div class="space-y-2.5">
                    <div class="flex">
                        <div class="max-w-[85%] rounded-2xl rounded-tl-sm border border-slate-200 bg-white px-3 py-2 text-slate-700">
                            <template x-if="aiMode === 'ai'">
                                <span>Hi! I'm eClinic AI. Ask me how to do anything in eClinicPro, like adding a walk-in patient or printing a prescription.</span>
                            </template>
                            <template x-if="aiMode !== 'ai'">
                                <span>Hi! Ask how to do something in eClinicPro and I'll find the right part of our Help &amp; Guide. For anything else, use the <button type="button" class="font-semibold text-brand underline" @click="setTab('agent')">Agent</button> tab to chat with our team.</span>
                            </template>
                        </div>
                    </div>
                    <template x-if="ai.messages.length === 0">
                        <div class="flex flex-wrap gap-1.5 pt-1">
                            <template x-for="s in suggestions" :key="s">
                                <button type="button" @click="draft.ai = s; send()" :disabled="sending"
                                        class="rounded-full border border-slate-200 bg-white px-3 py-1 text-xs text-slate-600 hover:border-brand hover:text-brand disabled:opacity-50" x-text="s"></button>
                            </template>
                        </div>
                    </template>
                    <template x-for="m in ai.messages" :key="m.id">
                        <div x-html="bubble(m)"></div>
                    </template>
                </div>
            </template>

            <!-- Agent tab -->
            <template x-if="loaded && tab === 'agent'">
                <div class="space-y-2.5">
                    <template x-if="!agentOpen()">
                        <div class="rounded-xl border border-slate-200 bg-white p-3 text-slate-600">
                            <p class="font-semibold text-slate-800">Chat with the eClinicPro team</p>
                            <p class="mt-1 text-xs leading-relaxed">Tell us what you need help with. We'll let our team know, and someone will join this chat. You can keep working while you wait.</p>
                        </div>
                    </template>
                    <template x-for="m in agent.messages" :key="m.id">
                        <div x-html="bubble(m)"></div>
                    </template>
                    <template x-if="agentOpen() && agent.chat.status === 'waiting'">
                        <p class="flex items-center justify-center gap-1.5 pt-1 text-xs text-slate-400">
                            <span class="inline-block h-1.5 w-1.5 animate-pulse rounded-full bg-amber-400"></span> Waiting for someone from our team to join…
                        </p>
                    </template>
                </div>
            </template>

            <template x-if="sending && tab === 'ai'">
                <div class="flex">
                    <div class="rounded-2xl rounded-tl-sm border border-slate-200 bg-white px-3 py-2 text-xs text-slate-400">
                        <span class="inline-flex gap-1"><span class="animate-bounce">•</span><span class="animate-bounce [animation-delay:.15s]">•</span><span class="animate-bounce [animation-delay:.3s]">•</span></span>
                        <span x-text="aiMode === 'ai' ? 'eClinic AI is typing' : 'Searching the Help & Guide'"></span>
                    </div>
                </div>
            </template>
            <template x-if="error">
                <p class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700" x-text="error"></p>
            </template>
        </div>

        <!-- Composer -->
        <form @submit.prevent="send()" class="border-t border-slate-100 bg-white px-3 pb-2.5 pt-2.5">
            <div class="flex items-end gap-2">
                <label class="sr-only" for="ecp-chat-input">Message</label>
                <textarea id="ecp-chat-input" x-ref="input" rows="1" maxlength="2000"
                          x-model="draft[tab]" @keydown.enter="if (!$event.shiftKey) { $event.preventDefault(); send(); }" @input="grow($el)"
                          :disabled="sending"
                          :placeholder="placeholder()"
                          class="max-h-28 min-h-[40px] flex-1 resize-none rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-1 ring-brand disabled:bg-slate-50"></textarea>
                <button type="submit" :disabled="sending || !(draft[tab] || '').trim()"
                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand text-white hover:bg-brand-dark disabled:opacity-40" aria-label="Send">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 2 11 13M22 2l-7 20-4-9-9-4z"/></svg>
                </button>
            </div>
            <div class="mt-1.5 flex items-center justify-between gap-2 text-[11px] text-slate-400">
                <span x-text="tab === 'ai' ? (aiMode === 'ai' ? 'AI answers can be wrong. Please don\'t share patient details.' : 'Answers come from our Help & Guide. Please don\'t share patient details.') : 'Our team sees this chat. Please don\'t share patient details.'"></span>
                <button type="button" x-show="tab === 'agent' && agentOpen()" @click="endAgentChat()" class="shrink-0 font-medium text-slate-500 hover:text-rose-600">End chat</button>
            </div>
        </form>
    </section>
</div>

<script>
function supportChat() {
    const STORE = 'ecpChat';            // sessionStorage: {open, tab} so the window survives page changes
    const ACTIVE = 'ecpChatAgentActive'; // localStorage: an agent chat is open, keep checking for replies
    return {
        open: false,
        tab: 'ai',
        loaded: false,
        aiMode: 'ai',          // 'ai' = eClinic AI, 'search' = free Help & Guide search (no API key)
        ai: { chat: null, messages: [] },
        agent: { chat: null, messages: [] },
        draft: { ai: '', agent: '' },
        sending: false,
        error: '',
        unread: false,
        timer: null,
        suggestions: [
            'How do I add a walk-in patient?',
            'How do I write and print a prescription?',
            'How do I set my working hours?',
            'How do I add a receptionist to my team?',
        ],

        init() {
            let saved = {};
            try { saved = JSON.parse(sessionStorage.getItem(STORE) || '{}') || {}; } catch (e) {}
            if (saved.tab === 'agent') this.tab = 'agent';
            if (saved.open) this.show();
            else if (localStorage.getItem(ACTIVE)) this.schedule(1500);   // quiet check for replies
            document.addEventListener('visibilitychange', () => { if (!document.hidden) this.schedule(500); });
        },

        remember() {
            try { sessionStorage.setItem(STORE, JSON.stringify({ open: this.open, tab: this.tab })); } catch (e) {}
        },
        toggle() { this.open ? this.close() : this.show(); },
        async show() {
            this.open = true;
            this.remember();
            if (!this.loaded) await this.load();
            if (this.tab === 'agent') this.unread = false;
            this.$nextTick(() => { this.scrollDown(); this.$refs.input && this.$refs.input.focus(); });
            this.schedule(4000);
        },
        close() {
            this.open = false;
            this.remember();
            this.$refs.launcher && this.$refs.launcher.focus();
        },
        setTab(t) {
            this.tab = t;
            this.error = '';
            if (t === 'agent') this.unread = false;
            this.remember();
            this.$nextTick(() => { this.scrollDown(); this.$refs.input && this.$refs.input.focus(); });
            this.schedule(1000);
        },

        async api(method, url, body) {
            const opts = { method, credentials: 'same-origin', headers: { 'Accept': 'application/json' } };
            if (body !== undefined) {
                opts.headers['Content-Type'] = 'application/json';
                opts.body = JSON.stringify(body);
            }
            const r = await fetch(url, opts);
            let data = {};
            try { data = await r.json(); } catch (e) {}
            if (r.status === 401) throw new Error('Your session has ended. Please refresh the page and sign in again.');
            return { status: r.status, data };
        },

        async load() {
            try {
                const { data } = await this.api('GET', '/api/v1/support-chat');
                this.aiMode = data.ai_mode === 'search' ? 'search' : 'ai';
                this.ai = data.ai || { chat: null, messages: [] };
                this.agent = data.agent || { chat: null, messages: [] };
                this.trackAgent();
            } catch (e) {
                this.error = e.message || 'Could not load the chat. Please try again.';
            }
            this.loaded = true;
        },

        async send() {
            const tab = this.tab;
            const text = (this.draft[tab] || '').trim();
            if (!text || this.sending) return;
            this.error = '';
            this.sending = true;
            this.draft[tab] = '';
            this.$nextTick(() => this.$refs.input && this.grow(this.$refs.input));
            try {
                const { status, data } = await this.api('POST', '/api/v1/support-chat/' + tab, { message: text });
                if (data.messages) this.append(tab, data.messages);
                if (data.chat) this[tab].chat = data.chat;
                if (data.error) {
                    this.error = data.error;
                    if (status >= 400 && status !== 429 && !data.messages) this.draft[tab] = text;   // let them retry
                }
                if (tab === 'agent') this.trackAgent();
            } catch (e) {
                this.error = e.message || 'Message not sent. Please check your connection and try again.';
                this.draft[tab] = text;
            }
            this.sending = false;
            this.$nextTick(() => { this.scrollDown(); this.$refs.input && this.$refs.input.focus(); });
        },

        async newAiChat() {
            try { await this.api('POST', '/api/v1/support-chat/ai/new', {}); } catch (e) {}
            this.ai = { chat: null, messages: [] };
            this.error = '';
        },

        async endAgentChat() {
            if (!(await window.uiConfirm('End this chat with our team?', { title: 'End chat', confirmLabel: 'End chat' }))) return;
            try {
                await this.api('POST', '/api/v1/support-chat/agent/close', {});
                await this.poll();
            } catch (e) { this.error = e.message; }
        },

        append(tab, list) {
            const have = new Set(this[tab].messages.map((m) => m.id));
            list.forEach((m) => { if (!have.has(m.id)) this[tab].messages.push(m); });
        },
        agentOpen() { return !!(this.agent.chat && this.agent.chat.status !== 'closed'); },
        agentSubtitle() {
            const c = this.agent.chat;
            if (!c || c.status === 'closed') return 'Chat with the eClinicPro team';
            if (c.status === 'waiting') return 'Waiting for our team to join';
            return (c.agent_name || 'Our team') + ' is in this chat';
        },
        placeholder() {
            if (this.tab === 'ai') return 'Ask how to do something…';
            return this.agentOpen() ? 'Type your message…' : 'What do you need help with?';
        },
        trackAgent() {
            try {
                if (this.agentOpen()) localStorage.setItem(ACTIVE, String(this.agent.chat.id));
                else localStorage.removeItem(ACTIVE);
            } catch (e) {}
        },

        // Poll the agent chat: every 4 s while the Agent tab is in front, every 20 s otherwise.
        schedule(ms) {
            clearTimeout(this.timer);
            this.timer = setTimeout(async () => {
                if (!document.hidden) await this.poll();
                if (this.agentOpen() || (!this.loaded && localStorage.getItem(ACTIVE))) {
                    this.schedule(this.open && this.tab === 'agent' ? 4000 : 20000);
                }
            }, ms);
        },
        async poll() {
            if (!this.agentOpen() && !(!this.loaded && localStorage.getItem(ACTIVE))) return;
            const last = this.agent.messages.length ? this.agent.messages[this.agent.messages.length - 1].id : 0;
            try {
                const { data } = await this.api('GET', '/api/v1/support-chat/agent?after=' + last);
                if (!this.loaded) {
                    // Page just loaded with the window closed: only learn whether there is anything new.
                    const seen = +(localStorage.getItem('ecpChatSeen') || 0);
                    const fresh = (data.messages || []).filter((m) => m.sender !== 'doctor' && m.id > seen);
                    if (fresh.length) this.unread = true;
                    this.agent.chat = data.chat;
                    this.trackAgent();
                    return;
                }
                if (data.chat) this.agent.chat = data.chat;
                const fresh = (data.messages || []).filter((m) => m.sender !== 'doctor');
                this.append('agent', data.messages || []);
                if (fresh.length && !(this.open && this.tab === 'agent')) this.unread = true;
                if (fresh.length && this.open && this.tab === 'agent') this.$nextTick(() => this.scrollDown());
                this.trackAgent();
            } catch (e) { /* try again next tick */ }
            this.markSeen();
        },
        markSeen() {
            if (!(this.open && this.tab === 'agent') || !this.agent.messages.length) return;
            try { localStorage.setItem('ecpChatSeen', String(this.agent.messages[this.agent.messages.length - 1].id)); } catch (e) {}
        },

        scrollDown() { const el = this.$refs.list; if (el) el.scrollTop = el.scrollHeight; },
        grow(el) { el.style.height = 'auto'; el.style.height = Math.min(el.scrollHeight, 112) + 'px'; },

        // ---- Rendering (escape first, then a tiny safe subset of Markdown) ----
        esc(s) {
            return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
        },
        fmt(s) {
            let h = this.esc(s);
            // [label](/in-app/path) only: no external or protocol-relative links.
            h = h.replace(/\[([^\]\n]{1,80})\]\((\/(?!\/)[A-Za-z0-9\-._~\/?=&;%#]*)\)/g, '<a href="$2" class="font-medium underline">$1</a>');
            h = h.replace(/\*\*([^*\n]+)\*\*/g, '<strong>$1</strong>');
            h = h.replace(/`([^`\n]+)`/g, '<code class="rounded bg-slate-200/70 px-1 text-[12px]">$1</code>');
            return h.replace(/\n/g, '<br>');
        },
        time(m) {
            const t = (m.created_at || '').slice(11, 16);
            if (!t) return '';
            let [hh, mm] = t.split(':').map(Number);
            const ap = hh >= 12 ? 'PM' : 'AM';
            hh = hh % 12 || 12;
            return hh + ':' + String(mm).padStart(2, '0') + ' ' + ap;
        },
        bubble(m) {
            if (m.sender === 'system') {
                return '<p class="px-4 text-center text-[11.5px] leading-snug text-slate-400">' + this.esc(m.body) + '</p>';
            }
            const mine = m.sender === 'doctor';
            const who = m.sender === 'agent' ? (m.sender_name || 'eClinicPro team') : (m.sender === 'ai' ? (m.sender_name || 'eClinic AI') : '');
            return '<div class="flex ' + (mine ? 'justify-end' : '') + '"><div class="max-w-[85%]">'
                + (who ? '<p class="mb-0.5 px-1 text-[11px] font-medium text-slate-400">' + this.esc(who) + '</p>' : '')
                + '<div class="break-words rounded-2xl px-3 py-2 leading-relaxed '
                + (mine ? 'rounded-tr-sm bg-brand text-white [&_a]:text-white' : 'rounded-tl-sm border border-slate-200 bg-white text-slate-700 [&_a]:text-brand') + '">'
                + this.fmt(m.body) + '</div>'
                + '<p class="mt-0.5 px-1 text-[10.5px] text-slate-400 ' + (mine ? 'text-right' : '') + '">' + this.time(m) + '</p>'
                + '</div></div>';
        },
    };
}
</script>
