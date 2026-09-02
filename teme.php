<?php
require_once __DIR__ . '/klase/Autentikacija.php';
require_once __DIR__ . '/klase/TemaRepozitorijum.php';

$auth = new Autentikacija();
if (!$auth->jeUlogovan()) {
    header('Location: prijava.php');
    exit;
}
$sesija = $auth->sesija();

$repo   = new TemaRepozitorijum();
$greske = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$sesija->proveriToken(isset($_POST['csrf']) ? $_POST['csrf'] : null)) {
        $greske[] = 'Nevažeći zahtev, osvežite stranicu i pokušajte ponovo.';
    } elseif (isset($_POST['obrisi'])) {
        $repo->delete((int) $_POST['obrisi']);
        header('Location: teme.php');
        exit;
    } elseif (isset($_POST['dodaj'])) {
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
            $repo->create([
                'naziv'   => $naziv,
                'opis'    => $opis !== '' ? $opis : null,
                'doplata' => $doplata,
            ]);
            header('Location: teme.php');
            exit;
        }
    }
}

$lista        = $repo->listaj();
$prikaziFormu = !empty($greske);

$naslov   = 'Teme žurki';
$stranica = 'teme';
require_once __DIR__ . '/delovi/zaglavlje.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <p class="text-secondary mb-0">Tematske dekoracije koje se mogu izabrati uz rezervaciju.</p>
  <button class="btn btn-zurka" type="button" data-bs-toggle="collapse" data-bs-target="#formaNova">
    &#10133; Nova tema
  </button>
</div>

<div class="collapse <?php echo $prikaziFormu ? 'show' : ''; ?> mb-4" id="formaNova">
  <div class="card">
    <div class="card-header">Nova tema</div>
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
            <label class="form-label" for="doplata">Doplata (din)</label>
            <input type="number" id="doplata" name="doplata" class="form-control" min="0" step="0.01"
                   value="<?php echo esc(isset($_POST['doplata']) ? $_POST['doplata'] : '0'); ?>">
          </div>
          <div class="col-md-5 mb-3">
            <label class="form-label" for="opis">Opis</label>
            <input type="text" id="opis" name="opis" class="form-control"
                   value="<?php echo esc(isset($_POST['opis']) ? $_POST['opis'] : ''); ?>">
          </div>
        </div>
        <button type="submit" name="dodaj" value="1" class="btn btn-zurka">Sačuvaj temu</button>
      </form>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-header">Sve teme</div>
  <div class="card-body table-responsive">
    <?php if (empty($lista)): ?>
      <p class="text-secondary mb-0">Još uvek nema unetih tema.</p>
    <?php else: ?>
      <table class="table align-middle mb-0">
        <thead>
          <tr>
            <th>#</th>
            <th>Naziv</th>
            <th>Opis</th>
            <th>Doplata</th>
            <th class="text-end">Akcije</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($lista as $t): ?>
            <tr>
              <td><?php echo (int) $t['id']; ?></td>
              <td><?php echo esc($t['naziv']); ?></td>
              <td><?php echo esc(!empty($t['opis']) ? $t['opis'] : '-'); ?></td>
              <td><?php echo dinari($t['doplata']); ?></td>
              <td class="text-end text-nowrap">
                <a href="tema_uredi.php?id=<?php echo (int) $t['id']; ?>" class="btn btn-sm btn-outline-warning rounded-pill">Izmeni</a>
                <form method="post" class="d-inline" onsubmit="return confirm('Obrisati temu?');">
                  <input type="hidden" name="csrf" value="<?php echo $csrf; ?>">
                  <button type="submit" name="obrisi" value="<?php echo (int) $t['id']; ?>" class="btn btn-sm btn-outline-danger rounded-pill">Obriši</button>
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
