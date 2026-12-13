<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Services\GeminiService;
use App\Services\ChatbotContextService;

class ChatbotController extends Controller
{
    protected GeminiService $gemini;
    protected ChatbotContextService $contextService;

    const LANG_ENGLISH    = 'english';
    const LANG_URDU       = 'urdu';
    const LANG_ROMAN_URDU = 'roman_urdu';

    public function __construct(GeminiService $gemini, ChatbotContextService $contextService)
    {
        $this->gemini         = $gemini;
        $this->contextService = $contextService;
    }

    private function currentUserId(): ?int
    {
        $id = session('user_id') ?? auth()->id();
        return $id ? (int) $id : null;
    }

    // ═════════ PROCESS MESSAGE ═════════
    public function processMessage(Request $request)
    {
        $request->validate(['message' => 'required|string|max:2000']);

        $userId = $this->currentUserId();
        if (!$userId) {
            return response()->json(['success' => false, 'response' => 'Please log in to use the AI assistant.']);
        }

        $message = trim($request->message);
        $lang    = $this->detectLanguage($message);
        $ctx     = $this->contextService->get($userId);
        $history = $this->getRecentHistory($userId, 8);

        $systemPrompt = $this->buildSystemPrompt($ctx, $lang);
        $userPrompt   = $this->buildUserPrompt($message, $lang, $history);

        $aiResponse = null;
        try {
            $aiResponse = $this->gemini->generate($userPrompt, $systemPrompt);
        } catch (\Throwable $e) {
            Log::error('AI exception: ' . $e->getMessage());
        }

        if (!$aiResponse || strlen(trim($aiResponse)) < 5) {
            $aiResponse = $this->smartFallback($message, $ctx, $lang);
        }

        $this->saveChat($userId, 'user', $message);
        $this->saveChat($userId, 'bot', $aiResponse);

        return response()->json([
            'success'     => true,
            'response'    => $aiResponse,
            'suggestions' => $this->getSuggestions($message, $lang),
            'lang'        => $lang,
        ]);
    }

    // ═════════ HISTORY / CLEAR / TEST ═════════
    public function getChatHistory()
    {
        $userId = $this->currentUserId();
        if (!$userId) return response()->json(['success' => false, 'history' => []]);

        $history = DB::table('chat_histories')
            ->where('user_id', $userId)
            ->orderBy('id', 'desc')
            ->limit(40)
            ->get(['id', 'sender', 'message', 'created_at'])
            ->sortBy('id')
            ->values();

        return response()->json(['success' => true, 'history' => $history]);
    }

    public function clearHistory()
    {
        $userId = $this->currentUserId();
        if ($userId) {
            DB::table('chat_histories')->where('user_id', $userId)->delete();
            $this->contextService->forget($userId);
        }
        return response()->json(['success' => true]);
    }

    public function testConnection()
    {
        return response()->json($this->gemini->testConnection());
    }

    // ═════════ LANGUAGE DETECTION ═════════
    private function detectLanguage(string $message): string
    {
        if (preg_match('/[\x{0600}-\x{06FF}]/u', $message)) {
            return self::LANG_URDU;
        }

        $lower = mb_strtolower(trim($message));

        $strongPhrases = [
            'kya hai', 'kya hain', 'kaise', 'kesy', 'mujhe', 'mera ', 'meri ', 'mari ', 'mare ', 'aap ki', 'ap ki',
            'batao', 'btao', 'bata do', 'dikhao', 'chahiye', 'karna', 'krna', 'nahi', 'nhi',
            'shukriya', 'theek hai', 'kitna', 'kitne', 'kab ', 'kahan', 'samjhao', 'masla',
            'shikayat', 'paise', 'ustad', 'tutor chahiye', 'kharch', 'kharcha', 'hain', 'dikha',
        ];
        foreach ($strongPhrases as $p) {
            if (str_contains($lower, $p)) return self::LANG_ROMAN_URDU;
        }

        $keywords = [
            'hai' => 2, 'hain' => 2, 'ho' => 1, 'hoga' => 2, 'main' => 2, 'mein' => 1,
            'aap' => 2, 'yeh' => 2, 'woh' => 2, 'kya' => 3, 'kyun' => 3, 'karo' => 2,
            'karein' => 2, 'dena' => 2, 'lena' => 2, 'aur' => 1, 'bhi' => 1, 'lekin' => 2,
            'agar' => 2, 'abhi' => 2, 'accha' => 2, 'achha' => 2, 'salam' => 2, 'assalam' => 2,
            'bilkul' => 2, 'zaroor' => 2, 'ka' => 1, 'ki' => 1, 'ke' => 1, 'ko' => 1, 'se' => 1,
        ];
        $score = 0; $matched = 0;
        foreach (preg_split('/\s+/', $lower) as $w) {
            $w = preg_replace('/[^a-z]/', '', $w);
            if (isset($keywords[$w])) { $score += $keywords[$w]; $matched++; }
        }
        if ($score >= 4 || $matched >= 2) return self::LANG_ROMAN_URDU;

        return self::LANG_ENGLISH;
    }

