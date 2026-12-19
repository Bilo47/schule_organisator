<?php

namespace App\Notifications;

use App\Models\Vertretung;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Automatische Nachricht an den Verteiler einer Klasse (Eltern, Ausbildungsbetriebe), wenn eine Stunde vertreten wird oder ausfällt. */
class VertretungMitteilung extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Vertretung $vertretung) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Mail-Zeilen werden als Markdown dargestellt. Damit ein Name wie "[Hier klicken](https://...)"
     * kein Link wird, werden alle Markdown-Zeichen maskiert (#75). HTML maskiert Laravel selbst.
     */
    public static function maskiere(string $text): string
    {
        $text = str_replace(["\r", "\n"], ' ', $text);

        return preg_replace('/([\\\\`*_{}\[\]()#+\-.!|<>~])/', '\\\\$1', $text);
    }

    /** Für den Betreff: nur druckbare Zeichen ohne Zeilenumbrüche. */
    private static function klartext(string $text): string
    {
        return trim(preg_replace('/[^\p{L}\p{N} \-.,\/\'()&]/u', '', $text));
    }

    public function toMail(object $notifiable): MailMessage
    {
        $v = $this->vertretung->loadMissing(['planstunde.unterricht.klasse', 'planstunde.unterricht.fach', 'vertretungLehrkraft']);
        $stunde = $v->planstunde;
        $klasse = $stunde->unterricht->klasse->name;
        $fach = $stunde->unterricht->fach->name;
        $datum = $v->datum->locale('de')->isoFormat('dddd, D. MMMM YYYY');

        $mail = (new MailMessage)
            ->subject('Stundenplanänderung '.self::klartext($klasse).' am '.$v->datum->format('d.m.Y'))
            ->greeting('Guten Tag,')
            ->line(self::maskiere("für die Klasse {$klasse} gibt es am {$datum} eine Änderung in der {$stunde->stunde}. Stunde ({$fach})."));

        return $v->art === Vertretung::AUSFALL
            ? $mail->line('Die Stunde fällt aus.')
            : $mail->line(self::maskiere("Die Stunde findet als Vertretung bei {$v->vertretungLehrkraft->name} statt."));
    }
}
