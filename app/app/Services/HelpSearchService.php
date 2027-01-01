<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\View;

/**
 * Free help search for the chat window: no AI, no cost.
 *
 * Searches the Help & Guide page (each section and FAQ item) and the list of app
 * pages below, and answers with the best matches and links. Used when eClinic AI
 * has no API key, when the AI can't answer (out of credit, busy, offline) and when
 * someone has used up the hourly AI limit.
 *
 * The same page list and help text are what eClinic AI reads (SupportAiService),
 * so both always describe the app the same way.
 */
final class HelpSearchService
{
    private const MAX_RESULTS = 3;
    private const MIN_SCORE = 8.0;
    /** Results scoring under this share of the best one are left out. */
    private const RELATIVE_CUTOFF = 0.55;

    private const ALL_MODULES = [
        'patients', 'appointments_basic', 'invoicing_basic', 'billing_pro', 'emr', 'vitals', 'prescription',
        'whatsapp', 'analytics', 'staff', 'telemedicine', 'diet', 'patient_portal', 'sms_email', 'api', 'white_label',
    ];

    /** Headings for the page groups, in the order they are listed to the AI. */
    public const GROUPS = [
        'sidebar' => 'Left sidebar, always visible',
        'admin' => 'Clinic owner / admin only',
        'everyone' => 'Everyone, from the round profile button at the top right',
        'other' => 'Other',
    ];

    /**
     * App pages: [group, label, path|null, what it's for, extra search words].
     * Paths must exist: the AI is told to link only these.
     */
    public const PAGES = [
        ['sidebar', 'Dashboard', '/dashboard', "today's appointments with counts for waiting, confirmed, in consult and completed; buttons Calendar, Walk-in and + Book", 'home today overview add walkin patient'],
        ['sidebar', 'Appointments', '/appointments', 'list of appointments', 'appointment booking list'],
        ['sidebar', 'Book appointment', '/appointments/new', 'book a new appointment for a patient', 'book new appointment booking schedule'],
        ['sidebar', 'Calendar', '/appointments/calendar', 'month, week and day views of appointments', 'calendar week month day'],
        ['sidebar', 'Patient Bills', '/billing', 'patient invoices and payments', 'bill billing invoice payment receipt gst cash upi card'],
        ['sidebar', 'Patients', '/patients', 'list of patients, search and open a patient record', 'patient list record search'],
        ['sidebar', 'New patient', '/patients/new', 'register a new patient', 'add new patient register create'],
        ['sidebar', 'Visits / EMR', '/visits', 'consultation records', 'visit emr consultation notes history record'],
        ['sidebar', 'Prescriptions', '/prescriptions', 'prescriptions written in visits', 'prescription medicine print'],
        ['sidebar', 'Prescription templates', '/prescriptions/templates', 'saved prescription templates', 'template prescription saved'],
        ['sidebar', 'WhatsApp prescription packs', '/prescriptions/whatsapp', 'packs for sending prescriptions on WhatsApp', 'whatsapp share send prescription pack'],
        ['sidebar', 'Vitals', '/vitals', 'patient vitals', 'vitals bp blood pressure weight temperature pulse sugar'],
        ['sidebar', 'Income report', '/reports/income', 'income and collections report', 'income report revenue earning collection money'],
        ['sidebar', 'Analytics', '/analytics', 'only if the clinic has it', 'analytics stats chart graph'],
        ['sidebar', 'Staff attendance', '/staff/attendance', 'staff attendance', 'staff attendance present absent'],
        ['sidebar', 'Staff leave requests', '/staff/leaves', 'leave requests from staff', 'staff leave request'],
        ['sidebar', 'Follow-ups', '/follow-ups', 'patients due for a follow-up', 'followup reminder review revisit'],
        ['sidebar', 'My schedule', '/doctor/schedule', "a doctor's own working hours and leaves", 'schedule hours timing working leave availability slot'],
        ['sidebar', 'Help & Guide', '/help', 'how eClinicPro works', 'help guide manual'],
        ['admin', 'Clinic settings', '/settings', 'clinic details and the settings tabs below', 'settings clinic name address'],
        ['admin', 'Clinic settings: General', '/settings?tab=general', 'clinic name, address and contact details', 'general clinic name address phone'],
        ['admin', 'Clinic settings: Working hours', '/settings?tab=hours', "the clinic's opening hours", 'working hours timing open close slot'],
        ['admin', 'Clinic settings: Specialty', '/settings?tab=specialty', "the clinic's specialty", 'specialty speciality'],
        ['admin', 'Clinic settings: Doctor leaves', '/settings?tab=leaves', 'leave days for doctors', 'doctor leave holiday off'],
        ['admin', 'Clinic settings: Notifications', '/settings?tab=notifications', 'SMS, WhatsApp and email notifications', 'notification sms whatsapp email reminder alert'],
        ['admin', 'Clinic settings: Branding', '/settings?tab=branding', 'logo and colours', 'branding logo colour color letterhead'],
        ['admin', 'Clinic settings: Subscription', '/settings?tab=subscription', 'plan and add-ons', 'subscription plan addon'],
        ['admin', 'Clinic settings: API keys', '/settings?tab=api', 'API keys for integrations', 'api key integration'],
        ['admin', 'Team', '/settings/team', 'add doctors and staff, invites, roles', 'team staff doctor receptionist assistant nurse invite role user member'],
        ['admin', 'Listed on eClinicPro', '/listing', 'public listing on eclinicpro.com/find-a-doctor', 'listing profile public find doctor directory online'],
        ['admin', 'Leaves', '/leaves', 'clinic leaves', 'leave holiday off closed'],
        ['admin', 'Subscription and plan', '/subscription', 'your plan, renewals and payments to eClinicPro', 'subscription plan upgrade renew price payment'],
        ['everyone', 'My profile', '/settings/profile', 'your name, photo and details', 'profile name photo'],
        ['everyone', 'Password', '/settings/password', 'change your password', 'password change reset login'],
        ['everyone', 'Sessions', '/settings/sessions', 'devices signed in', 'session device logout signed'],
        ['other', "Today's queue", '/queue', "today's walk-in and appointment queue", 'queue waiting walkin token arrived'],
        ['other', 'Diet templates', '/diet-templates', 'saved diet plans', 'diet plan template nutrition food'],
        ['other', 'Patient search', null, 'the search box at the top of every page finds a patient by name or phone', 'search find patient phone mobile'],
    ];

