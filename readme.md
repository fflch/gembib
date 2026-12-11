# gembib

## Ambiente de desenvolvimento

No `/etc/hosts` do seu computador adicione (necessário para o senhaunica-faker):

    127.0.0.1 auth.local

Subindo os containers:

    cp .env.example .env
    docker compose up --build

Comandos do laravel dentro do container:

    docker exec gembib composer install
    docker exec gembib php artisan key:generate
    docker exec gembib php artisan migrate

Serviços:

- Sistema: http://127.0.0.1:8000 (login de admin no faker: 111111)
- phpMyAdmin: http://127.0.0.1:8081
- Mailpit (e-mails enviados): http://localhost:8025
- senhaunica-faker: http://auth.local:3141
- Selenium (acompanhar o Dusk, senha `secret`): http://localhost:7900

Acessando os containers:

    docker compose exec gembib bash
    docker compose exec mariadb bash

## Testes

    docker exec gembib php artisan test
    docker exec gembib php artisan dusk

## Imagem de produção

    docker build --no-cache -t gembib .
