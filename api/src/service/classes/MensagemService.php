<?php

declare(strict_types=1);

namespace App\Service\Classes;

/**
 * Stub para integração com WhatsApp/SMS.
 * Implemente enviarMensagem() com o provedor de sua escolha (Twilio, Z-API, etc.).
 */
class MensagemService
{
    public function enviarMensagem(string $celular, string $texto): bool
    {
        // TODO: integrar com provedor de mensagens
        return false;
    }
}
