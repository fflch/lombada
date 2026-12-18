<?php

/*
 * Os testes nunca podem bootar a aplicação usando o cache de configuração
 * gerado para produção. Um `php artisan optimize` cria bootstrap/cache/config.php,
 * que sobrepõe as variáveis de phpunit.xml e faz a suíte apontar para o banco real.
 */
$configCache = dirname(__DIR__).'/bootstrap/cache/config.php';

if (is_file($configCache)) {
    fwrite(STDERR, PHP_EOL);
    fwrite(STDERR, "ERRO: bootstrap/cache/config.php existe e aponta para produção.\n");
    fwrite(STDERR, "Execute `php artisan optimize:clear` antes de rodar os testes.\n");
    fwrite(STDERR, "Depois de testar, restaure o cache com `php artisan optimize`.\n");
    fwrite(STDERR, PHP_EOL);

    exit(1);
}

require dirname(__DIR__).'/vendor/autoload.php';
