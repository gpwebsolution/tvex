# TVEX, Fase 1
Requisitos: PHP 8.3+, Composer, MySQL 8.

1. `composer create-project laravel/laravel tvex "^13.0"`
2. Copie o conteúdo deste pacote sobre a pasta `tvex` (substitui alguns arquivos padrão).
3. No MySQL: `CREATE DATABASE tvex CHARACTER SET utf8mb4;`
4. No `.env`:
   APP_NAME=TVEX
   APP_LOCALE=pt_BR
   DB_CONNECTION=mysql
   DB_DATABASE=tvex
   DB_USERNAME=...
   DB_PASSWORD=...
   MAIL_MAILER=log   (o link de senha sai em storage/logs)
5. `php artisan migrate --seed`
6. `php artisan serve`
7. Cadastre-se no site e rode `php artisan tvex:admin seu@email.com`
8. Testes: `php artisan test`
