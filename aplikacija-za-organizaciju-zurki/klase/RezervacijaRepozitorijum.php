<?php

require_once __DIR__ . '/OsnovniRepozitorijum.php';
require_once __DIR__ . '/Rezervacija.php';

/**
 * Repozitorijum za rad sa tabelom rezervacija
 * (CRUD operacije + dodatne usluge uz rezervaciju).
 */
class RezervacijaRepozitorijum extends OsnovniRepozitorijum
{
    protected $tabela = 'rezervacije';

    protected function uObjekat(array $red)
    {
        return new Rezervacija($red);
    }

    public function create(array $podaci)
    {
        $upit = $this->pdo->prepare(
            'INSERT INTO rezervacije
                 (naziv_dogadjaja, prostor_id, tema_id, organizator_id,
                  datum_odrzavanja, vreme_od, vreme_do, broj_gostiju, status, napomena)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $upit->execute([
            $podaci['naziv_dogadjaja'],
            $podaci['prostor_id'],
            $podaci['tema_id'],
            $podaci['organizator_id'],
            $podaci['datum_odrzavanja'],
            $podaci['vreme_od'],
            $podaci['vreme_do'],
            $podaci['broj_gostiju'],
            $podaci['status'],
            $podaci['napomena'],
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, array $podaci): bool
    {
        $upit = $this->pdo->prepare(
            'UPDATE rezervacije
             SET naziv_dogadjaja = ?, prostor_id = ?, tema_id = ?,
                 datum_odrzavanja = ?, vreme_od = ?, vreme_do = ?,
                 broj_gostiju = ?, status = ?, napomena = ?
             WHERE id = ?'
        );
        return $upit->execute([
            $podaci['naziv_dogadjaja'],
            $podaci['prostor_id'],
            $podaci['tema_id'],
            $podaci['datum_odrzavanja'],
            $podaci['vreme_od'],
            $podaci['vreme_do'],
            $podaci['broj_gostiju'],
            $podaci['status'],
            $podaci['napomena'],
            $id,
        ]);
    }

    /**
     * Lista svih rezervacija sa nazivom prostora, teme i organizatora.
     */
    public function listaj(): array
    {
        $upit = $this->pdo->query(
            'SELECT r.*, p.naziv AS prostor, p.grad, t.naziv AS tema,
                    k.korisnicko_ime AS organizator
             FROM rezervacije r
             JOIN prostori p ON r.prostor_id = p.id
             LEFT JOIN teme t ON r.tema_id = t.id
             LEFT JOIN korisnici k ON r.organizator_id = k.id
             ORDER BY r.datum_odrzavanja DESC, r.vreme_od DESC'
        );
        return $upit->fetchAll();
    }

    /**
     * Žurke koje tek predstoje (za početnu stranu).
     */
    public function predstojece(int $limit = 5): array
    {
        $upit = $this->pdo->query(
            'SELECT r.*, p.naziv AS prostor, p.grad, t.naziv AS tema
             FROM rezervacije r
             JOIN prostori p ON r.prostor_id = p.id
             LEFT JOIN teme t ON r.tema_id = t.id
             WHERE r.datum_odrzavanja >= CURDATE() AND r.status <> \'otkazana\'
             ORDER BY r.datum_odrzavanja ASC, r.vreme_od ASC
             LIMIT ' . (int) $limit
        );
        return $upit->fetchAll();
    }

    /**
     * Kompletni podaci jedne rezervacije: prostor sa cenom i vlasnikom,
     * tema sa doplatom i ime organizatora (za stranu pregleda).
     */
    public function pregled(int $id): ?array
    {
        $upit = $this->pdo->prepare(
            'SELECT r.*, p.naziv AS prostor, p.adresa, p.grad, p.kapacitet,
                    p.cena_po_satu, v.korisnicko_ime AS vlasnik,
                    t.naziv AS tema, t.doplata,
                    k.korisnicko_ime AS organizator
             FROM rezervacije r
             JOIN prostori p ON r.prostor_id = p.id
             LEFT JOIN korisnici v ON p.vlasnik_id = v.id
             LEFT JOIN teme t ON r.tema_id = t.id
             LEFT JOIN korisnici k ON r.organizator_id = k.id
             WHERE r.id = ?'
        );
        $upit->execute([$id]);
        $red = $upit->fetch();
        return $red ?: null;
    }

    /**
     * Dodatne usluge zakupljene uz rezervaciju (DJ, ketering...).
     */
    public function usluge(int $rezervacijaId): array
    {
        $upit = $this->pdo->prepare(
            'SELECT ru.id AS stavka_id, ru.kolicina, u.naziv, u.cena
             FROM rezervacije_usluge ru
             JOIN usluge u ON ru.usluga_id = u.id
             WHERE ru.rezervacija_id = ?
             ORDER BY u.naziv ASC'
        );
        $upit->execute([$rezervacijaId]);
        return $upit->fetchAll();
    }

    /**
     * Dodaje uslugu uz rezervaciju (ponovni izbor iste usluge
     * samo menja količinu).
     */
    public function dodajUslugu(int $rezervacijaId, int $uslugaId, int $kolicina): bool
    {
        $upit = $this->pdo->prepare(
            'INSERT INTO rezervacije_usluge (rezervacija_id, usluga_id, kolicina)
             VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE kolicina = VALUES(kolicina)'
        );
        return $upit->execute([$rezervacijaId, $uslugaId, $kolicina]);
    }

    /**
     * Uklanja uslugu sa rezervacije.
     */
    public function ukloniUslugu(int $stavkaId): bool
    {
        $upit = $this->pdo->prepare('DELETE FROM rezervacije_usluge WHERE id = ?');
        return $upit->execute([$stavkaId]);
    }

    /**
     * Broj potvrđenih rezervacija (za statistiku na početnoj strani).
     */
    public function brojPotvrdjenih(): int
    {
        return (int) $this->pdo
            ->query("SELECT COUNT(*) FROM rezervacije WHERE status = 'potvrdjena'")
            ->fetchColumn();
    }
}
