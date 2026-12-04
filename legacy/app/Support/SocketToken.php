<?php

namespace App\Support;

use RuntimeException;

/**
 * Token curto, assinado com HMAC-SHA256, que o server.js (Socket.IO) verifica
 * antes de aceitar uma ligação. Diz quem é o utilizador, de que motoristas
 * pode ouvir a localização e, no caso do motorista, em nome de quem publica.
 *
 * Formato: base64url(json) . "." . base64url(hmac)
 */
class SocketToken
{
    /** Validade em segundos. Só é verificada na ligação; uma ligação aberta mantém-se. */
    private const VALIDADE = 8 * 3600;

    /**
     * @param  int         $userId     id do utilizador autenticado
     * @param  int[]       $ouvir      ids de motoristas cujas salas pode ouvir
     * @param  int|null    $publicar   id do motorista em nome de quem pode enviar localização
     */
    public static function emitir(int $userId, array $ouvir = [], ?int $publicar = null): string
    {
        $segredo = config('services.socket.secret');
        if (! $segredo) {
            throw new RuntimeException('SOCKET_SECRET não está definido no .env');
        }

        $payload = [
            'u' => $userId,
            'ouvir' => array_values(array_map('intval', array_filter($ouvir))),
            'publicar' => $publicar,
            'exp' => time() + self::VALIDADE,
        ];

        $corpo = self::b64(json_encode($payload));
        $assinatura = self::b64(hash_hmac('sha256', $corpo, $segredo, true));

        return $corpo.'.'.$assinatura;
    }

    private static function b64(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }
}
