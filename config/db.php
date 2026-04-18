<?php

return [
    'class' => 'yii\db\Connection',
    'dsn' => 'mongodb://' . ($_ENV['MONGO_HOST'] ?? 'localhost') . ':' . ($_ENV['MONGO_PORT'] ?? '27017') . '/stock',
    'username' => '',
    'password' => '',
    'charset' => 'utf8',
];