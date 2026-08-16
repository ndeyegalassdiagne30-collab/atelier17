<?php
declare(strict_types=1);

use App\Repositories\BookRepository;
use App\Repositories\BookRepositoryInterface;
use Core\Container;
use Core\Database;
use Core\Router;

/**
 * public/index.php
 *
 * UNIQUE point d'entrée de l'application (front-controller).
 * C'est le seul fichier PHP exposé publiquement par le serveur web ;
 * tout le reste (app/, core/, routes/, config/) est hors de portée
 * directe du navigateur — c'est la base de la sécurité de l'archi.
 */

require __DIR__ . '/../bootstrap/autoload.php';

// --- 1. Configuration du conteneur d'injection de dépendances -------------
$container = new Container();

// On dit au container : "quand quelqu'un demande BookRepositoryInterface,
// donne-lui une instance de BookRepository connectée à la BDD".
$container->bind(
    BookRepositoryInterface::class,
    fn (Container $c) => new BookRepository(Database::connect())
);

// --- 2. Chargement des routes ----------------------------------------------
$router = new Router();
require __DIR__ . '/../routes/web.php';

// --- 3. Récupération des infos de la requête HTTP courante -----------------
$method = $_SERVER['REQUEST_METHOD'];

// On isole le chemin de l'URL (sans query string ni sous-dossier du projet).
// REQUEST_URI arrive encodé (« atelier%2017 ») alors que SCRIPT_NAME est
// décodé (« atelier 17 ») : sans rawurldecode(), la comparaison des deux
// échoue dès que le dossier du projet contient un espace ou un accent.
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$path = rawurldecode($path);
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
if ($scriptDir !== '/' && str_starts_with($path, $scriptDir)) {
    $path = substr($path, strlen($scriptDir));
}

// Un appel direct à .../public/index.php doit être traité comme la racine "/"
if ($path === '/index.php') {
    $path = '/';
}

// On tolère le slash final : /books/ doit matcher la route /books
$path = rtrim($path, '/');
$path = $path === '' ? '/' : $path;

// --- 4. Dispatch : le Router trouve le bon Controller et l'exécute ---------
// Un try/catch global évite d'afficher une stack trace brute (qui révèle les
// chemins du serveur) quand la BDD est injoignable ou une route mal câblée.
try {
    $router->dispatch($method, $path, $container);
} catch (\Throwable $e) {
    http_response_code(500);
    echo '<h1>500 - Erreur serveur</h1>';
    echo '<p>' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</p>';
}