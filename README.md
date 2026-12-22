# Flazer

Корпоративный сайт Flazer: каталог упаковки, услуги, новости и заявки. Проект восстановлен из старого бэкапа и перенесён на **MODX Revolution 3.2.4** с **PHP 8.4**. Языки: `AZ` (корень сайта `/`), `EN` (`/en/`), `RU` (`/ru/`), `TR` (`/tr/`).

## Структура проекта

- `local-site/` — актуальные файлы сайта (document root при развёртывании).
- `database.sql` — актуальная база основной копии (шаблоны, настройки, TV, переводы). Активные сессии не экспортируются.
- `docker-compose.yml` — локальный dev-стенд (MariaDB 11.4, PHP 8.4 + Apache с live-монтированием `local-site/`).
- `assistant/` — независимый голосовой и текстовый AI Sales Manager на Node.js / Bun + **ElevenLabs SDK** (`@elevenlabs/elevenlabs-js`, `ELEVENLABS_API_KEY`); объединяет базу знаний Sales Manager, HTTP-краулинг сайта, ElevenLabs Scribe v2 STT и Streaming TTS с профилем эмоций. Подробности: [assistant/GEMINI.md](assistant/GEMINI.md), [assistant/README.md](assistant/README.md) и [AI_WIDGET_INTEGRATION.md](AI_WIDGET_INTEGRATION.md).
- `deploy/render/`, `render.yaml` — тестовый сайт на Render с виджетом; инструкция: [DEPLOY_RENDER.md](DEPLOY_RENDER.md).
- `deploy/docker/` — конфигурация dev-образа (`Dockerfile.dev`, `entrypoint-dev.sh`) и автономного Linux-пакета приёмки (`Dockerfile`, `compose.yaml`); `tools/prepare-docker.cjs` собирает автономный пакет в `dist/modx3/`.
- `tools/editor3/` — исходники исправлений TinyMCE/Localizator3/MIGX; описание в [audit/EDITOR3.md](audit/EDITOR3.md).
- `audit/` — результаты этапов и документация. Старые миграции в `migrations/` и `tools/` сохранены для истории; **повторно на рабочей базе их не запускать**. `modx-elements/` — исторические экспорты: текущие элементы находятся в `database.sql`.

Поиск работает через `FlazerSearch`, формы — через `FlazerForms`, переводы — через `Localizator3`. Зависимости от `mSearch2` и `AjaxForm` в рабочих сценариях заменены. Обе формы передают выбранный товар и отправляют заявки на `sales@flazer.az`.

---

## Быстрый запуск локально (Docker Compose)

Нужны Docker (Desktop / OrbStack / Colima) с Compose v2 и опционально Node.js (для запуска ассистента без контейнера).

### 0. Скачайте помощника

`assistant/` — отдельный репозиторий, в этом его нет. После клонирования сайта выполните в корне:

```sh
git clone -b dev https://github.com/BZBaXraM/ai-widget.git assistant
```

### 1. Подготовьте ключ ElevenLabs (для AI-ассистента)

Скопируйте шаблон переменных окружения и впишите ваш ключ `ELEVENLABS_API_KEY` (файл `assistant/.env` добавлен в `.gitignore` и не попадает в Git):

```sh
cp assistant/.env.example assistant/.env
```

В `assistant/.env` укажите:

```env
ELEVENLABS_API_KEY=sk_ваш_ключ_elevenlabs
TARGET_SITE_URL=http://127.0.0.1:8084
PUBLIC_SITE_URL=http://127.0.0.1:8084
ASSISTANT_HOST=127.0.0.1
ASSISTANT_PORT=3030
```

> В `assistant/` используются только зависимости из `assistant/package.json` (`@elevenlabs/elevenlabs-js`). Подробная настройка голоса, эмоций и базы знаний — в [assistant/GEMINI.md](assistant/GEMINI.md).

### 2. Запустите весь стенд (сайт + БД + AI-ассистент)

Из корня репозитория:

```sh
docker compose up --build -d
```

После запуска доступны:
- **Сайт:** `http://127.0.0.1:8084/` (`AZ`), `/en/`, `/ru/`, `/tr/`
- **Админка MODX:** `http://127.0.0.1:8084/manager/` (логин `admin`)
- **AI-ассистент:** `http://127.0.0.1:3030/`

Полезные команды:

```sh
# Логи веб-сервера и ассистента
docker compose logs -f web
docker compose logs -f assistant

# Самопроверка сайта (4 языка, формы, перехват 8 писем, поиск, 404, robots, sitemap)
docker compose exec web php /opt/flazer/smoke.php

# Остановка без потери базы и кэша
docker compose stop

# Полный сброс и повторный импорт database.sql
docker compose down -v
```

