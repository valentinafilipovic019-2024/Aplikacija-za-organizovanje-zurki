<?php

require_once __DIR__ . '/OsnovniRepozitorijum.php';
require_once __DIR__ . '/Usluga.php';

/**
 * Repozitorijum za rad sa cenovnikom dodatnih usluga (CRUD operacije).
 */
class UslugaRepozitorijum extends OsnovniRepozitorijum
{
    protected $tabela = 'usluge';

    protected function uObjekat(array $red)
    {
        return new Usluga($red);
    }

    public function create(array $podaci)
    {
        $upit = $this->veza->prepare(
            'INSERT INTO usluge (naziv, opis, cena) VALUES (?, ?, ?)'
        );
        $upit->bind_param(
            'ssd',
            $podaci['naziv'],
            $podaci['opis'],
            $podaci['cena']
        );
        $upit->execute();
        return (int) $this->veza->insert_id;
    }

    public function update(int $id, array $podaci): bool
    {
        $upit = $this->veza->prepare(
            'UPDATE usluge SET naziv = ?, opis = ?, cena = ? WHERE id = ?'
        );
        $upit->bind_param(
            'ssdi',
            $podaci['naziv'],
            $podaci['opis'],
            $podaci['cena'],
            $id
        );
        return $upit->execute();
    }

    public function listaj(): array
    {
        $rezultat = $this->veza->query('SELECT * FROM usluge ORDER BY naziv ASC');
        return $rezultat->fetch_all(MYSQLI_ASSOC);
    }
}
