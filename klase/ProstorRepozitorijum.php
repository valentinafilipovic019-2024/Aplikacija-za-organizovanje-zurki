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
        $upit = $this->veza->prepare(
            'INSERT INTO prostori (naziv, adresa, grad, kapacitet, cena_po_satu, opis, vlasnik_id)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        // naziv(s) adresa(s) grad(s) kapacitet(i) cena_po_satu(d) opis(s) vlasnik_id(i)
        $upit->bind_param(
            'sssidsi',
            $podaci['naziv'],
            $podaci['adresa'],
            $podaci['grad'],
            $podaci['kapacitet'],
            $podaci['cena_po_satu'],
            $podaci['opis'],
            $podaci['vlasnik_id']
        );
        $upit->execute();
        return (int) $this->veza->insert_id;
    }

    public function update(int $id, array $podaci): bool
    {
        $upit = $this->veza->prepare(
            'UPDATE prostori
             SET naziv = ?, adresa = ?, grad = ?, kapacitet = ?, cena_po_satu = ?, opis = ?
             WHERE id = ?'
        );
        // isti tip string kao u create(), samo je poslednje "i" ovde WHERE id
        $upit->bind_param(
            'sssidsi',
            $podaci['naziv'],
            $podaci['adresa'],
            $podaci['grad'],
            $podaci['kapacitet'],
            $podaci['cena_po_satu'],
            $podaci['opis'],
            $id
        );
        return $upit->execute();
    }

    /**
     * Lista svih prostora sa imenom vlasnika (za kartice na strani prostora).
     */
    public function listaj(): array
    {
        $rezultat = $this->veza->query(
            'SELECT p.*, k.korisnicko_ime AS vlasnik
             FROM prostori p
             LEFT JOIN korisnici k ON p.vlasnik_id = k.id
             ORDER BY p.naziv ASC'
        );
        return $rezultat->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Prosečna cena zakupa po satu (za statistiku na početnoj strani).
     */
    public function prosecnaCenaSata(): float
    {
        $rezultat = $this->veza->query('SELECT AVG(cena_po_satu) FROM prostori');
        $vrednost = $rezultat->fetch_row()[0];

        return $vrednost !== null ? (float) $vrednost : 0.0;
    }
}
