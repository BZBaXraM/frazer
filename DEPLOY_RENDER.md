# Тестовый сайт Flazer на Render

Копия сайта (MODX 3 + MariaDB) для проверки AI-виджета до установки на рабочий сайт (flazer.az, GoDaddy). Рабочий сайт при этом не меняется.

| Ресурс | Что это |
|---|---|
| `flazer-site` | Веб-сервис (Docker): сайт и `/manager/` |
| `flazer-site-db` | Приватный сервис (Docker): MariaDB 11.4, из интернета недоступен |
| диск `flazer-site-db-data`, 1 ГБ | Данные базы |
| https://ai.bahram.site | Помощник. Уже работает, разворачивается из репозитория `BZBaXraM/ai-widget` |

Платные: два сервиса и диск (наименьшие тарифы, цены — https://render.com/pricing). Управляемой MySQL на Render нет, а бесплатные сервисы не поддерживают диск.

## 1. Создать Blueprint

1. Код должен быть в https://github.com/BZBaXraM/frazer, ветка `master`, проверки во вкладке **Actions** — зелёные.
2. https://dashboard.render.com → **New → Blueprint** → репозиторий `frazer`, ветка `master`.
3. **Apply**. Вводить ничего не нужно: пароли Render создаёт сам.
4. При первом запуске база импортирует `database.sql`, сайт ждёт её до 10 минут. В логах `flazer-site` должно появиться `Database is ready.`, затем `Stage ready: 1 template(s), widget https://ai.bahram.site/widget.js.`
5. Адрес сайта — вверху страницы сервиса `flazer-site` (`https://….onrender.com`).

## 2. Вход в админку

`https://<адрес>/manager/`, логин `admin`, пароль — `MODX_ADMIN_PASSWORD` в **flazer-site → Environment**. Пароль применяется при каждом запуске: чтобы сменить его, измените переменную (не короче 16 символов), а не профиль в MODX.

## 3. Проверка

В **flazer-site → Shell** (52 проверки: языки, формы, поиск, 404, sitemap):

```sh
php -d display_errors=1 /opt/flazer/smoke.php http://127.0.0.1:$PORT
```

В браузере, на компьютере и телефоне:

- `/`, `/ru/`, `/en/`, `/tr/` — чат открывается на языке страницы;
- вопрос о продукции; «откройте контакты» — страница открывается **на тестовом домене**, диалог продолжается;
- голос (браузер попросит доступ к микрофону);
- меню, поиск и формы сайта работают вместе с виджетом.

Важно:

- **Формы сайта писем не отправляют**: письма остаются в контейнере (`/var/lib/flazer/mail`) и пропадают при перезапуске.
- **Заявки из чата настоящие**: они попадают в общий ai.bahram.site. Помечайте их словом «тест».
- Помощник отвечает по содержанию flazer.az, а не тестовой копии. Если страницы там и здесь отличаются, ссылка из чата может дать 404.
- Обычные ссылки в тексте ответа открывают flazer.az в новой вкладке. На тестовом домене остаётся только команда «открыть страницу».
- Поисковикам стенд закрыт (`robots.txt`, `X-Robots-Tag`), но открыть его может любой, у кого есть ссылка.

## 4. Обновления (CI/CD)

`git push origin master` → GitHub Actions проверяет синтаксис PHP, собирает оба образа, поднимает сайт с базой и запускает `smoke.php` → Render деплоит. Если проверка упала, на сервере остаётся прежняя версия.

То же самое локально:

```sh
docker compose -f deploy/render/compose.yaml up --build -d --wait
docker compose -f deploy/render/compose.yaml exec web php -d display_errors=1 /opt/flazer/smoke.php http://127.0.0.1:10000
docker compose -f deploy/render/compose.yaml down -v
```

Правки через `/manager/` хранятся в базе и переживают деплой. Файлы, загруженные через админку, — нет: добавляйте их в репозиторий.

## 5. Сбросить базу к `database.sql`

Новый `database.sql` сам не импортируется: импорт идёт только на пустой диск. Все правки из админки будут потеряны.

1. **flazer-site-db → Shell**: `rm -rf /data/mysql`
2. **flazer-site-db → Manual Deploy → Restart service**, дождитесь в логах `ready for connections`.
3. **flazer-site → Manual Deploy → Restart service**.

## 6. Настройки

| Переменная `flazer-site` | Назначение |
|---|---|
| `AI_WIDGET_URL` | Адрес `widget.js`. Пустое значение — сайт без виджета |
| `AI_WIDGET_SITE_ORIGIN` | Чьи ссылки открывать на тестовом домене |
| `SITE_ORIGIN` | Только для своего домена, например `https://test.bahram.site`. Домен сначала добавьте в **Settings → Custom Domains**. Адрес onrender.com будет перенаправлять на него |

## 7. Если что-то пошло не так

- **Деплой не начался** — смотрите вкладку **Actions** в GitHub.
- **`Waiting for database` дольше 10 минут** — смотрите логи `flazer-site-db`. Если первый импорт прервался, сбросьте базу (раздел 5).
- **`Access denied for user`** — `MARIADB_PASSWORD` изменили после создания базы. Верните прежнее значение или сбросьте базу.
- **Бесконечные перенаправления** — `SITE_ORIGIN` не совпадает с адресом в браузере.
- **Нет кнопки чата** — проверьте https://ai.bahram.site/widget.js и строку `Stage ready` в логах.
- **«Открыть страницу» не срабатывает** — на ai.bahram.site старая версия `widget.js`, без `data-site-origin`.

## 8. Перенос на GoDaddy

Файлы этого репозитория на GoDaddy копировать не нужно. В шаблон flazer.az перед `</body>` вставляется одна строка, сначала в скрытом режиме (видно только по ссылке `?ai=1`):

```html
<script src="https://ai.bahram.site/widget.js" data-preview="ai" defer></script>
```

`data-site-origin` там не нужен. Порядок, проверка и отключение — в `CONNECT_LIVE_SITE.md` репозитория `ai-widget`.

После проверки удалите оба сервиса и диск в Render, чтобы за них не платить.
