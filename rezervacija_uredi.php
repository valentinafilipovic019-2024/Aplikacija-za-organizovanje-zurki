<?php
require_once __DIR__ . '/klase/Autentikacija.php';
require_once __DIR__ . '/klase/RezervacijaRepozitorijum.php';
require_once __DIR__ . '/klase/ProstorRepozitorijum.php';
require_once __DIR__ . '/klase/TemaRepozitorijum.php';

$auth = new Autentikacija();
if (!$auth->jeUlogovan()) {
    header('Location: prijava.php');
    exit;
}
$sesija = $auth->sesija();

$repo        = new RezervacijaRepozitorijum();
$prostorRepo = new ProstorRepozitorijum();
$id          = (int) (isset($_GET['id']) ? $_GET['id'] : 0);
$rezervacija = $repo->read($id);

if (!$rezervacija) {
    header('Location: rezervacije.php');
    exit;
}

$greske = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$sesija->proveriToken(isset($_POST['csrf']) ? $_POST['csrf'] : null)) {
        $greske[] = 'Nevažeći zahtev, osvežite stranicu i pokušajte ponovo.';
    } else {
        $naziv       = trim(isset($_POST['naziv_dogadjaja']) ? $_POST['naziv_dogadjaja'] : '');
        $prostorId   = (int) (isset($_POST['prostor_id']) ? $_POST['prostor_id'] : 0);
        $datum       = isset($_POST['datum_odrzavanja']) ? $_POST['datum_odrzavanja'] : '';
        $od          = isset($_POST['vreme_od']) ? $_POST['vreme_od'] : '';
        $do          = isset($_POST['vreme_do']) ? $_POST['vreme_do'] : '';
        $brojGostiju = (int) (isset($_POST['broj_gostiju']) ? $_POST['broj_gostiju'] : 0);
        $status      = isset($_POST['status']) ? $_POST['status'] : 'na_cekanju';

        if ($naziv === '') {
            $greske[] = 'Naziv žurke je obavezan.';
        }
        if ($prostorId <= 0) {
            $greske[] = 'Izaberite prostor.';
        }
        if ($datum === '') {
            $greske[] = 'Datum održavanja je obavezan.';
        }
        if ($od === '' || $do === '') {
            $greske[] = 'Vreme početka i završetka je obavezno.';
        } elseif ($do <= $od) {
            $greske[] = 'Vreme završetka mora biti posle vremena početka.';
        }
        if ($brojGostiju <= 0) {
            $greske[] = 'Broj gostiju mora biti veći od nule.';
        }
        if (!in_array($status, ['na_cekanju', 'potvrdjena', 'otkazana'], true)) {
            $greske[] = 'Nepoznat status rezervacije.';
        }

        if (empty($greske)) {
            $prostor = $prostorRepo->read($prostorId);
            if ($prostor && $brojGostiju > $prostor->kapacitet) {
                $greske[] = "Prostor \"{$prostor->naziv}\" prima najviše {$prostor->kapacitet} gostiju.";
            }
        }

        if (empty($greske)) {
            $temaId   = (int) (isset($_POST['tema_id']) ? $_POST['tema_id'] : 0);
            $napomena = trim(isset($_POST['napomena']) ? $_POST['napomena'] : '');
            $repo->update($id, [
                'naziv_dogadjaja'  => $naziv,
                'prostor_id'       => $prostorId,
                'tema_id'          => $temaId > 0 ? $temaId : null,
                'datum_odrzavanja' => $datum,
                'vreme_od'         => $od,
                'vreme_do'         => $do,
                'broj_gostiju'     => $brojGostiju,
                'status'           => $status,
                'napomena'         => $napomena !== '' ? $napomena : null,
            ]);
            header('Location: rezervacije.php');
            exit;
        }
    }
}

$listaProstora = $prostorRepo->listaj();
$listaTema     = (new TemaRepozitorijum())->listaj();

// Vrednosti forme: ako je bilo greške koristi unos, inače podatke iz baze
$vNaziv    = isset($_POST['naziv_dogadjaja']) ? $_POST['naziv_dogadjaja'] : $rezervacija->naziv_dogadjaja;
$vProstor  = isset($_POST['prostor_id']) ? (int) $_POST['prostor_id'] : (int) $rezervacija->prostor_id;
$vTema     = isset($_POST['tema_id']) ? (int) $_POST['tema_id'] : (int) $rezervacija->tema_id;
$vDatum    = isset($_POST['datum_odrzavanja']) ? $_POST['datum_odrzavanja'] : $rezervacija->datum_odrzavanja;
$vOd       = isset($_POST['vreme_od']) ? $_POST['vreme_od'] : substr($rezervacija->vreme_od, 0, 5);
$vDo       = isset($_POST['vreme_do']) ? $_POST['vreme_do'] : substr($rezervacija->vreme_do, 0, 5);
$vGostiju  = isset($_POST['broj_gostiju']) ? $_POST['broj_gostiju'] : $rezervacija->broj_gostiju;
$vStatus   = isset($_POST['status']) ? $_POST['status'] : $rezervacija->status;
$vNapomena = isset($_POST['napomena']) ? $_POST['napomena'] : $rezervacija->napomena;

