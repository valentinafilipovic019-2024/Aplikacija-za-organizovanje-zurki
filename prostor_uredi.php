<?php
require_once __DIR__ . '/klase/Autentikacija.php';
require_once __DIR__ . '/klase/ProstorRepozitorijum.php';

$auth = new Autentikacija();
if (!$auth->jeUlogovan()) {
    header('Location: prijava.php');
    exit;
}
$sesija = $auth->sesija();

// Izmena prostora je dozvoljena samo vlasnicima prostora
if ($sesija->procitaj('uloga') !== 'vlasnik') {
    header('Location: prostori.php');
    exit;
}

$repo    = new ProstorRepozitorijum();
$id      = (int) (isset($_GET['id']) ? $_GET['id'] : 0);
$prostor = $repo->read($id);

if (!$prostor) {
    header('Location: prostori.php');
    exit;
}

$greske = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$sesija->proveriToken(isset($_POST['csrf']) ? $_POST['csrf'] : null)) {
        $greske[] = 'Nevažeći zahtev, osvežite stranicu i pokušajte ponovo.';
    } else {
        $naziv     = trim(isset($_POST['naziv']) ? $_POST['naziv'] : '');
        $adresa    = trim(isset($_POST['adresa']) ? $_POST['adresa'] : '');
        $grad      = trim(isset($_POST['grad']) ? $_POST['grad'] : '');
        $kapacitet = (int) (isset($_POST['kapacitet']) ? $_POST['kapacitet'] : 0);
        $cena      = (float) (isset($_POST['cena_po_satu']) ? $_POST['cena_po_satu'] : 0);

        if ($naziv === '') {
            $greske[] = 'Naziv prostora je obavezan.';
        }
        if ($adresa === '' || $grad === '') {
            $greske[] = 'Adresa i grad su obavezni.';
        }
        if ($kapacitet <= 0) {
            $greske[] = 'Kapacitet mora biti veći od nule.';
        }
        if ($cena < 0) {
            $greske[] = 'Cena po satu ne može biti negativna.';
        }

        if (empty($greske)) {
            $opis = trim(isset($_POST['opis']) ? $_POST['opis'] : '');
            $repo->update($id, [
                'naziv'        => $naziv,
                'adresa'       => $adresa,
                'grad'         => $grad,
                'kapacitet'    => $kapacitet,
                'cena_po_satu' => $cena,
                'opis'         => $opis !== '' ? $opis : null,
            ]);
            header('Location: prostori.php');
            exit;
        }
    }
}

// Vrednosti forme: ako je bilo greške koristi unos, inače podatke iz baze
$vNaziv     = isset($_POST['naziv']) ? $_POST['naziv'] : $prostor->naziv;
$vAdresa    = isset($_POST['adresa']) ? $_POST['adresa'] : $prostor->adresa;
$vGrad      = isset($_POST['grad']) ? $_POST['grad'] : $prostor->grad;
$vKapacitet = isset($_POST['kapacitet']) ? $_POST['kapacitet'] : $prostor->kapacitet;
$vCena      = isset($_POST['cena_po_satu']) ? $_POST['cena_po_satu'] : $prostor->cena_po_satu;
$vOpis      = isset($_POST['opis']) ? $_POST['opis'] : $prostor->opis;

$naslov   = 'Izmena prostora';
$stranica = 'prostori';
require_once __DIR__ . '/delovi/zaglavlje.php';
?>
<div class="row justify-content-center">
  <div class="col-lg-6">
    <div class="card">
      <div class="card-header">Izmena: <?php echo esc($prostor->naziv); ?></div>
      <div class="card-body">
        <?php if ($greske): ?>
          <div class="alert alert-danger">
            <?php echo implode('<br>', array_map('esc', $greske)); ?>
          </div>
        <?php endif; ?>
        <form method="post" novalidate>
          <input type="hidden" name="csrf" value="<?php echo $csrf; ?>">
          <div class="mb-3">
            <label class="form-label" for="naziv">Naziv <span class="text-danger">*</span></label>
            <input type="text" id="naziv" name="naziv" class="form-control" value="<?php echo esc($vNaziv); ?>" required>
          </div>
          <div class="row">
            <div class="col-md-7 mb-3">
              <label class="form-label" for="adresa">Adresa <span class="text-danger">*</span></label>
              <input type="text" id="adresa" name="adresa" class="form-control" value="<?php echo esc($vAdresa); ?>" required>
            </div>
            <div class="col-md-5 mb-3">
              <label class="form-label" for="grad">Grad <span class="text-danger">*</span></label>
              <input type="text" id="grad" name="grad" class="form-control" value="<?php echo esc($vGrad); ?>" required>
            </div>
          </div>
          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label" for="kapacitet">Kapacitet (osoba) <span class="text-danger">*</span></label>
              <input type="number" id="kapacitet" name="kapacitet" class="form-control" min="1"
                     value="<?php echo esc($vKapacitet); ?>" required>
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label" for="cena_po_satu">Cena po satu (din) <span class="text-danger">*</span></label>
              <input type="number" id="cena_po_satu" name="cena_po_satu" class="form-control" min="0" step="0.01"
                     value="<?php echo esc($vCena); ?>" required>
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label" for="opis">Opis</label>
            <textarea id="opis" name="opis" class="form-control" rows="3"><?php echo esc($vOpis); ?></textarea>
          </div>
          <div class="d-flex gap-2">
            <button type="submit" class="btn btn-zurka">Sačuvaj izmene</button>
            <a href="prostori.php" class="btn btn-outline-light rounded-pill">Otkaži</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/delovi/podnozje.php'; ?>
