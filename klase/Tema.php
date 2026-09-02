<?php

require_once __DIR__ . '/OsnovniModel.php';

/**
 * Model teme žurke (neonska, maskenbal, tropska...).
 * Doplata je dodatni iznos za tematsku dekoraciju.
 */
class Tema extends OsnovniModel
{
    public $naziv;
    public $opis;
    public $doplata;

    protected function napuni(array $podaci): void
    {
        $this->naziv   = isset($podaci['naziv']) ? $podaci['naziv'] : '';
        $this->opis    = isset($podaci['opis']) ? $podaci['opis'] : '';
        $this->doplata = isset($podaci['doplata']) ? (float) $podaci['doplata'] : 0.0;
    }
}
