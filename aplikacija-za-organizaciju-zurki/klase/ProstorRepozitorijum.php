<?php

require_once __DIR__ . '/OsnovniRepozitorijum.php';
require_once __DIR__ . '/Prostor.php';

/**
 * Repozitorijum za rad sa tabelom prostora (CRUD operacije).
 */
class ProstorRepozitorijum extends OsnovniRepozitorijum
{
    protected $tabela = 'prostori';

    protected function uObjekat(array $red)
    {
        return new Prostor($red);
    }

    public function create(array $podaci)
    {
        $upit = $this->pdo->prepare(
            'INSERT INTO prostori (naziv, adresa, grad, kapacitet, cena_po_satu, opis, vlasnik_id)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $upit->execute([
            $podaci['naziv'],
            $podaci['adresa'],
            $podaci['grad'],
            $podaci['kapacitet'],
            $podaci['cena_po_satu'],
            $podaci['opis'],
            $podaci['vlasnik_id'],
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, array $podaci): bool
    {
        $upit = $this->pdo->prepare(
            'UPDATE prostori
             SET naziv = ?, adresa = ?, grad = ?, kapacitet = ?, cena_po_satu = ?, opis = ?
             WHERE id = ?'
        );
        return $upit->execute([
            $podaci['naziv'],
            $podaci['adresa'],
            $podaci['grad'],
            $podaci['kapacitet'],
            $podaci['cena_po_satu'],
            $podaci['opis'],
            $id,
        ]);
    }

    /**
     * Lista svih prostora sa imenom vlasnika (za kartice na strani prostora).
     */
    public function listaj(): array
    {
        $upit = $this->pdo->query(
            'SELECT p.*, k.korisnicko_ime AS vlasnik
             FROM prostori p
             LEFT JOIN korisnici k ON p.vlasnik_id = k.id
             ORDER BY p.naziv ASC'
        );
        return $upit->fetchAll();
    }

    /**
     * Prosečna cena zakupa po satu (za statistiku na početnoj strani).
     */
    public function prosecnaCenaSata(): float
    {
        $vrednost = $this->pdo->query('SELECT AVG(cena_po_satu) FROM prostori')->fetchColumn();
        return $vrednost !== null ? (float) $vrednost : 0.0;
    }
}
