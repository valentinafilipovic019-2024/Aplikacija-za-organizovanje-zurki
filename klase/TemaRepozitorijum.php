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
        $upit = $this->veza->prepare(
            'INSERT INTO teme (naziv, opis, doplata) VALUES (?, ?, ?)'
        );
        $upit->bind_param(
            'ssd',
            $podaci['naziv'],
            $podaci['opis'],
            $podaci['doplata']
        );
        $upit->execute();
        return (int) $this->veza->insert_id;
    }

    public function update(int $id, array $podaci): bool
    {
        $upit = $this->veza->prepare(
            'UPDATE teme SET naziv = ?, opis = ?, doplata = ? WHERE id = ?'
        );
        $upit->bind_param(
            'ssdi',
            $podaci['naziv'],
            $podaci['opis'],
            $podaci['doplata'],
            $id
        );
        return $upit->execute();
    }

    public function listaj(): array
    {
        $rezultat = $this->veza->query('SELECT * FROM teme ORDER BY naziv ASC');
        return $rezultat->fetch_all(MYSQLI_ASSOC);
    }
}
