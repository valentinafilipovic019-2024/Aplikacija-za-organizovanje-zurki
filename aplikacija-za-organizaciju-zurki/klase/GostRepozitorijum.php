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
        $upit = $this->pdo->prepare(
            'INSERT INTO gosti (rezervacija_id, ime_prezime, kontakt, status, napomena)
             VALUES (?, ?, ?, ?, ?)'
        );
        $upit->execute([
            $podaci['rezervacija_id'],
            $podaci['ime_prezime'],
            $podaci['kontakt'],
            $podaci['status'],
            $podaci['napomena'],
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, array $podaci): bool
    {
        $upit = $this->pdo->prepare(
            'UPDATE gosti
             SET rezervacija_id = ?, ime_prezime = ?, kontakt = ?, status = ?, napomena = ?
             WHERE id = ?'
        );
        return $upit->execute([
            $podaci['rezervacija_id'],
            $podaci['ime_prezime'],
            $podaci['kontakt'],
            $podaci['status'],
            $podaci['napomena'],
            $id,
        ]);
    }

    /**
     * Lista svih gostiju sa nazivom žurke na koju su pozvani.
     */
    public function listaj(): array
    {
        $upit = $this->pdo->query(
            'SELECT g.*, r.naziv_dogadjaja AS zurka, r.datum_odrzavanja
             FROM gosti g
             JOIN rezervacije r ON g.rezervacija_id = r.id
             ORDER BY g.id DESC'
        );
        return $upit->fetchAll();
    }

    /**
     * Gosti jedne rezervacije (za stranu pregleda rezervacije).
     */
    public function zaRezervaciju(int $rezervacijaId): array
    {
        $upit = $this->pdo->prepare(
            'SELECT * FROM gosti WHERE rezervacija_id = ? ORDER BY ime_prezime ASC'
        );
        $upit->execute([$rezervacijaId]);
        return $upit->fetchAll();
    }

    /**
     * Broj gostiju koji su potvrdili dolazak (za statistiku).
     */
    public function brojDolazi(): int
    {
        return (int) $this->pdo
            ->query("SELECT COUNT(*) FROM gosti WHERE status = 'dolazi'")
            ->fetchColumn();
    }
}