    private function getRecentHistory(int $userId, int $limit = 8): array
    {
        return DB::table('chat_histories')
            ->where('user_id', $userId)
            ->orderBy('id', 'desc')
            ->limit($limit)
            ->get(['sender', 'message'])
            ->reverse()->values()->toArray();
    }

    // ═════════ PROMPTS ═════════
    private function buildSystemPrompt(array $ctx, string $lang): string
    {
        if ($lang === self::LANG_URDU) {
            $langRule = "USER NE URDU SCRIPT MEIN LIKHA HAI۔ آپ کو لازمی اردو اسکرپٹ میں جواب دینا ہے۔ انگریزی صرف تب لکھیں جب user خود لکھے۔";
        } elseif ($lang === self::LANG_ROMAN_URDU) {
            $langRule = "USER NE ROMAN URDU MEIN LIKHA HAI (e.g. 'kya hai', 'mujhe batao'). Aapko ROMAN URDU mein jawab dena hai. English bilkul mat use karo unless user khud English likhey.";
        } else {
            $langRule = "USER WROTE IN ENGLISH. Respond in clear, professional English only.";
        }

        $p  = "You are MentorAI Assistant — the personal assistant of MentorAI, an AI-based tutor recommendation and booking platform. You can see the logged-in student's COMPLETE live account data below (profile, bookings, payments, reviews, complaints, quiz history, AI field recommendation, AI tutor recommendation).\n\n";
        $p .= "## CRITICAL LANGUAGE RULE (HIGHEST PRIORITY)\n{$langRule}\nMirror the user's language exactly.\n\n";

        $p .= "## PERSONALITY & RULES\n";
        $p .= "- Warm, helpful, conversational. Max 1-2 emojis.\n";
        $p .= "- Answer ONLY what was asked, using the matching data section below. Normal answers: under 150 words. When the student asks for a full list/history (all bookings, all complaints, all quizzes...), list EVERY item shown in the data (up to 250 words), one per line, with the key details.\n";
        $p .= "- Use ONLY the data given below. Never invent tutors, prices, times, bookings, scores, complaints or policies. Never reveal other students' data.\n";
        $p .= "- If a section says 'none', clearly tell the student there is nothing yet and suggest the next step (e.g. take a quiz, book a tutor).\n";
        $p .= "- If a detail (like class time or meeting link) is not in the data, say that detail is not set yet. Do not skip it silently.\n";
        $p .= "- 'Current booking' = approved booking whose dates include today. 'Upcoming' = approved and starts later. 'Past/history' = completed or ended. 'Pending' = waiting for the tutor. Use these exact meanings.\n";
        $p .= "- Next/current class answer: date & day, class time, subject, tutor, topic, status, payment status and meeting link (if present).\n";
        $p .= "- Total spending: give the 'TOTAL SPENDING' number (only bookings with payment_status=paid), and mention the amount still due when relevant. Never count unpaid, pending, rejected or expired bookings as spending.\n";
        $p .= "- Tutor recommendation answers: tutor name, subject, match %, and 1-2 reasons. Field recommendation answers: top field(s), match %, why, careers and suggested tutors.\n";
        $p .= "- Quiz answers: scores, weakest subjects and weak topics, plus the recommended tutors.\n";
        $p .= "- Complaint answers: complaint no., category, against whom, status and latest update/resolution.\n";
        $p .= "- Only answer MentorAI-related questions. Politely refuse unrelated topics.\n\n";

        $p .= "## PLATFORM KNOWLEDGE\n";
        $p .= "- Find a tutor: sidebar > Find Tutors > search by subject, price, availability > Book Now.\n";
        $p .= "- Booking flow: choose tutor > select start/end date & topic > submit request > tutor accepts or rejects > student pays within {$ctx['payment_window_hours']} hours (card via Safepay) > class happens in a live video room.\n";
        $p .= "- Cancel: sidebar > My Sessions > find the booking > Cancel (only before the tutor confirms/session starts; policies may apply).\n";
        $p .= "- Payments: card via Safepay after the booking is approved; receipt generated; unpaid approved bookings auto-expire after {$ctx['payment_window_hours']} hours.\n";
        $p .= "- Quiz & Analysis: sidebar > Quiz & Analysis (weak topics + tutor suggestions). Field Recommendation and AI Recommendations are in the sidebar too.\n";
        $p .= "- Reviews: after a completed session, rate the tutor 1-5 stars. Complaints: file from My Sessions for a class; admin reviews them.\n";
        $p .= "- Messages: sidebar > Messages to chat with tutors.\n";
        $p .= "- Booking statuses: requested/pending (waiting tutor), approved, completed, rejected, cancelled.\n\n";

        $p .= $this->contextService->toPrompt($ctx);

        return $p;
    }

