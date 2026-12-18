<?php

/**
 * Configuração do tema laravel-usp-theme para o Sistema de Etiquetas — FFLCH/USP
 *
 * O Gate 'admin' é definido no AppServiceProvider e retorna true quando o usuário
 * tem a role Spatie 'admin' (= isAdmin()). Use 'can' => 'admin' nos itens de menu
 * restritos a administradores (Tombos BFF e Usuários); o tema os oculta para quem
 * não é admin. O acesso às rotas continua protegido pelo middleware 'admin'
 * (EnsureUserIsAdmin) em routes/web.php.
 */
$menu = [
    [
        'text' => '<i class="fas fa-tachometer-alt"></i> Dashboard',
        'url' => 'dashboard',
    ],
    [
        'text' => '<i class="fas fa-tags"></i> Classificações',
        'submenu' => [
            [
                'text' => '<i class="fas fa-plus-circle"></i> Cadastrar Códigos',
                'url' => 'classifications/create',
            ],
            [
                'text' => '<i class="fas fa-list"></i> Listar Classificações',
                'url' => 'classifications',
            ],
        ],
    ],
    [
        'text' => '<i class="fas fa-barcode"></i> Coleta',
        'submenu' => [
            [
                'text' => '<i class="fas fa-plus-circle"></i> Registrar Códigos de Barras',
                'url' => 'collected-barcodes/create',
            ],
            [
                'text' => '<i class="fas fa-list"></i> Listar Coletados',
                'url' => 'collected-barcodes',
            ],
        ],
    ],
    [
        'text' => '<i class="fas fa-file-pdf"></i> Gerar Etiquetas',
        'url' => 'pdf',
    ],
    [
        'text' => '<i class="fas fa-database"></i> Tombos BFF',
        'url' => 'tombos-bff',
        'can' => 'admin',
    ],
    [
        'text' => '<i class="fas fa-users-cog"></i> Usuários',
        'url' => 'users',
        'can' => 'admin',
    ],
];

$right_menu = [
    [
        'key' => 'senhaunica-socialite',
    ],
];

return [
    // Título padrão exibido na barra do navegador
    'title' => config('app.name', 'Sistema de Etiquetas'),

    // Skin FFLCH (definido via USP_THEME_SKIN no .env)
    'skin' => env('USP_THEME_SKIN', 'fflch'),

    // Chave de sessão do tema
    'session_key' => 'laravel-usp-theme',

    // URL base da aplicação
    'app_url' => config('app.url'),

    // Login / Logout
    'logout_method' => 'POST',
    'logout_url' => 'logout',
    'login_url' => 'login',

    // Menus
    'menu' => $menu,
    'right_menu' => $right_menu,

    // Mensagens flash
    'mensagensFlash' => false,

    // Layout container
    'container' => 'container-fluid',
];
