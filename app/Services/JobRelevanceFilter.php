<?php

namespace App\Services;

/**
 * Vakansiyaları PHP/Laravel fokusuna və remote uyğunluğuna görə təsnif edən vahid məntiq.
 *
 * Tək həqiqət mənbəyi: scraper-lər, JobScraperService və bot:reclassify əmri eyni
 * qaydalardan istifadə etsin deyə burada saxlanılır.
 *
 * Qaydalar:
 *  - Elan ən azı bir PHP/Laravel/Symfony işarəsi ehtiva etməlidir (qeyri-PHP xaric).
 *  - Magento/Moodle/CakePHP/... xaric. Symfony elanları artıq qəbul olunur.
 *  - Yalnız tam REMOTE elanlar saxlanılır — on-site/hybrid xaric (Azərbaycan yerli elanları istisna).
 *  - Yalnız Azərbaycandan işləməyə açıq elanlar uyğun sayılır.
 *  - Coğrafi məhdudiyyət aydın deyilsə, elan needs_review kimi işarələnir.
 *  - Senior və Mid Laravel + remote + USD/EUR maaşlı beynəlxalq elanlar yuxarı sıralanır.
 */
class JobRelevanceFilter
{
    /** Elanı PHP elanı edən işarələr (Symfony PHP framework-üdür). Ən azı biri tələb olunur. */
    private const PHP_SIGNALS = ['php', 'laravel', 'symfony'];

    /**
     * Java/JVM ekosistemi işarələri — AZ bazarı kateqoriyası ("java") üçün.
     * Diqqət: bare "java" burada YOXDUR — o, "javascript" yanlış pozitivinin
     * qarşısını almaq üçün {@see hasJavaSignal()}-də söz sərhədi ilə ayrıca tutulur.
     * "spring" tək sözü də qəsdən yoxdur (qeyri-texniki "Spring 2026" və s.).
     */
    private const JAVA_SIGNALS = [
        'spring boot', 'springboot', 'spring framework', 'spring mvc',
        'hibernate', 'kotlin', 'j2ee', 'jakarta ee', 'jakarta persistence',
    ];

    /**
     * Əsas stack-i bunlardan biri olan elanlar PHP/Laravel-yönümlü sayılmır və xaric edilir.
     * Symfony burada YOXDUR — Symfony elanları artıq qəbul olunur.
     */
    private const EXCLUDED_STACKS = [
        'magento', 'moodle', 'cakephp', 'cake php',
        'drupal', 'prestashop', 'opencart', 'typo3',
    ];

    /** Remote (uzaqdan) işarələri. */
    private const REMOTE_SIGNALS = [
        'remote', 'uzaqdan', 'work from home', 'wfh', 'anywhere',
        'distant', 'distributed', 'teletrabajo', 'télétravail', 'fully remote',
    ];

    /** Hybrid (qarışıq) iş rejimi işarələri. */
    private const HYBRID_SIGNALS = ['hybrid', 'hibrid'];

    /** On-site (ofis) iş rejimi işarələri. */
    private const ONSITE_SIGNALS = ['on-site', 'on site', 'onsite', 'in-office', 'in office', 'office-based'];

    /** "Bütün dünya" remote işarələri → worldwide. */
    private const WORLDWIDE_SIGNALS = [
        'worldwide', 'world wide', 'global', 'globally', 'international',
        'anywhere', 'work from anywhere', 'any country', 'any location',
    ];

    /** EMEA region işarələri (Azərbaycan coğrafi olaraq EMEA-ya daxildir). */
    private const EMEA_SIGNALS = ['emea'];

    /** Avropa region işarələri (Azərbaycanın uyğunluğu qeyri-müəyyəndir → needs_review). */
    private const EUROPE_SIGNALS = ['europe', 'european', 'eu remote', 'eu-remote', 'within europe', 'cet timezone', 'european time'];

