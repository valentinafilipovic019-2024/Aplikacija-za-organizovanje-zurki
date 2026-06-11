<?php

require_once __DIR__ . '/OsnovniModel.php';

/**
 * Model rezervacije žurke — centralni entitet platforme.
 * Povezuje prostor, temu i organizatora sa terminom i brojem gostiju.
 */
class Rezervacija extends OsnovniModel
{
    public $naziv_dogadjaja;
    public $prostor_id;
    public $tema_id;
    public $organizator_id;
    public $datum_odrzavanja;
    public $vreme_od;
    public $vreme_do;
    public $broj_gostiju;
    public $status;
    public $napomena;

    protected function napuni(array $podaci): void
    {
        $this->naziv_dogadjaja  = isset($podaci['naziv_dogadjaja']) ? $podaci['naziv_dogadjaja'] : '';
        $this->prostor_id       = !empty($podaci['prostor_id']) ? (int) $podaci['prostor_id'] : null;
        $this->tema_id          = !empty($podaci['tema_id']) ? (int) $podaci['tema_id'] : null;
        $this->organizator_id   = !empty($podaci['organizator_id']) ? (int) $podaci['organizator_id'] : null;
        $this->datum_odrzavanja = isset($podaci['datum_odrzavanja']) ? $podaci['datum_odrzavanja'] : '';
        $this->vreme_od         = isset($podaci['vreme_od']) ? $podaci['vreme_od'] : '';
        $this->vreme_do         = isset($podaci['vreme_do']) ? $podaci['vreme_do'] : '';
        $this->broj_gostiju     = isset($podaci['broj_gostiju']) ? (int) $podaci['broj_gostiju'] : 0;
        $this->status           = isset($podaci['status']) ? $podaci['status'] : 'na_cekanju';
        $this->napomena         = isset($podaci['napomena']) ? $podaci['napomena'] : '';
    }
}
