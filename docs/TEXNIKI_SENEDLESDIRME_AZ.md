# HirePath — Texniki və Biznes Sənədləşdirməsi

> **Auditoriya:** komandaya yeni qoşulan developerlər, texniki liderlər, arxitektorlar, layihə menecerləri, auditorlar.
> **Əhatə:** kod bazasının cari vəziyyətinin tam reverse‑engineering sənədləşdirməsi.
> **Mənbədən generasiya olunub** — repozitoriyada tapılan hər scraper, servis, controller, model, job, əmr, migration və inteqrasiya burada sənədləşdirilib. Hər yerdə fayl yolları verilib.

---

## Mündəricat

1. [İcmal (Executive Summary)](#1-icmal)
2. [Arxitektura İcmalı](#2-arxitektura-icmali)
3. [Texnologiya Stack Analizi](#3-texnologiya-stack-analizi)
4. [Layihə Strukturu Analizi](#4-layihe-strukturu-analizi)
5. [Scraping Qatı](#5-scraping-qati)
6. [Klassifikasiya və Policy Mühərriki](#6-klassifikasiya-ve-policy-muherriki)
7. [Bildiriş Kanalları (Fan‑out)](#7-bildiris-kanallari)
8. [Telegram Bot](#8-telegram-bot)
9. [Biznes Məntiqi Sənədləşdirməsi](#9-biznes-mentiqi-senedlesdirmesi)
10. [Verilənlər Bazası Sənədləşdirməsi](#10-verilenler-bazasi-senedlesdirmesi)
11. [Planlaşdırılmış Pipeline (Scheduler + Queue)](#11-planlasdirilmis-pipeline)
12. [Admin Panel (Frontend)](#12-admin-panel)
13. [Performans və Etibarlılıq](#13-performans-ve-etibarliliq)
14. [Təhlükəsizlik Analizi](#14-tehlukesizlik-analizi)
15. [Deployment Bələdçisi](#15-deployment-beledcisi)
16. [Baxım və Təkmilləşdirmə Yol Xəritəsi](#16-baxim-ve-tekmillesdirme)
17. [Əlavə A — Scraper İnventarı](#elave-a--scraper-inventari)
18. [Əlavə B — Route və Əmr Cədvəli](#elave-b--route-ve-emr-cedveli)

---

## 1. İcmal

### Bu layihə nə edir
**HirePath** — **çoxmənbəli vakansiya aqreqatoru və çoxkanallı işə‑qəbul botu**dur (Laravel 13). Bir neçə iş elanı platformasını **scrape edir**, hər elanı texnoloji uyğunluq (PHP/Laravel) və remote/coğrafi uyğunluğa görə **təsnif edir**, dublikatları təmizləyir, sonra yalnız uyğun elanları **Telegram, E‑poçt və WhatsApp** üzərindən yayır. İnteraktiv Telegram botu, planlaşdırılmış scrape/bildir pipeline‑ı və admin dashboard ilə tamamlanır. Əsas hədəf: **Azərbaycandakı namizədlərə açıq remote PHP/Laravel rollarını** üzə çıxarmaq.

### Problem hansıdır
Uyğun remote işlər onlarla platformaya səpələnib, on‑site və off‑stack "səs‑küy" altında itir və əl ilə baxanda artıq bağlanmış olur. HirePath bütün funeli avtomatlaşdırır: elanları qrafikə görə **toplayır**, hər birini **uyğunluq + remote klassifikatorundan** keçirir (həqiqətən PHP/Laravel‑dirmi? həqiqətən remote‑dur mu? Azərbaycandan kimsə götürə bilərmi?), dublikatları silib saxlayır, sonra yalnız **keçən rolları** abunəçinin seçdiyi kanala **göndərir**. Admin dashboard nəyin tapıldığını, göndərildiyini, baxıldığını və müraciət edildiyini izləyir.

### Nümayiş etdirilən senior backend bacarıqları
- **Dayanıqlı web scraping** — abstrakt `BaseScraper` (Guzzle + brauzer‑bənzər başlıqlar, timeout, təmiz uğursuzluq) və mənbə‑başına implementasiyalar, real HTML‑i Symfony DomCrawler/CSS selektorları ilə parse edir. Sınıq/anti‑bot mənbələr izolyasiya olunur — bir pozuq platforma bütün işi dayandırmır.
- **Domen klassifikasiya mühərriki** — tək `JobRelevanceFilter` (yeganə həqiqət mənbəyi; hər scraper, aqreqator və `bot:reclassify` əmri onu istifadə edir) qeyri‑trivial qaydaları kodlaşdırır: PHP/Laravel siqnalları, xaric edilən stack‑lər, remote vs hybrid vs on‑site, worldwide/EMEA/Europe/ölkə‑məhdud aşkarlanması, Azərbaycan uyğunluğu, qeyri‑müəyyən coğrafiya üçün `needs_review` fallback‑ı, seniority‑çəkili prioritet balı.
- **Çoxkanallı bildiriş fan‑out** — Telegram (abunəçi + kanal yayımı), E‑poçt (queue‑lu Mailable) və WhatsApp; hər biri rate‑limit məlumatlı sürət və kanal‑başına xəta izolyasiyası ilə.
- **İnteraktiv bot** — webhook əsaslı Telegram botu, komanda routeri (`/start`, `/stop`, `/help`, `/latest`, `/email`, `/whatsapp`) abunə və çatdırılma seçimlərini idarə edir.
- **Planlaşdırılmış pipeline‑lar** — Laravel scheduler `bot:fetch`‑i 30 dəqiqədə bir, `bot:send`‑i isə saatın :05 və :35‑ində işlədir; idempotent "göndərilməyib/baxılıb/müraciət edilib" vəziyyəti ikiqat çatdırılmanı önləyir.
- **Praqmatik data modelləmə** — zəngin query scope‑ları (`featured`, `available`, `needsReview`, `seniority`, `unsent`) və klassifikasiya məntiqi böyüdükcə schema‑nı əlavə migration‑larla təkamül etdirən yanaşma.
- **Server‑rendered admin UI** — Blade + Tailwind (Vite) dashboard, baxış/müraciət izləmə + gələn Telegram webhook üçün düzgün CSRF istisnası.

### Hədəf istifadəçilər
- **Namizəd / abunəçi** — Telegram/E‑poçt/WhatsApp ilə uyğun remote rolları alan iş axtaran.
- **Admin / operator** — dashboard‑da vakansiya və abunəçi axınını izləyən sahib.
- **Telegram kanalı** — yayımın getdiyi ictimai kanal.

### Əsas biznes dəyəri
Səpələnmiş, səs‑küylü iş bazarını **tək, uyğunluq‑filtrli axına** çevirir. Arxitektura ağırlığı **tək klassifikatorda** cəmlənir — bütün scraper‑lər, aqreqator və reclassify əmri ona delegasiya edir, yəni uyğunluq qaydaları **tam bir yerdə** yaşayır və dəyişikliklər hər yerə eyni anda tətbiq olunur.

### Əsas iş axınları
1. **Fetch (hər 2 saat / 30 dəq)** — `bot:fetch` → `JobScraperService` qeydiyyatlı scraper‑ləri gəzir → hər elan normalize + klassifikasiya + fingerprint dedupe → `Vacancy` saxlanır.
2. **Send (fetch + 5 dəq)** — `bot:send` yalnız `unsent` + uyğun rolları götürür → Telegram/E‑poçt/WhatsApp fan‑out → `sent` işarələnir.
3. **Bot qarşılıqlı əlaqəsi** — abunəçi `/start` yazır → qeyd olunur; `/latest`, `/email`, `/whatsapp` seçimləri idarə edir.
4. **Reclassify** — `bot:reclassify` mövcud vakansiyaları yenilənmiş qaydalarla yenidən təsnif edir (backfill).
5. **Admin izləmə** — dashboard və `/admin/vacancies`, `/admin/subscribers` baxış/müraciət vəziyyətini göstərir.

### Yüksək‑səviyyəli arxitektura icmalı
```
  Laravel Scheduler (hər 30 dəq)
        │
        ▼
  bot:fetch ─────────────► JobScraperService
                               │  qeydiyyatlı scraper-ləri gəzir
        ┌──────────────────────┼───────────────────────────┐
        ▼                      ▼                            ▼
  JobsearchAzScraper     HelloJobScraper   LinkedIn/Djinni/Remotive/Lever/
        │  (BaseScraper: Guzzle + DomCrawler)   Workable/Recruitee/Boss/IsBazar
        ▼
  JobNormalizer → JobClassifier(JobRelevanceFilter) → JobPolicyEngine(scope)
        │              stack uyğunluğu + remote + priority         │
        ▼              JobFingerprintService (dedupe)              ▼
  Vacancy (DB)         ── təsnif olunmuş, scope-lu (unsent/featured/…)
        │
  bot:send (:05,:35)   ── yalnız unsent + uyğun
        │
        ├──► TelegramService  → abunəçilər + kanal
        ├──► Mail (VacancyNotification, queue-lu)
        └──► WhatsApp

  Gələn:  POST /webhook/telegram → TelegramWebhookController → answerUpdate (komanda routeri)
  Admin:  /dashboard · /admin/vacancies · /admin/subscribers  (Blade + Tailwind + Vite)
```

---

## 2. Arxitektura İcmalı

### Arxitektura üslubu
- **Klassik Laravel 13 MVC monoliti**, server‑rendered Blade admin + arxa plan pipeline.
- **Servis‑ağırlıqlı domen qatı** (`app/Services/*`): scraping, normalizasiya, klassifikasiya, policy, fingerprint, göndəriş — hamısı ayrı, test‑ediləbilən servislərdə.
- **Open/Closed scraper reyestri**: yeni platforma əlavə etmək = `BaseScraper`‑i genişləndirən yeni klas + `config/scrapers.php` `sources`‑a bir sətir. Başqa heç nə dəyişmir.
- **Tək həqiqət mənbəyi klassifikator**: `JobRelevanceFilter` bütün uyğunluq/remote/coğrafiya qaydalarını saxlayır; scraper‑lər, `JobClassifier`, aqreqator və `bot:reclassify` ona delegasiya edir.
- **Policy‑əsaslı filtrləmə**: `JobPolicyEngine` mənbə‑başına "scope"‑lar (məs. `az_market`, `global_remote_only`, `az_remote_blend`, `djinni_rich`) tətbiq edir — hər platformanın öz keçid meyarı.
- **Async scraping**: `ScrapeSourceJob` mənbə‑başına scraping‑i `scrapers` queue‑ya göndərə bilir (retry/backoff ilə).

### Əsas cross‑cutting pattern‑lər
| Pattern | Harada | Qeydlər |
|---|---|---|
| Abstrakt scraper | `app/Services/Scrapers/BaseScraper.php` (`ScraperInterface`) | Guzzle client, random User‑Agent, throttle, retry, təmiz uğursuzluq. |
| ATS ümumiləşdirmə | `AtsScraper` → `Lever/Workable/Recruitee` | Şirkət ATS slug‑larından (config) elanları çəkir; per‑row source = şirkət domeni. |
| Klassifikator (SoT) | `JobRelevanceFilter` | Bütün uyğunluq/remote/coğrafiya sabitləri və qaydaları. |
| Pipeline klassifikator | `JobClassifier` | Filter‑i çağırıb elan üçün klassifikasiya massivi qaytarır. |
| Policy engine | `JobPolicyEngine` (`SCOPE_*`) | Mənbə‑başına keçid qaydaları (`config/scrapers.php` `policies`). |
| Dedupe | `JobFingerprintService` | `make(title, company, url)` → sabit hash; təkrar elanların qarşısını alır. |
| Query scope | `Vacancy` scope‑ları | `unsent`, `featured`, `remoteFirst`, `seniority`, `viewed`, `available`, `needsReview`, `azRelated`, `azMarket`, `applied`. |
| Kanal fan‑out | `TelegramService` + `VacancyNotification` Mailable + WhatsApp | Kanal‑başına xəta izolyasiyası. |
| Idempotent göndəriş | `sent`/`viewed`/`applied` flag‑ları | İkiqat çatdırılmanı önləyir. |

### Sorğu / iş həyat dövrü
1. Scheduler `bot:fetch` işlədir → `JobScraperService.scrapeAndSave()`.
2. Hər scraper `fetch()` xam elanları qaytarır → `JobNormalizer.normalize()` → `JobClassifier.classify()` (uyğunluq/remote/priority) → `JobPolicyEngine.allows(scope)` → `JobFingerprintService` dedupe → `Vacancy` upsert.
3. `bot:send` `Vacancy::unsent()->...` götürür → kanal fan‑out → `sent=true`.
4. Gələn Telegram update → `TelegramWebhookController.handle()` → `TelegramService.answerUpdate()` → komanda routeri.

---

## 3. Texnologiya Stack Analizi

### 3.1 Backend

| Texnologiya | Versiya | Harada istifadə olunur | Niyə seçilib | Alternativlər |
|---|---|---|---|---|
| **PHP** | `^8.3` | Bütün app | Müasir PHP (`match`, enum, readonly, first‑class callable). | 8.2 |
| **Laravel** | `^13.0` | Freymvork | MVC, scheduler, queue, Eloquent, Blade, mail. | Symfony |
| **guzzlehttp/guzzle** | `^7.10` | HTTP scraping client | Timeout, retry, custom User‑Agent (`BaseScraper`). | Symfony HttpClient |
| **symfony/dom-crawler** | `^8.0` | HTML parse | Real DOM traversal, CSS selektor. | əl ilə regex (kövrək) |
| **symfony/css-selector** | `^8.0` | CSS → XPath | DomCrawler ilə selektor. | XPath birbaşa |
| **irazasyed/telegram-bot-sdk** | `^3.16` | Telegram (+ raw API) | Bot API abstraksiyası; `TelegramService` xam API çağırışları da edir. | əl ilə cURL |
| **kstmostofa/laravel-whatsapp** | `^1.0` | WhatsApp kanalı | WhatsApp göndəriş/sessiya (`wa_*` cədvəlləri). | Twilio WhatsApp |
| **laravel/tinker** | `^3.0` | Dev REPL | Debug/ops. | psysh |

### 3.2 Persistence / Queue / Scheduler / Mail

| Sahə | İcra | Qeydlər |
|---|---|---|
| **Verilənlər bazası** | **SQLite** default (`DB_CONNECTION=sqlite`), MySQL alternativ. | Sadə deploy; MySQL production üçün. |
| **Queue** | Laravel database queue (`jobs` cədvəli); scraping üçün `scrapers` queue. | `ScrapeSourceJob`: tries 3, backoff `[60,300,900]`, timeout 300s. |
| **Scheduler** | `routes/console.php`: `bot:fetch` hər 30 dəq, `bot:send` cron `5,35 * * * *`. | Idempotent göndəriş. |
| **Mail** | SMTP + `VacancyNotification` Mailable (queue‑lu). | E‑poçt kanalı. |
| **Cache** | Laravel cache (`cache` cədvəli). | Throttle/rate‑limit köməkçi. |

### 3.3 Frontend (Admin)

| Texnologiya | Qeydlər |
|---|---|
| **Blade** | Server‑rendered admin səhifələri (`resources/views`). |
| **Tailwind CSS + Vite** | `vite.config.js`, `package.json`; utility‑first stil, asset bundling. |

### 3.4 İnfrastruktur

| Komponent | Detal |
|---|---|
| **Web server** | nginx / php‑fpm (PHP 8.3+). |
| **Docker** | `docker/` qovluğu + `deploy.sh`. |
| **Verilənlər bazası** | SQLite fayl (default) və ya MySQL. |
| **Telegram webhook** | `POST /webhook/telegram` (CSRF istisna). |
| **WhatsApp** | `wa_sessions`, `wa_messages`, `wa_contacts` cədvəlləri (sessiya/mesaj/kontakt). |

### 3.5 Xarici servislər

| Servis | Məqsəd | Fallback / izolyasiya |
|---|---|---|
| **Telegram Bot API** | Abunəçi + kanal yayımı, gələn komandalar. | Kanal‑başına xəta izolyasiyası. |
| **WhatsApp** (laravel-whatsapp) | Alternativ çatdırılma kanalı. | Kanal‑başına izolyasiya. |
| **SMTP** | E‑poçt bildirişləri (`VacancyNotification`). | Queue‑lu; uğursuzluq izolyasiyası. |
| **İş platformaları** | jobsearch.az, hellojob.az, boss.az, isbazar.az, LinkedIn, Djinni, Remotive (public API), Lever/Workable/Recruitee ATS. | Sınıq mənbə izolyasiya olunur. |

---

## 4. Layihə Strukturu Analizi

```
mvc/
├── app/
│   ├── Console/Commands/
│   │   ├── FetchVacancies.php        # bot:fetch — scrape + save
│   │   ├── SendVacancies.php         # bot:send  — kanal fan-out
│   │   ├── ReclassifyVacancies.php   # bot:reclassify — backfill klassifikasiya
│   │   └── SetTelegramWebhook.php    # webhook qur/sil
│   ├── Http/Controllers/
│   │   ├── DashboardController.php        # /dashboard
│   │   ├── VacancyAdminController.php     # /admin/vacancies (+open, toggleApplied)
│   │   ├── SubscriberAdminController.php  # /admin/subscribers
│   │   └── TelegramWebhookController.php  # POST /webhook/telegram → answerUpdate
│   ├── Jobs/ScrapeSourceJob.php      # queue-lu mənbə scraping (retry/backoff)
│   ├── Mail/VacancyNotification.php  # queue-lu e-poçt Mailable
│   ├── Models/{Vacancy,Subscriber,User}.php
│   ├── Providers/AppServiceProvider.php
│   └── Services/
│       ├── JobScraperService.php     # ORKESTRATOR (sources → normalize → classify → save)
│       ├── JobNormalizer.php         # xam elan → standart forma
│       ├── JobClassifier.php         # pipeline-facing klassifikator (Filter-i istifadə edir)
│       ├── JobRelevanceFilter.php    # TƏK HƏQİQƏT MƏNBƏYİ: uyğunluq/remote/coğrafiya qaydaları
│       ├── JobPolicyEngine.php       # mənbə-başına scope-lar (az_market, djinni_rich, …)
│       ├── JobFingerprintService.php # dedupe hash
│       ├── ScrapeResult.php          # DTO (scrape nəticəsi)
│       ├── TelegramService.php       # göndəriş, formatlaşdırma, webhook, komanda routeri
│       └── Scrapers/
│           ├── ScraperInterface.php  BaseScraper.php  AtsScraper.php
│           ├── JobsearchAzScraper.php HelloJobScraper.php BossAzScraper.php IsBazarScraper.php
│           ├── LinkedInScraper.php   DjinniScraper.php   RemotiveScraper.php
│           └── LeverScraper.php      WorkableScraper.php RecruiteeScraper.php
├── config/scrapers.php               # sources[], policies{}, ats{}, queue{}, http{}
├── routes/{web.php, console.php}     # admin + webhook ; scheduler
├── database/migrations/              # vacancies, subscribers, wa_*, additive filter sahələri
├── resources/views/                  # Blade admin (Tailwind)
├── docker/  deploy.sh  vite.config.js  composer.json  package.json
```

**Qovluqların qarşılıqlı əlaqəsi**
- `bot:fetch` → `JobScraperService` → `Scrapers/*` (fetch) → `JobNormalizer` → `JobClassifier`(→`JobRelevanceFilter`) → `JobPolicyEngine` → `JobFingerprintService` → `Vacancy`.
- `bot:send` → `Vacancy` scope‑ları → `TelegramService` + `VacancyNotification` + WhatsApp.
- `POST /webhook/telegram` → `TelegramWebhookController` → `TelegramService.answerUpdate` → komanda handler‑ləri → `Subscriber`.

---

## 5. Scraping Qatı

### 5.1 `ScraperInterface` və `BaseScraper`
- **Interface** (`app/Services/Scrapers/ScraperInterface.php`): `name(): string`, `fetch(): array`.
- **`BaseScraper`** (abstrakt): Guzzle `Client` (timeout `config('scrapers.http.timeout', 30)`), random User‑Agent, `get(url)` (retry + throttle), `throttle(url)` (rate‑limit `SCRAPE_RATE_LIMIT`, default 2s). Uğursuzluq `RequestException`‑lə təmiz idarə olunur — bir mənbə çökdükdə run davam edir.

### 5.2 Registered scraper‑lər (`config/scrapers.php` `sources`)
Open/Closed prinsipi: klas əlavə et, başqa heç nə dəyişmə.
| Scraper | Mənbə | Scope (default policy) |
|---|---|---|
| `JobsearchAzScraper` | jobsearch.az | `az_market` |
| `HelloJobScraper` | hellojob.az | `az_market` |
| `BossAzScraper` | boss.az | `az_market` (mövcud olmayanda izolyasiya) |
| `IsBazarScraper` | isbazar.az | `az_market` (izolyasiya) |
| `LinkedInScraper` | linkedin.com | `global_remote_only` (yalnız remote + son 2 gün) |
| `DjinniScraper` | djinni.co | `djinni_rich` (100% remote, worldwide/AZ, ≥$1500, bugün/dünən) |
| `RemotiveScraper` | remotive.com | `az_remote_blend` (pulsuz public API) |
| `LeverScraper` | şirkət ATS (lever) | `az_remote_blend`, per‑row source = şirkət domeni |
| `WorkableScraper` | şirkət ATS (workable) | `az_remote_blend` |
| `RecruiteeScraper` | şirkət ATS (recruitee) | `az_remote_blend` |

### 5.3 ATS ümumiləşdirməsi (`AtsScraper`)
Lever/Workable/Recruitee ümumi ATS pattern‑ini paylaşır: `config/scrapers.php` `ats` bölməsində `slug → {name, source}` xəritəsi (məs. Kinsta/Lever, Netguru/Workable, madewithlove/Recruitee). Elanlar şirkət ATS API‑lərindən çəkilir; hər sətrin `source`‑u şirkət domenidir.

### 5.4 Konfiqurasiya (`config/scrapers.php`)
- **`sources[]`** — qeydiyyatlı scraper klasları.
- **`policies{}`** — mənbə → scope xəritəsi (`*` = default `az_remote_blend`).
- **`ats{}`** — ATS slug reyestri.
- **`queue{}`** — `scrapers` queue, `tries=3`, `backoff=[60,300,900]`, `timeout=300`.
- **`http{}`** — timeout, retries, retry delay, rate limit.

---

## 6. Klassifikasiya və Policy Mühərriki

### 6.1 `JobRelevanceFilter` — tək həqiqət mənbəyi
Bütün uyğunluq qaydalarını kodlaşdıran mərkəzi klas. Əsas sabitlər və metodlar:
- **Stack siqnalları:** `PHP_SIGNALS = ['php','laravel','symfony']`; `JAVA_SIGNALS`; `EXCLUDED_STACKS` (PHP olsa da xaric edilən texnologiyalar).
- **Yerləşmə siqnalları:** `REMOTE_SIGNALS`, `HYBRID_SIGNALS` (hybrid/hibrid), `ONSITE_SIGNALS` (on‑site/office‑based).
- **Coğrafiya:** `WORLDWIDE_SIGNALS`, `EMEA_SIGNALS`, `EUROPE_SIGNALS`, `COUNTRY_SIGNALS`, `AZ_SIGNALS` (azerbaijan/baku/bakı...), `EU_ONLY_SIGNALS`, `RESTRICTION_PHRASES`, `GAMBLING_SIGNALS`.
- **Metodlar:** `isRelevant(title, desc)`, `category(...)`, `isExcluded(text)`, `isRemote(text)`, `workplaceType(text)` (remote/worldwide/EMEA → remote‑by‑nature), `remoteEligibility(text)` (worldwide/EMEA/Europe/country/AZ), və seniority/priority hesablama.

### 6.2 `JobClassifier` — pipeline‑ə baxan klassifikator
`classify(array $job): array` — `JobRelevanceFilter`‑i çağırıb bir elan üçün tam klassifikasiya massivi qaytarır: `relevant`, `remote`, `workplace_type`, `remote_eligibility`, `is_available_for_azerbaijan`, `is_az_related`, `category`, `needs_review`, `seniority`, `priority_score`, `english_level`. `bot:reclassify` bunu mövcud vakansiyalara yenidən tətbiq edir.

### 6.3 `JobPolicyEngine` — mənbə‑başına scope‑lar
Hər mənbənin "keçid meyarı" fərqlidir. `allows(job, class, scope): bool`. Scope‑lar (`SCOPE_*` sabitləri):
| Scope | Məna |
|---|---|
| `az_market` | Azərbaycan yerli bazarı — yerli elanlar (remote tələbi yumşaq). |
| `global_remote_only` | Yalnız remote (on‑site/hybrid atılır) + son 2 gün resency (LinkedIn). |
| `az_remote_blend` | Remote + AZ‑uyğun/review qarışığı (default). |
| `djinni_rich` | Ən sərt: 100% remote, worldwide/AZ, gambling/WP/EU‑only xaric, ≥$1500, bugün/dünən. |
`assertValidScope()` yanlış scope‑ları rədd edir. `default_scope` = `az_remote_blend`.

### 6.4 `JobNormalizer` və `JobFingerprintService`
- **`JobNormalizer.normalize(raw): ?array`** — hər scraper‑in fərqli xam çıxışını standart forma (`title, company, description, location, salary, url, source, posted_at`) gətirir; yararsızları `null` atır.
- **`JobFingerprintService.make(title, company, url): string`** — sabit dedupe hash; eyni elanın təkrar saxlanmasının qarşısını alır (`Vacancy.fingerprint`).

---

## 7. Bildiriş Kanalları (Fan‑out)

`bot:send` (`SendVacancies`) yalnız `unsent` + uyğun vakansiyaları götürüb üç kanala paylayır; hər kanal ayrı xəta idarəsi ilə (biri çökürsə digərləri davam edir):

1. **Telegram** (`TelegramService`):
   - `broadcastVacancy(Vacancy)` — bütün abunəçilərə + konfiqurasiya olunmuş kanala.
   - `formatVacancy(Vacancy)` — HTML formatlı mesaj (başlıq, şirkət, yer, maaş, "Müraciət et" linki).
   - Mesajlar arası **50ms gecikmə** ilə rate‑limit qorunur.
2. **E‑poçt** (`VacancyNotification` Mailable) — queue‑lu; abunəçinin `email`‑i varsa.
3. **WhatsApp** (`kstmostofa/laravel-whatsapp`) — abunəçinin `whatsapp_number`‑i varsa; `wa_*` cədvəlləri ilə sessiya/mesaj izləmə.

Göndərişdən sonra vakansiya `sent=true` işarələnir — idempotentlik.

---

## 8. Telegram Bot

### 8.1 Webhook
- **Route:** `POST /webhook/telegram` (`TelegramWebhookController@handle`) — **CSRF istisna** (gələn Telegram POST‑u üçün).
- Controller nazikdir: `TelegramService.answerUpdate($update)`‑ə delegasiya edir.

### 8.2 Komanda routeri (`TelegramService.answerUpdate`)
`match(true)` ilə `str_starts_with($text, ...)` üzərində:
| Əmr | Handler | Təsir |
|---|---|---|
| `/start` | `handleStart` | Abunəçi qeyd et (`chat_id`, username, ad), salamlama göndər. |
| `/stop` | `handleStop` | Abunəliyi ləğv et. |
| `/help` | `handleHelp` | Əmr siyahısı. |
| `/latest` | `handleLatest` | Son vakansiyaları göstər. |
| `/email <ünvan>` | `handleEmail` | E‑poçt kanalını qur/dəyiş. |
| `/whatsapp <nömrə>` | `handleWhatsApp` | WhatsApp kanalını qur/dəyiş. |
| *(digər)* | default | "Bilinməyən əmr. /help - kömək üçün." |

### 8.3 Webhook idarəsi
`SetTelegramWebhook` əmri (`TelegramService.setWebhook/deleteWebhook`) Telegram tərəfdə webhook URL‑ini qurur/silir.

---

## 9. Biznes Məntiqi Sənədləşdirməsi

### 9.1 Vakansiya vəziyyət modeli
Hər `Vacancy` bir neçə idempotent flag daşıyır:
- **`sent`** — kanallara göndərilibmi (ikiqat göndərişin qarşısını alır).
- **`viewed` / `viewed_at`** — admin/istifadəçi baxıbmı.
- **`applied` / `applied_at`** — müraciət edilibmi.
- **`needs_review`** — coğrafiya qeyri‑müəyyəndir, əl ilə baxış lazımdır.

### 9.2 Klassifikasiya sahələri (`Vacancy`)
`relevant`, `remote`, `workplace_type`, `remote_eligibility`, `is_available_for_azerbaijan`, `is_az_related`, `category`, `seniority`, `priority_score`, `english_level`, `salary_min`, `fingerprint`.

### 9.3 Query scope‑ları (`Vacancy`)
`unsent`, `featured`, `remoteFirst`, `seniority(level)`, `viewed`, `available`, `needsReview`, `azRelated`, `azMarket`, `applied` — send pipeline‑ı və admin filtrləri bunlarla qurulur.

### 9.4 Fetch → Send funeli
```
  scrape → normalize → classify → policy(scope) → dedupe(fingerprint) → Vacancy(saxla)
                                                                            │
                             bot:send:  Vacancy::unsent() + uyğun ──────────┘
                                → Telegram + Email + WhatsApp → sent=true
```

### 9.5 Uyğunluq qərar qaydası (nümunə)
1. `isExcluded(text)` → xaric edilən stack varsa at.
2. `isRelevant(title, desc)` → PHP/Laravel siqnalı yoxdursa at.
3. `workplaceType/remoteEligibility` → on‑site/hybrid (AZ istisna) at; remote/worldwide/EMEA/Europe saxla.
4. Qeyri‑müəyyən coğrafiya → `needs_review=true` (atmaq əvəzinə).
5. `priority_score` seniority‑yə görə hesabla, sıralama üçün.

---

## 10. Verilənlər Bazası Sənədləşdirməsi

> Engine: **SQLite** default (MySQL alternativ). Schema əlavə migration‑larla təkamül edir (klassifikasiya böyüdükcə sahələr əlavə olunur).

### 10.1 `vacancies`
| Sahə qrupu | Sütunlar |
|---|---|
| Əsas | `title, company, description, location, salary, url, source, posted_at` |
| Dedupe | `fingerprint` |
| Klassifikasiya | `relevant(bool), remote(bool), workplace_type, remote_eligibility, is_available_for_azerbaijan(bool), is_az_related(bool), category, needs_review(bool), seniority, priority_score(int), english_level, salary_min(int)` |
| Vəziyyət | `sent(bool), viewed(bool), viewed_at, applied(bool), applied_at` |
Miqrasiyalar sahələri mərhələli əlavə edir: `add_classification`, `add_remote_eligibility`, `add_fingerprint`, `add_rich_filter_fields`, `add_category`, `add_viewed_applied`.

### 10.2 `subscribers`
`chat_id(int), username, first_name, email, whatsapp_number` + kanal seçimləri (`add_channels_to_subscribers`). Casts: `chat_id => integer`.

### 10.3 WhatsApp alt‑sistemi
`wa_sessions`, `wa_messages` (+`ack`, `deleted_at`), `wa_contacts` — WhatsApp sessiya/mesaj/kontakt vəziyyəti (`laravel-whatsapp`).

### 10.4 Freymvork cədvəlləri
`users`, `cache`, `jobs` (queue) + standart Laravel infra.

---

## 11. Planlaşdırılmış Pipeline (Scheduler + Queue)

### 11.1 Scheduler (`routes/console.php`)
```
Schedule::command('bot:fetch')->everyThirtyMinutes();       // scrape + save
Schedule::command('bot:send')->cron('5,35 * * * *');        // fetch + 5 dəq: fan-out
```
İki addımın 5 dəqiqəlik fərqi fetch‑in bitməsinə imkan verir; idempotent flag‑lar ikiqat göndərişi önləyir.

### 11.2 Əmrlər (`app/Console/Commands`)
| Əmr | Klas | Təyinat |
|---|---|---|
| `bot:fetch` | `FetchVacancies` | Bütün mənbələri scrape et, normalize/classify/dedupe, `Vacancy` saxla. |
| `bot:send` | `SendVacancies` | `unsent` + uyğun vakansiyaları kanallara yay. |
| `bot:reclassify` | `ReclassifyVacancies` | Mövcud vakansiyaları yenilənmiş qaydalarla yenidən təsnif et. |
| `SetTelegramWebhook` | — | Telegram webhook qur/sil. |

### 11.3 Queue (`ScrapeSourceJob`)
Mənbə‑başına scraping `scrapers` queue‑ya göndərilə bilər (`JobScraperService.dispatchAll()`): `tries=3`, `backoff=[60,300,900]`, `timeout=300s` — yavaş/kövrək mənbələr digərlərini bloklamır.

---

## 12. Admin Panel

Server‑rendered **Blade + Tailwind (Vite)**:
- **`/dashboard`** (`DashboardController`) — ümumi statistika (tapılan/göndərilən/baxılan/müraciət).
- **`/admin/vacancies`** (`VacancyAdminController`) — vakansiya siyahısı; `vacancies/{vacancy}/open` (baxıldı işarələ), `PATCH vacancies/{vacancy}/applied` (müraciət toggle).
- **`/admin/subscribers`** (`SubscriberAdminController`) — abunəçi siyahısı.

---

## 13. Performans və Etibarlılıq

- **Mənbə izolyasiyası** — bir scraper `RequestException`‑lə çökürsə, `JobScraperService` digərlərinə davam edir (bütün run qorunur).
- **Rate limiting** — `BaseScraper.throttle` (mənbə‑başına `SCRAPE_RATE_LIMIT` ≈2s); Telegram mesajları arası 50ms.
- **Retry/backoff** — HTTP (retries + delay) və queue (`[60,300,900]`).
- **Dedupe** — `fingerprint` təkrar emalı və təkrar göndərişi önləyir.
- **Idempotentlik** — `sent`/`viewed`/`applied` flag‑ları ikiqat çatdırılmanı önləyir.
- **Async offload** — `ScrapeSourceJob` ağır scraping‑i queue‑ya çıxarır.
- **Təkmilləşdirmə namizədləri:** SQLite‑dan MySQL/Postgres‑ə (paralel scraping yükü); `fingerprint`/`source`/`sent` indeksləri; scraper sağlamlıq metrikaları.

---

## 14. Təhlükəsizlik Analizi

- **CSRF istisnası** — yalnız `POST /webhook/telegram` üçün (Telegram gələn POST). Digər form‑lar CSRF qorunur.
- **Webhook doğrulaması** — Telegram secret token/IP doğrulaması tövsiyə olunur (əlavə edilməli).
- **Scraping etikası** — brauzer‑bənzər başlıqlar + rate‑limit; platformaların ToS‑una diqqət.
- **Diqqət nöqtələri:**
  - Admin route‑ları (`/dashboard`, `/admin/*`) auth middleware ilə qorunmalıdır (production).
  - Bot token, SMTP, WhatsApp kredensialları env‑də saxlanmalı və rotasiya olunmalıdır.
  - İstifadəçi girişi (`/email`, `/whatsapp` dəyərləri) validasiya olunmalıdır.

---

## 15. Deployment Bələdçisi

1. **Ön şərtlər:** PHP 8.3+, Composer, Node (Vite build), SQLite və ya MySQL.
2. `composer install`, `npm install && npm run build`.
3. `.env`: `DB_CONNECTION`, `TELEGRAM_BOT_TOKEN`, SMTP, WhatsApp kredensialları, `SCRAPE_*` tənzimləmələri.
4. `php artisan migrate`.
5. **Webhook:** `php artisan` `SetTelegramWebhook` (public HTTPS URL lazım).
6. **Queue worker:** `php artisan queue:work --queue=scrapers,default`.
7. **Scheduler:** cron `* * * * * php artisan schedule:run` (bot:fetch/bot:send avtomatik işləyir).
8. nginx/php‑fpm; `docker/` + `deploy.sh` avtomatlaşdırma.

---

## 16. Baxım və Təkmilləşdirmə

### Baxım
- **Yeni platforma əlavə et:** `BaseScraper`‑i genişləndirən klas yaz → `config/scrapers.php` `sources`‑a əlavə et → lazımsa `policies`‑ə scope təyin et. Başqa heç nə dəyişmir.
- **Uyğunluq qaydasını dəyiş:** yalnız `JobRelevanceFilter`‑i redaktə et → `bot:reclassify` ilə mövcud datanı backfill et.
- **Scope tənzimlə:** `JobPolicyEngine` + `config/scrapers.php` `policies`.
- **Kanal əlavə et:** `SendVacancies` fan‑out‑una yeni kanal + izolyasiya.

### Yol xəritəsi
1. **Admin auth** — `/dashboard` və `/admin/*` qoru.
2. **Webhook secret** — Telegram secret token doğrulaması.
3. **DB miqyası** — SQLite → MySQL/Postgres + indekslər.
4. **Scraper sağlamlıq izləmə** — mənbə‑başına uğur/uğursuzluq metrikaları, dashboard‑da.
5. **Callback düymələri** — Telegram inline düymələri (müraciət/bəyən) ilə interaktivlik.
6. **Test əhatəsi** — klassifikator qaydaları üçün unit testlər (yeganə mənbə olduğu üçün kritik).

---

## Əlavə A — Scraper İnventarı

| Klas | Mənbə | Tip | Default scope |
|---|---|---|---|
| `JobsearchAzScraper` | jobsearch.az | HTML (DomCrawler) | `az_market` |
| `HelloJobScraper` | hellojob.az | HTML | `az_market` |
| `BossAzScraper` | boss.az | HTML (izolyasiya) | `az_market` |
| `IsBazarScraper` | isbazar.az | HTML (izolyasiya) | `az_market` |
| `LinkedInScraper` | linkedin.com | HTML | `global_remote_only` |
| `DjinniScraper` | djinni.co | HTML | `djinni_rich` |
| `RemotiveScraper` | remotive.com | Public API | `az_remote_blend` |
| `LeverScraper` | ATS (lever) | API, per‑şirkət | `az_remote_blend` |
| `WorkableScraper` | ATS (workable) | API, per‑şirkət | `az_remote_blend` |
| `RecruiteeScraper` | ATS (recruitee) | API, per‑şirkət | `az_remote_blend` |
| `AtsScraper` (baza) | — | Lever/Workable/Recruitee üçün ümumi | — |

---

## Əlavə B — Route və Əmr Cədvəli

**Web route‑ları (`routes/web.php`)**
| Metod | Yol | Controller@metod |
|---|---|---|
| GET | `/` | landing/welcome |
| GET | `/dashboard` | `DashboardController@index` |
| GET | `/admin/vacancies` | `VacancyAdminController@index` |
| GET | `/admin/vacancies/{vacancy}/open` | `VacancyAdminController@open` |
| PATCH | `/admin/vacancies/{vacancy}/applied` | `VacancyAdminController@toggleApplied` |
| GET | `/admin/subscribers` | `SubscriberAdminController@index` |
| POST | `/webhook/telegram` | `TelegramWebhookController@handle` (CSRF istisna) |

**Artisan əmrləri**
| Əmr | Cədvəl |
|---|---|
| `bot:fetch` | 30 dəqiqədə bir (scrape + save) |
| `bot:send` | `5,35 * * * *` (kanal fan‑out) |
| `bot:reclassify` | əl ilə (backfill klassifikasiya) |
| Telegram webhook qur | əl ilə (`SetTelegramWebhook`) |

---

*Bu sənəd `hirepath.narmin.dev/mvc` kod bazasının cari vəziyyətindən avtomatik reverse‑engineer edilib.*
