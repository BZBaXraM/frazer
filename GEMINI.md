# Flazer — Обзор и архитектура проекта

Корпоративный сайт **Flazer** (каталог упаковки, услуги, новости, формы заявок). Проект восстановлен из резервной копии и мигрирован с MODX 2 на **MODX Revolution 3.2.4** с **PHP 8.4**.

- **Языки**: `AZ` (корень сайта `/`), `EN` (`/en/`), `RU` (`/ru/`), `TR` (`/tr/`).
- **Стек (Docker-стенд)**: PHP 8.4 (Apache, `php:8.4-apache-bookworm`), MariaDB 11.4, Python 3 (локальный SMTP-перехватчик).
- **Стек (инструменты сборки)**: Node.js (`tools/prepare-docker.cjs`, `tools/build-editor3-fork.cjs`, тесты жизненного цикла редактора).

---

## Структура репозитория

| Путь | Назначение |
| :--- | :--- |
| `local-site/` | Актуальные файлы сайта (document root при развёртывании). Конфиги (`config.core.php`, `core/config/config.inc.php`, `forms.local.php`), кэш и `setup/` исключены из Git. |
| `assistant/` | Голосовой и текстовый AI Sales Manager FLAZER на Node.js / Bun + `@elevenlabs/elevenlabs-js` (`ELEVENLABS_API_KEY`: Scribe v2 STT, Streaming TTS с профилем эмоций, опциональный ConvAI Agent, RAG по сайту и база Sales Manager). Подробная архитектура: `assistant/GEMINI.md`. |
| `database.sql` | Актуальный дамп БД (~2.6 МБ): ресурсы, шаблоны, TV, чанки, настройки, переводы. Без активных сессий. Физические имена таблиц в нижнем регистре с префиксом `gnvzduzv5ost_`. |
| `docker-compose.yml` | Корневой dev-стенд с live-монтированием `local-site/` для локальной разработки на macOS/Linux (`docker compose up -d`). |
| `deploy/docker/` | Конфигурация Docker-стенда: dev (`Dockerfile.dev`, `entrypoint-dev.sh`) и автономная сборка для приёмки (`Dockerfile`, `compose.yaml`, `apache.conf`, `php.ini`, `config.inc.php`, `configure.php`, `entrypoint.sh`, `smoke.php`, `smtp_capture.py`, `.env.example`, `.dockerignore`). |
| `tools/prepare-docker.cjs` | Скрипт сборки автономного Docker-пакета в `dist/modx3/` из `local-site/`, `database.sql` и `deploy/docker/`. |
| `tools/editor3/` | Исходники патчей редактора MODX 3 (`RichtextField.js`, `TvRenderedInput.js`) для TinyMCE/Localizator3/MIGX; собираются через `tools/build-editor3-fork.cjs`, тестируются через `node tools/test-editor3-lifecycle.cjs`. |
| `audit/` | Отчёты приёмки и документация (`PUBLISH.md`, `EDITOR3.md`, HTML-снимки и др.). |
| `migrations/` и `modx-elements/` | Исторические артефакты миграции и старые экспорты элементов. **Повторно на рабочей базе не запускать** — актуальные элементы находятся в `database.sql`. |
| `tools/*.php`, `tools/*.cjs` | Вспомогательные и исторические скрипты миграции/проверок. |

---

## Ключевые компоненты (`local-site/core/components/`)

### Собственные компоненты Flazer
- **`flazersearch`** — кастомный поиск (заменил `mSearch2`). Имеет CLI-перестройку индекса (`bin/rebuild.php`, `index.class.php`), которая автоматически вызывается при первом старте Docker-контейнера.
- **`flazerforms`** — обработка обеих форм заявок с передачей выбранного товара и отправкой на `sales@flazer.az` (заменил `AjaxForm`). В Docker-сборке перехватывается через `core/config/forms.local.php` на локальный SMTP `127.0.0.1:1025`.
- **`flazerseo`** — SEO-логика (`seo.class.php`) и карта редиректов (`redirects.json`).

