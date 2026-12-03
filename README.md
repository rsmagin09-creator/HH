# WorldSkills Event Platform (Laravel 12)

Интерфейс организатора (админка) и REST API для участников.

## Запуск (Open Server Panel)

1. Создать базу MySQL `laravel12` (или поменять `DB_DATABASE` в `.env`).
2. Импортировать дамп: `database/sql/db-dump.sql` (через phpMyAdmin / HeidiSQL / `mysql -u root laravel12 < database/sql/db-dump.sql`).
3. В папке проекта выполнить:
   ```
   php artisan migrate
   ```
   Миграции создадут таблицы `event_ratings`, `session_ratings` и выставят пароли демо-организаторам.
   *Вместо migrate можно выполнить SQL-файл `database/sql/extend.sql` — он делает то же самое.*
4. Открыть сайт (домен Open Server должен указывать на папку `public`) или `php artisan serve` → http://127.0.0.1:8000

Вход в админку:

| Email | Пароль |
|---|---|
| demo1@worldskills.org | demopass1 |
| demo2@worldskills.org | demopass2 |

> **Важно.** Порядок: сначала дамп, потом `migrate`. Если дамп импортировали повторно — пароли организаторов снова пустые: удалите базу целиком, создайте заново и повторите шаги 2–3. `php artisan migrate:fresh` не используйте — он удалит и таблицы из дампа.
>
> В `.env` стоит `SESSION_DRIVER=file`: в дампе уже есть таблица `sessions` (сессии мероприятий), поэтому стандартную таблицу сессий Laravel создавать нельзя — она убрана из миграции `create_users_table`.

## Что где лежит

| Часть задания | Файлы |
|---|---|
| 1.1 БД: оценки | `database/migrations/2026_12_03_000001_create_event_ratings_table.php`, `..._000002_create_session_ratings_table.php` |
| 1.3 Пароли demo1/demo2 | `database/migrations/2026_12_03_000003_set_demo_organizer_passwords.php` |
| Модели | `app/Models/*` (Organizer, Event, Channel, Room, Session, EventTicket, Attendee, Registration, SessionRegistration, EventRating, SessionRating) |
| A1 вход/выход | `app/Http/Controllers/Admin/AuthController.php`, `app/Http/Middleware/NoCache.php` |
| A2 мероприятия | `Admin/EventController.php`, `resources/views/events/*` |
| A3 билеты | `Admin/TicketController.php`, `resources/views/tickets/create.blade.php` |
| A4 сессии | `Admin/SessionController.php`, `resources/views/sessions/*` |
| A5 каналы | `Admin/ChannelController.php` |
| A6 комнаты | `Admin/RoomController.php` |
| A7 диаграмма | `Admin/ReportController.php`, `resources/views/reports/index.blade.php` (Chart.js 2.8 из `diagram_libs`) |
| API B1–B4 | `app/Http/Controllers/Api/*`, `routes/api.php` |
| Маршруты админки | `routes/web.php` |

## Как это работает (для защиты)

### База данных (1.1)
- `event_ratings(id, attendee_id → attendees, event_id → events, rating 1..5, comment, rated_at)`
- `session_ratings(id, attendee_id → attendees, session_id → sessions, rating 1..5, comment, rated_at)`
- Оценка 1–5 ограничена `CHECK (rating BETWEEN 1 AND 5)`, дата/время — `rated_at`.
- `UNIQUE(attendee_id, event_id)` — один участник ставит одну оценку.
- **3НФ**: в таблице только ключ и атрибуты, зависящие от ключа; данные участника/мероприятия не дублируются, а берутся по внешним ключам. Существующие таблицы не изменялись.

### Организаторы и вход (A1)
- В `config/auth.php` провайдер `users` смотрит на модель `Organizer` (таблица `organizers`). Пароль в столбце `password_hash` (bcrypt) — это указано в `Organizer::getAuthPasswordName()`.
- `Auth::attempt()` проверяет email+пароль. Участник не может войти: его нет в таблице `organizers` → «Email or password not correct».
- Выход: `Auth::logout()` + уничтожение сессии. Middleware `NoCache` ставит заголовки `Cache-Control: no-store`, поэтому кнопка «Назад» после выхода не показывает старую страницу — браузер запрашивает её снова и получает редирект на login.

### Мультитенантность / безопасность
- Список мероприятий: `Event::where('organizer_id', Auth::id())`.
- Каждый метод админки, получивший `{event}`, вызывает `authorizeEvent()` (в `app/Http/Controllers/Controller.php`): если событие чужое → **403**.
- Комнату можно выбрать только из своего события (`Rule::in($roomIds)`), канал — только своего события (`Rule::exists(...)->where('event_id', ...)`). Подставить id чужой комнаты/канала в форму не получится.
- Slug уникален **в рамках организатора**: `Rule::unique('events','slug')->where('organizer_id', Auth::id())`.

### Мероприятия (A2)
- Сортировка по `date`, число регистраций — `withCount('registrations')` через связь `events → event_tickets → registrations` (hasManyThrough).
- Валидация slug: `regex:/^[a-z0-9-]+$/`. При ошибке Laravel возвращает на форму с `old()` — введённые данные не теряются.

### Билеты (A3) — «динамические цены»
- Правило хранится в `special_validity` (JSON), как в дампе:
  `{"type":"date","date":"2019-06-01"}` или `{"type":"amount","amount":50}`.
- `EventTicket::description()` — «Available until June 1, 2019» / «50 tickets available» / null.
- `EventTicket::isAvailable()` — для `date`: сейчас ≤ дата; для `amount`: продано (`registrations`) < amount.

### Сессии (A4)
- Проверка занятости комнаты — пересечение интервалов:
  `start < новый_end AND end > новый_start` в той же комнате (при редактировании исключается сама сессия). Сессия, начинающаяся ровно в момент окончания другой, допустима.

### Отчёт «Room capacity» (A7)
- Ось X — сессии, два столбца: участники и вместимость комнаты.
- talk: регистрация не нужна → участники = все регистрации мероприятия; workshop: число записей в `session_registrations`.
- Если участников больше вместимости — столбец красный (`over: true`).

### API (B1–B4)
| Метод | URL | Что делает |
|---|---|---|
| GET | `/api/v1/events` | предстоящие мероприятия (`date >= сегодня`), по дате |
| GET | `/api/v1/organizers/{org}/events/{event}` | всё о мероприятии; 404 «Organizer not found» / «Event not found» |
| POST | `/api/v1/login` | `{"lastname","registration_code"}` → данные + `token = md5(username)` (сохраняется в `attendees.login_token`) |
| POST | `/api/v1/logout?token=` | очищает `login_token`; неверный токен → 401 «Invalid token» |
| POST | `/api/v1/organizers/{org}/events/{event}/registration?token=` | `{"ticket_id":1,"session_ids":[..]}` — проверки: токен, уже зарегистрирован, доступность билета |
| GET | `/api/v1/registrations?token=` | регистрации участника по id ↑ с `session_ids` |

> В дампе все мероприятия 2018–2020 годов, поэтому `/api/v1/events` по заданию («предстоящие») вернёт пустой список. Чтобы увидеть данные — создайте в админке событие с будущей датой или поменяйте дату в БД.

Тестовые участники для входа (из дампа): `Yakovich / 35DGZX`, `Darthe / UP243M`, `Wauchope / B35B6T`.
