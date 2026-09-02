<?php
require_once __DIR__ . '/klase/Autentikacija.php';
require_once __DIR__ . '/klase/UslugaRepozitorijum.php';

$auth = new Autentikacija();
if (!$auth->jeUlogovan()) {
    header('Location: prijava.php');
    exit;
}
$sesija = $auth->sesija();

$repo   = new UslugaRepozitorijum();
$id     = (int) (isset($_GET['id']) ? $_GET['id'] : 0);
$usluga = $repo->read($id);

if (!$usluga) {
    header('Location: usluge.php');
    exit;
}

$greske = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$sesija->proveriToken(isset($_POST['csrf']) ? $_POST['csrf'] : null)) {
        $greske[] = 'Nevažeći zahtev, osvežite stranicu i pokušajte ponovo.';
    } else {
        $naziv = trim(isset($_POST['naziv']) ? $_POST['naziv'] : '');
        $cena  = (float) (isset($_POST['cena']) ? $_POST['cena'] : 0);

        if ($naziv === '') {
            $greske[] = 'Naziv usluge je obavezan.';
        }
        if ($cena < 0) {
            $greske[] = 'Cena ne može biti negativna.';
        }

        if (empty($greske)) {
            $opis = trim(isset($_POST['opis']) ? $_POST['opis'] : '');
            $repo->update($id, [
                'naziv' => $naziv,
                'opis'  => $opis !== '' ? $opis : null,
                'cena'  => $cena,
            ]);
            header('Location: usluge.php');
            exit;
        }
    }
}

// Vrednosti forme: ako je bilo greške koristi unos, inače podatke iz baze
$vNaziv = isset($_POST['naziv']) ? $_POST['naziv'] : $usluga->naziv;
$vCena  = isset($_POST['cena']) ? $_POST['cena'] : $usluga->cena;
$vOpis  = isset($_POST['opis']) ? $_POST['opis'] : $usluga->opis;

$naslov   = 'Izmena usluge';
$stranica = 'usluge';
require_once __DIR__ . '/delovi/zaglavlje.php';
?>
<div class="row justify-content-center">
  <div class="col-lg-5">
    <div class="card">
      <div class="card-header">Izmena: <?php echo esc($usluga->naziv); ?></div>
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
          <div class="mb-3">
            <label class="form-label" for="cena">Cena (din) <span class="text-danger">*</span></label>
            <input type="number" id="cena" name="cena" class="form-control" min="0" step="0.01"
                   value="<?php echo esc($vCena); ?>" required>
          </div>
          <div class="mb-3">
            <label class="form-label" for="opis">Opis</label>
            <textarea id="opis" name="opis" class="form-control" rows="3"><?php echo esc($vOpis); ?></textarea>
          </div>
          <div class="d-flex gap-2">
            <button type="submit" class="btn btn-zurka">Sačuvaj izmene</button>
            <a href="usluge.php" class="btn btn-outline-light rounded-pill">Otkaži</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/delovi/podnozje.php'; ?>
