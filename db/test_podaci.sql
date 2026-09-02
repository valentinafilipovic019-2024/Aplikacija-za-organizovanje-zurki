-- ============================================================
-- Test podaci za bazu zurke_baza
-- Importovati NAKON baza.sql
-- Napomena: korisnici se ne ubacuju ovde — nalog se pravi
-- kroz registracionu formu aplikacije.
-- ============================================================

USE zurke_baza;

INSERT INTO prostori (naziv, adresa, grad, kapacitet, cena_po_satu, opis, vlasnik_id) VALUES
('Sky Lounge', 'Bulevar oslobođenja 12', 'Novi Sad', 80, 6000.00, 'Krovna terasa sa pogledom na grad, ozvučenje i šank.', NULL),
('Stara Ciglana', 'Cara Dušana 45', 'Beograd', 150, 9500.00, 'Industrijski prostor za velike proslave, bina i parking.', NULL),
('Vila Panorama', 'Fruškogorska 8', 'Sremska Kamenica', 40, 4500.00, 'Vila sa baštom i bazenom, idealna za manja okupljanja.', NULL),
('Klub Suteren', 'Obrenovićeva 22', 'Niš', 60, 3800.00, 'Klupski prostor sa DJ pultom i svetlosnim efektima.', NULL);

INSERT INTO teme (naziv, opis, doplata) VALUES
('Neonsko svetlo', 'Fluo boje, UV lampe i neonska dekoracija.', 8000.00),
('Tropski Havaji', 'Cvetne ogrlice, kokteli i letnja dekoracija.', 6500.00),
('Maskenbal', 'Venecijanske maske i svečana dekoracija.', 7000.00),
('Retro osamdesete', 'Disko kugla, vinil i retro hitovi.', 5500.00),
('Superheroji', 'Dečji rođendan sa kostimima superheroja.', 5000.00);

INSERT INTO usluge (naziv, opis, cena) VALUES
('DJ sa opremom', 'Muzički program do 6 sati, ozvučenje i rasveta.', 15000.00),
('Ketering — slano posluženje', 'Cena je po osobi, uključeno posluženje i osoblje.', 950.00),
('Fotograf', 'Profesionalno fotografisanje do 4 sata.', 12000.00),
('Animator za decu', 'Igre, baloni i mađioničarski trikovi, 2 sata.', 8000.00),
('Koktel bar i šanker', 'Šanker, oprema i osnovne namirnice za koktele.', 10000.00),
('Torta po porudžbini', 'Torta po želji do 30 parčića.', 6000.00);

INSERT INTO rezervacije (naziv_dogadjaja, prostor_id, tema_id, organizator_id, datum_odrzavanja, vreme_od, vreme_do, broj_gostiju, status, napomena) VALUES
('Trideseti rođendan Marka', 1, 4, NULL, '2026-06-27', '19:00:00', '23:30:00', 45, 'potvrdjena', 'Doneti sopstvenu tortu.'),
('Diplomska žurka', 2, 1, NULL, '2026-07-11', '21:00:00', '23:59:00', 120, 'na_cekanju', NULL),
('Rođendan male Lene — 7 godina', 3, 5, NULL, '2026-06-20', '12:00:00', '17:00:00', 25, 'potvrdjena', 'Animator obavezan.'),
('Godišnjica firme TehnoSoft', 4, NULL, NULL, '2026-09-04', '18:00:00', '22:00:00', 50, 'na_cekanju', 'Potrebna projekcija prezentacije.');

INSERT INTO gosti (rezervacija_id, ime_prezime, kontakt, status, napomena) VALUES
(1, 'Jovana Petrović', 'jovana@primer.rs', 'dolazi', NULL),
(1, 'Nikola Ilić', '064/123-4567', 'dolazi', 'Dolazi sa devojkom.'),
(1, 'Sara Đorđević', 'sara@primer.rs', 'pozvan', NULL),
(2, 'Miloš Stanković', 'milos@primer.rs', 'pozvan', NULL),
(3, 'Lena Jovanović', 'majka: 063/777-8899', 'dolazi', 'Slavljenica.'),
(3, 'Vuk Nikolić', '062/555-1122', 'ne_dolazi', 'Na putovanju.');

INSERT INTO rezervacije_usluge (rezervacija_id, usluga_id, kolicina) VALUES
(1, 1, 1),
(1, 2, 45),
(1, 3, 1),
(2, 1, 1),
(2, 5, 1),
(3, 4, 1),
(3, 6, 1);
