<?php

require_once __DIR__ . '/OsnovniModel.php';

/**
 * Model gosta pozvanog na žurku (vezan za rezervaciju).
 */
class Gost extends OsnovniModel
{
    public $rezervacija_id;
    public $ime_prezime;
    public $kontakt;
    public $status;
    public $napomena;

    protected function napuni(array $podaci): void
    {
        $this->rezervacija_id = !empty($podaci['rezervacija_id']) ? (int) $podaci['rezervacija_id'] : null;
        $this->ime_prezime    = isset($podaci['ime_prezime']) ? $podaci['ime_prezime'] : '';
        $this->kontakt        = isset($podaci['kontakt']) ? $podaci['kontakt'] : '';
        $this->status         = isset($podaci['status']) ? $podaci['status'] : 'pozvan';
        $this->napomena       = isset($podaci['napomena']) ? $podaci['napomena'] : '';
    }
}