$naslov   = 'Izmena rezervacije';
$stranica = 'rezervacije';
require_once __DIR__ . '/delovi/zaglavlje.php';
?>
<div class="row justify-content-center">
  <div class="col-lg-7">
    <div class="card">
      <div class="card-header">Izmena: <?php echo esc($rezervacija->naziv_dogadjaja); ?></div>
      <div class="card-body">
        <?php if ($greske): ?>
          <div class="alert alert-danger">
            <?php echo implode('<br>', array_map('esc', $greske)); ?>
          </div>
        <?php endif; ?>
        <form method="post" novalidate>
          <input type="hidden" name="csrf" value="<?php echo $csrf; ?>">
          <div class="mb-3">
            <label class="form-label" for="naziv_dogadjaja">Naziv žurke <span class="text-danger">*</span></label>
            <input type="text" id="naziv_dogadjaja" name="naziv_dogadjaja" class="form-control"
                   value="<?php echo esc($vNaziv); ?>" required>
          </div>
          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label" for="prostor_id">Prostor <span class="text-danger">*</span></label>
              <select id="prostor_id" name="prostor_id" class="form-select" required>
                <option value="">— izaberite —</option>
                <?php foreach ($listaProstora as $p): ?>
                  <option value="<?php echo (int) $p['id']; ?>" <?php echo $vProstor === (int) $p['id'] ? 'selected' : ''; ?>>
                    <?php echo esc($p['naziv'] . ' (' . $p['grad'] . ', do ' . $p['kapacitet'] . ' osoba)'); ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label" for="tema_id">Tema</label>
              <select id="tema_id" name="tema_id" class="form-select">
                <option value="">— bez teme —</option>
                <?php foreach ($listaTema as $t): ?>
                  <option value="<?php echo (int) $t['id']; ?>" <?php echo $vTema === (int) $t['id'] ? 'selected' : ''; ?>>
                    <?php echo esc($t['naziv']); ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="row">
            <div class="col-md-4 mb-3">
              <label class="form-label" for="datum_odrzavanja">Datum <span class="text-danger">*</span></label>
              <input type="date" id="datum_odrzavanja" name="datum_odrzavanja" class="form-control"
                     value="<?php echo esc($vDatum); ?>" required>
            </div>
            <div class="col-md-2 mb-3">
              <label class="form-label" for="vreme_od">Od <span class="text-danger">*</span></label>
              <input type="time" id="vreme_od" name="vreme_od" class="form-control" value="<?php echo esc($vOd); ?>" required>
            </div>
            <div class="col-md-2 mb-3">
              <label class="form-label" for="vreme_do">Do <span class="text-danger">*</span></label>
              <input type="time" id="vreme_do" name="vreme_do" class="form-control" value="<?php echo esc($vDo); ?>" required>
            </div>
            <div class="col-md-4 mb-3">
              <label class="form-label" for="broj_gostiju">Broj gostiju <span class="text-danger">*</span></label>
              <input type="number" id="broj_gostiju" name="broj_gostiju" class="form-control" min="1"
                     value="<?php echo esc($vGostiju); ?>" required>
            </div>
          </div>
          <div class="row">
            <div class="col-md-4 mb-3">
              <label class="form-label" for="status">Status</label>
              <select id="status" name="status" class="form-select">
                <option value="na_cekanju" <?php echo $vStatus === 'na_cekanju' ? 'selected' : ''; ?>>Na čekanju</option>
                <option value="potvrdjena" <?php echo $vStatus === 'potvrdjena' ? 'selected' : ''; ?>>Potvrđena</option>
                <option value="otkazana" <?php echo $vStatus === 'otkazana' ? 'selected' : ''; ?>>Otkazana</option>
              </select>
            </div>
            <div class="col-md-8 mb-3">
              <label class="form-label" for="napomena">Napomena</label>
              <input type="text" id="napomena" name="napomena" class="form-control" value="<?php echo esc($vNapomena); ?>">
            </div>
          </div>
          <div class="d-flex gap-2">
            <button type="submit" class="btn btn-zurka">Sačuvaj izmene</button>
            <a href="rezervacije.php" class="btn btn-outline-light rounded-pill">Otkaži</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/delovi/podnozje.php'; ?>
