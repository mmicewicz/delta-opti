# DeltaOpti

Instrukcja uruchomienia aplikacji lokalnie przez Laravel Sail.

## Technologie i wersje

Wszystko działa w kontenerach Docker uruchamianych przez [Laravel Sail](https://laravel.com/docs/sail). Na komputerze nie trzeba instalować PHP, Composera, Node ani MySQL.

| Element          | Wersja                                                 |
| ---------------- | ------------------------------------------------------ |
| PHP              | 8.5.10 (obraz Sail `sail-8.5/app`)                     |
| Composer         | 2.10 (w kontenerze Sail)                               |
| Laravel          | 13.45 (Laravel Sail 1.71)                              |
| Inertia.js       | 3 (`inertia-laravel` 3.8, `@inertiajs/vue3` 3.11)      |
| Vue              | 3.5 + TypeScript 5.9                                   |
| Tailwind CSS     | 4.3                                                    |
| Vite             | Vite+ (`vite-plus` 1.8, `laravel-vite-plugin` 3.2)     |
| Node / npm       | 24.21 / 12.0 (w kontenerze Sail)                       |
| Baza danych      | MySQL 8.4 (obraz `mysql:8.4`, obecnie 8.4.8)           |
| Cache (dostępny) | Redis (obraz `redis:alpine`, obecnie 8.6)              |
| Poczta           | Mailpit (obraz `axllent/mailpit:latest`, obecnie 1.29) |
| Testy            | Pest 5.3                                               |

## Wymagania

- Docker z Docker Compose v2. Na Windowsie: Docker Desktop z WSL 2, a projekt w systemie plików WSL.
- Git.
- Wolne porty: 80, 5173, 3306, 6379, 1025 i 8025. Zajęty port można zmienić w `.env` (zob. [Usługi i porty](#usługi-i-porty)).

## Instalacja

### 1. Pobierz repozytorium

```bash
git clone https://github.com/mmicewicz/delta-opti.git
cd delta-opti
```

### 2. Przygotuj plik `.env`

```bash
cp .env.example .env
```

`.env.example` jest już ustawiony pod Saila: MySQL, Redis i Mailpit.

### 3. Zainstaluj zależności Composera

Skrypt `vendor/bin/sail` pojawia się dopiero po instalacji zależności, więc za pierwszym razem Composer uruchamia się w jednorazowym kontenerze:

```bash
docker run --rm \
    -u "$(id -u):$(id -g)" \
    -v "$(pwd):/var/www/html" \
    -w /var/www/html \
    laravelsail/php84-composer:latest \
    composer install --ignore-platform-reqs
```

Laravel Sail nie publikuje obrazu Composera z PHP 8.5 (najnowszy to `php84-composer`), dlatego ten krok używa PHP 8.4. Służy on tylko do pobrania katalogu `vendor/`: żadna zależność nie wymaga PHP 8.5 (najwyższe wymaganie w `composer.lock` to `>=8.4.1`). Flaga `--ignore-platform-reqs` pomija sprawdzanie rozszerzeń PHP, których ten jednorazowy kontener nie ma. Sama aplikacja działa potem na PHP 8.5.10 z kontenera Sail. Po kroku 4 Composera uruchamia się już przez `sail composer …`.

### 4. Uruchom kontenery

```bash
./vendor/bin/sail up -d
```

Pierwsze uruchomienie buduje obraz aplikacji i trwa kilka minut.

Polecenia są krótsze z aliasem:

```bash
alias sail='sh $([ -f sail ] && echo sail || echo vendor/bin/sail)'
```

Dalej w README zakładam, że alias jest ustawiony.

### 5. Wygeneruj klucz aplikacji

```bash
sail artisan key:generate
```

### 6. Utwórz bazę i wypełnij ją danymi

```bash
sail artisan migrate --seed
```

Seedery tworzą:

- waluty i stawki VAT,
- magazyny, przewoźników i metody płatności,
- kategorie i przykładowe produkty z cenami i stanami,
- przykładowe koszyki i zamówienia,
- konto administratora.

Zdjęcia produktów z seedera to zewnętrzne adresy URL. Żeby zacząć od pustej bazy: `sail artisan migrate:fresh --seed`.

### 7. Podlinkuj storage

Zdjęcia dodane w panelu trafiają na dysk `public` (`storage/app/public`). Żeby były dostępne pod `/storage`, utwórz link:

```bash
sail artisan storage:link
```

### 8. Zainstaluj zależności frontendu i zbuduj assety

```bash
sail npm install
sail npm run build
```

Do pracy nad frontendem zamiast `build` uruchom serwer Vite z odświeżaniem na żywo:

```bash
sail npm run dev
```

### 9. Otwórz aplikację

- Sklep: http://localhost
- Logowanie do panelu: http://localhost/admin/login
- Panel po zalogowaniu: http://localhost/admin/dashboard

Login do panelu: `test@example.com`, hasło `password`. Konto z seedera ma już potwierdzony e-mail.

## Usługi i porty

| Usługa                 | Adres                                                                 | Zmienna w `.env`                 |
| ---------------------- | --------------------------------------------------------------------- | -------------------------------- |
| Aplikacja              | http://localhost                                                      | `APP_PORT` (domyślnie 80)        |
| Vite (tryb `dev`)      | http://localhost:5173                                                 | `VITE_PORT`                      |
| MySQL                  | `localhost:3306`, baza `laravel`, użytkownik `sail`, hasło `password` | `FORWARD_DB_PORT`                |
| Redis                  | `localhost:6379`                                                      | `FORWARD_REDIS_PORT`             |
| Mailpit – SMTP         | `localhost:1025`                                                      | `FORWARD_MAILPIT_PORT`           |
| Mailpit – skrzynka www | **http://localhost:8025**                                             | `FORWARD_MAILPIT_DASHBOARD_PORT` |

Jeżeli zmieniasz `APP_PORT`, zmień też `APP_URL` (np. `APP_URL=http://localhost:8080`), bo z niego powstają adresy zdjęć.

### Baza danych

Aplikacja używa **MySQL 8.4** z kontenera `mysql`, a dane leżą w wolumenie Dockera `sail-mysql`. Przy pierwszym starcie Sail tworzy też osobną bazę `testing` na potrzeby testów. Do konsoli MySQL wchodzi się przez `sail mysql`.

### Poczta – Mailpit

Cała poczta z aplikacji (`MAIL_MAILER=smtp`, `MAIL_HOST=mailpit`, `MAIL_PORT=1025`) trafia do **Mailpit**, a nie do prawdziwych skrzynek. Wiadomości, np. link weryfikacyjny po rejestracji nowego konta czy reset hasła, widać w przeglądarce pod **http://localhost:8025**.

### Cache i Redis

Cache działa na **Redisie** z kontenera `redis` (`REDIS_HOST=redis`, port 6379). Sesje i kolejka zostają w bazie danych:

```dotenv
CACHE_STORE=redis
SESSION_DRIVER=database
QUEUE_CONNECTION=database
```

Redis jest potrzebny, bo cache korzysta z tagów, a sterownik `database` ich nie obsługuje. Po zmianie `CACHE_STORE` w istniejącym `.env` trzeba wyczyścić konfigurację: `sail artisan config:clear`.

**Co jest w cache.** Wszystkie wpisy są zebrane w enumie `App\Enums\CacheKey`: klucz, czas życia i tagi.

| Wpis                                                                           | Czas życia | Tagi                                   |
| ------------------------------------------------------------------------------ | ---------- | -------------------------------------- |
| kursy walut z API NBP (przeliczanie cen w formularzu produktu)                 | 1 h        | –                                      |
| aktywne waluty, waluta domyślna                                                | 24 h       | `currencies`                           |
| kategorie w menu sklepu                                                        | 24 h       | `categories`                           |
| przewoźnicy i metody płatności w checkoucie                                    | 24 h       | `carriers`, `payment-methods`          |
| listy produktów (strona główna, kategoria, wyszukiwarka) i dane karty produktu | 1 h        | `products`, `categories`, `currencies` |

Nigdy nie trafiają do cache stany magazynowe, koszyk ani dane sesji kupującego (wybrana waluta, liczba sztuk w koszyku).

**Unieważnianie.** Każdy wpis ma tagi wszystkich danych, z których powstał. Każda akcja zapisu w panelu czyści tag tego, co zmieniła (`App\Enums\CacheTag`):

- zmiana produktu czyści wszystkie listy produktów i karty produktów,
- zmiana kategorii czyści menu i wszystko z produktami,
- zmiana waluty czyści listę walut i wszystkie ceny.

Czas życia jest tylko zabezpieczeniem na wypadek, gdyby jakaś zmiana ominęła akcje. Seeder po zakończeniu czyści cały cache sklepu. Ręcznie cache czyści `sail artisan cache:clear`.

## Codzienne polecenia

```bash
sail up -d                 # start kontenerów
sail stop                  # zatrzymanie
sail artisan test          # testy (Pest)
sail bin pint              # formatowanie PHP
sail bin phpstan analyse   # analiza statyczna (Larastan)
sail npm run check         # lint i formatowanie frontendu
sail npm run types:check   # sprawdzenie typów TypeScript
```

Testy działają na osobnej bazie MySQL `testing`, więc nie ruszają danych z bazy `laravel`.