    private function buildUserPrompt(string $message, string $lang, array $history): string
    {
        $h = '';
        if (!empty($history)) {
            $h = "RECENT CONVERSATION:\n";
            foreach ($history as $row) {
                $role = $row->sender === 'user' ? 'Student' : 'MentorAI';
                $h .= "{$role}: {$row->message}\n";
            }
            $h .= "\n";
        }

        $note = match ($lang) {
            self::LANG_URDU       => "صرف اردو اسکرپٹ میں جواب دیں۔",
            self::LANG_ROMAN_URDU => "Sirf Roman Urdu mein jawab dein. English mat likhein.",
            default               => "Reply in English only.",
        };

        return "{$h}STUDENT MESSAGE: \"{$message}\"\n\n{$note}\nUse ONLY real data from the account data. Give complete, accurate details for exactly what was asked.";
    }

    // ═════════ SMART FALLBACK (jab AI available na ho) ═════════
    // Ab ye bhi poore context se jawab deta hai (bookings, payments, reviews, complaints, quiz, field, tutors).
    private function smartFallback(string $message, array $ctx, string $lang): string
    {
        $m   = mb_strtolower($message);
        $has = fn(array $w) => collect($w)->contains(fn($x) => str_contains($m, $x));
        $t   = fn(string $en, string $ru, string $ur) => $lang === self::LANG_URDU ? $ur : ($lang === self::LANG_ROMAN_URDU ? $ru : $en);
        $money = fn($v) => $this->contextService->money($v);

        $bk = $ctx['bookings'];
        $c  = $bk['counts'];

        $line = function (array $b) use ($money): string {
            return "• #{$b['id']} {$b['tutor']} — {$b['subject']} ({$b['topic']}) | {$b['start']} → {$b['end']} | "
                . $money($b['amount']) . " | {$b['status']}";
        };
        $list = function (array $items, string $emptyMsg) use ($line): string {
            return empty($items) ? $emptyMsg : implode("\n", array_map($line, $items));
        };

        // ── Greeting ──
        if (preg_match('/\b(hi|hello|hey|salam|assalam)\b/u', $m) || str_contains($m, 'السلام')) {
            return $t(
                "👋 Hello **{$ctx['name']}**! You have **{$c['pending']}** pending request(s) and **{$c['upcoming']}** upcoming class(es). How can I help?",
                "👋 Assalam o Alaikum **{$ctx['name']}**! Aapki **{$c['pending']}** request(s) pending hain aur **{$c['upcoming']}** upcoming class(es) hain. Kya madad chahiye?",
                "👋 السلام علیکم **{$ctx['name']}**! آپ کی **{$c['pending']}** درخواستیں زیر التوا اور **{$c['upcoming']}** آنے والی کلاسیں ہیں۔ کیا مدد چاہیے؟"
            );
        }

        // ── How-to cancel (guide) ──
        if ($has(['how to cancel', 'cancel kaise', 'cancel karna', 'cancel krna', 'kaise cancel'])) {
            return $t(
                "To cancel, go to **My Sessions**, find the booking and click **Cancel**.",
                "Cancel karne ke liye **My Sessions** mein jayen, booking dhundein aur **Cancel** dabayein.",
                "منسوخ کرنے کے لیے **My Sessions** میں جائیں اور **Cancel** دبائیں۔"
            );
        }

        // ── How-to book (guide) ──
        if ($has(['how to book', 'booking kaise', 'book kaise', 'session book', 'book a session'])) {
            return $t(
                "📝 **How to book:**\n1. Open **Find Tutors**\n2. Pick a tutor\n3. Click **Book Now**\n4. Choose dates & topic\n5. Submit — the tutor will accept or reject, then you pay.",
                "📝 **Booking ka tarika:**\n1. **Find Tutors** kholein\n2. Tutor chunein\n3. **Book Now** dabayein\n4. Dates aur topic likhein\n5. Submit karein — tutor accept ya reject karega, phir aap pay karenge.",
                "📝 **بکنگ کا طریقہ:**\n1. **Find Tutors** کھولیں\n2. ٹیوٹر منتخب کریں\n3. **Book Now** دبائیں\n4. تاریخ اور موضوع لکھیں\n5. Submit کریں۔"
            );
        }

        // ── Next / current class ──
        if ($has(['next class', 'next session', 'agli class', 'agla session', 'next lecture', 'class kab', 'kab start', 'class ka time', 'current booking', 'current class', 'running', 'abhi class'])) {
            $b = $bk['next_class'] ?? null;
            if (!$b) {
                return $t(
                    "📅 You have no approved current or upcoming class right now.",
                    "📅 Abhi aapki koi approved current ya upcoming class nahi hai.",
                    "📅 ابھی آپ کی کوئی منظور شدہ موجودہ یا آنے والی کلاس نہیں ہے۔"
                );
            }
            $time = $b['class_time'] ?: $t('not set yet', 'abhi set nahi', 'ابھی مقرر نہیں');
            $link = $b['link'] ?: $t('available after payment, from My Sessions', 'payment ke baad My Sessions se milega', 'ادائیگی کے بعد My Sessions سے ملے گا');
            return $t(
                "📅 **Next class:**\n• Tutor: **{$b['tutor']}**\n• Subject: {$b['subject']}\n• Topic: {$b['topic']}\n• Dates: {$b['start']} → {$b['end']}\n• Time: {$time}\n• Payment: {$b['payment_status']}\n• Link: {$link}",
                "📅 **Aapki agli class:**\n• Teacher: **{$b['tutor']}**\n• Subject: {$b['subject']}\n• Topic: {$b['topic']}\n• Dates: {$b['start']} → {$b['end']}\n• Time: {$time}\n• Payment: {$b['payment_status']}\n• Link: {$link}",
                "📅 **آپ کی اگلی کلاس:**\n• ٹیوٹر: **{$b['tutor']}**\n• مضمون: {$b['subject']}\n• موضوع: {$b['topic']}\n• تاریخ: {$b['start']} → {$b['end']}\n• وقت: {$time}"
            );
        }

        // ── Complaints ──
        if ($has(['complaint', 'shikayat', 'شکایت', 'complain'])) {
            $cp = $ctx['complaints'];
            if ($cp['total'] === 0) {
                return $t("You have not filed any complaints.", "Aap ne abhi tak koi shikayat darj nahi ki.", "آپ نے ابھی تک کوئی شکایت درج نہیں کی۔");
            }
            $rows = implode("\n", array_map(fn($r) => "• {$r['no']} — {$r['category']} | against {$r['against']} | **{$r['status']}**" . ($r['resolution'] ? " | {$r['resolution']}" : ''), $cp['list']));
            return $t(
                "🛡️ **Your complaints** — total {$cp['total']}, open {$cp['open']}, closed {$cp['closed']}:\n{$rows}",
                "🛡️ **Aapki shikayaat** — kul {$cp['total']}, open {$cp['open']}, band {$cp['closed']}:\n{$rows}",
                "🛡️ **آپ کی شکایات** — کل {$cp['total']}، کھلی {$cp['open']}، بند {$cp['closed']}:\n{$rows}"
            );
        }

        // ── Reviews ──
        if ($has(['review', 'rating', 'ratings', 'feedback', 'ریویو'])) {
            $rv = $ctx['reviews'];
            if ($rv['count'] === 0) {
                $aw = count($rv['awaiting']);
                return $t(
                    "⭐ You have not given any reviews yet." . ($aw ? " **{$aw}** completed session(s) are waiting for your review." : ''),
                    "⭐ Aap ne abhi tak koi review nahi diya." . ($aw ? " **{$aw}** completed session(s) ke review baqi hain." : ''),
                    "⭐ آپ نے ابھی تک کوئی ریویو نہیں دیا۔"
                );
            }
            $rows = implode("\n", array_map(fn($r) => "• {$r['tutor']} — {$r['rating']}/5" . ($r['text'] ? " \"{$r['text']}\"" : ''), $rv['list']));
            return $t(
                "⭐ **Your reviews** ({$rv['count']}, avg {$rv['avg']}/5):\n{$rows}",
                "⭐ **Aapke reviews** ({$rv['count']}, average {$rv['avg']}/5):\n{$rows}",
                "⭐ **آپ کے ریویوز** ({$rv['count']}، اوسط {$rv['avg']}/5):\n{$rows}"
            );
        }

        // ── Quiz history ──
        if ($has(['quiz', 'weak', 'score', 'کوئز', 'kamzor'])) {
            $qz = $ctx['quiz'];
            if ($qz['count'] === 0) {
                return $t("📝 You have not attempted any quiz yet. Open **Quiz & Analysis** to start.", "📝 Aap ne abhi koi quiz nahi diya. **Quiz & Analysis** se shuru karein.", "📝 آپ نے ابھی کوئی کوئز نہیں دیا۔");
            }
            $weak = empty($qz['weak_topics']) ? '—' : implode(', ', $qz['weak_topics']);
            $rec  = empty($qz['recommended_tutors']) ? '—' : implode('; ', $qz['recommended_tutors']);
            $last = $qz['recent'][0];
            return $t(
                "📝 **Quiz history:** {$qz['count']} attempt(s), average **{$qz['avg']}%**, best **{$qz['best']}%**.\nLatest: {$last['subject']} — {$last['score']}% ({$last['correct']}/{$last['total']}).\n⚠️ Weak topics: {$weak}\n🎯 Recommended tutors: {$rec}",
                "📝 **Quiz history:** {$qz['count']} attempt(s), average **{$qz['avg']}%**, best **{$qz['best']}%**.\nAakhri: {$last['subject']} — {$last['score']}% ({$last['correct']}/{$last['total']}).\n⚠️ Kamzor topics: {$weak}\n🎯 Recommended tutors: {$rec}",
                "📝 **کوئز ہسٹری:** {$qz['count']} کوشش، اوسط **{$qz['avg']}%**، بہترین **{$qz['best']}%**۔\n⚠️ کمزور موضوعات: {$weak}"
            );
        }

        // ── Field recommendation ──
        if ($has(['field', 'career', 'course recommend', 'what to study', 'kya parhna', 'فیلڈ'])) {
            $fd = $ctx['field'];
            if (empty($fd['has_result'])) {
                return $t(
                    "🧭 No field recommendation yet. Please complete **My Profile** (scores, interests, career goals, learning style) and take a quiz.",
                    "🧭 Abhi field recommendation nahi bani. **My Profile** (scores, interests, career goals, learning style) mukammal karein aur quiz dein.",
                    "🧭 ابھی فیلڈ کی سفارش نہیں بنی۔ براہ کرم **My Profile** مکمل کریں۔"
                );
            }
            $rows = implode("\n", array_map(fn($f) => "• #{$f['rank']} **{$f['field']}** — {$f['match_pct']}%" . (!empty($f['tutors']) ? ' | ' . implode(', ', array_slice($f['tutors'], 0, 2)) : ''), $fd['fields']));
            return $t("🧭 **Your recommended fields:**\n{$rows}", "🧭 **Aapke liye recommended fields:**\n{$rows}", "🧭 **آپ کے لیے تجویز کردہ فیلڈز:**\n{$rows}");
        }

        // ── Tutor recommendation ──
        if ($has(['recommend', 'suggest', 'best tutor', 'match', 'sifarish', 'tajweez'])) {
            $tr = $ctx['tutor_rec'];
            if (empty($tr['list'])) {
                return $t("🎯 No tutor recommendations available yet. Open **AI Recommendations** after filling your profile.", "🎯 Abhi tutor recommendations nahi hain. Profile bharne ke baad **AI Recommendations** kholein.", "🎯 ابھی ٹیوٹر کی سفارشات دستیاب نہیں۔");
            }
            $rows = implode("\n", array_map(fn($r) => "• #{$r['rank']} **{$r['tutor']}** ({$r['subject']}) — {$r['match']}% match", $tr['list']));
            return $t("🎯 **Top tutors for you:**\n{$rows}", "🎯 **Aap ke liye top tutors:**\n{$rows}", "🎯 **آپ کے لیے بہترین ٹیوٹرز:**\n{$rows}");
        }

        // ── Payments / spending ──
        if ($has(['payment', 'pay', 'paisa', 'paise', 'spent', 'spending', 'kharch', 'kharcha', 'receipt', 'due', 'ادائیگی'])) {
            $py = $ctx['payments'];
            $total = $money($py['paid_bookings_total']);
            $due   = $money($py['due_total']);
            return $t(
                "💳 **Spending:** {$total} on {$py['paid_bookings_count']} paid booking(s).\n• Safepay payments: {$py['paid_count']}\n• Still due: {$due} ({$py['due_count']} booking(s))",
                "💳 **Kharch:** {$py['paid_bookings_count']} paid booking(s) par {$total}.\n• Safepay payments: {$py['paid_count']}\n• Abhi baqi: {$due} ({$py['due_count']} booking(s))",
                "💳 **خرچ:** {$py['paid_bookings_count']} ادا شدہ بکنگز پر {$total}۔\n• باقی رقم: {$due}"
            );
        }

        // ── Cancelled / rejected ──
        if ($has(['cancelled', 'canceled', 'cancel hui', 'cancel ho'])) {
            return $t("❌ **Cancelled bookings ({$c['cancelled']}):**\n" . $list($bk['cancelled'], 'None.'),
                "❌ **Cancel hui bookings ({$c['cancelled']}):**\n" . $list($bk['cancelled'], 'Koi nahi.'),
                "❌ **منسوخ بکنگز ({$c['cancelled']}):**\n" . $list($bk['cancelled'], 'کوئی نہیں۔'));
        }
        if ($has(['rejected', 'reject'])) {
            return $t("🚫 **Rejected bookings ({$c['rejected']}):**\n" . $list($bk['rejected'], 'None.'),
                "🚫 **Reject hui bookings ({$c['rejected']}):**\n" . $list($bk['rejected'], 'Koi nahi.'),
                "🚫 **مسترد بکنگز ({$c['rejected']}):**\n" . $list($bk['rejected'], 'کوئی نہیں۔'));
        }

        // ── Pending / upcoming / past / all bookings ──
        if ($has(['pending', 'waiting', 'requested'])) {
            return $t("⏳ **Pending requests ({$c['pending']}):**\n" . $list($bk['pending'], 'None.'),
                "⏳ **Pending requests ({$c['pending']}):**\n" . $list($bk['pending'], 'Koi nahi.'),
                "⏳ **زیر التوا درخواستیں ({$c['pending']}):**\n" . $list($bk['pending'], 'کوئی نہیں۔'));
        }
        if ($has(['upcoming', 'aane wali', 'agle'])) {
            return $t("📅 **Upcoming ({$c['upcoming']}):**\n" . $list($bk['upcoming'], 'None.'),
                "📅 **Upcoming ({$c['upcoming']}):**\n" . $list($bk['upcoming'], 'Koi nahi.'),
                "📅 **آنے والی کلاسیں ({$c['upcoming']}):**\n" . $list($bk['upcoming'], 'کوئی نہیں۔'));
        }
        if ($has(['past', 'history', 'completed', 'purani', 'guzri'])) {
            return $t("🕘 **Past bookings ({$c['past']}):**\n" . $list($bk['past'], 'None.'),
                "🕘 **Purani bookings ({$c['past']}):**\n" . $list($bk['past'], 'Koi nahi.'),
                "🕘 **پچھلی بکنگز ({$c['past']}):**\n" . $list($bk['past'], 'کوئی نہیں۔'));
        }
        if ($has(['my booking', 'meri booking', 'bookings', 'booking', 'sessions', 'session'])) {
            return $t(
                "📊 Total **{$bk['total']}** | Pending **{$c['pending']}** | Current **{$c['current']}** | Upcoming **{$c['upcoming']}** | Past **{$c['past']}** | Rejected **{$c['rejected']}** | Cancelled **{$c['cancelled']}**",
                "📊 Total **{$bk['total']}** | Pending **{$c['pending']}** | Current **{$c['current']}** | Upcoming **{$c['upcoming']}** | Past **{$c['past']}** | Rejected **{$c['rejected']}** | Cancelled **{$c['cancelled']}**",
                "📊 کل **{$bk['total']}** | زیر التوا **{$c['pending']}** | موجودہ **{$c['current']}** | آنے والی **{$c['upcoming']}** | پچھلی **{$c['past']}**"
            );
        }

        // ── Tutors ──
        if ($has(['tutor', 'teacher', 'ustad', 'find'])) {
            $names = implode(', ', array_map(fn($x) => "{$x['name']} ({$x['subject']})", array_slice($ctx['tutors'], 0, 6)));
            return $t(
                "🔎 Use **Find Tutors** to search by subject, price and availability." . ($names ? " Some tutors: {$names}." : ''),
                "🔎 **Find Tutors** mein subject, price aur availability se search karein." . ($names ? " Kuch tutors: {$names}." : ''),
                "🔎 **Find Tutors** میں مضمون اور قیمت کے مطابق ٹیوٹر تلاش کریں۔"
            );
        }

        return $t(
            "🤖 I'm MentorAI Assistant. I can answer about your bookings, payments & spending, reviews, complaints, quiz results, field and tutor recommendations. Try: *\"Show my past bookings\"*",
            "🤖 Main MentorAI Assistant hoon. Aapki bookings, payments aur kharch, reviews, shikayaat, quiz results, field aur tutor recommendations ke baare mein bata sakta hoon. Try karein: *\"Meri past bookings dikhao\"*",
            "🤖 میں MentorAI اسسٹنٹ ہوں۔ بکنگز، ادائیگیوں، ریویوز، شکایات، کوئز اور سفارشات کے بارے میں بتا سکتا ہوں۔"
        );
    }