    private const STOPWORDS = [
        'a', 'an', 'the', 'i', 'me', 'my', 'we', 'our', 'you', 'your', 'it', 'its', 'this', 'that', 'these', 'those',
        'is', 'are', 'was', 'be', 'am', 'do', 'does', 'did', 'can', 'could', 'should', 'would', 'will', 'shall',
        'how', 'what', 'where', 'when', 'which', 'who', 'why', 'to', 'of', 'in', 'on', 'at', 'for', 'from', 'with',
        'and', 'or', 'not', 'no', 'yes', 'there', 'here', 'please', 'pls', 'plz', 'want', 'need', 'help', 'hi', 'hello',
        'get', 'some', 'any', 'all', 'about', 'into', 'up', 'so', 'then', 'if', 'by', 'as', 'way', 'able', 'use', 'using',
        'eclinicpro', 'eclinic', 'app', 'system', 'software',
        // Hinglish
        'kaise', 'kaha', 'kahan', 'kya', 'hai', 'hain', 'ho', 'karu', 'kare', 'karein', 'karna', 'karte', 'kar', 'mein', 'me',
        'ka', 'ki', 'ke', 'ko', 'se', 'aur', 'bhi', 'nahi', 'mujhe', 'muje', 'apna', 'apne',
    ];

    /** Word → extra words to look for (after stemming). */
    private const SYNONYMS = [
        'timing' => ['hour', 'schedule', 'working'], 'time' => ['hour', 'schedule'], 'hour' => ['timing', 'schedule'],
        'rx' => ['prescription'], 'medicine' => ['prescription'], 'drug' => ['prescription'], 'dawa' => ['prescription'], 'dawai' => ['prescription'],
        'bill' => ['billing', 'invoice'], 'invoice' => ['billing', 'bill'], 'receipt' => ['invoice', 'billing'], 'payment' => ['billing', 'invoice'],
        'staff' => ['team'], 'receptionist' => ['team', 'staff'], 'assistant' => ['team', 'staff'], 'member' => ['team'], 'user' => ['team'],
        'book' => ['appointment'], 'booking' => ['appointment'], 'slot' => ['appointment', 'hour'],
        'logo' => ['branding'], 'colour' => ['branding'], 'color' => ['branding'], 'letterhead' => ['branding', 'print'],
        'holiday' => ['leave'], 'off' => ['leave'], 'chutti' => ['leave'],
        'pdf' => ['print'], 'printout' => ['print'],
        'mariz' => ['patient'], 'marij' => ['patient'], 'patients' => ['patient'],
        'bp' => ['vital'], 'weight' => ['vital'], 'temperature' => ['vital'],
        'revenue' => ['income', 'report'], 'earning' => ['income', 'report'], 'collection' => ['income'],
        'price' => ['plan', 'subscription'], 'pricing' => ['plan', 'subscription'], 'upgrade' => ['plan', 'subscription'], 'renew' => ['subscription'],
        'token' => ['queue'], 'waiting' => ['queue'],
        'register' => ['add', 'new'], 'create' => ['add', 'new'], 'naya' => ['new', 'add'],
        'share' => ['whatsapp', 'send'], 'send' => ['share', 'whatsapp'],
        'consultation' => ['visit'], 'consult' => ['visit'], 'emr' => ['visit'],
    ];