    /** Elanı tək ölkə ilə məhdudlaşdıran ifadələr → specific_countries. */
    private const RESTRICTION_PHRASES = [
        'us only', 'usa only', 'u.s. only', 'united states only', 'us-based only', 'us based only',
        'canada only', 'uk only', 'united kingdom only', 'germany only', 'india only', 'poland only',
        'eu citizens only', 'eu nationals only', 'us citizens only', 'green card',
        'visa required', 'work visa', 'work authorization', 'work authorisation',
        'must reside in', 'must be located in', 'must be based in', 'must live in',
        'authorized to work in', 'authorised to work in', 'eligible to work in',
    ];

    /** Tək ölkə göstərən ümumi işarələr (broad/region siqnalı olmadıqda specific_countries sayılır). */
    private const COUNTRY_SIGNALS = [
        'united states', 'canada', 'united kingdom', 'germany', 'france', 'spain',
        'italy', 'netherlands', 'poland', 'portugal', 'ukraine', 'india', 'pakistan',
        'brazil', 'mexico', 'australia', 'singapore', 'china', 'turkey', 'russia',
    ];

    /** Azərbaycan işarələri. */
    private const AZ_SIGNALS = ['azerbaijan', 'azərbaycan', 'azerbaycan', 'baku', 'bakı', 'baki'];

    /** Gambling / iGaming domeni işarələri (per-source rich filtr üçün). */
    private const GAMBLING_SIGNALS = [
        'gambling', 'igaming', 'i-gaming', 'betting', 'casino',
        'bookmaker', 'sportsbook', 'wagering', 'sports betting',
    ];

    /** EU-only / iş icazəsi məhdudiyyəti işarələri. */
    private const EU_ONLY_SIGNALS = [
        'eu residents only', 'eu citizens only', 'eu nationals only',
        'eu work permit', 'work permit in the eu', 'must reside in the eu',
        'within the eu only', 'eu-based only', 'based in the eu only', 'eu passport',
    ];

    /**
     * Elan PHP/Laravel fokusuna uyğundurmu?
     * (PHP/Laravel işarəsi VAR və xaric edilən stack DEYİL.)
     */
    public function isRelevant(string $title, string $description = ''): bool
    {
        $text = $this->normalize($title . ' ' . $description);

        return $this->hasPhpSignal($text) && !$this->isExcluded($text);
    }

    /**
     * AZ bazarı texnologiya kateqoriyası: php | java | null.
     *
     * Yalnız AZ bazarı bölməsini (is_az_related + php/java) qidalandıran
     * zənginləşdirmədir — qlobal remote axınını dəyişmir. PHP işarəsi üstündür
     * (məhsul PHP/Laravel yönümlüdür); hər iki ekosistem qeyd olunarsa "php".
     *
     * Bu, xalis texnologiya təsnifidir, "relevant" deyil: Magento/Drupal kimi
     * {@see EXCLUDED_STACKS} elanları da PHP-dir, ona görə burada xaricetmə
     * tətbiq olunmur (onlar onsuz da remote PHP axınından kənarda qalır).
     */
    public function category(string $title, string $description = ''): ?string
    {
        $text = $this->normalize($title . ' ' . $description);

        if ($this->hasPhpSignal($text)) {
            return 'php';
        }

        if ($this->hasJavaSignal($text)) {
            return 'java';
        }

        return null;
    }

    /**
     * Elan əsas stack-inə görə xaric edilməlidirmi?
     * (Magento/Moodle/CakePHP/... — Symfony elanları artıq xaric edilmir.)
     */
    public function isExcluded(string $text): bool
    {
        $text = $this->normalize($text);

        foreach (self::EXCLUDED_STACKS as $stack) {
            if (str_contains($text, $stack)) {
                return true;
            }
        }

        return false;
    }

    /** Mətndə remote işarəsi varmı? */
    public function isRemote(string $text): bool
    {
        return $this->containsAny($this->normalize($text), self::REMOTE_SIGNALS);
    }

