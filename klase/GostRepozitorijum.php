<?php

require_once __DIR__ . '/OsnovniRepozitorijum.php';
require_once __DIR__ . '/Gost.php';

/**
 * Repozitorijum za rad sa tabelom gostiju (CRUD operacije).
 */
class GostRepozitorijum extends OsnovniRepozitorijum
{
    protected $tabela = 'gosti';

    protected function uObjekat(array $red)
    {
        return new Gost($red);
    }

    public function create(array $podaci)
    {
        $upit = $this->veza->prepare(
            'INSERT INTO gosti (rezervacija_id, ime_prezime, kontakt, status, napomena)
             VALUES (?, ?, ?, ?, ?)'
        );
        // rezervacija_id(i) ime_prezime(s) kontakt(s) status(s) napomena(s)
        $upit->bind_param(
            'issss',
            $podaci['rezervacija_id'],
            $podaci['ime_prezime'],
            $podaci['kontakt'],
            $podaci['status'],
            $podaci['napomena']
        );
        $upit->execute();
        return (int) $this->veza->insert_id;
    }

    public function update(int $id, array $podaci): bool
    {
        $upit = $this->veza->prepare(
            'UPDATE gosti
             SET rezervacija_id = ?, ime_prezime = ?, kontakt = ?, status = ?, napomena = ?
             WHERE id = ?'
        );
        $upit->bind_param(
            'issssi',
            $podaci['rezervacija_id'],
            $podaci['ime_prezime'],
            $podaci['kontakt'],
            $podaci['status'],
            $podaci['napomena'],
            $id
        );
        return $upit->execute();
    }

    /**
     * Lista svih gostiju sa nazivom žurke na koju su pozvani.
     */
    public function listaj(): array
    {
        $rezultat = $this->veza->query(
            'SELECT g.*, r.naziv_dogadjaja AS zurka, r.datum_odrzavanja
             FROM gosti g
             JOIN rezervacije r ON g.rezervacija_id = r.id
             ORDER BY g.id DESC'
        );
        return $rezultat->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Gosti jedne rezervacije (za stranu pregleda rezervacije).
     */
    public function zaRezervaciju(int $rezervacijaId): array
    {
        $upit = $this->veza->prepare(
            'SELECT * FROM gosti WHERE rezervacija_id = ? ORDER BY ime_prezime ASC'
        );
        $upit->bind_param('i', $rezervacijaId);
        $upit->execute();
        return $upit->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Broj gostiju koji su potvrdili dolazak (za statistiku).
     */
    public function brojDolazi(): int
    {
        $rezultat = $this->veza->query("SELECT COUNT(*) FROM gosti WHERE status = 'dolazi'");
        return (int) $rezultat->fetch_row()[0];
    }
}