    // ---- Help text (also read by eClinic AI) -------------------------------

    /** The Help & Guide page as plain text, every section switched on. Cached until the view changes. */
    public static function helpText(): string
    {
        $cache = self::cacheDir() . '/support_help.txt';
        if (self::fresh($cache)) {
            $cached = (string) @file_get_contents($cache);
            if ($cached !== '') {
                return $cached;
            }
        }
        $html = self::helpHtml();
        if ($html === null) {
            return '';
        }
        $text = self::htmlToText($html);
        self::write($cache, $text);

        return $text;
    }

    /** App pages as the "app map" block of the AI's instructions. */
    public static function appMapText(): string
    {
        $out = [];
        foreach (self::GROUPS as $key => $heading) {
            $out[] = $heading . ':';
            foreach (self::PAGES as [$group, $label, $path, $note]) {
                if ($group !== $key) {
                    continue;
                }
                $out[] = $path === null ? '- ' . ucfirst($note) . '.' : "- {$label}: {$path} ({$note})";
            }
        }

        return implode("\n", $out);
    }

    // ---- Search --------------------------------------------------------------

    /**
     * A ready-to-show chat answer for a question, or a "nothing found" note.
     *
     * @param array<string, mixed> $user for hiding pages this role can't open
     */
    public static function answer(string $question, array $user, ?string $lead = null): string
    {
        $hits = self::search($question, $user);
        $lines = [];
        if ($lead !== null && $lead !== '') {
            $lines[] = $lead;
            $lines[] = '';
        }

        if ($hits === []) {
            $lines[] = "I couldn't find that in the Help & Guide. Try asking with other words (for example \"add a patient\" or \"working hours\"), or switch to the **Agent** tab to chat with our team.";

            return implode("\n", $lines);
        }

        if ($lead === null || $lead === '') {
            $lines[] = 'Here is what I found in the Help & Guide:';
            $lines[] = '';
        }
        foreach ($hits as $i => $hit) {
            $link = $hit['url'] !== null ? ' [' . $hit['link_label'] . '](' . $hit['url'] . ')' : '';
            $lines[] = ($i + 1) . '. **' . $hit['title'] . '**: ' . $hit['snippet'] . $link;
        }
        $lines[] = '';
        $lines[] = 'Not what you needed? Switch to the **Agent** tab to chat with our team.';

        return implode("\n", $lines);
    }

