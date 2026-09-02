-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Sep 01, 2026 at 02:57 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `zurke_baza`
--

-- --------------------------------------------------------

--
-- Table structure for table `gosti`
--

CREATE TABLE `gosti` (
  `id` int(11) NOT NULL,
  `rezervacija_id` int(11) NOT NULL,
  `ime_prezime` varchar(120) NOT NULL,
  `kontakt` varchar(100) DEFAULT NULL,
  `status` enum('pozvan','dolazi','ne_dolazi') NOT NULL DEFAULT 'pozvan',
  `napomena` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `gosti`
--

INSERT INTO `gosti` (`id`, `rezervacija_id`, `ime_prezime`, `kontakt`, `status`, `napomena`) VALUES
(1, 1, 'Jovana Petrović', 'jovana@primer.rs', 'dolazi', NULL),
(2, 1, 'Nikola Ilić', '064/123-4567', 'dolazi', 'Dolazi sa devojkom.'),
(3, 1, 'Sara Đorđević', 'sara@primer.rs', 'pozvan', NULL),
(4, 2, 'Miloš Stanković', 'milos@primer.rs', 'pozvan', NULL),
(5, 3, 'Lena Jovanović', 'majka: 063/777-8899', 'dolazi', 'Slavljenica.'),
(6, 3, 'Vuk Nikolić', '062/555-1122', 'ne_dolazi', 'Na putovanju.');

-- --------------------------------------------------------

--
-- Table structure for table `korisnici`
--

CREATE TABLE `korisnici` (
  `id` int(11) NOT NULL,
  `korisnicko_ime` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `lozinka` varchar(255) NOT NULL,
  `uloga` enum('organizator','vlasnik') NOT NULL DEFAULT 'organizator',
  `registrovan` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `korisnici`
--

INSERT INTO `korisnici` (`id`, `korisnicko_ime`, `email`, `lozinka`, `uloga`, `registrovan`) VALUES
(1, 'vaksi', 'vaksi@gmail.com', '$2y$10$Z1y2zLR7Y/KZ9Xr2hl2HYeSevQShUKqqZRWQN80CAmPy/aJ5Jt2Ry', 'organizator', '2026-06-11 01:33:51'),
(2, 'vaksi1', 'vaksi1@gmail.com', '$2y$10$jAQxTG7BcCyFu2kmYM7CDOyjCxIo/mSdOzSDmiedP7kQGftQu0Hym', 'organizator', '2026-06-11 14:30:56');

-- --------------------------------------------------------

--
-- Table structure for table `prostori`
--

CREATE TABLE `prostori` (
  `id` int(11) NOT NULL,
  `naziv` varchar(120) NOT NULL,
  `adresa` varchar(150) NOT NULL,
  `grad` varchar(80) NOT NULL,
  `kapacitet` int(11) NOT NULL DEFAULT 0,
  `cena_po_satu` decimal(10,2) NOT NULL DEFAULT 0.00,
  `opis` text DEFAULT NULL,
  `vlasnik_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `prostori`
--

INSERT INTO `prostori` (`id`, `naziv`, `adresa`, `grad`, `kapacitet`, `cena_po_satu`, `opis`, `vlasnik_id`) VALUES
(1, 'Sky Lounge', 'Bulevar oslobođenja 12', 'Novi Sad', 80, 6000.00, 'Krovna terasa sa pogledom na grad, ozvučenje i šank.', NULL),
(2, 'Stara Ciglana', 'Cara Dušana 45', 'Beograd', 150, 9500.00, 'Industrijski prostor za velike proslave, bina i parking.', NULL),
(3, 'Vila Panorama', 'Fruškogorska 8', 'Sremska Kamenica', 40, 4500.00, 'Vila sa baštom i bazenom, idealna za manja okupljanja.', NULL),
(4, 'Klub Suteren', 'Obrenovićeva 22', 'Niš', 60, 3800.00, 'Klupski prostor sa DJ pultom i svetlosnim efektima.', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `rezervacije`
--

CREATE TABLE `rezervacije` (
  `id` int(11) NOT NULL,
  `naziv_dogadjaja` varchar(150) NOT NULL,
  `prostor_id` int(11) NOT NULL,
  `tema_id` int(11) DEFAULT NULL,
  `organizator_id` int(11) DEFAULT NULL,
  `datum_odrzavanja` date NOT NULL,
  `vreme_od` time NOT NULL,
  `vreme_do` time NOT NULL,
  `broj_gostiju` int(11) NOT NULL DEFAULT 0,
  `status` enum('na_cekanju','potvrdjena','otkazana') NOT NULL DEFAULT 'na_cekanju',
  `napomena` varchar(255) DEFAULT NULL,
  `kreirana` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `rezervacije`
--

INSERT INTO `rezervacije` (`id`, `naziv_dogadjaja`, `prostor_id`, `tema_id`, `organizator_id`, `datum_odrzavanja`, `vreme_od`, `vreme_do`, `broj_gostiju`, `status`, `napomena`, `kreirana`) VALUES
(1, 'Trideseti rođendan Marka', 1, 4, NULL, '2026-06-27', '19:00:00', '23:30:00', 45, 'potvrdjena', 'Doneti sopstvenu tortu.', '2026-06-11 01:32:59'),
(2, 'Diplomska žurka', 2, 1, NULL, '2026-07-11', '21:00:00', '23:59:00', 120, 'na_cekanju', NULL, '2026-06-11 01:32:59'),
(3, 'Rođendan male Lene — 7 godina', 3, 5, NULL, '2026-06-20', '12:00:00', '17:00:00', 25, 'potvrdjena', 'Animator obavezan.', '2026-06-11 01:32:59'),
(4, 'Godišnjica firme TehnoSoft', 4, NULL, NULL, '2026-09-04', '18:00:00', '22:00:00', 50, 'na_cekanju', 'Potrebna projekcija prezentacije.', '2026-06-11 01:32:59');

-- --------------------------------------------------------

--
-- Table structure for table `rezervacije_usluge`
--

CREATE TABLE `rezervacije_usluge` (
  `id` int(11) NOT NULL,
  `rezervacija_id` int(11) NOT NULL,
  `usluga_id` int(11) NOT NULL,
  `kolicina` int(11) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `rezervacije_usluge`
--

INSERT INTO `rezervacije_usluge` (`id`, `rezervacija_id`, `usluga_id`, `kolicina`) VALUES
(1, 1, 1, 1),
(2, 1, 2, 45),
(3, 1, 3, 1),
(4, 2, 1, 1),
(5, 2, 5, 1),
(6, 3, 4, 1),
(7, 3, 6, 1);

-- --------------------------------------------------------

--
-- Table structure for table `teme`
--

CREATE TABLE `teme` (
  `id` int(11) NOT NULL,
  `naziv` varchar(120) NOT NULL,
  `opis` text DEFAULT NULL,
  `doplata` decimal(10,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `teme`
--

INSERT INTO `teme` (`id`, `naziv`, `opis`, `doplata`) VALUES
(1, 'Neonsko svetlo', 'Fluo boje, UV lampe i neonska dekoracija.', 8000.00),
(2, 'Tropski Havaji', 'Cvetne ogrlice, kokteli i letnja dekoracija.', 6500.00),
(3, 'Maskenbal', 'Venecijanske maske i svečana dekoracija.', 7000.00),
(4, 'Retro osamdesete', 'Disko kugla, vinil i retro hitovi.', 5500.00),
(5, 'Superheroji', 'Dečji rođendan sa kostimima superheroja.', 5000.00);

-- --------------------------------------------------------

--
-- Table structure for table `usluge`
--

CREATE TABLE `usluge` (
  `id` int(11) NOT NULL,
  `naziv` varchar(120) NOT NULL,
  `opis` text DEFAULT NULL,
  `cena` decimal(10,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `usluge`
--

INSERT INTO `usluge` (`id`, `naziv`, `opis`, `cena`) VALUES
(1, 'DJ sa opremom', 'Muzički program do 6 sati, ozvučenje i rasveta.', 15000.00),
(2, 'Ketering — slano posluženje', 'Cena je po osobi, uključeno posluženje i osoblje.', 950.00),
(3, 'Fotograf', 'Profesionalno fotografisanje do 4 sata.', 12000.00),
(4, 'Animator za decu', 'Igre, baloni i mađioničarski trikovi, 2 sata.', 8000.00),
(5, 'Koktel bar i šanker', 'Šanker, oprema i osnovne namirnice za koktele.', 10000.00),
(6, 'Torta po porudžbini', 'Torta po želji do 30 parčića.', 6000.00);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `gosti`
--
ALTER TABLE `gosti`
  ADD PRIMARY KEY (`id`),
  ADD KEY `rezervacija_id` (`rezervacija_id`);

--
-- Indexes for table `korisnici`
--
ALTER TABLE `korisnici`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `korisnicko_ime` (`korisnicko_ime`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `prostori`
--
ALTER TABLE `prostori`
  ADD PRIMARY KEY (`id`),
  ADD KEY `vlasnik_id` (`vlasnik_id`);

--
-- Indexes for table `rezervacije`
--
ALTER TABLE `rezervacije`
  ADD PRIMARY KEY (`id`),
  ADD KEY `prostor_id` (`prostor_id`),
  ADD KEY `tema_id` (`tema_id`),
  ADD KEY `organizator_id` (`organizator_id`);

--
-- Indexes for table `rezervacije_usluge`
--
ALTER TABLE `rezervacije_usluge`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `jedinstvena_stavka` (`rezervacija_id`,`usluga_id`),
  ADD KEY `usluga_id` (`usluga_id`);

--
-- Indexes for table `teme`
--
ALTER TABLE `teme`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `usluge`
--
ALTER TABLE `usluge`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `gosti`
--
ALTER TABLE `gosti`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `korisnici`
--
ALTER TABLE `korisnici`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `prostori`
--
ALTER TABLE `prostori`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `rezervacije`
--
ALTER TABLE `rezervacije`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `rezervacije_usluge`
--
ALTER TABLE `rezervacije_usluge`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `teme`
--
ALTER TABLE `teme`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `usluge`
--
ALTER TABLE `usluge`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `gosti`
--
ALTER TABLE `gosti`
  ADD CONSTRAINT `gosti_ibfk_1` FOREIGN KEY (`rezervacija_id`) REFERENCES `rezervacije` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `prostori`
--
ALTER TABLE `prostori`
  ADD CONSTRAINT `prostori_ibfk_1` FOREIGN KEY (`vlasnik_id`) REFERENCES `korisnici` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `rezervacije`
--
ALTER TABLE `rezervacije`
  ADD CONSTRAINT `rezervacije_ibfk_1` FOREIGN KEY (`prostor_id`) REFERENCES `prostori` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `rezervacije_ibfk_2` FOREIGN KEY (`tema_id`) REFERENCES `teme` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `rezervacije_ibfk_3` FOREIGN KEY (`organizator_id`) REFERENCES `korisnici` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `rezervacije_usluge`
--
ALTER TABLE `rezervacije_usluge`
  ADD CONSTRAINT `rezervacije_usluge_ibfk_1` FOREIGN KEY (`rezervacija_id`) REFERENCES `rezervacije` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `rezervacije_usluge_ibfk_2` FOREIGN KEY (`usluga_id`) REFERENCES `usluge` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
