<?php

/**
 * Klasa za upravljanje konekcijom na bazu podataka (singleton).
 *
 * Cela aplikacija koristi jednu deljenu mysqli konekciju koja se
 * dobija pozivom Konekcija::veza().
 */
class Konekcija
{
    /** @var Konekcija|null Jedina instanca klase */
    private static $instanca = null;

    /** @var mysqli */
    private $veza;

    private function __construct(array $podesavanja)
    {
        // Neuspeo upit baca izuzetak umesto tihog upozorenja.
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

        $this->veza = new mysqli(
            $podesavanja['host'],
            $podesavanja['korisnik'],
            $podesavanja['lozinka'],
            $podesavanja['baza']
        );

        $this->veza->set_charset('utf8mb4');
    }

    /**
     * Vraća deljenu mysqli konekciju (pravi je pri prvom pozivu).
     */
    public static function veza(): mysqli
    {
        if (self::$instanca === null) {
            $podesavanja    = require __DIR__ . '/../config.php';
            self::$instanca = new Konekcija($podesavanja);
        }
        return self::$instanca->veza;
    }
}
