<?php

namespace App\Listeners;

use App\Models\EmailLog;
use Illuminate\Mail\Events\MessageSending;

class LogSentEmail
{
    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(MessageSending $event): void
    {
        $html = $event->message->getHtmlBody();
        $dom = new \DOMDocument;

        // Supresión de errores para manejar HTML mal formado.
        libxml_use_internal_errors(true);
        // mb_convert_encoding para evitar problemas con caracteres especiales.
        $dom->loadHTML(mb_convert_encoding($html, 'HTML-ENTITIES', 'UTF-8'), LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();

        $xpath = new \DOMXPath($dom);
        // Búsqueda por clase 'email-body'
        $contentNode = $xpath->query("//*[contains(concat(' ', normalize-space(@class), ' '), ' email-body ')]")->item(0);

        // Si se encontró un nodo, extrae su HTML. De lo contrario, usa el HTML completo como fallback.
        $bodyContent = $contentNode ? $dom->saveHTML($contentNode) : $html;

        EmailLog::create([
            'to' => $event->message->getTo()[0]->getAddress(),
            'subject' => $event->message->getSubject(),
            'body' => $bodyContent,
        ]);
    }
}