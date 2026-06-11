<?php

/**
 * Apstraktna osnovna klasa za sve modele (entitete).
 *
 * Svaki model dobija ID i konstruktor koji prima asocijativni niz
 * (red iz baze), a klase naslednice u napuni() mapiraju svoja polja.
 */
abstract class OsnovniModel
{
    /** @var int|null */
    public $id;

    public function __construct(array $podaci = [])
    {
        $this->id = isset($podaci['id']) ? (int) $podaci['id'] : null;
        $this->napuni($podaci);
    }

    /**
     * Mapira polja iz reda baze u atribute modela.
     */
    abstract protected function napuni(array $podaci): void;
}
