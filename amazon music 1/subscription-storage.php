<?php
declare(strict_types=1);

function subscriptionDatabase(): PDO
{
    $database = userDatabase();
    $database->exec(
        'CREATE TABLE IF NOT EXISTS music_subscriptions (
            user_id INTEGER PRIMARY KEY,
            plan TEXT NOT NULL,
            started_at TEXT NOT NULL,
            expires_at TEXT NOT NULL,
            payment_id TEXT NOT NULL,
            mode TEXT NOT NULL DEFAULT "verified"
        )'
    );

    $columns = $database->query('PRAGMA table_info(music_subscriptions)')->fetchAll(PDO::FETCH_ASSOC);
    if (!in_array('mode', array_column($columns, 'name'), true)) {
        $database->exec('ALTER TABLE music_subscriptions ADD COLUMN mode TEXT NOT NULL DEFAULT "verified"');
    }

    return $database;
}

function currentMusicSubscription(PDO $database, int $userId): ?array
{
    $statement = $database->prepare(
        'SELECT plan, expires_at, mode FROM music_subscriptions
         WHERE user_id = :user_id AND expires_at > CURRENT_TIMESTAMP'
    );
    $statement->execute([':user_id' => $userId]);
    $subscription = $statement->fetch(PDO::FETCH_ASSOC);

    return $subscription ?: null;
}
