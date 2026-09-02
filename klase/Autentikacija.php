<?php

require_once __DIR__ . '/Konekcija.php';
require_once __DIR__ . '/Sesija.php';
require_once __DIR__ . '/Korisnik.php';

/**
 * Klasa za upravljanje korisnicima: registracija, prijava i odjava.
 *
 * Koristi klasu Sesija za čuvanje podataka o ulogovanom korisniku
 * i klasu Konekcija za pristup tabeli korisnika.
 */
class Autentikacija
{
    /** @var mysqli */
    private $veza;

    /** @var Sesija */
    private $sesija;

    public function __construct()
    {
        $this->veza   = Konekcija::veza();
        $this->sesija = new Sesija();
    }

    public function sesija(): Sesija
    {
        return $this->sesija;
    }

    /**
     * Registruje novog korisnika (organizatora ili vlasnika prostora).
     * Vraća listu grešaka — prazna lista znači da je registracija uspela.
     */
    public function registruj(string $korisnickoIme, string $email, string $lozinka, string $potvrda, string $uloga): array
    {
        $greske = [];

        if (mb_strlen($korisnickoIme) < 3) {
            $greske[] = 'Korisničko ime mora imati najmanje 3 karaktera.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $greske[] = 'Email adresa nije ispravna.';
        }
        if (mb_strlen($lozinka) < 6) {
            $greske[] = 'Lozinka mora imati najmanje 6 karaktera.';
        }
        if ($lozinka !== $potvrda) {
            $greske[] = 'Lozinke se ne poklapaju.';
        }
        if (!in_array($uloga, ['organizator', 'vlasnik'], true)) {
            $greske[] = 'Izaberite ispravnu ulogu.';
        }

        if (empty($greske)) {
            $upit = $this->veza->prepare('SELECT id FROM korisnici WHERE korisnicko_ime = ? OR email = ? LIMIT 1');
            $upit->bind_param('ss', $korisnickoIme, $email);
            $upit->execute();
            if ($upit->get_result()->fetch_assoc()) {
                $greske[] = 'Korisničko ime ili email adresa su već zauzeti.';
            }
        }

        if (empty($greske)) {
            $hes  = password_hash($lozinka, PASSWORD_DEFAULT);
            $upit = $this->veza->prepare('INSERT INTO korisnici (korisnicko_ime, email, lozinka, uloga) VALUES (?, ?, ?, ?)');
            $upit->bind_param('ssss', $korisnickoIme, $email, $hes, $uloga);
            $upit->execute();
        }

        return $greske;
    }

    /**
     * Prijavljuje korisnika po korisničkom imenu ili email adresi.
     */
    public function uloguj(string $imeIliEmail, string $lozinka): bool
    {
        $upit = $this->veza->prepare('SELECT * FROM korisnici WHERE korisnicko_ime = ? OR email = ? LIMIT 1');
        $upit->bind_param('ss', $imeIliEmail, $imeIliEmail);
        $upit->execute();
        $red = $upit->get_result()->fetch_assoc();

        if ($red && password_verify($lozinka, $red['lozinka'])) {
            $this->sesija->upisi('korisnik_id', (int) $red['id']);
            $this->sesija->upisi('korisnicko_ime', $red['korisnicko_ime']);
            $this->sesija->upisi('uloga', $red['uloga']);
            return true;
        }
        return false;
    }

    /**
     * Odjavljuje korisnika i gasi sesiju.
     */
    public function izloguj(): void
    {
        $this->sesija->ponisti();
    }

    public function jeUlogovan(): bool
    {
        return $this->sesija->ima('korisnik_id');
    }

    /**
     * Vraća model trenutno ulogovanog korisnika (ili null).
     */
    public function aktivanKorisnik(): ?Korisnik
    {
        if (!$this->jeUlogovan()) {
            return null;
        }
        return new Korisnik([
            'id'             => $this->sesija->procitaj('korisnik_id'),
            'korisnicko_ime' => $this->sesija->procitaj('korisnicko_ime'),
            'uloga'          => $this->sesija->procitaj('uloga'),
        ]);
    }
}
