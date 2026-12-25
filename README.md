# Лабораторная работа №10: Управление секретами в контейнерах

## Цель работы

Изучить способы управления конфиденциальными данными в Docker-контейнерах с использованием Docker Secrets и научиться безопасно передавать учётные данные между сервисами.

## Задание

1. Создать репозиторий `containers10` на основе предыдущей лабораторной работы.
2. Настроить приложение, состоящее из трёх контейнеров:
   - Nginx — веб-сервер;
   - PHP-FPM — обработка PHP-запросов;
   - MariaDB — база данных.
3. Адаптировать приложение для работы с MariaDB через PDO.
4. Настроить передачу учётных данных с помощью Docker Secrets.
5. Проверить работу приложения и выполнить анализ Docker-образа с помощью Docker Scout.

## Структура проекта

```text
containers10/
├── nginx/
│   └── default.conf
├── secrets/
│   ├── root_secret
│   ├── user
│   └── secret
├── site/
│   ├── modules/
│   │   ├── database.php
│   │   └── page.php
│   ├── styles/
|   |   └──style.css
│   ├── templates/
|   |   └──index.tpl
│   ├── config.php
│   └── index.php
├── sql/
│   └── schema.sql
├── docker-compose.yaml
├── Dockerfile
└── README.md
```

## Ход работы

### 1. Подготовка приложения

В качестве основы использовано приложение из лабораторной работы №8.

Для перехода с SQLite на MariaDB был изменён класс `Database`. Теперь подключение осуществляется через PDO с использованием DSN, имени пользователя и пароля:

```php
public function __construct(string $dsn, string $username, string $password)
{
    $this->connection = new PDO($dsn, $username, $password);

    $this->connection->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

    $this->connection->setAttribute(
        PDO::ATTR_DEFAULT_FETCH_MODE,
        PDO::FETCH_ASSOC
    );
}
```

В `index.php` формируется строка подключения:

```php
$dsn = "mysql:host={$config['db']['host']};dbname={$config['db']['database']};charset=utf8";

$db = new Database(
    $dsn,
    $config['db']['username'],
    $config['db']['password']
);
```

### 2. Настройка Dockerfile

Для PHP-контейнера используется образ `php:8.4.27-fpm`.

Устанавливается расширение `pdo_mysql`, необходимое для подключения к MariaDB:

```dockerfile
FROM php:8.4.27-fpm

RUN docker-php-ext-install pdo_mysql

COPY site /var/www/html
```

### 3. Настройка Nginx

В конфигурации Nginx указывается корневая директория приложения и адрес PHP-FPM:

```nginx
server {
    listen 80;
    server_name _;

    root /var/www/html;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$args;
    }

    location ~ \.php$ {
        fastcgi_pass backend:9000;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }
}
```

### 4. Настройка базы данных

Для MariaDB создан файл `sql/schema.sql`, содержащий структуру таблицы `page` и начальные записи:

```sql
CREATE TABLE page (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title TEXT,
    content TEXT
);

INSERT INTO page (title, content) VALUES
('Page 1', 'Content 1'),
('Page 2', 'Content 2'),
('Page 3', 'Content 3');
```

Файл подключается к контейнеру MariaDB через `/docker-entrypoint-initdb.d/`.

### 5. Настройка Docker Compose

В `compose.yaml` определены три сервиса:

- `frontend` — Nginx;
- `backend` — PHP-FPM;
- `database` — MariaDB.

Для взаимодействия используются две сети: `frontend` и `backend`. Сервис PHP-FPM подключён к обеим сетям, а MariaDB — только к `backend`.

Для хранения данных MariaDB используется именованный Docker volume `db_data`.

### 6. Первоначальная проверка приложения

Перед использованием Docker Secrets приложение проверяется с обычными переменными окружения.

В конфигурации PHP задаются параметры подключения:

```php
$config['db']['host'] = getenv('MYSQL_HOST');
$config['db']['database'] = getenv('MYSQL_DATABASE');
$config['db']['username'] = getenv('MYSQL_USER');
$config['db']['password'] = getenv('MYSQL_PASSWORD');
```

После настройки сервисы запускаются командой:

```bash
docker compose up -d --build
```

Проверить состояние контейнеров можно командой:

```bash
docker compose ps
```

### 7. Создание Docker Secrets

Для хранения конфиденциальных данных создаётся директория `secrets` с тремя файлами:

