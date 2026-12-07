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

- Docker z Docker Compose v2. Na Windowsie: Docker Desktop z WSL 2.
- Na Windowsie projekt musi leżeć w systemie plików WSL (np. `~/www/delta-opti`), a wszystkie polecenia uruchamia się w terminalu WSL. Na Linuksie i macOS wystarczy zwykły terminal.
- Git.
- Wolne porty: 80, 5173, 3306, 6379, 1025 i 8025. Zajęty port można zmienić w `.env` (zob. [Usługi i porty](#usługi-i-porty)).

## Instalacja

Polecenia po kolei, w katalogu, do którego ma trafić projekt:

```bash
git clone https://github.com/mmicewicz/delta-opti.git
cd delta-opti
cp .env.example .env

docker run --rm \
    -u "$(id -u):$(id -g)" \
    -v "$(pwd):/var/www/html" \
    -w /var/www/html \
    laravelsail/php84-composer:latest \
    composer install --ignore-platform-reqs

vendor/bin/sail up -d --wait
vendor/bin/sail artisan key:generate
vendor/bin/sail artisan migrate --seed
vendor/bin/sail artisan storage:link
vendor/bin/sail npm install
vendor/bin/sail npm run build
```

Gotowe: sklep działa pod http://localhost.

Co robią kolejne kroki:

- `cp .env.example .env`: `.env.example` jest już ustawiony pod Saila (MySQL, Redis, Mailpit), nic nie trzeba w nim zmieniać.
- `docker run … composer install`: pobiera katalog `vendor/`, w którym jest dopiero skrypt `vendor/bin/sail`. Sail nie ma obrazu Composera z PHP 8.5, więc ten jednorazowy kontener ma PHP 8.4; zależności tego nie wymagają (najwyższe wymaganie w `composer.lock` to `>=8.4.1`). Sama aplikacja działa na PHP 8.5 z kontenera Sail.
- `vendor/bin/sail up -d --wait`: uruchamia kontenery i czeka, aż MySQL i Redis będą gotowe. Za pierwszym razem buduje obraz aplikacji, co trwa kilka minut.
- `migrate --seed`: tworzy tabele i wypełnia je danymi: waluty i stawki VAT, magazyny (Magazyn Warszawa jest domyślny), przewoźnicy i metody płatności, kategorie i 70 produktów z cenami i stanami, przykładowe koszyki i zamówienia oraz konto administratora. Zdjęcia produktów z seedera to zewnętrzne adresy URL.
- `storage:link`: udostępnia pod `/storage` zdjęcia dodane w panelu.
- `npm install` i `npm run build`: budują frontend.

### Logowanie do panelu

- Sklep: http://localhost
- Logowanie do panelu: http://localhost/admin/login
- Panel po zalogowaniu: http://localhost/admin/dashboard

Login: `test@example.com`, hasło: `password`. Konto z seedera ma już potwierdzony e-mail.

### Praca nad frontendem

`npm run build` buduje frontend raz. Przy zmianach w plikach Vue i TypeScript zamiast tego uruchom serwer Vite, który odświeża stronę na bieżąco:

```bash
vendor/bin/sail npm run dev
```

Bez działającego `npm run dev` zmiany we frontendzie są widoczne dopiero po ponownym `vendor/bin/sail npm run build`.

### Od nowa

Żeby zacząć od pustej bazy z danymi z seederów:

```bash
vendor/bin/sail artisan migrate:fresh --seed
```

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

Aplikacja używa **MySQL 8.4** z kontenera `mysql`, a dane leżą w wolumenie Dockera `sail-mysql`. Przy pierwszym starcie Sail tworzy też osobną bazę `testing` na potrzeby testów. Do konsoli MySQL wchodzi się przez `vendor/bin/sail mysql`.

### Poczta – Mailpit

Cała poczta z aplikacji (`MAIL_MAILER=smtp`, `MAIL_HOST=mailpit`, `MAIL_PORT=1025`) trafia do **Mailpit**, a nie do prawdziwych skrzynek. Wiadomości, np. link weryfikacyjny po rejestracji nowego konta czy reset hasła, widać w przeglądarce pod **http://localhost:8025**.

### Cache i Redis

Cache działa na **Redisie** z kontenera `redis` (`REDIS_HOST=redis`, port 6379). Sesje i kolejka zostają w bazie danych:

```dotenv
CACHE_STORE=redis
SESSION_DRIVER=database
QUEUE_CONNECTION=database
```

Redis jest potrzebny, bo cache korzysta z tagów, a sterownik `database` ich nie obsługuje. Po zmianie `CACHE_STORE` w istniejącym `.env` trzeba wyczyścić konfigurację: `vendor/bin/sail artisan config:clear`.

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

Czas życia jest tylko zabezpieczeniem na wypadek, gdyby jakaś zmiana ominęła akcje. Seeder po zakończeniu czyści cały cache sklepu. Ręcznie cache czyści `vendor/bin/sail artisan cache:clear`.

## Codzienne polecenia

```bash
vendor/bin/sail up -d               # start kontenerów
vendor/bin/sail stop                # zatrzymanie
vendor/bin/sail artisan test        # testy (Pest)
vendor/bin/sail bin pint            # formatowanie PHP
vendor/bin/sail bin phpstan analyse # analiza statyczna (Larastan)
vendor/bin/sail npm run check       # lint i formatowanie frontendu
vendor/bin/sail npm run types:check # sprawdzenie typów TypeScript
```

Testy działają na osobnej bazie MySQL `testing`, więc nie ruszają danych z bazy `laravel`.
