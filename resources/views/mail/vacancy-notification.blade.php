<x-mail::message>
# Yeni PHP/Laravel Vakansiyaları 🚀

Azərbaycanda **{{ count($vacancies) }}** yeni vakansiya tapıldı:

---

@foreach($vacancies as $vacancy)
## {{ $vacancy->title }}

@if($vacancy->company)
**Şirkət:** {{ $vacancy->company }}
@endif

@if($vacancy->location)
**Yer:** {{ $vacancy->location }}
@endif

@if($vacancy->salary)
**Maaş:** {{ $vacancy->salary }}
@endif

**Mənbə:** {{ $vacancy->source }}

<x-mail::button :url="$vacancy->url" color="success">
Müraciət et →
</x-mail::button>

---

@endforeach

Abunəliyi ləğv etmək üçün Telegram botuna **/stop** yazın: [t.me/hirepathaz_bot](https://t.me/hirepathaz_bot)

Thanks,
**HirePath**
</x-mail::message>
