<?php

namespace App\Services\Drafting;

use App\Support\Text;

/**
 * The bilingual vocabulary of the local drafter.
 *
 * Arabic entries are written in the normalised form produced by Text::normalise()
 * (no hamza forms, taa marbuta written as haa, alef maqsura as yaa), so a single
 * entry covers the spellings people actually type.
 */
final class Lexicon
{
    public const TRIGGER_WORDS = [
        'when', 'whenever', 'once', 'if', 'upon', 'as soon as',
        'لما', 'عندما', 'اذا', 'لو', 'بمجرد', 'حالما', 'كلما', 'فور', 'في حاله',
    ];

    /**
     * @var array<string, array{en: array<int, string>, ar: array<int, string>, trigger_en: string, trigger_ar: string, noun_en: string, noun_ar: string}>
     */
    public const ENTITIES = [
        'invoice' => [
            'en' => ['invoice', 'invoices', 'bill', 'bills'],
            'ar' => ['فاتوره', 'فاتورات', 'فواتير', 'مطالبه'],
            'trigger_en' => 'Invoice submitted',
            'trigger_ar' => 'تم إرسال فاتورة',
            'noun_en' => 'Invoice',
            'noun_ar' => 'الفواتير',
        ],
        'order' => [
            'en' => ['order', 'orders', 'checkout', 'purchase'],
            'ar' => ['اوردر', 'طلبات', 'شراء'],
            'trigger_en' => 'Order placed',
            'trigger_ar' => 'تم إنشاء طلب',
            'noun_en' => 'Order',
            'noun_ar' => 'الطلبات',
        ],
        'ticket' => [
            'en' => ['ticket', 'tickets', 'case', 'cases'],
            'ar' => ['تذكره', 'تذاكر', 'تكت'],
            'trigger_en' => 'Support ticket created',
            'trigger_ar' => 'تم إنشاء تذكرة دعم',
            'noun_en' => 'Ticket',
            'noun_ar' => 'التذاكر',
        ],
        'customer' => [
            'en' => ['customer', 'customers', 'client', 'clients', 'signup', 'register', 'registers', 'registration', 'subscribes', 'subscriber'],
            'ar' => ['عميل', 'عميله', 'مستخدم', 'زبون', 'يسجل', 'تسجيل', 'اشتراك', 'مشترك'],
            'trigger_en' => 'Customer signs up',
            'trigger_ar' => 'تسجيل عميل جديد',
            'noun_en' => 'Customer',
            'noun_ar' => 'العملاء',
        ],
        'payment' => [
            'en' => ['payment', 'payments', 'transfer', 'deposit', 'receipt'],
            'ar' => ['دفعه', 'مدفوعات', 'تحويل', 'ايداع', 'سداد'],
            'trigger_en' => 'Payment received',
            'trigger_ar' => 'تم استلام دفعة',
            'noun_en' => 'Payment',
            'noun_ar' => 'المدفوعات',
        ],
        'leave' => [
            'en' => ['leave', 'vacation', 'holiday', 'absence'],
            'ar' => ['اجازه', 'اجازات', 'غياب'],
            'trigger_en' => 'Leave request submitted',
            'trigger_ar' => 'تم تقديم طلب إجازة',
            'noun_en' => 'Leave request',
            'noun_ar' => 'الإجازات',
        ],
        'contract' => [
            'en' => ['contract', 'contracts', 'agreement', 'proposal'],
            'ar' => ['عقد', 'عقود', 'اتفاقيه', 'عرض سعر'],
            'trigger_en' => 'Contract submitted',
            'trigger_ar' => 'تم إرسال عقد',
            'noun_en' => 'Contract',
            'noun_ar' => 'العقود',
        ],
        'refund' => [
            'en' => ['refund', 'refunds', 'chargeback', 'return'],
            'ar' => ['استرجاع', 'استرداد', 'مرتجع'],
            'trigger_en' => 'Refund requested',
            'trigger_ar' => 'تم طلب استرجاع',
            'noun_en' => 'Refund',
            'noun_ar' => 'الاسترجاعات',
        ],
        'employee' => [
            'en' => ['employee', 'employees', 'staff', 'hire', 'onboarding', 'candidate'],
            'ar' => ['موظف', 'موظفين', 'تعيين', 'توظيف', 'مرشح'],
            'trigger_en' => 'Employee request submitted',
            'trigger_ar' => 'تم تقديم طلب موظف',
            'noun_en' => 'Employee',
            'noun_ar' => 'الموظفين',
        ],
        'expense' => [
            'en' => ['expense', 'expenses', 'reimbursement', 'spend'],
            'ar' => ['مصروف', 'مصاريف', 'مصروفات'],
            'trigger_en' => 'Expense submitted',
            'trigger_ar' => 'تم تقديم مصروف',
            'noun_en' => 'Expense',
            'noun_ar' => 'المصروفات',
        ],
    ];

