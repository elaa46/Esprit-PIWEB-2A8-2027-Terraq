<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Audit, Authz, SessionGuard, Throttle, Validator};
use App\Models\{Profile, UserBlog};

/** Inscription, connexion, déconnexion, état du compte et changement de mot de passe. */
final class AuthBlogController
{
    private const MAX_FAILURES = 5;      // par compte et par fenêtre de 15 min
    private const MAX_FAILURES_IP = 20;  // par adresse IP
    private const MAX_REGISTER_IP = 10;

    public static function account(array $c): void
    {
        $user = $c['user'];
        send(200, [
            'user' => $user,
            'profile' => $user ? Profile::find((int)$user['id']) : null,
            'google' => oauthConfigured('google'),
            'microsoft' => oauthConfigured('microsoft'),
            'expired' => SessionGuard::$expired,
            'sessionTimeout' => SessionGuard::IDLE_TIMEOUT,
        ]);
    }

    public static function register(array $c): void
    {
        $d = $c['data'];
        $ipKey = 'reg:' . ($_SERVER['REMOTE_ADDR'] ?? '');
        if (Throttle::tooMany($ipKey, self::MAX_REGISTER_IP)) Throttle::block($ipKey);

        [$name, $nameError] = Validator::name($d['name'] ?? null);
        [$email, $emailError] = Validator::email($d['email'] ?? null);
        $password = is_string($d['password'] ?? null) ? $d['password'] : '';
        $errors = ['name' => $nameError, 'email' => $emailError, 'password' => Validator::password($password, $email, $name)];
        if (isset($d['password_confirm']) && $d['password_confirm'] !== $password) {
            $errors['password_confirm'] = 'La confirmation ne correspond pas au mot de passe.';
        }
        Validator::fail($errors);

        Throttle::hit($ipKey);
        $id = UserBlog::createLocal($name, $email, $password, 'agriculteur', false); // le rôle n'est JAMAIS lu depuis la requête
        if ($id === null) send(409, ['error' => 'Ce compte local existe déjà.', 'fields' => ['email' => 'Adresse déjà utilisée.']]);
        Audit::log('register', '', $id, $email);
        send(201, ['created' => true]);
    }

    public static function login(array $c): void
    {
        $d = $c['data'];
        [$email, $emailError] = Validator::email($d['email'] ?? null);
        $password = is_string($d['password'] ?? null) ? $d['password'] : '';
        if ($emailError || $password === '' || strlen($password) > 72 || str_contains($password, "\0")) {
            send(400, ['error' => 'Vérifiez votre adresse e-mail et votre mot de passe.']);
        }
        $acctKey = 'acct:' . hash('sha256', $email);
        $ipKey = 'ip:' . ($_SERVER['REMOTE_ADDR'] ?? '');
        if (Throttle::tooMany($acctKey, self::MAX_FAILURES) || Throttle::tooMany($ipKey, self::MAX_FAILURES_IP)) {
            Audit::log('login_locked', $email, null, $email);
            Throttle::block(Throttle::tooMany($acctKey, self::MAX_FAILURES) ? $acctKey : $ipKey);
        }

        $row = UserBlog::findLocalByEmail($email);
        // Vérification toujours exécutée (hash factice) pour ne pas révéler si le compte existe par le temps de réponse.
        $valid = password_verify($password, $row['mot_de_passe'] ?? '$2y$12$ErlONcu54ggT7xIQpuQL7.e59Q4E.IzNc8KwmQoOMW5R6O45rNTFa');
        if (!$row || !$valid) {
            Throttle::hit($acctKey);
            Throttle::hit($ipKey);
            Audit::log('login_failure', $email, $row ? (int)$row['id'] : null, $email);
            send(401, ['error' => 'Adresse e-mail ou mot de passe incorrect.']);
        }
        if (!$row['actif']) {
            Audit::log('login_denied_inactive', '', (int)$row['id'], $email);
            send(403, ['error' => 'Ce compte est désactivé.']);
        }
        Throttle::clear($acctKey);
        if (password_needs_rehash((string)$row['mot_de_passe'], PASSWORD_DEFAULT)) UserBlog::rehash((int)$row['id'], $password);
        signIn($row);
        send(200, ['user' => Authz::decorate(UserBlog::find((int)$row['id']))]);
    }

    /** Demande de récupération : réponse identique pour une adresse existante ou non. */
    public static function forgotPassword(array $c): void
    {
        [$email, $invalid] = Validator::email($c['data']['email'] ?? null);
        if ($invalid) send(400, ['error' => 'Adresse e-mail invalide.']);
        $ipKey = 'forgot-ip:' . ($_SERVER['REMOTE_ADDR'] ?? '');
        $accountKey = 'forgot-email:' . hash('sha256', $email);
        if (Throttle::tooMany($ipKey, 10) || Throttle::tooMany($accountKey, 3)) {
            Throttle::block(Throttle::tooMany($ipKey, 10) ? $ipKey : $accountKey);
        }
        Throttle::hit($ipKey);
        Throttle::hit($accountKey);
        $generic = ['message' => 'Si un compte local correspond à cette adresse, un lien de récupération sera envoyé si le service e-mail est configuré.'];
        $row = UserBlog::findLocalByEmail($email);
        if ($row && (int)$row['actif'] === 1) {
            $token = bin2hex(random_bytes(32));
            $digest = hash('sha256', $token);
            $id = (int)$row['id'];
            query('DELETE FROM recuperations_mdp WHERE utilisateur_id=? OR expire_le<?', [$id, time()]);
            query('INSERT INTO recuperations_mdp(utilisateur_id,empreinte,expire_le,cree_le) VALUES(?,?,?,?)', [$id, $digest, time()+1800, time()]);
            $from = setting('MAIL_FROM');
            if (filter_var($from, FILTER_VALIDATE_EMAIL)) {
                $link = origin() . blogUrl('index.php?page=espace#compte?reset=') . $token;
                $message = "Bonjour,\n\nPour modifier votre mot de passe TERRAQ, ouvrez ce lien (valide 30 minutes et une seule fois) :\n" . $link . "\n\nSi vous n'avez pas fait cette demande, ignorez cet e-mail.\n";
                $sent = @mail($email, 'TERRAQ - Recuperation du mot de passe', $message,
                    ['From' => $from, 'Content-Type' => 'text/plain; charset=UTF-8']);
                if (!$sent) {
                    query('DELETE FROM recuperations_mdp WHERE empreinte=?', [$digest]);
                    error_log('TERRAQ: e-mail de récupération non envoyé : vérifier le transport mail PHP.');
                }
            } else {
                query('DELETE FROM recuperations_mdp WHERE empreinte=?', [$digest]);
                error_log('TERRAQ: MAIL_FROM non configuré ; aucun e-mail de récupération envoyé.');
            }
        }
        Audit::log('password_recovery_requested', '', null, '');
        send(200, $generic);
    }

