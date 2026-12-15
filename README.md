# wordskilss

Платформа WorldSkills на Laravel 12. Для запуска нужны PHP 8.2 или новее с PDO SQLite и Composer.

## Новая установка в PowerShell

```powershell
Copy-Item .env.example .env
composer install
php artisan key:generate
New-Item database/database.sqlite -ItemType File
php artisan migrate
php artisan serve
```

Откройте http://127.0.0.1:8000/login. Для OSPanel используйте имя папки wordskills и перезапустите панель после добавления проекта. Корневая папка сайта должна указывать на public.

Войти можно как demo1@worldskills.org с паролем demopass1 или demo2@worldskills.org с паролем demopass2.

Миграция загружает SQLite-версию исходного дампа из database/worldskills.sql. Все исходные мероприятия прошли. Создайте мероприятие с будущей датой для проверки списка GET /api/v1/events.

## API участника

Отправляйте JSON с заголовком Accept application/json. Все пути ниже начинаются с /api/v1.

- POST /login принимает lastname и registration_code. Пример из дампа — Yakovich и 35DGZX.
- GET /organizers/demo1/events/wsc-2019 возвращает историческое расписание и билеты.
- POST /organizers/{organizer}/events/{event}/registration принимает ticket_id и необязательный массив session_ids.
- GET /registrations возвращает регистрации участника.
- POST /organizers/{organizer}/events/{event}/rating принимает rating от 1 до 5 и необязательный comment. Для сессии добавьте /sessions/{id}/rating к пути мероприятия.
- POST /logout завершает сеанс.

Для регистраций, оценок и выхода добавьте ?token= со значением из ответа на вход. По условиям задания токен равен MD5 имени пользователя. Он предсказуем, поэтому приложение предназначено только для локальной демонстрации.

Дамп не содержит отметок о посещении. Для докладов учитываются все регистрации мероприятия, для воркшопов — отдельные записи. Оценка мероприятия доступна с даты проведения, оценка сессии — после окончания.

Запустите `php vendor/bin/pest` для проверки на отдельной базе в памяти.