    /**
     * İş rejimi: remote | hybrid | onsite | unknown.
     * Worldwide/EMEA/Europe uyğunluğu remote-by-nature sayılır.
     * Remote siqnalı hybrid/onsite-dən üstündür (remote-first elanlar saxlanılsın deyə).
     */
    public function workplaceType(string $text): string
    {
        $text = $this->normalize($text);

        if ($this->containsAny($text, self::REMOTE_SIGNALS)
            || $this->containsAny($text, self::WORLDWIDE_SIGNALS)
            || $this->containsAny($text, self::EMEA_SIGNALS)
            || $this->containsAny($text, self::EUROPE_SIGNALS)) {
            return 'remote';
        }

        if ($this->containsAny($text, self::HYBRID_SIGNALS)) {
            return 'hybrid';
        }

        if ($this->containsAny($text, self::ONSITE_SIGNALS)) {
            return 'onsite';
        }

        return 'unknown';
    }

    /**
     * Remote coğrafi uyğunluq: worldwide | emea | europe | specific_countries | unknown.
     */
    public function remoteEligibility(string $text): string
    {
        $text = $this->normalize($text);
        $azMentioned = $this->mentionsAzerbaijan($text);

        // Açıq tək-ölkə məhdudiyyəti (AZ qeyd olunmayıbsa).
        if (!$azMentioned && $this->containsAny($text, self::RESTRICTION_PHRASES)) {
            return 'specific_countries';
        }

        if ($this->containsAny($text, self::WORLDWIDE_SIGNALS)) {
            return 'worldwide';
        }

        if ($this->containsAny($text, self::EMEA_SIGNALS)) {
            return 'emea';
        }

        if ($this->containsAny($text, self::EUROPE_SIGNALS)) {
            return 'europe';
        }

        // Tək ölkə ilə bağlı elan: Azərbaycan yerli VƏ YA başqa konkret ölkə → tək ölkə.
        // (Azərbaycan da konkret ölkədir; AZ-də olması is_available qərarında nəzərə alınır.)
        if ($azMentioned || $this->containsAny($text, self::COUNTRY_SIGNALS)) {
            return 'specific_countries';
        }

        return 'unknown';
    }

    /**
     * Elanı title + description + location əsasında remote baxımından təhlil edir.
     *
     * @return array{
     *     workplace_type:string,
     *     remote_eligibility:string,
     *     is_available_for_azerbaijan:bool,
     *     needs_review:bool
     * }
     */
    public function analyzeRemote(string $title, string $description = '', string $location = ''): array
    {
        $text = $this->normalize($title . ' ' . $description . ' ' . $location);

        $workplace   = $this->workplaceType($text);
        $eligibility = $this->remoteEligibility($text);
        $azMentioned = $this->mentionsAzerbaijan($text);

        // Uyğunluq + review qərar matrisi.
        [$available, $review] = match ($eligibility) {
            'worldwide'          => [true, false],
            'emea'               => [true, false],            // Azərbaycan EMEA-ya daxildir
            'europe'             => [false, true],            // AZ-nin Avropa uyğunluğu qeyri-müəyyən
            'specific_countries' => [$azMentioned, false],    // yalnız AZ açıq sadalanıbsa
            default              => [false, true],            // unknown → əl ilə baxılsın
        };

        // Azərbaycan namizəd-uyğunluq siyahısında AÇIQ sadalanıbsa (məs. Djinni:
        // "Countries where we consider candidates: ... Azerbaijan"), region nə olursa
        // olsun əlçatandır — "europe"/"unknown" qərarını üstələyir.
        if ($azMentioned) {
            $available = true;
            $review = false;
        }

        // On-site / hybrid remote deyil — qəti xaric.
        // İSTİSNA: Azərbaycan yerli elanları (orada yaşayan üçün əlçatandır) saxlanılır.
        if (($workplace === 'onsite' || $workplace === 'hybrid') && !$azMentioned) {
            $available = false;
            $review = false;
        } elseif ($workplace === 'unknown' && in_array($eligibility, ['unknown', 'europe'], true)) {
            // Remote ola bilər, amma iş rejimini təsdiq edə bilmirik → əl ilə baxılsın.
            $review = true;
        }

        // Valid (uyğun) elan eyni zamanda review işarələnməsin.
        if ($available) {
            $review = false;
        }

        return [
            'workplace_type'              => $workplace,
            'remote_eligibility'          => $eligibility,
            'is_available_for_azerbaijan' => $available,
            'needs_review'                => $review,
        ];
    }

