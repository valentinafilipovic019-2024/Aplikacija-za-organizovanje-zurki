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
$greske = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$sesija->proveriToken(isset($_POST['csrf']) ? $_POST['csrf'] : null)) {
        $greske[] = 'Nevažeći zahtev, osvežite stranicu i pokušajte ponovo.';
    } elseif (isset($_POST['obrisi'])) {
        $repo->delete((int) $_POST['obrisi']);
        header('Location: usluge.php');
        exit;
    } elseif (isset($_POST['dodaj'])) {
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
            $repo->create([
                'naziv' => $naziv,
                'opis'  => $opis !== '' ? $opis : null,
                'cena'  => $cena,
            ]);
            header('Location: usluge.php');
            exit;
        }
    }
}

$lista        = $repo->listaj();
$prikaziFormu = !empty($greske);

$naslov   = 'Cenovnik usluga';
$stranica = 'usluge';
require_once __DIR__ . '/delovi/zaglavlje.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <p class="text-secondary mb-0">Dodatne usluge koje se mogu zakupiti uz rezervaciju (DJ, ketering, fotograf...).</p>
  <button class="btn btn-zurka" type="button" data-bs-toggle="collapse" data-bs-target="#formaNova">
    &#10133; Nova usluga
  </button>
</div>

<div class="collapse <?php echo $prikaziFormu ? 'show' : ''; ?> mb-4" id="formaNova">
  <div class="card">
    <div class="card-header">Nova usluga</div>
    <div class="card-body">
      <?php if ($greske): ?>
        <div class="alert alert-danger">
          <?php echo implode('<br>', array_map('esc', $greske)); ?>
        </div>
      <?php endif; ?>
      <form method="post" novalidate>
        <input type="hidden" name="csrf" value="<?php echo $csrf; ?>">
        <div class="row">
          <div class="col-md-4 mb-3">
            <label class="form-label" for="naziv">Naziv <span class="text-danger">*</span></label>
            <input type="text" id="naziv" name="naziv" class="form-control"
                   value="<?php echo esc(isset($_POST['naziv']) ? $_POST['naziv'] : ''); ?>" required>
          </div>
          <div class="col-md-3 mb-3">
            <label class="form-label" for="cena">Cena (din) <span class="text-danger">*</span></label>
            <input type="number" id="cena" name="cena" class="form-control" min="0" step="0.01"
                   value="<?php echo esc(isset($_POST['cena']) ? $_POST['cena'] : ''); ?>" required>
          </div>
          <div class="col-md-5 mb-3">
            <label class="form-label" for="opis">Opis</label>
            <input type="text" id="opis" name="opis" class="form-control"
                   value="<?php echo esc(isset($_POST['opis']) ? $_POST['opis'] : ''); ?>">
          </div>
        </div>
        <button type="submit" name="dodaj" value="1" class="btn btn-zurka">Sačuvaj uslugu</button>
      </form>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-header">Cenovnik</div>
  <div class="card-body table-responsive">
    <?php if (empty($lista)): ?>
      <p class="text-secondary mb-0">Još uvek nema usluga u cenovniku.</p>
    <?php else: ?>
      <table class="table align-middle mb-0">
        <thead>
          <tr>
            <th>#</th>
            <th>Naziv</th>
            <th>Opis</th>
            <th>Cena</th>
            <th class="text-end">Akcije</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($lista as $u): ?>
            <tr>
              <td><?php echo (int) $u['id']; ?></td>
              <td><?php echo esc($u['naziv']); ?></td>
              <td><?php echo esc(!empty($u['opis']) ? $u['opis'] : '-'); ?></td>
              <td><?php echo dinari($u['cena']); ?></td>
              <td class="text-end text-nowrap">
                <a href="usluga_uredi.php?id=<?php echo (int) $u['id']; ?>" class="btn btn-sm btn-outline-warning rounded-pill">Izmeni</a>
                <form method="post" class="d-inline" onsubmit="return confirm('Obrisati uslugu iz cenovnika?');">
                  <input type="hidden" name="csrf" value="<?php echo $csrf; ?>">
                  <button type="submit" name="obrisi" value="<?php echo (int) $u['id']; ?>" class="btn btn-sm btn-outline-danger rounded-pill">Obriši</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</div>
<?php require_once __DIR__ . '/delovi/podnozje.php'; ?>