### Основные сторонние компоненты и патчи
- **`localizator3`** (beta) — мультиязычность. Использует патченую сборку редактора `content.flazer3.r2.js` (исправлены гонки инициализации TinyMCE и ложное удаление строк MIGX; детали в `audit/EDITOR3.md`).
- **`migx`**, **`tinymcerte`**, **`pdotools`**, **`ace`**, **`controlerrorlog`**, **`vuetools`**.
- **`phpthumbon`**, **`mixedimage`**, **`translitor`** — содержат локальные исправления, которые нужно учитывать при будущих обновлениях.
- **Архивные/неиспользуемые**: `msearch2`, `ajaxform`, `localizator`, `formit` (сохранены для совместимости/истории, в рабочих сценариях заменены).

---

## Как работает Docker-стенд

### Локальная разработка (корневой `docker-compose.yml`)
1. `docker compose up --build -d` из корня проекта поднимает `db` (`mariadb:11.4`, автоматически импортирует `database.sql` при пустом volume) и `web` (`deploy/docker/Dockerfile.dev` + `entrypoint-dev.sh`, слушает `127.0.0.1:8084`).
2. Каталог `local-site/` смонтирован напрямую в `/var/www/html` — правки кода видны сразу без пересборки образа.
3. При старте `entrypoint-dev.sh` автоматически создаёт gitignored-конфиги (`config.core.php`, `core/config/config.inc.php`, `core/config/forms.local.php`), запускает SMTP-перехватчик (`127.0.0.1:1025`) и однократный bootstrap (`configure.php`).
4. Кэш MODX (`core-cache`), миниатюры (`thumbnails`), база (`db`) и состояние/письма/логи (`state` → `/var/lib/flazer`) хранятся в отдельных Docker volumes.

### Автономная приёмочная сборка (`dist/modx3/`)
1. `node tools/prepare-docker.cjs` копирует `local-site/` → `dist/modx3/public_html/`, `deploy/docker/` → `dist/modx3/docker/`, `database.sql` → `dist/modx3/database.sql`, генерирует конфиги и тестовый `forms.local.php`.
2. `configure.php` при первом запуске (по флагу `flazer_rc_bootstrapped` в `gnvzduzv5ost_system_settings`):
   - заменяет Windows-пути `C:/Users/ASUS/Documents/ChatGPT/flazer/local-site/` на `/var/www/html/`;
   - обновляет `http_host` в `localizator3_languages` под `http://127.0.0.1:8084`;
   - отключает индексацию (`flazer_seo_indexing_enabled=0`), настраивает локальный SMTP, очищает таблицу сессий, сбрасывает кэш MODX и перестраивает индекс `FlazerSearch`.
3. Самопроверка `docker compose exec web php /opt/flazer/smoke.php` проверяет все 4 языка, обе формы, перехват 8 писем, поиск, 404, `robots.txt` и `sitemap`.

---

## Важные ограничения и задачи перед продакшеном

- **Не запускать повторно** исторические миграции из `migrations/` и `tools/` на актуальной базе.
- **Не переносить на боевой хостинг** `forms.local.php` (перехват почты) и контейнерный `deploy/docker/config.inc.php` без адаптации путей/переменных окружения.
- **Linux/Docker-приёмка** ещё не пройдена на стороне автора (подробный чек-лист в `deploy/docker/README.md` и `audit/PUBLISH.md`): проверить менеджер (`/manager/`), TinyMCE, MIGX, загрузку PNG через `mixedImage`, миниатюры, права записи и закрытие `/core/` и `config.core.php`.
- **Перед публикацией на `https://flazer.az/`**: настроить боевой SMTP и DNS (SPF/DKIM/DMARC) для `sales@flazer.az`, добавить политику конфиденциальности на 4 языках, проверить HTTPS/301/canonical/hreflang/sitemap/404 и только затем включить индексацию.