    /**
     * Başlığa görə vəzifə səviyyəsi: senior | mid | junior | unknown.
     * Sıra vacibdir: "semi-senior" mid sayılmalı olduğu üçün mid senior-dan əvvəl yoxlanır.
     */
    public function seniority(string $title): string
    {
        $t = $this->normalize($title);

        if (preg_match('/\b(junior|jr|intern|internship|trainee|graduate|entry[\s-]?level)\b/', $t)) {
            return 'junior';
        }

        if (preg_match('/\b(mid|middle|mid[\s-]?level|intermediate|regular|medior|semi[\s-]?senior)\b/', $t)) {
            return 'mid';
        }

        if (preg_match('/\b(senior|sr|lead|principal|staff|architect|head)\b/', $t)) {
            return 'senior';
        }

        return 'unknown';
    }

    /**
     * Sıralama üçün prioritet balı. Böyük bal = yuxarı sıra.
     * Senior/Mid Laravel + remote + USD/EUR maaşlı beynəlxalq elanları irəli çəkir.
     *
     * @param  array<string,mixed>  $job
     */
    public function priorityScore(array $job): int
    {
        $title    = (string) ($job['title'] ?? '');
        $location = (string) ($job['location'] ?? '');
        $salary   = (string) ($job['salary'] ?? '');
        $text     = $this->normalize($title . ' ' . ($job['description'] ?? ''));

        $score = 0;

        // Laravel-yönümlü elanlar ən yüksək prioritet.
        if (str_contains($text, 'laravel')) {
            $score += 50;
        }

        // Səviyyə: Senior və Mid prioritet, junior aşağı.
        $score += match ($this->seniority($title)) {
            'senior' => 30,
            'mid'    => 25,
            'unknown' => 15,
            'junior' => 5,
        };

        // Tam remote.
        if ($this->isRemote($title . ' ' . $location)) {
            $score += 15;
        }

        // USD/EUR/GBP maaş işarəsi — beynəlxalq şirkət göstəricisi.
        if (preg_match('/\$|€|£|\b(usd|eur|gbp)\b/i', $salary . ' ' . $title)) {
            $score += 10;
        }

        return $score;
    }

    /**
     * Bir vakansiya massivini təsnif edilmiş sahələrlə zənginləşdirir.
     *
     * @param  array<string,mixed>  $job
     * @return array{
     *     relevant:bool,
     *     remote:bool,
     *     seniority:string,
     *     priority_score:int,
     *     workplace_type:string,
     *     remote_eligibility:string,
     *     is_available_for_azerbaijan:bool,
     *     needs_review:bool
     * }
     */
    public function classify(array $job): array
    {
        $title       = (string) ($job['title'] ?? '');
        $description = (string) ($job['description'] ?? '');
        $location    = (string) ($job['location'] ?? '');

        $remote = $this->analyzeRemote($title, $description, $location);

        return [
            'relevant'       => $this->isRelevant($title, $description),
            'remote'         => $remote['workplace_type'] === 'remote',
            'seniority'      => $this->seniority($title),
            'priority_score' => $this->priorityScore($job),
        ] + $remote;
    }

    /**
     * Elan Azərbaycanla bağlıdırmı? (location/title/description/company-də
     * Azərbaycan/Bakı işarəsi.) PolicyEngine-in "az" scope-u üçün istifadə olunur.
     */
    public function isAzRelated(string $title, string $description = '', string $location = '', ?string $company = null): bool
    {
        return $this->mentionsAzerbaijan($title . ' ' . $description . ' ' . $location . ' ' . (string) $company);
    }

