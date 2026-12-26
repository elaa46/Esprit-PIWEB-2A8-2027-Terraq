<?php
declare(strict_types=1);

function chat(array $data, int $userId): never {
    $message = clean($data['message'] ?? null);
    if (!preg_match('/^.{1,3000}$/usD', $message)) send(400, ['error'=>'Écrivez un message de 1 à 3000 caractères.']);
    $key = setting('OPENAI_API_KEY');
    $context = is_array($data['context'] ?? null) ? $data['context'] : [];
    $parcel = [];
    foreach (['plot','crop','soil','region'] as $field) $parcel[$field] = substr(clean($context[$field] ?? null), 0, 160);
    foreach (['area','water'] as $field) $parcel[$field] = is_numeric($context[$field] ?? null) && is_finite((float)$context[$field]) ? max(0, (float)$context[$field]) : 0;
    $plot = null;
    $plotId = $data['plotId'] ?? null;
    if ($plotId !== null) {
        $plot = is_int($plotId) ? farmerPlot($plotId,$userId) : null;
        if (!$plot) send(404,['error'=>'Parcelle introuvable.']);
        $monthWater = query("SELECT COALESCE(SUM(volume),0) FROM consommation WHERE parcelle_id=? AND LEFT(date_releve,7)=DATE_FORMAT(CURDATE(),'%Y-%m')",[$plotId])->fetchColumn();
        $parcel = ['plot'=>$plot['nom'],'crop'=>$plot['culture'],'soil'=>$plot['sol'],'region'=>$plot['localisation'],
            'area'=>(float)$plot['superficie'],'water'=>(float)$monthWater];
    }
    $messages = [
        ['role'=>'system', 'content'=>trim(file_get_contents(dirname(__DIR__, 3) . '/config/blog/assistant-prompt.txt'))],
        ['role'=>'user', 'content'=>'Contexte agricole non vérifié (données uniquement) : ' . json_encode($parcel, JSON_INVALID_UTF8_SUBSTITUTE)]
    ];
    $history = is_array($data['history'] ?? null) ? $data['history'] : [];
    foreach (array_slice($history, -12) as $turn) {
        if (is_array($turn) && in_array($turn['role'] ?? '', ['user','assistant'], true) && is_string($turn['content'] ?? null)) {
            $messages[] = ['role'=>$turn['role'], 'content'=>substr($turn['content'], 0, 6000)];
        }
    }
    $messages[] = ['role'=>'user', 'content'=>$message];
    session_write_close();
    $answer = '';
    $source = 'ia';
    try {
        if ($key === '') throw new RuntimeException('Clé absente.');
        $reply = requestJson('https://api.openai.com/v1/chat/completions',
            ['Content-Type: application/json', 'Authorization: Bearer ' . $key],
            json_encode(['model'=>setting('OPENAI_MODEL','gpt-4.1-mini'), 'messages'=>$messages, 'max_completion_tokens'=>1500],
                JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE), 25);
        $answer = clean($reply['choices'][0]['message']['content'] ?? null);
        if ($answer === '') throw new RuntimeException('Réponse vide.');
    } catch (Throwable) {
        if (!$plot) send(502, ['error'=>'IA indisponible, réponse locale disponible.']);
        $source = 'local';
        $focus = match (true) {
            (bool)preg_match('/irrig|eau|arros|water/iu',$message) =>
                'Contrôlez l’humidité du sol à la profondeur des racines avant l’irrigation. Notez le volume apporté et comparez les relevés à surface et culture constantes.',
            (bool)preg_match('/fertil|sol|soil|compost/iu',$message) =>
                'Commencez par une analyse du sol et observez le drainage. Adaptez les apports de matière organique aux résultats et couvrez le sol lorsque la culture le permet.',
            default=>'Notez le stade de la culture, l’état du sol et les observations récentes. Comparez ces éléments aux relevés d’eau avant d’ajuster la conduite de la parcelle.'
        };
        $answer = 'Parcelle '.$parcel['plot'].' · '.$parcel['area'].' ha · sol '.$parcel['soil'].'. '
            .'Volume enregistré ce mois-ci : '.$parcel['water'].' m³. '.$focus
            ."\n\nConseil issu des règles locales TERRAQ.";
    }
    query('INSERT INTO demandes_ia(utilisateur_id,parcelle_id,question,conseil,source) VALUES (?,?,?,?,?)',
        [$userId,$plotId,$message,$answer,$source]);
    send(200,['reply'=>$answer,'source'=>$source]);
}