    /**
     * @param array<string, mixed> $user
     * @return list<array{title: string, snippet: string, url: ?string, link_label: string, score: float}>
     */
    public static function search(string $question, array $user = []): array
    {
        $terms = self::terms($question);
        if ($terms === []) {
            return [];
        }

        $docs = self::documents();
        // Rare words say more than common ones ("walk-in" vs "patient"): weight by inverse document frequency.
        $n = count($docs);
        foreach ($terms as $term => $weight) {
            $df = 0;
            foreach ($docs as $doc) {
                if (isset($doc['body_words'][$term]) || in_array($term, $doc['title_words'], true) || in_array($term, $doc['key_words'], true)) {
                    $df++;
                }
            }
            $terms[$term] = $weight * (1.0 + log(($n + 1) / ($df + 1)));
        }
        $mainTerms = array_keys(array_filter(self::terms($question), static fn (float $w): bool => $w === 1.0));

        $results = [];
        foreach ($docs as $doc) {
            if ($doc['path'] !== null && $doc['group'] !== 'everyone' && $doc['group'] !== 'help' && $user !== []) {
                try {
                    if (!RoleAccessService::canSeeNavHref($user, $doc['path'])) {
                        continue;
                    }
                } catch (\Throwable) {
                }
            }
            $score = self::score($doc, $terms, $mainTerms);
            if ($score < self::MIN_SCORE) {
                continue;
            }
            $results[] = [
                'title' => $doc['title'],
                'snippet' => self::snippet($doc['body'], $terms),
                'url' => $doc['url'],
                'link_label' => $doc['group'] === 'help' ? 'Read more' : 'Open',
                'score' => $score,
            ];
        }

        usort($results, static fn (array $a, array $b): int => $b['score'] <=> $a['score']);
        if ($results !== []) {
            $floor = $results[0]['score'] * self::RELATIVE_CUTOFF;
            $results = array_values(array_filter($results, static fn (array $r): bool => $r['score'] >= $floor));
        }

        return array_slice($results, 0, self::MAX_RESULTS);
    }

    /**
     * Search terms: each word of the question (stemmed) with weight 1, synonyms with weight 0.6.
     *
     * @return array<string, float>
     */
    private static function terms(string $question): array
    {
        $terms = [];
        foreach (self::tokens($question) as $raw) {
            if (in_array($raw, self::STOPWORDS, true) || mb_strlen($raw) < 2) {
                continue;
            }
            $w = self::stem($raw);
            $terms[$w] = 1.0;
            foreach (self::SYNONYMS[$raw] ?? self::SYNONYMS[$w] ?? [] as $syn) {
                $terms[self::stem($syn)] ??= 0.6;
            }
        }

        return $terms;
    }

    /**
     * @param array{title_words: list<string>, key_words: list<string>, body_words: array<string,int>} $doc
     * @param array<string, float> $terms
     * @param list<string> $mainTerms the words the person typed (not synonyms)
     */
    private static function score(array $doc, array $terms, array $mainTerms): float
    {
        $score = 0.0;
        $matchedMain = 0;
        $main = count($mainTerms);
        foreach ($terms as $term => $weight) {
            $hit = 0.0;
            if (in_array($term, $doc['title_words'], true)) {
                $hit += 3.0;
            }
            if (in_array($term, $doc['key_words'], true)) {
                $hit += 2.5;
            }
            $hit += min($doc['body_words'][$term] ?? 0, 3) * 0.8;
            $score += $hit * $weight;
            if ($hit > 0 && in_array($term, $mainTerms, true)) {
                $matchedMain++;
            }
        }
        // Prefer results that match every word the person typed.
        if ($main > 1 && $matchedMain === $main) {
            $score *= 1.5;
        }

        return $score;
    }

