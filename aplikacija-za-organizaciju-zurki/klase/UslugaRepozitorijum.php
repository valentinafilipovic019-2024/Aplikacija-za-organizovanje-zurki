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
        $upit = $this->pdo->prepare(
            'INSERT INTO usluge (naziv, opis, cena) VALUES (?, ?, ?)'
        );
        $upit->execute([
            $podaci['naziv'],
            $podaci['opis'],
            $podaci['cena'],
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, array $podaci): bool
    {
        $upit = $this->pdo->prepare(
            'UPDATE usluge SET naziv = ?, opis = ?, cena = ? WHERE id = ?'
        );
        return $upit->execute([
            $podaci['naziv'],
            $podaci['opis'],
            $podaci['cena'],
            $id,
        ]);
    }

    public function listaj(): array
    {
        $upit = $this->pdo->query('SELECT * FROM usluge ORDER BY naziv ASC');
        return $upit->fetchAll();
    }
}
