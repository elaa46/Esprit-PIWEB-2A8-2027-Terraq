<?php
declare(strict_types=1);

function oauthConfigured(string $provider): bool {
    $key = strtoupper($provider);
    return setting($key . '_CLIENT_ID') !== '' && setting($key . '_CLIENT_SECRET') !== '';
}

function oauth(string $provider, bool $callback): never {
    if (!oauthConfigured($provider)) go(blogUrl('FrontOffice/index.html#compte-indisponible'));
    $key = strtoupper($provider);
    $params = [
        'client_id' => setting($key . '_CLIENT_ID'),
        'redirect_uri' => origin() . blogUrl('FrontOffice/auth/' . $provider . '/callback')
    ];
    [$authorize, $token, $profile] = $provider === 'google'
        ? ['https://accounts.google.com/o/oauth2/v2/auth', 'https://oauth2.googleapis.com/token', 'https://openidconnect.googleapis.com/v1/userinfo']
        : ['https://login.microsoftonline.com/common/oauth2/v2.0/authorize', 'https://login.microsoftonline.com/common/oauth2/v2.0/token', 'https://graph.microsoft.com/oidc/userinfo'];
    if (!$callback) {
        $state = urlToken(random_bytes(32));
        $verifier = urlToken(random_bytes(32));
        $_SESSION['oauth'] = ['provider'=>$provider, 'state'=>$state, 'verifier'=>$verifier, 'expires'=>time()+600];
        go($authorize . '?' . http_build_query($params + [
            'response_type'=>'code', 'scope'=>'openid email profile', 'state'=>$state,
            'code_challenge'=>urlToken(hash('sha256', $verifier, true)), 'code_challenge_method'=>'S256'
        ], '', '&', PHP_QUERY_RFC3986));
    }
    $previous = $_SESSION['oauth'] ?? [];
    unset($_SESSION['oauth']);
    if (($previous['provider'] ?? '') !== $provider || ($previous['expires'] ?? 0) < time() ||
        !hash_equals($previous['state'], clean($_GET['state'] ?? null)) || clean($_GET['code'] ?? null) === '') {
        go(blogUrl('FrontOffice/index.html#compte-erreur'));
    }
    try {
        $credentials = requestJson($token, ['Content-Type: application/x-www-form-urlencoded'], http_build_query($params + [
            'client_secret'=>setting($key . '_CLIENT_SECRET'), 'code'=>$_GET['code'],
            'grant_type'=>'authorization_code', 'code_verifier'=>$previous['verifier']
        ], '', '&', PHP_QUERY_RFC3986));
        $access = clean($credentials['access_token'] ?? null);
        if ($access === '') throw new RuntimeException('Jeton OAuth absent.');
        $info = requestJson($profile, ['Authorization: Bearer ' . $access]);
        $subject = clean($info['sub'] ?? null);
        if ($subject === '') throw new RuntimeException('Identité OAuth absente.');
        $identity = $provider . ':' . $subject;
        query('INSERT IGNORE INTO utilisateurs(identite,nom,email,fournisseur) VALUES (?,?,?,?)',
            [$identity, clean($info['name'] ?? null) ?: 'Agriculteur', clean($info['email'] ?? null), $provider]);
        $row = query('SELECT id,actif,version_session FROM utilisateurs WHERE identite=?', [$identity])->fetch();
        if (!$row['actif']) go(blogUrl('FrontOffice/index.html#compte-desactive'));
        signIn($row);
        go(blogUrl('FrontOffice/index.html#compte'));
    } catch (Throwable) {
        go(blogUrl('FrontOffice/index.html#compte-erreur'));
    }
}