### Доступ в админку (`/manager/`) на локальном стенде

Пароль пользователя `admin` в репозитории не хранится (в `database.sql` вместо хеша заглушка, войти до смены пароля нельзя). Чтобы задать локальный пароль в контейнере (не меняя `database.sql`):

```sh
docker compose exec web php -r '
require "/var/www/html/config.core.php";
require MODX_CORE_PATH . "model/modx/modx.class.php";
$modx = new modX();
$modx->initialize("mgr");
$u = $modx->getObject(\MODX\Revolution\modUser::class, ["username" => "admin"]);
$u->set("password", "ВАШ_ЛОКАЛЬНЫЙ_ПАРОЛЬ");
$u->save();
echo "Password updated\n";
'
```

---

## AI-ассистент на ElevenLabs (отдельный запуск и краулинг)

Ассистент в `assistant/` написан на Node.js 20+ / Bun с использованием `@elevenlabs/elevenlabs-js`, работает отдельно от PHP-кода сайта и объединяет базу знаний Sales Manager с HTTP-краулингом страниц (`sitemap.xml` + обход внутренних ссылок на 4 языках: `AZ`, `EN`, `RU`, `TR`).

### Запуск напрямую (без Docker для ассистента)

При запущенном сайте на `http://127.0.0.1:8084/`:

```sh
cd assistant
npm install   # или: bun install
# При первом старте автоматически прокраулит сайт и сохранит базу в assistant/data/knowledge.json
npm start     # или: bun run start
```

Или только краулинг вручную:

```sh
node assistant/crawler.mjs http://127.0.0.1:8084
```

### Основные возможности ассистента

- **Веб-интерфейс:** `http://127.0.0.1:3030/` — `Flazer Products` в левом верхнем углу, логотип FLAZER по центру с живым голосовым визуализатором (barge-in `≤ 300 мс`), параллельный текст на 4 языках (`RU`/`AZ`/`EN`/`TR`), распознавание речи (ElevenLabs Scribe v2), эмоциональный Streaming TTS, ссылки на каталог и карточки заявок (`FLZ-...`).
- **API:** `GET /api/status`, `GET /api/config`, `GET /api/voices`, `GET /api/catalog/search`, `POST /api/session`, `POST /api/chat`, `POST /api/transcribe`, `POST /api/tts`, `POST /api/leads`, `GET /api/leads`, `GET /api/pages`, `POST /api/crawl`, `POST /api/agent/sync`.
- **Встраиваемый виджет:** `<script src="http://127.0.0.1:3030/widget.js"></script>` или same-origin PHP-прокси `/assets/apps/js/ai-widget.js` → `/assets/apps/ai-assistant.php` (см. [AI_WIDGET_INTEGRATION.md](AI_WIDGET_INTEGRATION.md)).

---

## Автономная сборка для Linux-приёмки (`dist/modx3/`)

Если нужно собрать изолированный пакет для приёмки (без bind-mount `local-site/`):

```sh
node tools/prepare-docker.cjs
cd dist/modx3
cp docker/.env.example docker/.env
# Укажите разные случайные пароли DB_PASSWORD и DB_ROOT_PASSWORD.
docker compose --env-file docker/.env -f docker/compose.yaml up --build -d
docker compose --env-file docker/.env -f docker/compose.yaml exec web php /opt/flazer/smoke.php
```

Подробности: [deploy/docker/README.md](deploy/docker/README.md).

---

## Что уже проверено

После переноса основной копии прошли 52 HTTP-проверки: четыре языка, обе формы, выбранный товар, поиск, пустая выдача, SEO и HTTP 404. Перед переносом: 482 проверки SEO, 285 поиска, 152 сценария форм, 2456 проверок переводов/данных, 21 проверка изображений. Для редакторов подтверждено сохранение текстов и MIGX на четырёх языках, исправлены гонки инициализации и пустой диалог MIGX.

## Следующие задачи перед публикацией

1. Пройти Linux/Docker-приёмку: проверить менеджер, загрузку PNG, миниатюры, TinyMCE, MIGX и переключения языков.
2. Настроить хостинг, SMTP, согласованный From и DNS почты; проверить доставку на `sales@flazer.az`.
3. Добавить утверждённую политику конфиденциальности на четырёх языках.
4. Развернуть на `https://flazer.az/` без `www`, проверить HTTPS/301/canonical/hreflang/sitemap/404 и открыть индексацию после приёмки.
5. Настроить резервные копии и проверить восстановление.

Подробный список: [audit/PUBLISH.md](audit/PUBLISH.md). Локальные конфигурации, `assistant/.env`, `assistant/data/` и ключи исключены из Git через `.gitignore`.