    private static function snippet(string $body, array $terms): string
    {
        $body = preg_replace('/^- /m', '• ', str_replace(['*', '[', ']', '`', '#'], '', $body)) ?? $body;
        $body = trim(preg_replace('/\s+/u', ' ', $body) ?? $body);
        if (mb_strlen($body) <= 200) {
            return $body;
        }
        // Start near the first matching word, if it is far in.
        $lower = mb_strtolower($body);
        $pos = null;
        foreach (array_keys($terms) as $t) {
            $p = mb_strpos($lower, (string) $t);
            if ($p !== false && ($pos === null || $p < $pos)) {
                $pos = $p;
            }
        }
        $start = ($pos !== null && $pos > 120) ? $pos - 60 : 0;
        if ($start > 0) {
            $space = mb_strpos($body, ' ', $start);
            $start = $space !== false ? $space + 1 : $start;
        }
        $cut = mb_substr($body, $start, 200);
        $space = mb_strrpos($cut, ' ');
        if ($space !== false && $space > 140) {
            $cut = mb_substr($cut, 0, $space);
        }

        return ($start > 0 ? '…' : '') . rtrim($cut, ' ,;:') . '…';
    }

    // ---- Index ---------------------------------------------------------------

    /**
     * Help sections, FAQ items and app pages, pre-tokenised. Cached until the help view or this file changes.
     *
     * @return list<array{group: string, title: string, body: string, path: ?string, url: ?string, title_words: list<string>, key_words: list<string>, body_words: array<string,int>}>
     */
    private static function documents(): array
    {
        static $docs = null;
        if ($docs !== null) {
            return $docs;
        }
        $cache = self::cacheDir() . '/support_help_index.json';
        if (self::fresh($cache)) {
            $cached = json_decode((string) @file_get_contents($cache), true);
            if (is_array($cached) && $cached !== []) {
                return $docs = $cached;
            }
        }

        $raw = [];
        $html = self::helpHtml();
        if ($html !== null) {
            foreach (self::helpSections($html) as $s) {
                $raw[] = ['help', $s['title'], $s['body'], null, '/help#' . $s['id'], ''];
            }
        }
        foreach (self::PAGES as [$group, $label, $path, $note, $keywords]) {
            $raw[] = [$group, str_replace('Clinic settings: ', 'Clinic settings → ', $label), ucfirst($note) . '.', $path, $path, $keywords];
        }

        $docs = [];
        foreach ($raw as [$group, $title, $body, $path, $url, $keywords]) {
            $counts = [];
            foreach (self::words($body) as $w) {
                $counts[$w] = ($counts[$w] ?? 0) + 1;
            }
            $docs[] = [
                'group' => $group,
                'title' => $title,
                'body' => $body,
                'path' => $path,
                'url' => $url,
                'title_words' => array_values(array_unique(self::words($title))),
                'key_words' => array_values(array_unique(self::words($keywords))),
                'body_words' => $counts,
            ];
        }
        if ($html !== null) {
            self::write($cache, (string) json_encode($docs, JSON_UNESCAPED_UNICODE));
        }

        return $docs;
    }

    /**
     * Each <section id=…> of the help page, with the FAQ split into one entry per question.
     *
     * @return list<array{id: string, title: string, body: string}>
     */
    private static function helpSections(string $html): array
    {
        $out = [];
        if (!preg_match_all('#<section\b[^>]*\bid="([^"]+)"[^>]*>(.*?)</section>#is', $html, $m, PREG_SET_ORDER)) {
            return $out;
        }
        foreach ($m as [, $id, $inner]) {
            $title = preg_match('#<h2\b[^>]*>(.*?)</h2>#is', $inner, $h) ? self::plain($h[1]) : ucfirst($id);
            if ($id === 'faq' && preg_match_all('#<button\b[^>]*>\s*<span>(.*?)</span>.*?</button>\s*<div\b[^>]*>(.*?)</div>#is', $inner, $faq, PREG_SET_ORDER)) {
                foreach ($faq as [, $q, $a]) {
                    $out[] = ['id' => 'faq', 'title' => self::plain($q), 'body' => self::plain($a)];
                }
                continue;
            }
            $body = preg_replace('#<h2\b[^>]*>.*?</h2>#is', '', $inner, 1) ?? $inner;
            $body = trim(self::htmlToText($body));
            if ($body !== '') {
                $out[] = ['id' => $id, 'title' => $title, 'body' => $body];
            }
        }

        return $out;
    }

