# Подключение голосового AI-ассистента Flazer на основной PHP-сайт (виджет)

Голосовой и текстовый **AI Sales Manager Flazer** (папка [assistant/](file:///Users/baxram/template-project/flazer/assistant)) полностью интегрирован в основной PHP/MODX-сайт как плавающий Shadow DOM виджет **Flazer Products** с логотипом FLAZER по центру, живым голосовым диалогом (ElevenLabs ConvAI + barge-in), распознаванием речи **Scribe v2**, эмоциональной озвучкой **ElevenLabs Streaming TTS (`eleven_v4_turbo`, `Vagif`, `0.95×`)** на 4 языках (`AZ / RU / EN / TR`) и оформлением карточек заявок `FLZ-...`.

---

## 1. Как устроен виджет (архитектура)

Используется безопасная **same-origin схема через PHP-прокси** (по аналогии с `assets/apps/forms-action.php`):

```text
Браузер посетителя (https://flazer.az/... или http://127.0.0.1:8084/...)
   │  загружает /assets/apps/js/ai-widget.js (Shadow DOM: Flazer Products + лого FLAZER + Voice Orb + чат)
   │  вызывает /assets/apps/ai-assistant.php (?action=status|config|session|tts|transcribe|catalog|leads|chat)
   ▼
PHP-прокси (local-site/assets/apps/ai-assistant.php)
   │  проверяет same-origin, валидирует запросы, НЕ открывает админские эндпоинты
   ▼
Сервис ассистента (assistant/server.mjs, Bun / Node.js 20+, порт 3030)
   ├── ElevenLabs ConvAI Agent (signed WebSocket URL, barge-in <= 300 мс, словарь произношения, KB)
   ├── ElevenLabs Scribe v2 STT + Streaming TTS (eleven_v4_turbo, голос Vagif, скорость 0.95×)
   ├── База знаний AI Sales Manager + BM25/FEFCO RAG по data/knowledge.json
   └── Хранилище карточек заявок FLZ-YYYYMMDD-XXXX (data/leads.json)
```

### Ключевые особенности интеграции
- **Без CORS и Mixed Content:** все HTTP-запросы виджета идут на домен сайта (`/assets/apps/ai-assistant.php`), а живой голосовой поток подключается к ElevenLabs по одноразовому `signedUrl` (ключ `ELEVENLABS_API_KEY` никогда не попадает в браузер).
- **Безопасность:** админские маршруты (`POST /api/crawl`, `GET /api/pages`, `POST /api/agent/sync`, `GET /api/leads`) **заблокированы** на уровне PHP-прокси.
- **Изоляция стилей:** виджет живёт в Shadow DOM и не конфликтует с CSS/JS основного сайта (Bootstrap, Fancybox, Slick, `style.css`).
- **4 языка из коробки (`AZ`, `RU`, `EN`, `TR`):** автоматическое определение языка текущей страницы (`<html lang="...">`), ручное переключение языка и регулятор скорости речи (`0.85×–1.05×`), сохранение истории в `sessionStorage`.
- **Нет влияния на MODX-админку и SEO:** `scripts.js` не подключается в `/manager/`, а `/assets/apps/ai-assistant.php` закрыт в `robots.txt` и отдаёт `X-Robots-Tag: noindex, nofollow`.

---

## 2. Файлы интеграции в проекте

| Файл | Назначение |
| :--- | :--- |
| [local-site/assets/apps/ai-assistant.php](file:///Users/baxram/template-project/flazer/local-site/assets/apps/ai-assistant.php) | Same-origin PHP-прокси (`status`, `config`, `catalog`, `session`, `tts`, `transcribe`, `leads`, `chat`). |
| [local-site/assets/apps/js/ai-widget.js](file:///Users/baxram/template-project/flazer/local-site/assets/apps/js/ai-widget.js) | Клиентский Shadow DOM виджет **Flazer Products** с логотипом FLAZER по центру, живым Voice Orb (ConvAI WebSocket + barge-in), озвучкой `POST ?action=tts`, Scribe v2 STT, карточками заявок и 4 языками. |
| [local-site/assets/apps/js/scripts.js](file:///Users/baxram/template-project/flazer/local-site/assets/apps/js/scripts.js) | Автоматически подгружает `/assets/apps/js/ai-widget.js?v=20261221` на всех публичных страницах сайта. |
| [local-site/core/components/flazerseo/seo.class.php](file:///Users/baxram/template-project/flazer/local-site/core/components/flazerseo/seo.class.php) | Добавляет `Disallow: /assets/apps/ai-assistant.php` в `robots.txt`. |
| [docker-compose.yml](file:///Users/baxram/template-project/flazer/docker-compose.yml) | Поднимает весь локальный стенд одной командой: `db` + `web` (`8084`) + `assistant` (`3030`) с `ASSISTANT_UPSTREAM_URL=http://assistant:3030`. |
| [assistant/integrations/php/](file:///Users/baxram/template-project/flazer/assistant/integrations/php/ai-assistant.php) | Актуальные копии `ai-assistant.php` и `ai-widget.js` для автономного переноса. |

---

## 3. Быстрый запуск локально (весь сайт + голосовой AI)

1. Проверьте, что в [assistant/.env](file:///Users/baxram/template-project/flazer/assistant/.env) указан ваш `ELEVENLABS_API_KEY`:
   ```env
   ELEVENLABS_API_KEY=sk_ваш_ключ_elevenlabs
   TARGET_SITE_URL=http://127.0.0.1:8084
   PUBLIC_SITE_URL=http://127.0.0.1:8084
   ```
2. (Один раз при первом запуске или смене промпта/базы) синхронизируйте агента ElevenLabs:
   ```bash
   cd assistant
   npm install        # или: bun install
   npm run sync-agent # или: bun run sync-agent
   cd ..
   ```
3. Запустите **весь стенд** (БД + PHP-сайт + AI-ассистент) из корня репозитория:
   ```bash
   docker compose up -d --build
   ```
4. Откройте сайт в браузере:
   - `http://127.0.0.1:8084/` (`AZ`)
   - `http://127.0.0.1:8084/ru/` (`RU`)
   - `http://127.0.0.1:8084/en/` (`EN`)
   - `http://127.0.0.1:8084/tr/` (`TR`)
   - Автономная админ-панель ассистента (с выбором голосов, просмотром базы и заявок): `http://127.0.0.1:3030/`
5. Проверка прокси из терминала:
   ```bash
   curl -s http://127.0.0.1:8084/assets/apps/ai-assistant.php?action=status
   # Ожидаемый ответ: {"ok":true,"ready":true,"crawling":false,"voiceReady":true,"provider":"elevenlabs","headerBrand":"Flazer Products"}
   ```

> **Запуск без Docker для `assistant/`:** если сайт запущен в Docker (`web`), а `assistant/` вы хотите запускать напрямую на Mac (`cd assistant && bun run start`), создайте `local-site/core/config/assistant.local.php` (в `.gitignore`):
> ```php
> <?php
> return ['url' => 'http://host.docker.internal:3030', 'timeout' => 45];
> ```

---

## 4. Перенос на боевой сайт (`https://flazer.az/`)

### Требования продакшена
- **HTTPS обязателен** — браузеры разрешают доступ к микрофону (`getUserMedia`) только на `https://` доменах (и на `localhost`/`127.0.0.1`).
- Установлен **Bun** (или **Node.js 20+**) на сервере для сервиса `assistant/`.
- В PHP должно быть включено расширение `php-curl`, а также `post_max_size >= 16M` (для голосовых записей).

### Вариант A (Рекомендуемый): через встроенный same-origin PHP-прокси

1. **Файлы PHP-сайта (`public_html/`):** убедитесь, что выгружены актуальные:
   - `assets/apps/ai-assistant.php`
   - `assets/apps/js/ai-widget.js`
   - `assets/apps/js/scripts.js` (подгружает виджет автоматически)
   - `assets/apps/img/logo.svg` (логотип FLAZER в центре виджета)
   - `core/components/flazerseo/seo.class.php`
2. **Сервис `assistant/` на сервере** (например, `/opt/flazer-assistant/`):
   ```bash
   cd /opt/flazer-assistant
   npm install        # или: bun install
   ```
   Создайте `/opt/flazer-assistant/.env`:
   ```env
   ELEVENLABS_API_KEY=sk_ваш_боевой_ключ
   ELEVENLABS_VOICE_ID=8A0lsaAyqqdOEdqG2HVj
   ELEVENLABS_TTS_MODEL=eleven_v4_turbo
   ELEVENLABS_SPEED=0.95
   TARGET_SITE_URL=https://flazer.az
   PUBLIC_SITE_URL=https://flazer.az
   ASSISTANT_HOST=127.0.0.1
   ASSISTANT_PORT=3030
   ADMIN_TOKEN=случайный_длинный_секрет
   TRUST_PROXY=true
   ```
3. **Индексация боевого сайта и синхронизация агента ElevenLabs:**
   ```bash
   npm run crawl      # или: bun run crawl
   npm run sync-agent # или: bun run sync-agent
   ```
4. **Автозапуск через `systemd`** (`/etc/systemd/system/flazer-assistant.service`):
   ```ini
   [Unit]
   Description=Flazer AI Voice Sales Manager
   After=network.target

   [Service]
   Type=simple
   WorkingDirectory=/opt/flazer-assistant
   ExecStart=/usr/bin/node /opt/flazer-assistant/server.mjs
   # При использовании Bun замените на: ExecStart=/usr/local/bin/bun run server.mjs
   Restart=always
   RestartSec=3
   Environment=NODE_ENV=production

   [Install]
   WantedBy=multi-user.target
   ```
   Включите сервис:
   ```bash
   sudo systemctl daemon-reload
   sudo systemctl enable --now flazer-assistant
   sudo systemctl status flazer-assistant
   ```
5. **Если `assistant/` работает на отдельном адресе/порту**, укажите его в `core/config/assistant.local.php`:
   ```php
   <?php
   return [
       'url' => 'http://127.0.0.1:3030',
       'timeout' => 45,
   ];
   ```
6. **Ночное обновление базы знаний (cron):**
   ```cron
   30 3 * * * curl -s -X POST -H "Authorization: Bearer ВАШ_ADMIN_TOKEN" http://127.0.0.1:3030/api/crawl > /dev/null 2>&1
   ```

### Вариант B: Автономный iframe-виджет с поддомена (`https://ai.flazer.az`)

Если основной хостинг — shared PHP без возможности запустить Bun/Node.js, поднимите `assistant/` на отдельном VPS за Nginx ([assistant/integrations/nginx.conf.example](file:///Users/baxram/template-project/flazer/assistant/integrations/nginx.conf.example)) и подключите одной строкой в шаблоне MODX перед `</body>`:

```html
<script>window.FLAZER_AI_DISABLED = true;</script>
<script src="https://ai.flazer.az/widget.js" defer></script>
```

---

## 5. Гибкая настройка и отключение на отдельных страницах

```html
<script>
  window.FLAZER_AI_CONFIG = {
    apiUrl: "/assets/apps/ai-assistant.php",
    logoUrl: "/assets/apps/img/logo.svg",
    lang: "az", // по умолчанию берётся из <html lang="...">
    position: "right",
  };
</script>
```

Отключить виджет на конкретной странице:

```html
<script>window.FLAZER_AI_DISABLED = true;</script>
```

---

## 6. Диагностика неполадок

| Симптом | Причина и решение |
| :--- | :--- |
| Виджет отвечает «Сервис временно недоступен» | Проверьте `curl http://127.0.0.1:3030/api/status` и `docker compose logs -f assistant`. В Docker убедитесь, что у `web` задан `ASSISTANT_UPSTREAM_URL=http://assistant:3030`. |
| `{"ok":true,"ready":false}` в `?action=status` | Не указан `ELEVENLABS_API_KEY` в `assistant/.env` или пуст `data/knowledge.json` — запустите `bun run crawl`. |
| Микрофон не включается на боевом сайте | Сайт открыт по `http://`. Включите HTTPS (`https://flazer.az/`). |
| На сайте виден старый виджет | Сделайте жёсткое обновление страницы (`Cmd+Shift+R` / `Ctrl+F5`) — в `scripts.js` уже обновлена версия `?v=20261221`. |
| Ссылки в ответах ведут на `127.0.0.1:8084` | Обновите `PUBLIC_SITE_URL=https://flazer.az` в `assistant/.env`, выполните `bun run crawl` и `bun run sync-agent`. |
