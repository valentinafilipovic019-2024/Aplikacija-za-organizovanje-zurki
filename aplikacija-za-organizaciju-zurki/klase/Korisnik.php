<?php

require_once __DIR__ . '/OsnovniModel.php';

/**
 * Model registrovanog korisnika platforme
 * (organizator žurki ili vlasnik prostora).
 */
class Korisnik extends OsnovniModel
{
    /** @var string */
    public $korisnicko_ime;

    /** @var string */
    public $email;

    /** @var string organizator|vlasnik */
    public $uloga;

    protected function napuni(array $podaci): void
    {
        $this->korisnicko_ime = isset($podaci['korisnicko_ime']) ? $podaci['korisnicko_ime'] : '';
        $this->email          = isset($podaci['email']) ? $podaci['email'] : '';
        $this->uloga          = isset($podaci['uloga']) ? $podaci['uloga'] : 'organizator';
    }
}
