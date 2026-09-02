<?php
require_once __DIR__ . '/klase/Autentikacija.php';
require_once __DIR__ . '/klase/TemaRepozitorijum.php';

$auth = new Autentikacija();
if (!$auth->jeUlogovan()) {
    header('Location: prijava.php');
    exit;
}
$sesija = $auth->sesija();

$repo = new TemaRepozitorijum();
$id   = (int) (isset($_GET['id']) ? $_GET['id'] : 0);
$tema = $repo->read($id);

if (!$tema) {
    header('Location: teme.php');
    exit;
}

$greske = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$sesija->proveriToken(isset($_POST['csrf']) ? $_POST['csrf'] : null)) {
        $greske[] = 'Nevažeći zahtev, osvežite stranicu i pokušajte ponovo.';
    } else {
        $naziv   = trim(isset($_POST['naziv']) ? $_POST['naziv'] : '');
        $doplata = (float) (isset($_POST['doplata']) ? $_POST['doplata'] : 0);

        if ($naziv === '') {
            $greske[] = 'Naziv teme je obavezan.';
        }
        if ($doplata < 0) {
            $greske[] = 'Doplata ne može biti negativna.';
        }

        if (empty($greske)) {
            $opis = trim(isset($_POST['opis']) ? $_POST['opis'] : '');
            $repo->update($id, [
                'naziv'   => $naziv,
                'opis'    => $opis !== '' ? $opis : null,
                'doplata' => $doplata,
            ]);
            header('Location: teme.php');
            exit;
        }
    }
}

// Vrednosti forme: ako je bilo greške koristi unos, inače podatke iz baze
$vNaziv   = isset($_POST['naziv']) ? $_POST['naziv'] : $tema->naziv;
$vDoplata = isset($_POST['doplata']) ? $_POST['doplata'] : $tema->doplata;
$vOpis    = isset($_POST['opis']) ? $_POST['opis'] : $tema->opis;

$naslov   = 'Izmena teme';
$stranica = 'teme';
require_once __DIR__ . '/delovi/zaglavlje.php';
?>
<div class="row justify-content-center">
  <div class="col-lg-5">
    <div class="card">
      <div class="card-header">Izmena: <?php echo esc($tema->naziv); ?></div>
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
            <label class="form-label" for="doplata">Doplata (din)</label>
            <input type="number" id="doplata" name="doplata" class="form-control" min="0" step="0.01"
                   value="<?php echo esc($vDoplata); ?>">
          </div>
          <div class="mb-3">
            <label class="form-label" for="opis">Opis</label>
            <textarea id="opis" name="opis" class="form-control" rows="3"><?php echo esc($vOpis); ?></textarea>
          </div>
          <div class="d-flex gap-2">
            <button type="submit" class="btn btn-zurka">Sačuvaj izmene</button>
            <a href="teme.php" class="btn btn-outline-light rounded-pill">Otkaži</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/delovi/podnozje.php'; ?>
