<?php

/**
 * Klasa za upravljanje konekcijom na bazu podataka (singleton).
 *
 * Cela aplikacija koristi jednu deljenu PDO konekciju koja se
 * dobija pozivom Konekcija::pdo().
 */
class Konekcija
{
    /** @var Konekcija|null Jedina instanca klase */
    private static $instanca = null;

    /** @var PDO */
    private $veza;

    private function __construct(array $podesavanja)
    {
        $dsn = "mysql:host={$podesavanja['host']};dbname={$podesavanja['baza']};charset=utf8mb4";
        $this->veza = new PDO($dsn, $podesavanja['korisnik'], $podesavanja['lozinka'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }

    /**
     * Vraća deljenu PDO konekciju (pravi je pri prvom pozivu).
     */
    public static function pdo(): PDO
    {
        if (self::$instanca === null) {
            $podesavanja    = require __DIR__ . '/../config.php';
            self::$instanca = new Konekcija($podesavanja);
        }
        return self::$instanca->veza;
    }
}
