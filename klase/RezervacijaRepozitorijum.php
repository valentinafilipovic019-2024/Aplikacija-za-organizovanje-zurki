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
        $upit = $this->veza->prepare(
            'INSERT INTO rezervacije
                 (naziv_dogadjaja, prostor_id, tema_id, organizator_id,
                  datum_odrzavanja, vreme_od, vreme_do, broj_gostiju, status, napomena)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        // naziv(s) prostor(i) tema(i) organizator(i) datum(s)
        // vreme_od(s) vreme_do(s) broj_gostiju(i) status(s) napomena(s)
        $upit->bind_param(
            'siiisssiss',
            $podaci['naziv_dogadjaja'],
            $podaci['prostor_id'],
            $podaci['tema_id'],
            $podaci['organizator_id'],
            $podaci['datum_odrzavanja'],
            $podaci['vreme_od'],
            $podaci['vreme_do'],
            $podaci['broj_gostiju'],
            $podaci['status'],
            $podaci['napomena']
        );
        $upit->execute();
        return (int) $this->veza->insert_id;
    }

    public function update(int $id, array $podaci): bool
    {
        $upit = $this->veza->prepare(
            'UPDATE rezervacije
             SET naziv_dogadjaja = ?, prostor_id = ?, tema_id = ?,
                 datum_odrzavanja = ?, vreme_od = ?, vreme_do = ?,
                 broj_gostiju = ?, status = ?, napomena = ?
             WHERE id = ?'
        );
        // bez organizator_id — ko je napravio žurku se izmenom ne menja
        $upit->bind_param(
            'siisssissi',
            $podaci['naziv_dogadjaja'],
            $podaci['prostor_id'],
            $podaci['tema_id'],
            $podaci['datum_odrzavanja'],
            $podaci['vreme_od'],
            $podaci['vreme_do'],
            $podaci['broj_gostiju'],
            $podaci['status'],
            $podaci['napomena'],
            $id
        );
        return $upit->execute();
    }

    /**
     * Lista svih rezervacija sa nazivom prostora, teme i organizatora.
     */
    public function listaj(): array
    {
        $rezultat = $this->veza->query(
            'SELECT r.*, p.naziv AS prostor, p.grad, t.naziv AS tema,
                    k.korisnicko_ime AS organizator
             FROM rezervacije r
             JOIN prostori p ON r.prostor_id = p.id
             LEFT JOIN teme t ON r.tema_id = t.id
             LEFT JOIN korisnici k ON r.organizator_id = k.id
             ORDER BY r.datum_odrzavanja DESC, r.vreme_od DESC'
        );
        return $rezultat->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Žurke koje tek predstoje (za početnu stranu).
     */
    public function predstojece(int $limit = 5): array
    {
        $rezultat = $this->veza->query(
            'SELECT r.*, p.naziv AS prostor, p.grad, t.naziv AS tema
             FROM rezervacije r
             JOIN prostori p ON r.prostor_id = p.id
             LEFT JOIN teme t ON r.tema_id = t.id
             WHERE r.datum_odrzavanja >= CURDATE() AND r.status <> \'otkazana\'
             ORDER BY r.datum_odrzavanja ASC, r.vreme_od ASC
             LIMIT ' . (int) $limit
        );
        return $rezultat->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Kompletni podaci jedne rezervacije: prostor sa cenom i vlasnikom,
     * tema sa doplatom i ime organizatora (za stranu pregleda).
     */
    public function pregled(int $id): ?array
    {
        $upit = $this->veza->prepare(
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
        $upit->bind_param('i', $id);
        $upit->execute();
        $red = $upit->get_result()->fetch_assoc();

        return $red ?: null;
    }

    /**
     * Dodatne usluge zakupljene uz rezervaciju (DJ, ketering...).
     */
    public function usluge(int $rezervacijaId): array
    {
        $upit = $this->veza->prepare(
            'SELECT ru.id AS stavka_id, ru.kolicina, u.naziv, u.cena
             FROM rezervacije_usluge ru
             JOIN usluge u ON ru.usluga_id = u.id
             WHERE ru.rezervacija_id = ?
             ORDER BY u.naziv ASC'
        );
        $upit->bind_param('i', $rezervacijaId);
        $upit->execute();
        return $upit->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Dodaje uslugu uz rezervaciju (ponovni izbor iste usluge
     * samo menja količinu).
     */
    public function dodajUslugu(int $rezervacijaId, int $uslugaId, int $kolicina): bool
    {
        $upit = $this->veza->prepare(
            'INSERT INTO rezervacije_usluge (rezervacija_id, usluga_id, kolicina)
             VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE kolicina = VALUES(kolicina)'
        );
        $upit->bind_param('iii', $rezervacijaId, $uslugaId, $kolicina);
        return $upit->execute();
    }

    /**
     * Uklanja uslugu sa rezervacije.
     */
    public function ukloniUslugu(int $stavkaId): bool
    {
        $upit = $this->veza->prepare('DELETE FROM rezervacije_usluge WHERE id = ?');
        $upit->bind_param('i', $stavkaId);
        return $upit->execute();
    }

    /**
     * Broj potvrđenih rezervacija (za statistiku na početnoj strani).
     */
    public function brojPotvrdjenih(): int
    {
        $rezultat = $this->veza->query("SELECT COUNT(*) FROM rezervacije WHERE status = 'potvrdjena'");
        return (int) $rezultat->fetch_row()[0];
    }
}
