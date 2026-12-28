<?php

declare(strict_types=1);

return [
    'routes' => [
        ['name' => 'diagnosis#dashboard', 'url' => '/dashboard', 'verb' => 'GET'],
        ['name' => 'diagnosis#run', 'url' => '/run', 'verb' => 'POST'],
        ['name' => 'diagnosis#export', 'url' => '/export', 'verb' => 'GET'],
    ],
];
