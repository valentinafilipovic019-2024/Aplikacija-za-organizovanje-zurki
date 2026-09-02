# Platforma za organizaciju žurki i privatnih okupljanja

Aplikacija baza podataka za organizaciju žurki i privatnih okupljanja — vođenje
evidencije o **vlasnicima prostora, rezervacijama, temama, gostima i cenama**.

Projektni zadatak iz predmeta *Projektovanje aplikacija baza podataka*.

## Korišćene tehnologije

- HTML, CSS, **Bootstrap 5** (mreža, kartice, tabele, forme, bedževi) uz sopstvenu
  tamnu temu sa bočnom navigacijom (`css/stil.css`)
- **PHP** (objektno-orijentisano: klase, nasleđivanje, interfejsi, apstraktne klase)
- **MySQL** (mysqli konekcija sa pripremljenim upitima)

## Pokretanje (XAMPP)

1. Kopirati folder `aplikacija-za-organizaciju-zurki` u `C:\xampp\htdocs\`.
2. Pokrenuti **Apache** i **MySQL** u XAMPP kontrolnom panelu.
3. U phpMyAdmin-u importovati `db/baza.sql` (pravi bazu `zurke_baza` i sve tabele).
4. (Opciono) importovati `db/test_podaci.sql` za probne podatke.
5. Po potrebi izmeniti pristupne podatke u `config.php` (podrazumevano: `root` bez lozinke).
6. Otvoriti `http://localhost/aplikacija-za-organizaciju-zurki/` u pregledaču.
7. Registrovati nalog preko forme **Registracija** (organizator ili vlasnik
   prostora), zatim se prijaviti.

## Uloge korisnika

- **Organizator** — pravi rezervacije, bira temu, vodi spisak gostiju i zakupljuje
  dodatne usluge iz cenovnika.
- **Vlasnik prostora** — pored svega navedenog, dodaje i održava prostore koje izdaje.

## Struktura projekta

```
party-platform/                       # koren projekta
├── README.md                         # ovaj fajl
└── aplikacija-za-organizaciju-zurki/
    ├── config.php                    # podešavanja konekcije na bazu
    ├── css/stil.css                  # tamna "party" tema povrh Bootstrap-a
    ├── db/
    │   ├── baza.sql                  # šema baze (tabele i veze)
    │   └── test_podaci.sql           # probni podaci
    ├── klase/
    │   ├── Konekcija.php             # klasa za upravljanje konekcijom (singleton)
    │   ├── CrudInterface.php         # interfejs sa CRUD metodama
    │   ├── OsnovniRepozitorijum.php  # apstraktna klasa, implementira CrudInterface
    │   ├── OsnovniModel.php          # apstraktna osnovna klasa svih modela
    │   ├── Sesija.php                # klasa za upravljanje sesijama + CSRF
    │   ├── Autentikacija.php         # klasa za upravljanje korisnicima (registracija/prijava)
    │   ├── Korisnik.php, Prostor.php, Tema.php, Rezervacija.php,
    │   │   Gost.php, Usluga.php                  # modeli entiteta
    │   └── *Repozitorijum.php        # CRUD repozitorijumi po entitetu
    ├── delovi/zaglavlje.php / podnozje.php  # zajednički HTML okvir (bočni meni, podnožje)
    ├── index.php                     # početna strana (statistika, predstojeće žurke)
    ├── prijava.php / registracija.php / odjava.php
    ├── rezervacije.php / rezervacija_pregled.php / rezervacija_uredi.php
    ├── prostori.php / prostor_uredi.php
    ├── teme.php / tema_uredi.php
    ├── gosti.php / gost_uredi.php
    └── usluge.php / usluga_uredi.php
```

## Ispunjenost zahteva projektnog zadatka

1. **Bootstrap interfejs** — sve stranice koriste Bootstrap mrežu (`row`/`col`),
   kartice (`card`), tabele (`table`), forme (`form-control`, `form-select`) i
   bedževe, uz sopstvenu tamnu temu i bočnu navigaciju.
2. **Prijava i registracija** — login i registraciona forma sa sesijama i izborom
   uloge (organizator / vlasnik prostora); implementirano kroz klase
   `Autentikacija` (upravljanje korisnicima) i `Sesija` (upravljanje sesijama).
   Lozinke se čuvaju heširane (`password_hash` / `password_verify`).
3. **Baza podataka** — 7 tabela (`korisnici`, `prostori`, `teme`, `rezervacije`,
   `gosti`, `usluge`, `rezervacije_usluge`) sa stranim ključevima; veza
   više-prema-više rezervacija i usluga preko tabele `rezervacije_usluge`.
4. **CRUD operacije** — interfejs `CrudInterface` propisuje metode `create()`,
   `read()`, `update()`, `delete()` (+ `listaj()`); implementirane su u
   repozitorijum klasama za svaki entitet. Prikaz i unos podataka idu kroz
   Bootstrap tabele, kartice i forme.
5. **OOP principi** — `OsnovniRepozitorijum` (apstraktna klasa) implementira
   `CrudInterface`, a svi repozitorijumi je nasleđuju; svi modeli nasleđuju
   apstraktnu klasu `OsnovniModel`. Klasa `Konekcija` upravlja konekcijom
   (singleton), `Autentikacija` korisnicima, `Sesija` sesijama. Svi upiti koriste
   pripremljene mysqli upite (`bind_param`), a ispis je zaštićen `htmlspecialchars` funkcijom
   i CSRF tokenima.

## Obračun cene žurke

Na strani pregleda rezervacije računa se ukupna cena:
**zakup prostora** (broj sati × cena po satu) + **doplata za temu** +
**dodatne usluge** (cena × količina za svaku zakupljenu uslugu).

## Dijagram nasleđivanja

```
CrudInterface (interfejs: create, read, update, delete, listaj)
      ▲ implements
OsnovniRepozitorijum (apstraktna klasa: mysqli, read, delete, listaj, ukupno)
      ▲ extends
ProstorRepozitorijum, TemaRepozitorijum, RezervacijaRepozitorijum,
GostRepozitorijum, UslugaRepozitorijum

OsnovniModel (apstraktna klasa: id, konstruktor, napuni)
      ▲ extends
Korisnik, Prostor, Tema, Rezervacija, Gost, Usluga
```