    /** Réinitialisation par jeton opaque, stocké uniquement sous forme de hash. */
    public static function resetForgotPassword(array $c): void
    {
        $d = $c['data'];
        $token = is_string($d['token'] ?? null) ? $d['token'] : '';
        if (!preg_match('/^[a-f0-9]{64}$/D', $token)) send(400, ['error' => 'Lien de récupération invalide ou expiré.']);
        $key = 'reset-ip:' . ($_SERVER['REMOTE_ADDR'] ?? '');
        if (Throttle::tooMany($key, 10)) Throttle::block($key);
        Throttle::hit($key);
        $digest = hash('sha256', $token);
        $row = query('SELECT r.utilisateur_id, u.email, u.nom FROM recuperations_mdp r JOIN utilisateurs u ON u.id=r.utilisateur_id WHERE r.empreinte=? AND r.expire_le>? AND u.actif=1 AND u.fournisseur=\'local\'', [$digest, time()])->fetch();
        if (!$row) send(400, ['error' => 'Lien de récupération invalide ou expiré.']);
        $password = is_string($d['password'] ?? null) ? $d['password'] : '';
        Validator::fail(['password' => Validator::password($password, $row['email'], $row['nom']),
            'password_confirm' => ($d['password_confirm'] ?? null) !== $password ? 'La confirmation ne correspond pas.' : null]);
        db()->beginTransaction();
        try {
            $deleted = query('DELETE FROM recuperations_mdp WHERE empreinte=? AND expire_le>?', [$digest, time()])->rowCount();
            if (!$deleted) { db()->rollBack(); send(400, ['error' => 'Lien de récupération déjà utilisé ou expiré.']); }
            UserBlog::setPassword((int)$row['utilisateur_id'], $password, false);
            query('DELETE FROM recuperations_mdp WHERE utilisateur_id=?', [(int)$row['utilisateur_id']]);
            db()->commit();
        } catch (\Throwable $e) {
            if (db()->inTransaction()) db()->rollBack();
            throw $e;
        }
        Audit::log('password_recovered', '', (int)$row['utilisateur_id'], (string)$row['email']);
        send(200, ['message' => 'Mot de passe modifié. Connectez-vous avec le nouveau mot de passe.']);
    }

    public static function logout(array $c): void
    {
        Audit::log('logout', '', (int)$c['user']['id'], (string)$c['user']['email']);
        SessionGuard::destroy();
        send(200, ['ok' => true]);
    }

    /** Changement de mot de passe du compte connecté (comptes locaux). */
    public static function changePassword(array $c): void
    {
        $user = $c['user'];
        $id = (int)$user['id'];
        if ($user['provider'] !== 'local') send(400, ['error' => 'Ce compte est géré par Google ou Microsoft : aucun mot de passe local.']);
        $key = 'pwd:' . $id;
        if (Throttle::tooMany($key, self::MAX_FAILURES)) Throttle::block($key);

        $current = is_string($c['data']['current_password'] ?? null) ? $c['data']['current_password'] : '';
        $new = is_string($c['data']['new_password'] ?? null) ? $c['data']['new_password'] : '';
        $hash = UserBlog::passwordHash($id);
        if ($hash === null || $current === '' || strlen($current) > 72 || !password_verify($current, $hash)) {
            Throttle::hit($key);
            Audit::log('password_change_failure', '', $id, (string)$user['email']);
            send(403, ['error' => 'Mot de passe actuel incorrect.', 'fields' => ['current_password' => 'Mot de passe actuel incorrect.']]);
        }
        $errors = ['new_password' => Validator::password($new, (string)$user['email'], (string)$user['name'])];
        if ($new === $current) $errors['new_password'] ??= 'Le nouveau mot de passe doit être différent de l’ancien.';
        if (isset($c['data']['confirm_password']) && $c['data']['confirm_password'] !== $new) {
            $errors['confirm_password'] = 'La confirmation ne correspond pas.';
        }
        Validator::fail($errors);

        $version = UserBlog::setPassword($id, $new, false);   // révoque aussi les autres sessions
        Throttle::clear($key);
        signIn(['id' => $id, 'version_session' => $version], false); // la session courante reste valide
        Audit::log('password_change', '', $id, (string)$user['email']);
        send(200, ['user' => Authz::decorate(UserBlog::find($id))]);
    }
}
