<?php

require_once __DIR__ . '/CrudInterface.php';
require_once __DIR__ . '/Konekcija.php';

/**
 * Apstraktna osnovna klasa za sve repozitorijume.
 *
 * Implementira CrudInterface i obezbeđuje zajedničku funkcionalnost
 * (mysqli konekcija, generičko čitanje, brisanje i brojanje redova) koju
 * sve klase naslednice dele. Ovim se demonstrira nasleđivanje (extends)
 * uz implementaciju interfejsa (implements).
 */
abstract class OsnovniRepozitorijum implements CrudInterface
{
    /** @var mysqli */
    protected $veza;

    /** @var string Naziv tabele u bazi (postavlja klasa naslednica) */
    protected $tabela;

    public function __construct()
    {
        $this->veza = Konekcija::veza();
    }

    /**
     * Generičko čitanje jednog reda po ID-u.
     * Klasa naslednica preko uObjekat() određuje koji se objekat vraća.
     */
    public function read(int $id)
    {
        $upit = $this->veza->prepare("SELECT * FROM {$this->tabela} WHERE id = ?");
        $upit->bind_param('i', $id);
        $upit->execute();
        $red = $upit->get_result()->fetch_assoc();
        return $red ? $this->uObjekat($red) : null;
    }

    /**
     * Generičko brisanje reda po ID-u.
     */
    public function delete(int $id): bool
    {
        $upit = $this->veza->prepare("DELETE FROM {$this->tabela} WHERE id = ?");
        $upit->bind_param('i', $id);
        return $upit->execute();
    }

    /**
     * Generičko listanje svih redova (naslednice mogu da pregaze
     * ovu metodu kada im je potreban JOIN sa drugim tabelama).
     */
    public function listaj(): array
    {
        $rezultat = $this->veza->query("SELECT * FROM {$this->tabela} ORDER BY id DESC");
        return $rezultat->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Vraća ukupan broj redova u tabeli (za statistiku na početnoj strani).
     */
    public function ukupno(): int
    {
        $rezultat = $this->veza->query("SELECT COUNT(*) FROM {$this->tabela}");
        return (int) $rezultat->fetch_row()[0];
    }

    /**
     * Svaka klasa naslednica definiše kako se red iz baze
     * pretvara u odgovarajući model objekat.
     */
    abstract protected function uObjekat(array $red);
}
