<?php

require_once __DIR__ . '/OsnovniModel.php';

/**
 * Model dodatne usluge iz cenovnika (DJ, ketering, fotograf...).
 */
class Usluga extends OsnovniModel
{
    public $naziv;
    public $opis;
    public $cena;

    protected function napuni(array $podaci): void
    {
        $this->naziv = isset($podaci['naziv']) ? $podaci['naziv'] : '';
        $this->opis  = isset($podaci['opis']) ? $podaci['opis'] : '';
        $this->cena  = isset($podaci['cena']) ? (float) $podaci['cena'] : 0.0;
    }
}