    private static function helpHtml(): ?string
    {
        static $html = false;
        if ($html !== false) {
            return $html;
        }
        try {
            return $html = View::render('help/index', [
                'role' => 'admin',
                'isClinical' => true,
                'visibleModules' => self::ALL_MODULES,
                'clinic' => [],
            ]);
        } catch (\Throwable $e) {
            error_log('[HelpSearch] could not render the help guide: ' . $e->getMessage());

            return $html = null;
        }
    }

    // ---- Text helpers --------------------------------------------------------

    /** @return list<string> lowercased, stemmed words */
    private static function words(string $text): array
    {
        return array_map([self::class, 'stem'], self::tokens($text));
    }

    /** @return list<string> lowercased words, compound terms joined */
    private static function tokens(string $text): array
    {
        $text = mb_strtolower($text);
        // One word for the common compound terms, so "walk-in" / "walk in" / "walkin" all match.
        $text = preg_replace(['/\bwalk[\s-]?ins?\b/u', '/\bfollow[\s-]?ups?\b/u', '/\badd[\s-]?ons?\b/u', '/\be[\s-]?mail\b/u', '/\bwhats[\s-]?app\b/u'], ['walkin', 'followup', 'addon', 'email', 'whatsapp'], $text) ?? $text;
        return preg_split('/[^\p{L}\p{N}]+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }

    /** Very light English stemming: patients → patient, timings → timing, booked → book. */
    private static function stem(string $w): string
    {
        $len = strlen($w);
        if ($len > 5 && str_ends_with($w, 'ing') && !in_array($w, ['timing', 'billing', 'booking', 'setting', 'branding', 'waiting', 'earning', 'working'], true)) {
            return substr($w, 0, -3);
        }
        if ($len > 4 && str_ends_with($w, 'ies')) {
            return substr($w, 0, -3) . 'y';
        }
        if ($len > 4 && str_ends_with($w, 'ed') && !str_ends_with($w, 'eed')) {
            return substr($w, 0, -2);
        }
        if ($len > 3 && str_ends_with($w, 's') && !str_ends_with($w, 'ss') && !str_ends_with($w, 'us')) {
            return substr($w, 0, -1);
        }

        return $w;
    }

    private static function plain(string $html): string
    {
        return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');
    }

    public static function htmlToText(string $html): string
    {
        $html = preg_replace('#<(script|style|aside|template)\b[^>]*>.*?</\1>#is', '', $html) ?? $html;  // drop the contents list too
        $html = preg_replace('#<h2\b[^>]*>#i', "\n\n## ", $html) ?? $html;
        $html = preg_replace('#<h3\b[^>]*>#i', "\n\n### ", $html) ?? $html;
        $html = preg_replace('#<li\b[^>]*>#i', "\n- ", $html) ?? $html;
        $html = preg_replace('#</t[dh]>#i', ' | ', $html) ?? $html;
        $html = preg_replace('#<br\s*/?>|</(p|div|section|tr|h2|h3|ul|ol|table|summary|details)>#i', "\n", $html) ?? $html;
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        $lines = array_map(static fn (string $l): string => trim(preg_replace('/[ \t]+/', ' ', $l) ?? $l), explode("\n", $text));
        $text = implode("\n", $lines);
        $text = preg_replace("/\n{3,}/", "\n\n", $text) ?? $text;

        return trim($text);
    }

    // ---- Cache ---------------------------------------------------------------

    private static function cacheDir(): string
    {
        return dirname(__DIR__, 2) . '/storage/cache';
    }

    /**
     * A cache file is fresh when it is newer than both the help view and this file (the page list),
     * and under a day old (the help page shows the plan price from settings).
     */
    private static function fresh(string $file): bool
    {
        if (!is_file($file)) {
            return false;
        }
        $at = (int) @filemtime($file);
        if ($at < time() - 86400) {
            return false;
        }

        return $at >= (int) @filemtime(dirname(__DIR__, 2) . '/views/help/index.php') && $at >= (int) @filemtime(__FILE__);
    }

    private static function write(string $file, string $contents): void
    {
        if (is_dir(dirname($file)) || @mkdir(dirname($file), 0775, true)) {
            @file_put_contents($file, $contents, LOCK_EX);
        }
    }
}
