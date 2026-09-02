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
$greske      = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$sesija->proveriToken(isset($_POST['csrf']) ? $_POST['csrf'] : null)) {
        $greske[] = 'Nevažeći zahtev, osvežite stranicu i pokušajte ponovo.';
    } elseif (isset($_POST['obrisi'])) {
        $repo->delete((int) $_POST['obrisi']);
        header('Location: rezervacije.php');
        exit;
    } elseif (isset($_POST['dodaj'])) {
        $naziv       = trim(isset($_POST['naziv_dogadjaja']) ? $_POST['naziv_dogadjaja'] : '');
        $prostorId   = (int) (isset($_POST['prostor_id']) ? $_POST['prostor_id'] : 0);
        $datum       = isset($_POST['datum_odrzavanja']) ? $_POST['datum_odrzavanja'] : '';
        $od          = isset($_POST['vreme_od']) ? $_POST['vreme_od'] : '';
        $do          = isset($_POST['vreme_do']) ? $_POST['vreme_do'] : '';
        $brojGostiju = (int) (isset($_POST['broj_gostiju']) ? $_POST['broj_gostiju'] : 0);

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

        // Provera kapaciteta izabranog prostora
        if (empty($greske)) {
            $prostor = $prostorRepo->read($prostorId);
            if ($prostor && $brojGostiju > $prostor->kapacitet) {
                $greske[] = "Prostor \"{$prostor->naziv}\" prima najviše {$prostor->kapacitet} gostiju.";
            }
        }

        if (empty($greske)) {
            $temaId   = (int) (isset($_POST['tema_id']) ? $_POST['tema_id'] : 0);
            $napomena = trim(isset($_POST['napomena']) ? $_POST['napomena'] : '');
            $repo->create([
                'naziv_dogadjaja'  => $naziv,
                'prostor_id'       => $prostorId,
                'tema_id'          => $temaId > 0 ? $temaId : null,
                'organizator_id'   => $sesija->procitaj('korisnik_id'),
                'datum_odrzavanja' => $datum,
                'vreme_od'         => $od,
                'vreme_do'         => $do,
                'broj_gostiju'     => $brojGostiju,
                'status'           => 'na_cekanju',
                'napomena'         => $napomena !== '' ? $napomena : null,
            ]);
            header('Location: rezervacije.php');
            exit;
        }
    }
}

$lista        = $repo->listaj();
$listaProstora = $prostorRepo->listaj();
$listaTema    = (new TemaRepozitorijum())->listaj();
$prikaziFormu = !empty($greske);

$naslov   = 'Rezervacije';
$stranica = 'rezervacije';
require_once __DIR__ . '/delovi/zaglavlje.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <p class="text-secondary mb-0">Sve zakazane žurke i privatna okupljanja.</p>
  <button class="btn btn-zurka" type="button" data-bs-toggle="collapse" data-bs-target="#formaNova">
    &#10133; Nova rezervacija
  </button>
</div>

