<?php

require_once __DIR__ . '/OsnovniModel.php';

/**
 * Model prostora za žurke (sala, klub, vila...) koji vlasnik izdaje.
 */
class Prostor extends OsnovniModel
{
    public $naziv;
    public $adresa;
    public $grad;
    public $kapacitet;
    public $cena_po_satu;
    public $opis;
    public $vlasnik_id;

    protected function napuni(array $podaci): void
    {
        $this->naziv        = isset($podaci['naziv']) ? $podaci['naziv'] : '';
        $this->adresa       = isset($podaci['adresa']) ? $podaci['adresa'] : '';
        $this->grad         = isset($podaci['grad']) ? $podaci['grad'] : '';
        $this->kapacitet    = isset($podaci['kapacitet']) ? (int) $podaci['kapacitet'] : 0;
        $this->cena_po_satu = isset($podaci['cena_po_satu']) ? (float) $podaci['cena_po_satu'] : 0.0;
        $this->opis         = isset($podaci['opis']) ? $podaci['opis'] : '';
        $this->vlasnik_id   = !empty($podaci['vlasnik_id']) ? (int) $podaci['vlasnik_id'] : null;
    }
}
