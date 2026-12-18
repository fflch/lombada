# Lombada

Sistema da FFLCH-USP em Laravel, seguindo o padrão do
[tutorial Laravel da FFLCH](https://fflch.github.io/tutorial/laravel.html)
(`uspdev/starter-ng`, com `uspdev/laravel-usp-theme` e `uspdev/senhaunica-socialite`).

## Desenvolvimento

No `/etc/hosts` adicione `127.0.0.1 auth.local` (senhaunica-faker).

    cp .env.example .env
    docker compose up --build -d
    docker exec -it lombada composer install
    docker exec -it lombada php artisan key:generate
    docker exec -it lombada php artisan migrate

Serviços:

- Sistema: http://127.0.0.1:8000
- Worker de filas: processa as importações CSV em segundo plano
- phpMyAdmin: http://127.0.0.1:8081
- Senha única fake: http://auth.local:3141
- Mailpit: http://localhost:8025

O serviço `lombada_queue_worker` consome a fila `tombos-imports`. Em outros
ambientes, mantenha um worker ativo com o comando:

    php artisan queue:work database --queue=tombos-imports --sleep=3 --tries=1 --timeout=7200

O tempo de reserva da fila (`DB_QUEUE_RETRY_AFTER`, padrão de 7260 segundos)
deve ser maior que o timeout do job para evitar que uma importação longa seja
executada simultaneamente por mais de um worker.

Para rodar o sistema na porta 8000 com o login fake, ajuste `APP_URL=http://localhost:8000` no `.env`.

## Imagem Docker

A cada tag publicada, o GitHub Actions gera a imagem
`ghcr.io/fflch/lombada:<tag>`:

    git tag 1.0.0
    git push origin 1.0.0