    // ═════════ SUGGESTIONS ═════════
    private function getSuggestions(string $message, string $lang): array
    {
        $m = mb_strtolower($message);

        $sets = [
            self::LANG_ENGLISH => [
                'complaint' => ['Complaint status', 'My bookings', 'How to file a complaint?'],
                'review'    => ['My complaints', 'My past bookings', 'Next class'],
                'quiz'      => ['Recommend tutors for my weak topics', 'Field recommendation', 'My quiz history'],
                'field'     => ['Recommend tutors for me', 'My quiz history', 'Find a tutor'],
                'recommend' => ['Field recommendation', 'My quiz history', 'How do I book a session?'],
                'payment'   => ['My total spending', 'Pending payments', 'My bookings'],
                'book'      => ['Current bookings', 'Past bookings', 'Cancelled bookings'],
                'tutor'     => ['Recommend tutors for me', 'How do I book a session?'],
                'default'   => ['Next class', 'My total spending', 'Recommend tutors for me', 'My quiz history'],
            ],
            self::LANG_ROMAN_URDU => [
                'complaint' => ['Meri complaints ka status', 'Meri bookings', 'Complaint kaise karun?'],
                'review'    => ['Meri complaints', 'Meri past bookings', 'Agli class kab hai?'],
                'quiz'      => ['Weak topics ke tutors batao', 'Field recommendation', 'Meri quiz history'],
                'field'     => ['Mere liye tutors recommend karo', 'Meri quiz history', 'Tutor kaise dhundun?'],
                'recommend' => ['Field recommendation', 'Meri quiz history', 'Booking kaise karun?'],
                'payment'   => ['Mera total kharch', 'Pending payments', 'Meri bookings'],
                'book'      => ['Current bookings', 'Past bookings', 'Cancel hui bookings'],
                'tutor'     => ['Mere liye tutors recommend karo', 'Booking kaise karun?'],
                'default'   => ['Agli class kab hai?', 'Mera total kharch', 'Mere liye tutors recommend karo', 'Meri quiz history'],
            ],
            self::LANG_URDU => [
                'complaint' => ['میری شکایات کا اسٹیٹس', 'میری بکنگز'],
                'review'    => ['میری شکایات', 'میری پچھلی بکنگز'],
                'quiz'      => ['میری کوئز ہسٹری', 'فیلڈ کی سفارش'],
                'field'     => ['میرے لیے ٹیوٹر تجویز کریں', 'میری کوئز ہسٹری'],
                'recommend' => ['فیلڈ کی سفارش', 'میری کوئز ہسٹری'],
                'payment'   => ['میرا کل خرچ', 'میری بکنگز'],
                'book'      => ['موجودہ بکنگز', 'پچھلی بکنگز'],
                'tutor'     => ['میرے لیے ٹیوٹر تجویز کریں', 'بکنگ کیسے کروں؟'],
                'default'   => ['میری اگلی کلاس', 'میرا کل خرچ', 'میری کوئز ہسٹری'],
            ],
        ];

        $s = $sets[$lang];
        $any = fn(array $w) => collect($w)->contains(fn($x) => str_contains($m, $x));

        if ($any(['complaint', 'shikayat', 'شکایت'])) return $s['complaint'];
        if ($any(['review', 'rating', 'ریویو'])) return $s['review'];
        if ($any(['quiz', 'weak', 'کوئز', 'kamzor'])) return $s['quiz'];
        if ($any(['field', 'career', 'فیلڈ'])) return $s['field'];
        if ($any(['recommend', 'suggest', 'match', 'sifarish'])) return $s['recommend'];
        if ($any(['pay', 'paise', 'spent', 'spending', 'kharch', 'ادائیگی', 'خرچ'])) return $s['payment'];
        if ($any(['book', 'session', 'بکنگ'])) return $s['book'];
        if ($any(['tutor', 'teacher', 'ٹیوٹر'])) return $s['tutor'];

        return $s['default'];
    }

    private function saveChat(int $userId, string $sender, string $message): void
    {
        try {
            DB::table('chat_histories')->insert([
                'user_id'    => $userId,
                'sender'     => $sender,
                'message'    => $message,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Chat save failed: ' . $e->getMessage());
        }
    }
}