    /** @var array<int, string> */
    public const APPROVAL_WORDS = [
        'approval', 'approve', 'approves', 'approved', 'approving', 'signoff', 'authorize', 'authorise',
        'موافقه', 'يوافق', 'موافق', 'اعتماد', 'يعتمد', 'معتمد', 'تصديق', 'يصدق',
    ];

    /** @var array<int, string> */
    public const NOTIFICATION_WORDS = [
        'send', 'sends', 'sent', 'notify', 'notifies', 'notification', 'message', 'messages',
        'email', 'emails', 'sms', 'alert', 'alerts', 'tell', 'tells', 'inform', 'informs',
        'remind', 'reminder', 'ping', 'pinged', 'whatsapp',
        'ابعت', 'ابعث', 'تبعت', 'تبعث', 'ارسل', 'بلغ', 'اشعار', 'اشعر', 'رساله', 'نبه', 'تنبيه', 'خبر', 'ذكر', 'تذكير', 'ايميل', 'واتساب',
    ];

    /** @var array<int, string> */
    public const TASK_WORDS = [
        'task', 'tasks', 'assign', 'assigns', 'review', 'reviews', 'check', 'checks', 'verify', 'verifies',
        'followup', 'call', 'calls', 'contact', 'prepare', 'chase', 'investigate',
        'مهمه', 'راجع', 'مراجعه', 'اتاكد', 'تاكد', 'كلم', 'تابع', 'متابعه', 'جهز', 'حضر', 'تحقق', 'يراجع', 'يتابع',
    ];

    /** @var array<int, string> */
    public const DELAY_WORDS = ['after', 'in', 'wait', 'delay', 'within', 'بعد', 'خلال', 'انتظر', 'تاخير', 'في غضون'];

    /** @var array<int, string> */
    public const MESSAGE_KINDS = [
        'welcome' => ['welcome', 'ترحيب', 'ترحيبيه'],
        'reminder' => ['reminder', 'تذكير', 'تذكيريه'],
        'confirmation' => ['confirmation', 'confirm', 'تاكيد', 'تاكيديه'],
        'thank_you' => ['thanks', 'thank', 'شكر', 'شكرا'],
    ];

    /**
     * Roles, with the words that name them. The first entry in each list is the
     * canonical label used in configs and previews.
     *
     * @var array<string, array<int, string>>
     */
    public const ROLES = [
        'owner' => ['me', 'my', 'mine', 'myself', 'i', 'لي', 'بتاعي', 'بتاعتي', 'انا', 'شخصي', 'الخاص بي', 'موافقتي'],
        'finance' => ['finance', 'financial', 'accounting', 'accounts', 'cfo', 'bookkeeping', 'الماليه', 'المالي', 'ماليه', 'الحسابات', 'المحاسبه', 'محاسب'],
        'manager' => ['manager', 'supervisor', 'team lead', 'lead', 'المدير', 'مدير', 'مشرف', 'رئيس القسم'],
        'hr' => ['hr', 'people team', 'الموارد البشريه', 'اتش ار', 'شؤون الموظفين'],
        'legal' => ['legal', 'lawyer', 'compliance', 'القانونيه', 'قانوني', 'محامي', 'الامتثال'],
        'executive' => ['ceo', 'executive', 'board', 'director', 'المدير التنفيذي', 'الاداره العليا', 'مجلس الاداره'],
        'team' => ['team', 'teams', 'everyone', 'group', 'channel', 'الفريق', 'التيم', 'الجميع', 'المجموعه'],
        'requester' => ['requester', 'requestor', 'مقدم الطلب', 'الطالب'],
        'customer' => ['customer', 'client', 'العميل', 'الزبون'],
    ];

    /** @var array<string, array<int, string>> */
    public const CHANNELS = [
        'email' => ['email', 'mail', 'inbox', 'ايميل', 'بريد', 'ميل'],
        'sms' => ['sms', 'text', 'رساله قصيره'],
        'whatsapp' => ['whatsapp', 'واتساب', 'واتس'],
        'slack' => ['slack', 'سلاك'],
        'in_app' => ['app', 'dashboard', 'notification', 'اشعار'],
    ];

