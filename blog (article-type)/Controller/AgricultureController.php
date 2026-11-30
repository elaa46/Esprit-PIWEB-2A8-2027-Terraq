<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Models\Agriculture;
use App\Core\Audit;

/** Back office : routes protégées par users.manage dans le routeur. */
final class AgricultureController
{
    public static function index(array $context): void
    {
        send(200,Agriculture::catalog());
    }

    public static function mutate(array $context): void
    {
        try {
            $data=$context['data'];
            $result=Agriculture::run(clean($data['entity']??null),clean($data['operation']??null),$data);
            Audit::log('admin_agriculture', clean($data['entity']??null).':'.clean($data['operation']??null).' #'.$result['id'],(int)$context['user']['id'],(string)$context['user']['email']);
            send(200,$result);
        } catch (\DomainException $error) {
            send(422,['error'=>$error->getMessage()]);
        }
    }
}
