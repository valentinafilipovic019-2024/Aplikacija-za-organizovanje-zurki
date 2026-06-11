<?php

require_once __DIR__ . '/CrudInterface.php';
require_once __DIR__ . '/Konekcija.php';

/**
 * Apstraktna osnovna klasa za sve repozitorijume.
 *
 * Implementira CrudInterface i obezbeđuje zajedničku funkcionalnost
 * (PDO konekcija, generičko čitanje, brisanje i brojanje redova) koju
 * sve klase naslednice dele. Ovim se demonstrira nasleđivanje (extends)
 * uz implementaciju interfejsa (implements).
 */
abstract class OsnovniRepozitorijum implements CrudInterface
{
    /** @var PDO */
    protected $pdo;

    /** @var string Naziv tabele u bazi (postavlja klasa naslednica) */
    protected $tabela;

    public function __construct()
    {
        $this->pdo = Konekcija::pdo();
    }

    /**
     * Generičko čitanje jednog reda po ID-u.
     * Klasa naslednica preko uObjekat() određuje koji se objekat vraća.
     */
    public function read(int $id)
    {
        $upit = $this->pdo->prepare("SELECT * FROM {$this->tabela} WHERE id = ?");
        $upit->execute([$id]);
        $red = $upit->fetch();
        return $red ? $this->uObjekat($red) : null;
    }

    /**
     * Generičko brisanje reda po ID-u.
     */
    public function delete(int $id): bool
    {
        $upit = $this->pdo->prepare("DELETE FROM {$this->tabela} WHERE id = ?");
        return $upit->execute([$id]);
    }

    /**
     * Generičko listanje svih redova (naslednice mogu da pregaze
     * ovu metodu kada im je potreban JOIN sa drugim tabelama).
     */
    public function listaj(): array
    {
        $upit = $this->pdo->query("SELECT * FROM {$this->tabela} ORDER BY id DESC");
        return $upit->fetchAll();
    }

    /**
     * Vraća ukupan broj redova u tabeli (za statistiku na početnoj strani).
     */
    public function ukupno(): int
    {
        return (int) $this->pdo->query("SELECT COUNT(*) FROM {$this->tabela}")->fetchColumn();
    }

    /**
     * Svaka klasa naslednica definiše kako se red iz baze
     * pretvara u odgovarajući model objekat.
     */
    abstract protected function uObjekat(array $red);
}