    /**
     * Comparators, longest first inside each list so "more than" wins over "more".
     *
     * @var array<string, array<int, string>>
     */
    public const COMPARATORS = [
        'gte' => ['at least', 'or more', 'minimum', 'not less than', 'علي الاقل', 'او اكتر', 'لا يقل عن'],
        'lte' => ['at most', 'or less', 'maximum', 'up to', 'علي الاكثر', 'او اقل', 'لا يزيد عن'],
        'gt' => ['more than', 'greater than', 'higher than', 'over', 'above', 'exceeds', 'exceed', 'اكتر من', 'اكثر من', 'اكبر من', 'يزيد عن', 'فوق', 'اعلي من'],
        'lt' => ['less than', 'lower than', 'under', 'below', 'اقل من', 'يقل عن', 'تحت'],
        'eq' => ['equals', 'equal to', 'exactly', 'يساوي', 'بالظبط'],
    ];

    /** @var array<string, array<int, string>> */
    public const UNITS = [
        'minute' => ['minute', 'minutes', 'min', 'mins', 'دقيقه', 'دقايق', 'دقيقتين'],
        'hour' => ['hour', 'hours', 'hr', 'hrs', 'ساعه', 'ساعات', 'ساعتين'],
        'day' => ['day', 'days', 'يوم', 'ايام', 'يومين'],
        'week' => ['week', 'weeks', 'اسبوع', 'اسابيع', 'اسبوعين'],
        'month' => ['month', 'months', 'شهر', 'شهور', 'اشهر', 'شهرين'],
    ];

    /** @var array<string, array<int, string>> */
    public const NUMBER_WORDS = [
        '1' => ['one', 'a', 'an', 'واحد', 'واحده'],
        '2' => ['two', 'اثنين', 'اتنين', 'اثنتين'],
        '3' => ['three', 'ثلاثه', 'تلاته'],
        '4' => ['four', 'اربعه'],
        '5' => ['five', 'خمسه'],
        '6' => ['six', 'سته'],
        '7' => ['seven', 'سبعه'],
        '8' => ['eight', 'ثمانيه', 'تمانيه'],
        '9' => ['nine', 'تسعه'],
        '10' => ['ten', 'عشره'],
        '12' => ['twelve', 'اتناشر'],
        '15' => ['fifteen', 'خمستاشر'],
        '20' => ['twenty', 'عشرين'],
        '24' => ['twenty four'],
        '30' => ['thirty', 'تلاتين'],
        '48' => ['forty eight'],
        '60' => ['sixty', 'ستين'],
    ];

    /** @var array<int, string> */
    public const FIELD_WORDS = [
        'amount' => ['amount', 'total', 'value', 'price', 'sum', 'cost', 'المبلغ', 'القيمه', 'السعر', 'الاجمالي', 'قيمه'],
        'quantity' => ['quantity', 'qty', 'units', 'items', 'الكميه', 'الكمية', 'عدد'],
        'days_waiting' => ['days', 'waiting', 'ايام', 'انتظار'],
        'requester_role' => ['role', 'title', 'دور', 'وظيفه', 'الوظيفه'],
    ];

    /** @var array<int, string> */
    public const STOPWORDS = [
        'a', 'an', 'the', 'any', 'all', 'every', 'each', 'this', 'that', 'these', 'those', 'it', 'its',
        'them', 'they', 'we', 'our', 'you', 'your', 'he', 'she', 'his', 'her', 'him', 'their',
        'is', 'are', 'was', 'were', 'be', 'been', 'being', 'has', 'have', 'had', 'do', 'does', 'did',
        'will', 'would', 'should', 'must', 'can', 'could', 'may', 'might', 'need', 'needs', 'needed',
        'then', 'and', 'or', 'but', 'so', 'also', 'to', 'for', 'of', 'on', 'at', 'by', 'with', 'from',
        'as', 'into', 'out', 'up', 'down', 'there', 'here', 'please', 'i', 'me', 'my', 'about', 'any',
        'created', 'create', 'creates', 'submitted', 'submit', 'placed', 'place', 'received', 'receive',
        'new', 'same', 'just', 'goes', 'go', 'gets', 'get', 'put', 'set', 'want', 'wants', 'let',
        'في', 'من', 'علي', 'عن', 'الي', 'ال', 'هذا', 'هذه', 'ذلك', 'كل', 'اي', 'ان', 'انه', 'هو', 'هي', 'هم',
        'ثم', 'و', 'او', 'لكن', 'كذلك', 'كمان', 'برضو', 'عند', 'عليه', 'عليها', 'له', 'لها', 'لهم',
        'اللي', 'الذي', 'التي', 'يكون', 'هيكون', 'تم', 'يتم', 'عايز', 'عايزه', 'محتاج', 'لازم',
        'جديد', 'جديده', 'ده', 'دي', 'بعد', 'قبل', 'مع', 'بدون', 'بي', 'ب', 'ل', 'فيه', 'فيها',
        'otherwise', 'else', 'غير', 'والا', 'تيجي', 'تجي', 'وصل', 'وصلت', 'جت', 'يجي', 'جات', 'لسه',
    ];

