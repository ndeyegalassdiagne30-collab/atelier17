<?php
declare(strict_types=1);

namespace Core;

class Database
{
    private static ?\PDO $pdo = null;

    public static function connect(): \PDO
    {
        if (self::$pdo === null) {
            $config = require dirname(__DIR__) . '/config/database.php';

            try {
                self::$pdo = new \PDO(
                    "mysql:host={$config['host']};dbname={$config['dbname']};charset={$config['charset']}",
                    $config['user'],
                    $config['password'],
                    [
                        \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
                        \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
                    ]
                );
            } catch (\PDOException $e) {
                // On remplace la PDOException brute (qui expose l'identifiant
                // de connexion) par un message actionnable pour l'étudiant.
                throw new \RuntimeException(
                    "Connexion à la base « {$config['dbname']} » impossible. "
                    . "Vérifiez que MySQL est démarré, que le fichier .env est correct, "
                    . "et que database/schema.sql a bien été exécuté.",
                    0,
                    $e
                );
            }
        }
        return self::$pdo;
    }
}
