<?php

namespace App\Models;

/** Raumarten (#80). Ein Fach mit Raumart "sporthalle" darf nur in Räumen dieser Art stattfinden. */
final class Raumart
{
    public const ALLE = ['normal', 'edv', 'sporthalle', 'fachraum_nw', 'werkstatt'];
}
