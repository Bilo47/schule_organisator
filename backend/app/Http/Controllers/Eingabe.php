<?php

namespace App\Http\Controllers;

/** Gemeinsame Eingaberegeln. */
final class Eingabe
{
    /**
     * Erlaubte Zeichen für Namen von Schulen, Klassen, Fächern, Räumen und Lehrkräften:
     * Buchstaben (auch Umlaute), Ziffern, Leerzeichen und - . , / ' ( ) &.
     * Keine eckigen Klammern, Sternchen oder spitzen Klammern, damit Namen in E-Mails
     * nicht zu Links oder Formatierungen werden (#75).
     */
    public const NAME = "/^[\\p{L}\\p{N} \\-.,\\/'()&]+$/u";
}