- `root_secret` — пароль пользователя root MariaDB;
- `user` — имя пользователя базы данных;
- `secret` — пароль пользователя базы данных.

Docker Compose получает содержимое этих файлов и предоставляет его контейнерам через каталог `/run/secrets/`.

Объявление секретов в `compose.yaml`:

```yaml
secrets:
  root_secret:
    file: ./secrets/root_secret
  user:
    file: ./secrets/user
  secret:
    file: ./secrets/secret
```

Сервис MariaDB использует переменные с суффиксом `_FILE`:

```yaml
environment:
  MYSQL_ROOT_PASSWORD_FILE: /run/secrets/root_secret
  MYSQL_DATABASE: my_database
  MYSQL_USER_FILE: /run/secrets/user
  MYSQL_PASSWORD_FILE: /run/secrets/secret
```

Сервис PHP-FPM также получает доступ к секретам `user` и `secret`.

### 8. Изменение конфигурации PHP

Вместо получения пароля из переменной окружения приложение читает его непосредственно из файлов секретов:

```php
$config['db']['host'] = getenv('MYSQL_HOST');
$config['db']['database'] = getenv('MYSQL_DATABASE');
$config['db']['username'] = trim(
    file_get_contents('/run/secrets/user')
);
$config['db']['password'] = trim(
    file_get_contents('/run/secrets/secret')
);
```

Таким образом, пароль не требуется передавать PHP-приложению через обычную переменную окружения.

### 9. Проверка работы приложения

После настройки Docker Secrets контейнеры запускаются:

```bash
docker compose up -d --build
```

Проверяется состояние сервисов:

```bash
docker compose ps
```

Для проверки подключения к базе данных используется PDO.

Также проверяется доступность страниц приложения:

- `http://localhost/?page=1`
- `http://localhost/?page=2`
- `http://localhost/?page=3`

Если страницы отображаются с соответствующими данными, подключение приложения к MariaDB работает корректно.

### 10. Анализ Docker-образа с помощью Docker Scout

Для анализа образа PHP используется команда:

```bash
docker scout quickview containers10-backend
```

Docker Scout позволяет получить информацию о составе образа, его уязвимостях и возможных проблемах безопасности.

Для использования Docker Scout может потребоваться авторизация:

```bash
docker login
```

## Контрольные вопросы

### 1. Почему плохо передавать секреты во время сборки образа?

Передача паролей и других конфиденциальных данных во время сборки Docker-образа небезопасна, поскольку они могут сохраниться в слоях образа, истории сборки или метаданных.

В результате любой пользователь, имеющий доступ к образу, потенциально может получить доступ к этим данным.

Поэтому секреты не следует помещать непосредственно в Dockerfile или передавать через обычные аргументы сборки.

### 2. Как безопасно управлять секретами в контейнерах?

Для управления секретами следует использовать специализированные механизмы, например Docker Secrets.

Секреты предоставляются только тем сервисам, которым они необходимы, и доступны внутри контейнеров в виде файлов в `/run/secrets/`.

Также важно ограничивать доступ к файлам секретов, не публиковать их в общедоступных репозиториях и регулярно обновлять учётные данные.

### 3. Как использовать Docker Secrets?

Сначала создаются файлы с конфиденциальными данными. Затем они объявляются в секции `secrets` файла Docker Compose.

Необходимым сервисам предоставляется доступ к секретам через соответствующую секцию `secrets`.

Внутри контейнера содержимое секрета можно получить, прочитав соответствующий файл из `/run/secrets/`.

В данной работе Docker Secrets используются для передачи пароля root, имени пользователя и пароля MariaDB.

Важно учитывать, что локальные file-based secrets в Docker Compose не обеспечивают такое же шифрование при хранении, как secrets в Docker Swarm. Поэтому защита исходных файлов и ограничение доступа к ним остаются ответственностью пользователя.

## Вывод

В ходе лабораторной работы было создано многоконтейнерное приложение на основе Nginx, PHP-FPM и MariaDB.

Приложение было адаптировано для работы с MariaDB посредством PDO. Для передачи конфиденциальных данных использован механизм Docker Secrets, позволяющий предоставлять сервисам доступ к необходимым учётным данным через файлы внутри контейнеров.

В результате были изучены основные принципы управления секретами, настройки взаимодействия контейнеров и повышения безопасности Docker-приложений.