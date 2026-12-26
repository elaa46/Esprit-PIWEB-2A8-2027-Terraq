<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Routeur minimal : associe (méthode, chemin) à un contrôleur et applique, dans l'ordre,
 * CSRF/origine → authentification → changement de mot de passe obligatoire → autorisation (permission).
 */
final class RouterBlog
{
    private array $routes = [];

    public function add(string $method, string $path, callable $handler, array $options = []): void
    {
        $regex = '~^' . preg_replace('~\{(\w+)\}~', '(?P<$1>\d+)', $path) . '$~D';
        $this->routes[] = [$method, $regex, $handler, $options + [
            'auth' => true, 'permission' => null, 'allowReset' => false, 'limit' => 8192,
        ]];
    }

    public function dispatch(string $method, string $path): void
    {
        $allowed = [];
        foreach ($this->routes as [$verb, $regex, $handler, $options]) {
            if (!preg_match($regex, $path, $match)) continue;
            if ($verb !== $method) { $allowed[] = $verb; continue; }

            $params = array_filter($match, 'is_string', ARRAY_FILTER_USE_KEY);
            $data = [];
            if ($method !== 'GET') $data = readBody((int)$options['limit']); // Origin + Content-Type + CSRF
            $user = Authz::decorate(currentUser());

            if ($options['auth'] && $user === null) send(401, ['error' => 'Connectez-vous pour continuer.']);
            if ($user !== null && $options['auth'] && $user['must_change_password'] && !$options['allowReset']) {
                send(403, ['error' => 'Vous devez d’abord changer votre mot de passe (rubrique Mon profil).', 'code' => 'password_change_required']);
            }
            if ($options['permission'] !== null && !Authz::can($user, $options['permission'])) {
                Audit::log('access_denied', $method . ' ' . $path . ' (' . $options['permission'] . ')', $user['id'] ?? null, (string)($user['email'] ?? ''));
                send(403, ['error' => 'Accès refusé : droits insuffisants.']);
            }
            $handler(['user' => $user, 'params' => $params, 'data' => $data, 'query' => $_GET]);
            return;
        }
        if ($allowed) {
            header('Allow: ' . implode(', ', array_unique($allowed)));
            send(405, ['error' => 'Méthode indisponible.']);
        }
        send(404, ['error' => 'Page introuvable.']);
    }
}
