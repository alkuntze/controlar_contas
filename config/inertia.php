<?php

return [

    /*
    | Sem SSR: o sistema é usado logado, não precisa de pré-renderização para SEO.
    */

    'ssr' => [
        'enabled' => false,
        'url' => 'http://127.0.0.1:13714',
    ],

    /*
    | Nos testes, assertInertia confere se a página existe em resources/js/pages.
    */

    'testing' => [
        'ensure_pages_exist' => true,
        'page_paths' => [
            resource_path('js/pages'),
        ],
        'page_extensions' => ['tsx', 'ts'],
    ],

];
