<?php

require_once __DIR__ . '/OsnovniRepozitorijum.php';
require_once __DIR__ . '/Tema.php';

/**
 * Repozitorijum za rad sa tabelom tema žurki (CRUD operacije).
 */
class TemaRepozitorijum extends OsnovniRepozitorijum
{
    protected $tabela = 'teme';

    protected function uObjekat(array $red)
    {
        return new Tema($red);
    }

    public function create(array $podaci)
    {
        $upit = $this->pdo->prepare(
            'INSERT INTO teme (naziv, opis, doplata) VALUES (?, ?, ?)'
        );
        $upit->execute([
            $podaci['naziv'],
            $podaci['opis'],
            $podaci['doplata'],
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, array $podaci): bool
    {
        $upit = $this->pdo->prepare(
            'UPDATE teme SET naziv = ?, opis = ?, doplata = ? WHERE id = ?'
        );
        return $upit->execute([
            $podaci['naziv'],
            $podaci['opis'],
            $podaci['doplata'],
            $id,
        ]);
    }

    public function listaj(): array
    {
        $upit = $this->pdo->query('SELECT * FROM teme ORDER BY naziv ASC');
        return $upit->fetchAll();
    }
}