<div class="collapse <?php echo $prikaziFormu ? 'show' : ''; ?> mb-4" id="formaNova">
  <div class="card">
    <div class="card-header">Nova rezervacija</div>
    <div class="card-body">
      <?php if ($greske): ?>
        <div class="alert alert-danger">
          <?php echo implode('<br>', array_map('esc', $greske)); ?>
        </div>
      <?php endif; ?>
      <form method="post" novalidate>
        <input type="hidden" name="csrf" value="<?php echo $csrf; ?>">
        <div class="row">
          <div class="col-md-6 mb-3">
            <label class="form-label" for="naziv_dogadjaja">Naziv žurke <span class="text-danger">*</span></label>
            <input type="text" id="naziv_dogadjaja" name="naziv_dogadjaja" class="form-control"
                   value="<?php echo esc(isset($_POST['naziv_dogadjaja']) ? $_POST['naziv_dogadjaja'] : ''); ?>" required>
          </div>
          <div class="col-md-3 mb-3">
            <label class="form-label" for="prostor_id">Prostor <span class="text-danger">*</span></label>
            <select id="prostor_id" name="prostor_id" class="form-select" required>
              <option value="">— izaberite —</option>
              <?php foreach ($listaProstora as $p): ?>
                <option value="<?php echo (int) $p['id']; ?>"
                  <?php echo (isset($_POST['prostor_id']) && (int) $_POST['prostor_id'] === (int) $p['id']) ? 'selected' : ''; ?>>
                  <?php echo esc($p['naziv'] . ' (' . $p['grad'] . ', do ' . $p['kapacitet'] . ' osoba)'); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-3 mb-3">
            <label class="form-label" for="tema_id">Tema</label>
            <select id="tema_id" name="tema_id" class="form-select">
              <option value="">— bez teme —</option>
              <?php foreach ($listaTema as $t): ?>
                <option value="<?php echo (int) $t['id']; ?>"
                  <?php echo (isset($_POST['tema_id']) && (int) $_POST['tema_id'] === (int) $t['id']) ? 'selected' : ''; ?>>
                  <?php echo esc($t['naziv']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="row">
          <div class="col-md-3 mb-3">
            <label class="form-label" for="datum_odrzavanja">Datum <span class="text-danger">*</span></label>
            <input type="date" id="datum_odrzavanja" name="datum_odrzavanja" class="form-control"
                   value="<?php echo esc(isset($_POST['datum_odrzavanja']) ? $_POST['datum_odrzavanja'] : ''); ?>" required>
          </div>
          <div class="col-md-2 mb-3">
            <label class="form-label" for="vreme_od">Od <span class="text-danger">*</span></label>
            <input type="time" id="vreme_od" name="vreme_od" class="form-control"
                   value="<?php echo esc(isset($_POST['vreme_od']) ? $_POST['vreme_od'] : ''); ?>" required>
          </div>
          <div class="col-md-2 mb-3">
            <label class="form-label" for="vreme_do">Do <span class="text-danger">*</span></label>
            <input type="time" id="vreme_do" name="vreme_do" class="form-control"
                   value="<?php echo esc(isset($_POST['vreme_do']) ? $_POST['vreme_do'] : ''); ?>" required>
          </div>
          <div class="col-md-2 mb-3">
            <label class="form-label" for="broj_gostiju">Broj gostiju <span class="text-danger">*</span></label>
            <input type="number" id="broj_gostiju" name="broj_gostiju" class="form-control" min="1"
                   value="<?php echo esc(isset($_POST['broj_gostiju']) ? $_POST['broj_gostiju'] : ''); ?>" required>
          </div>
          <div class="col-md-3 mb-3">
            <label class="form-label" for="napomena">Napomena</label>
            <input type="text" id="napomena" name="napomena" class="form-control"
                   value="<?php echo esc(isset($_POST['napomena']) ? $_POST['napomena'] : ''); ?>">
          </div>
        </div>
        <button type="submit" name="dodaj" value="1" class="btn btn-zurka">Sačuvaj rezervaciju</button>
      </form>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-header">Sve rezervacije</div>
  <div class="card-body table-responsive">
    <?php if (empty($lista)): ?>
      <p class="text-secondary mb-0">Još uvek nema rezervacija.</p>
    <?php else: ?>
      <table class="table align-middle mb-0">
        <thead>
          <tr>
            <th>#</th>
            <th>Žurka</th>
            <th>Prostor</th>
            <th>Datum i vreme</th>
            <th>Gostiju</th>
            <th>Tema</th>
            <th>Organizator</th>
            <th>Status</th>
            <th class="text-end">Akcije</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($lista as $r): ?>
            <tr>
              <td><?php echo (int) $r['id']; ?></td>
              <td>
                <a href="rezervacija_pregled.php?id=<?php echo (int) $r['id']; ?>" class="text-decoration-none">
                  <?php echo esc($r['naziv_dogadjaja']); ?>
                </a>
              </td>
              <td><?php echo esc($r['prostor']); ?>, <?php echo esc($r['grad']); ?></td>
              <td><?php echo datumLepo($r['datum_odrzavanja']); ?> &middot;
                  <?php echo vremeLepo($r['vreme_od']); ?>&ndash;<?php echo vremeLepo($r['vreme_do']); ?></td>
              <td><?php echo (int) $r['broj_gostiju']; ?></td>
              <td><?php echo esc(isset($r['tema']) && $r['tema'] !== null ? $r['tema'] : '-'); ?></td>
              <td><?php echo esc(isset($r['organizator']) && $r['organizator'] !== null ? $r['organizator'] : '-'); ?></td>
              <td><?php echo bedzRezervacije($r['status']); ?></td>
              <td class="text-end text-nowrap">
                <a href="rezervacija_pregled.php?id=<?php echo (int) $r['id']; ?>" class="btn btn-sm btn-outline-light rounded-pill">Pregled</a>
                <a href="rezervacija_uredi.php?id=<?php echo (int) $r['id']; ?>" class="btn btn-sm btn-outline-warning rounded-pill">Izmeni</a>
                <form method="post" class="d-inline"
                      onsubmit="return confirm('Obrisati rezervaciju i sve povezane goste i usluge?');">
                  <input type="hidden" name="csrf" value="<?php echo $csrf; ?>">
                  <button type="submit" name="obrisi" value="<?php echo (int) $r['id']; ?>" class="btn btn-sm btn-outline-danger rounded-pill">Obriši</button>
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