    /**
     * İngilis dili səviyyəsi mətndən: none|beginner|pre|intermediate|upper|advanced|fluent|null.
     * "English - B2", "English B1 - Intermediate" və s. formatları tanıyır.
     */
    public function englishLevel(string $text): ?string
    {
        $t = $this->normalize($text);

        if (!str_contains($t, 'english')) {
            return null;
        }

        // Yüksəkdən aşağıya — "upper intermediate" "intermediate"-dən əvvəl tutulsun.
        $map = [
            'fluent'       => ['c2', 'fluent', 'proficient'],
            'advanced'     => ['c1', 'advanced'],
            'upper'        => ['b2', 'upper-intermediate', 'upper intermediate'],
            'intermediate' => ['b1', 'intermediate'],
            'pre'          => ['a2', 'pre-intermediate', 'pre intermediate'],
            'beginner'     => ['a1', 'beginner', 'elementary'],
            'none'         => ['no english', 'english - none', 'english none'],
        ];

        foreach ($map as $level => $needles) {
            if ($this->containsAny($t, $needles)) {
                return $level;
            }
        }

        return null;
    }

    /** Maaşın aşağı həddi (rəqəm) və ya null (açıqlanmayıbsa). */
    public function salaryMin(string $salary): ?int
    {
        if (trim($salary) === '') {
            return null;
        }

        if (preg_match('/\$?\s?(\d[\d  .,]*)/u', $salary, $m)) {
            $n = (int) preg_replace('/[^\d]/', '', $m[1]);

            return $n > 0 ? $n : null;
        }

        return null;
    }

    /** Gambling / iGaming domeni? */
    public function isGambling(string $text): bool
    {
        return $this->containsAny($this->normalize($text), self::GAMBLING_SIGNALS);
    }

    /**
     * WordPress-only rolu? (WordPress var, Laravel yoxdur.)
     * Laravel qeyd olunubsa WordPress-only sayılmır.
     */
    public function isWordPressOnly(string $title, string $description = ''): bool
    {
        $t = $this->normalize($title . ' ' . $description);

        return str_contains($t, 'wordpress') && !str_contains($t, 'laravel');
    }

    /**
     * NATIVE Ukrayna dili TƏLƏB olunurmu?
     * DİQQƏT: "Ukrainian C1/C2/Advanced/Fluent" yalnız DİL SƏVİYYƏSİ tələbidir —
     * bu, elanı XARİC ETMİR (Ukrayna şirkətləri çox vaxt worldwide işə götürür).
     * Yalnız açıq "native / носій / рідна" ifadəsi xaricetməyə səbəb olur.
     */
    public function requiresUkrainianNative(string $text): bool
    {
        $t = $this->normalize($text);

        if (preg_match('/\bukrainian\b[^.\n]{0,25}\b(native|mother\s?tongue)\b/u', $t)) {
            return true;
        }

        if (preg_match('/\bnative\b[^.\n]{0,15}\bukrainian\b/u', $t)) {
            return true;
        }

        foreach (['носій української', 'рідна українська', 'українська — рідна', 'українська рідна'] as $n) {
            if (str_contains($t, $n)) {
                return true;
            }
        }

        return false;
    }

    /** EU-residents-only / EU iş icazəsi tələbi? */
    public function isEuOnly(string $text): bool
    {
        return $this->containsAny($this->normalize($text), self::EU_ONLY_SIGNALS);
    }

    private function hasPhpSignal(string $text): bool
    {
        return $this->containsAny($text, self::PHP_SIGNALS);
    }

    private function hasJavaSignal(string $text): bool
    {
        // "javascript" yanlış pozitiv verməsin deyə bare "java" söz sərhədi ilə
        // tutulur (\bjava\b "javascript"-ə uyğun gəlmir — sonrakı "s" söz simvoludur).
        if (preg_match('/\bjava\b/', $text)) {
            return true;
        }

        return $this->containsAny($text, self::JAVA_SIGNALS);
    }

    private function mentionsAzerbaijan(string $text): bool
    {
        $text = $this->normalize($text);

        // "Your profile: Azerbaijan" namizədin öz profilidir (işin şərti deyil) — nəzərə alınmır.
        $text = preg_replace('/your profile.{0,30}/u', ' ', $text);

        return $this->containsAny($text, self::AZ_SIGNALS);
    }

    private function containsAny(string $text, array $needles): bool
    {
        foreach ($needles as $needle) {
            if (str_contains($text, $needle)) {
                return true;
            }
        }

        return false;
    }

    private function normalize(string $text): string
    {
        return mb_strtolower(trim($text));
    }
}
