-- ============================================================
-- Baza podataka: Platforma za organizaciju žurki
-- Importovati u phpMyAdmin ili pokrenuti: mysql -u root < baza.sql
-- ============================================================

CREATE DATABASE IF NOT EXISTS zurke_baza
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE zurke_baza;

-- Registrovani korisnici platforme (organizatori i vlasnici prostora)
CREATE TABLE IF NOT EXISTS korisnici (
  id INT AUTO_INCREMENT PRIMARY KEY,
  korisnicko_ime VARCHAR(50) NOT NULL UNIQUE,
  email VARCHAR(100) NOT NULL UNIQUE,
  lozinka VARCHAR(255) NOT NULL,
  uloga ENUM('organizator','vlasnik') NOT NULL DEFAULT 'organizator',
  registrovan TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Prostori koje vlasnici izdaju za žurke
CREATE TABLE IF NOT EXISTS prostori (
  id INT AUTO_INCREMENT PRIMARY KEY,
  naziv VARCHAR(120) NOT NULL,
  adresa VARCHAR(150) NOT NULL,
  grad VARCHAR(80) NOT NULL,
  kapacitet INT NOT NULL DEFAULT 0,
  cena_po_satu DECIMAL(10,2) NOT NULL DEFAULT 0,
  opis TEXT,
  vlasnik_id INT,
  FOREIGN KEY (vlasnik_id) REFERENCES korisnici(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Teme žurki (doplata je dodatni iznos za tematsku dekoraciju)
CREATE TABLE IF NOT EXISTS teme (
  id INT AUTO_INCREMENT PRIMARY KEY,
  naziv VARCHAR(120) NOT NULL,
  opis TEXT,
  doplata DECIMAL(10,2) NOT NULL DEFAULT 0
) ENGINE=InnoDB;

-- Rezervacije žurki — centralni entitet platforme
CREATE TABLE IF NOT EXISTS rezervacije (
  id INT AUTO_INCREMENT PRIMARY KEY,
  naziv_dogadjaja VARCHAR(150) NOT NULL,
  prostor_id INT NOT NULL,
  tema_id INT,
  organizator_id INT,
  datum_odrzavanja DATE NOT NULL,
  vreme_od TIME NOT NULL,
  vreme_do TIME NOT NULL,
  broj_gostiju INT NOT NULL DEFAULT 0,
  status ENUM('na_cekanju','potvrdjena','otkazana') NOT NULL DEFAULT 'na_cekanju',
  napomena VARCHAR(255),
  kreirana TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (prostor_id) REFERENCES prostori(id) ON DELETE CASCADE,
  FOREIGN KEY (tema_id) REFERENCES teme(id) ON DELETE SET NULL,
  FOREIGN KEY (organizator_id) REFERENCES korisnici(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Gosti pozvani na žurke
CREATE TABLE IF NOT EXISTS gosti (
  id INT AUTO_INCREMENT PRIMARY KEY,
  rezervacija_id INT NOT NULL,
  ime_prezime VARCHAR(120) NOT NULL,
  kontakt VARCHAR(100),
  status ENUM('pozvan','dolazi','ne_dolazi') NOT NULL DEFAULT 'pozvan',
  napomena VARCHAR(255),
  FOREIGN KEY (rezervacija_id) REFERENCES rezervacije(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Cenovnik dodatnih usluga (DJ, ketering, fotograf...)
CREATE TABLE IF NOT EXISTS usluge (
  id INT AUTO_INCREMENT PRIMARY KEY,
  naziv VARCHAR(120) NOT NULL,
  opis TEXT,
  cena DECIMAL(10,2) NOT NULL DEFAULT 0
) ENGINE=InnoDB;

-- Zakupljene usluge — veza više-prema-više rezervacija i usluga
CREATE TABLE IF NOT EXISTS rezervacije_usluge (
  id INT AUTO_INCREMENT PRIMARY KEY,
  rezervacija_id INT NOT NULL,
  usluga_id INT NOT NULL,
  kolicina INT NOT NULL DEFAULT 1,
  UNIQUE KEY jedinstvena_stavka (rezervacija_id, usluga_id),
  FOREIGN KEY (rezervacija_id) REFERENCES rezervacije(id) ON DELETE CASCADE,
  FOREIGN KEY (usluga_id) REFERENCES usluge(id) ON DELETE CASCADE
) ENGINE=InnoDB;
