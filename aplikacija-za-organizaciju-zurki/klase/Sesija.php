<?php

/**
 * Klasa za upravljanje sesijama.
 *
 * Obavija rad sa $_SESSION nizom: pokretanje sesije, čitanje i upis
 * vrednosti, gašenje sesije i CSRF zaštitu formi.
 */
class Sesija
{
    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    public function upisi(string $kljuc, $vrednost): void
    {
        $_SESSION[$kljuc] = $vrednost;
    }

    public function procitaj(string $kljuc, $podrazumevano = null)
    {
        return isset($_SESSION[$kljuc]) ? $_SESSION[$kljuc] : $podrazumevano;
    }

    public function ima(string $kljuc): bool
    {
        return isset($_SESSION[$kljuc]);
    }

    public function obrisi(string $kljuc): void
    {
        unset($_SESSION[$kljuc]);
    }

    /**
     * Gasi kompletnu sesiju (odjava korisnika).
     */
    public function ponisti(): void
    {
        session_unset();
        session_destroy();
    }

    /**
     * Vraća CSRF token sesije (generiše ga pri prvom pozivu).
     */
    public function token(): string
    {
        if (!$this->ima('csrf_token')) {
            $this->upisi('csrf_token', bin2hex(random_bytes(32)));
        }
        return $this->procitaj('csrf_token');
    }

    /**
     * Proverava da li CSRF token iz forme odgovara tokenu iz sesije.
     */
    public function proveriToken(?string $token): bool
    {
        return $token !== null
            && $this->ima('csrf_token')
            && hash_equals($this->procitaj('csrf_token'), $token);
    }
}