    /**
     * @return array<int, string>
     */
    public function triggerWords(): array
    {
        return self::TRIGGER_WORDS;
    }

    public function entityFor(string $token): ?string
    {
        foreach (self::ENTITIES as $entity => $words) {
            foreach (array_merge($words['en'], $words['ar']) as $word) {
                if (Text::matches($token, $word)) {
                    return $entity;
                }
            }
        }

        return null;
    }

    public function entityLabel(string $entity, string $language): string
    {
        $row = self::ENTITIES[$entity] ?? null;

        if ($row === null) {
            return $language === 'ar' ? 'حدث' : 'Event';
        }

        return $language === 'ar' ? $row['trigger_ar'] : $row['trigger_en'];
    }

    public function entityNoun(string $entity, string $language): string
    {
        $row = self::ENTITIES[$entity] ?? null;

        if ($row === null) {
            return $language === 'ar' ? 'العملية' : 'Workflow';
        }

        return $language === 'ar' ? $row['noun_ar'] : $row['noun_en'];
    }

    public function roleFor(string $token): ?string
    {
        foreach (self::ROLES as $role => $words) {
            foreach ($words as $word) {
                if (Text::matches($token, $word)) {
                    return $role;
                }
            }
        }

        return null;
    }

    public function channelFor(string $token): ?string
    {
        foreach (self::CHANNELS as $channel => $words) {
            foreach ($words as $word) {
                if (Text::matches($token, $word)) {
                    return $channel;
                }
            }
        }

        return null;
    }

    public function messageKindFor(string $token): ?string
    {
        foreach (self::MESSAGE_KINDS as $kind => $words) {
            foreach ($words as $word) {
                if (Text::matches($token, $word)) {
                    return $kind;
                }
            }
        }

        return null;
    }

    public function unitFor(string $token): ?string
    {
        foreach (self::UNITS as $unit => $words) {
            foreach ($words as $word) {
                if ($token === $word) {
                    return $unit;
                }
            }
        }

        return null;
    }

    public function numberWordFor(string $token): ?int
    {
        foreach (self::NUMBER_WORDS as $number => $words) {
            if (in_array($token, $words, true)) {
                return (int) $number;
            }
        }

        return null;
    }

    public function fieldFor(string $token): ?string
    {
        foreach (self::FIELD_WORDS as $field => $words) {
            foreach ($words as $word) {
                if (Text::matches($token, $word)) {
                    return $field;
                }
            }
        }

        return null;
    }

    public function isStopword(string $token): bool
    {
        return in_array($token, self::STOPWORDS, true);
    }

    /**
     * Whether a token belongs to any part of the vocabulary. Anything outside it
     * is reported back to the user as a phrase the parser did not understand.
     */
    public function isKnown(string $token): bool
    {
        if ($token === '' || Text::toNumber($token) !== null) {
            return true;
        }

        foreach ([self::TRIGGER_WORDS, self::APPROVAL_WORDS, self::NOTIFICATION_WORDS, self::TASK_WORDS, self::DELAY_WORDS, self::STOPWORDS] as $list) {
            foreach ($list as $word) {
                if (Text::matches($token, $word)) {
                    return true;
                }
            }
        }

        return $this->entityFor($token) !== null
            || $this->roleFor($token) !== null
            || $this->channelFor($token) !== null
            || $this->messageKindFor($token) !== null
            || $this->unitFor($token) !== null
            || $this->fieldFor($token) !== null
            || $this->numberWordFor($token) !== null
            || $this->comparatorAtToken($token) !== null;
    }

    /**
     * Multi-token comparators first ("more than", "اكتر من"), then single tokens.
     *
     * @param  array<int, array{norm:string}>  $tokens
     * @return array{operator:string,length:int}|null
     */
    public function comparatorAt(array $tokens, int $index): ?array
    {
        if (! isset($tokens[$index])) {
            return null;
        }

        if (isset($tokens[$index + 1])) {
            $pair = $tokens[$index]['norm'].' '.$tokens[$index + 1]['norm'];
            foreach (self::COMPARATORS as $operator => $phrases) {
                if (in_array($pair, $phrases, true)) {
                    return ['operator' => $operator, 'length' => 2];
                }
            }
        }

        $single = $this->comparatorAtToken($tokens[$index]['norm']);

        return $single === null ? null : ['operator' => $single, 'length' => 1];
    }

    private function comparatorAtToken(string $token): ?string
    {
        foreach (self::COMPARATORS as $operator => $phrases) {
            if (in_array($token, $phrases, true)) {
                return $operator;
            }
        }

        return null;
    }
}
