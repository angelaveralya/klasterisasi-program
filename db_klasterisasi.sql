-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 16, 2026 at 12:00 PM
-- Server version: 8.4.3
-- PHP Version: 8.3.37

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_klasterisasi`
--

-- --------------------------------------------------------

--
-- Table structure for table `detail_jenis_kejahatan`
--

CREATE TABLE `detail_jenis_kejahatan` (
  `id_jenis` int NOT NULL,
  `id_polsek` int NOT NULL,
  `tahun` year NOT NULL,
  `nama_jenis` varchar(255) NOT NULL,
  `jumlah_perkara` int NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `detail_jenis_kejahatan`
--

INSERT INTO `detail_jenis_kejahatan` (`id_jenis`, `id_polsek`, `tahun`, `nama_jenis`, `jumlah_perkara`) VALUES
(748, 1, '2024', 'Pencurian Biasa', 152),
(749, 1, '2024', 'Penganiayaan', 126),
(750, 1, '2024', 'Pencurian dengan Pemberatan (Curat)', 77),
(751, 1, '2024', 'Penggelapan', 69),
(752, 1, '2024', 'Curanmor', 49),
(753, 1, '2024', 'Pengeroyokan', 43),
(754, 1, '2024', 'Penipuan/Pembuatan Curang', 42),
(755, 1, '2024', 'Penganiayaan berat (Anirat)', 19),
(756, 1, '2024', 'Pencurian dengan kekerasan (Curas)', 18),
(757, 1, '2024', 'Pengancaman', 18),
(758, 1, '2024', 'Penyalahgunaan sajam, senpi, dan handak', 17),
(759, 1, '2024', 'Kekerasan dalam rumah tangga', 15),
(760, 1, '2024', 'Pengrusakan', 15),
(761, 1, '2024', 'kejahatan Pelrindungan anak', 10),
(762, 1, '2024', 'Membahayakan keamanan umum', 10),
(763, 1, '2024', 'Pencemanaran nama baik', 6),
(764, 1, '2024', 'Terhadap Ketertiban umum', 5),
(765, 1, '2024', 'Penghinaan', 4),
(766, 1, '2024', 'Pemalsuan', 2),
(767, 1, '2024', 'Pembunuhan', 2),
(768, 1, '2024', 'Karena alpa menimbulkan kebakaran/meletus/banjir', 1),
(769, 1, '2024', 'Perampasan', 1),
(770, 1, '2024', 'Sengaja Menimbulkan Kebakaran/Banjir (Pembakaran)', 1),
(771, 1, '2025', 'Penganiayaan', 110),
(772, 1, '2025', 'Curanmor', 82),
(773, 1, '2025', 'Pencurian Biasa', 49),
(774, 1, '2025', 'Penggelapan', 49),
(775, 1, '2025', 'Pengeroyokan', 38),
(776, 1, '2025', 'Penipuan/Pembuatan Curang', 31),
(777, 1, '2025', 'Pengrusakan', 23),
(778, 1, '2025', 'Pencurian dengan Pemberatan (Curat)', 22),
(779, 1, '2025', 'Kekerasan dalam rumah tangga', 21),
(780, 1, '2025', 'kejahatan Pelrindungan anak', 16),
(781, 1, '2025', 'Penyalahgunaan sajam, senpi, dan handak', 16),
(782, 1, '2025', 'Pencurian dengan kekerasan (Curas)', 12),
(783, 1, '2025', 'Pengancaman', 12),
(784, 1, '2025', 'Terhadap Ketertiban umum', 11),
(785, 1, '2025', 'Penganiayaan berat (Anirat)', 10),
(786, 1, '2025', 'Membahayakan keamanan umum', 9),
(787, 1, '2025', 'Sengaja Menimbulkan Kebakaran/Banjir (Pembakaran)', 8),
(788, 1, '2025', 'Pemerasan', 2),
(789, 1, '2025', 'Pencurian dalam Lingkungan Keluarga', 2),
(790, 1, '2025', 'Penyalahgunaan wewenang/jabatan', 2),
(791, 1, '2025', 'Karena alpa menimbulkan kebakaran/meletus/banjir', 1),
(792, 1, '2025', 'Pembunuhan', 1),
(793, 1, '2025', 'Pencemanaran Nama baik', 1),
(794, 1, '2025', 'Penghinaan', 1),
(795, 3, '2024', 'Pencurian Biasa', 210),
(796, 3, '2024', 'Penganiayaan', 70),
(797, 3, '2024', 'Pencurian dengan Pemberatan (Curat)', 40),
(798, 3, '2024', 'Penggelapan', 65),
(799, 3, '2024', 'Penyalahgunaan wewenang/jabatan', 1),
(800, 3, '2024', 'Curanmor', 76),
(801, 3, '2024', 'Pengeroyokan', 27),
(802, 3, '2024', 'Penipuan/Pembuatan Curang', 32),
(803, 3, '2024', 'Pencurian dengan kekerasan (Curas)', 9),
(804, 3, '2024', 'Pengancaman', 8),
(805, 3, '2024', 'Penyalahgunaan sajam, senpi, dan handak', 12),
(806, 3, '2024', 'Kekerasan dalam rumah tangga', 11),
(807, 3, '2024', 'Pengrusakan', 2),
(808, 3, '2024', 'kejahatan Perlindungan anak', 6),
(809, 3, '2024', 'Membahayakan keamanan umum', 3),
(810, 3, '2024', 'Kejahatan jaminan fidusia', 1),
(811, 3, '2024', 'Pencurian dalam Lingkungan Keluarga', 1),
(812, 3, '2024', 'Cabul', 1),
(813, 3, '2024', 'Penganiayaan berat (Anirat)', 1),
(814, 3, '2024', 'Terhadap Ketertiban umum', 10),
(815, 3, '2024', 'Pembunuhan', 2),
(816, 3, '2024', 'Karena alpa menimbulkan kebakaran/meletus/banjir', 8),
(817, 3, '2024', 'Perbuatan yang tidak menyenangkan', 2),
(818, 3, '2024', 'Kelalaian Mengakibatkan orang mati', 2),
(819, 3, '2024', 'Judi', 2),
(820, 3, '2024', 'Sengaja Menimbulkan Kebakaran/Banjir (Pembakaran)', 8),
(821, 3, '2025', 'Penganiayaan', 69),
(822, 3, '2025', 'Curanmor', 87),
(823, 3, '2025', 'Pencurian Biasa', 129),
(824, 3, '2025', 'Penggelapan', 53),
(825, 3, '2025', 'Pengeroyokan', 30),
(826, 3, '2025', 'Penipuan/Pembuatan Curang', 3),
(827, 3, '2025', 'Pengrusakan', 3),
(828, 3, '2025', 'Pencurian dengan Pemberatan (Curat)', 26),
(829, 3, '2025', 'Kekerasan dalam rumah tangga', 9),
(830, 3, '2025', 'kejahatan Pelrindungan anak', 2),
(831, 3, '2025', 'Penyalahgunaan sajam, senpi, dan handak', 15),
(832, 3, '2025', 'Pencurian dengan kekerasan (Curas)', 6),
(833, 3, '2025', 'Pengancaman', 7),
(834, 3, '2025', 'Terhadap Ketertiban umum', 16),
(835, 3, '2025', 'Penganiayaan berat (Anirat)', 5),
(836, 3, '2025', 'Sengaja Menimbulkan Kebakaran/Banjir (Pembakaran)', 1),
(837, 3, '2025', 'Pemerasan', 2),
(838, 3, '2025', 'Pencurian dalam Lingkungan Keluarga', 2),
(839, 3, '2025', 'Karena alpa menimbulkan kebakaran/meletus/banjir', 7),
(840, 3, '2025', 'Pencemanaran Nama baik', 3),
(841, 3, '2025', 'Pencurian ringan', 2),
(842, 3, '2025', 'Kelalaian Mengakibatkan orang luka', 1),
(843, 3, '2025', 'Kejahatan jaminan fidusia', 1),
(844, 3, '2025', 'Penculikan', 1),
(845, 3, '2025', 'Penyekapan', 1),
(846, 3, '2025', 'percobaan pencurian', 1),
(847, 3, '2025', 'Perzinahan', 2),
(848, 3, '2025', 'Penghinaan', 2),
(849, 2, '2024', 'Pencurian Biasa', 139),
(850, 2, '2024', 'Penganiayaan', 163),
(851, 2, '2024', 'Pencurian dengan Pemberatan (Curat)', 39),
(852, 2, '2024', 'Penggelapan', 52),
(853, 2, '2024', 'Curanmor', 54),
(854, 2, '2024', 'Pengeroyokan', 101),
(855, 2, '2024', 'Penipuan/Pembuatan Curang', 16),
(856, 2, '2024', 'Pencurian dengan kekerasan (Curas)', 17),
(857, 2, '2024', 'Pengancaman', 18),
(858, 2, '2024', 'Penyalahgunaan sajam, senpi, dan handak', 17),
(859, 2, '2024', 'Kekerasan dalam rumah tangga', 24),
(860, 2, '2024', 'Pengrusakan', 5),
(861, 2, '2024', 'Membahayakan keamanan umum', 1),
(862, 2, '2024', 'Pencurian dalam Lingkungan Keluarga', 1),
(863, 2, '2024', 'Pencobaan pencurian', 4),
(864, 2, '2024', 'Penganiayaan berat (Anirat)', 1),
(865, 2, '2024', 'Perampasan', 2),
(866, 2, '2024', 'Terhadap Ketertiban umum', 2),
(867, 2, '2024', 'Perbuatan yang tidak menyenangkan', 1),
(868, 2, '2024', 'Perncemaran nama baik', 1),
(869, 2, '2024', 'Kejahatan administrasi kependudukan', 1),
(870, 2, '2024', 'Pemerasan', 1),
(871, 2, '2024', 'Sengaja Menimbulkan Kebakaran/Banjir (Pembakaran)', 1),
(872, 2, '2025', 'Penganiayaan', 158),
(873, 2, '2025', 'Curanmor', 82),
(874, 2, '2025', 'Pencurian Biasa', 67),
(875, 2, '2025', 'Pengeroyokan', 67),
(876, 2, '2025', 'Penggelapan', 56),
(877, 2, '2025', 'Pencurian dengan Pemberatan (Curat)', 48),
(878, 2, '2025', 'Penyalahgunaan sajam, senpi, dan handak', 17),
(879, 2, '2025', 'Penipuan/Pembuatan Curang', 15),
(880, 2, '2025', 'Pengancaman', 13),
(881, 2, '2025', 'Pengrusakan', 13),
(882, 2, '2025', 'Kekerasan dalam rumah tangga', 12),
(883, 2, '2025', 'Pencurian dengan kekerasan (Curas)', 12),
(884, 2, '2025', 'Karena alpa menimbulkan kebakaran/meletus/banjir', 8),
(885, 2, '2025', 'Judi', 2),
(886, 2, '2025', 'Pembunuhan', 2),
(887, 2, '2025', 'Penganiayaan berat (Anirat)', 2),
(888, 2, '2025', 'Perzinahan', 2),
(889, 2, '2025', 'Aborsi', 1),
(890, 2, '2025', 'Pencemaran nama baik', 1),
(891, 2, '2025', 'Pencurian dalam Lingkungan Keluarga', 1),
(892, 2, '2025', 'Pencurian ringan', 1),
(893, 2, '2025', 'Percobaan pencurian', 1),
(894, 2, '2025', 'Sengaja Menimbulkan Kebakaran/Banjir (Pembakaran)', 1),
(895, 4, '2024', 'Penganiayaan', 110),
(896, 4, '2024', 'Pencurian Biasa', 64),
(897, 4, '2024', 'Pengeroyokan', 50),
(898, 4, '2024', 'Curanmor', 49),
(899, 4, '2024', 'Penggelapan', 37),
(900, 4, '2024', 'Penipuan/Pembuatan Curang', 32),
(901, 4, '2024', 'Pencurian dengan Pemberatan (Curat)', 29),
(902, 4, '2024', 'Kekerasan dalam rumah tangga', 24),
(903, 4, '2024', 'Pencurian dengan kekerasan (Curas)', 17),
(904, 4, '2024', 'Pengancaman', 13),
(905, 4, '2024', 'Penyalahgunaan sajam, senpi, dan handak', 10),
(906, 4, '2024', 'Karena alpa menimbulkan kebakaran/meletus/banjir', 9),
(907, 4, '2024', 'Pencurian dalam Lingkungan Keluarga', 6),
(908, 4, '2024', 'Judi', 5),
(909, 4, '2024', 'Pengrusakan', 5),
(910, 4, '2024', 'Kelalaian Mengakibatkan orang mati', 4),
(911, 4, '2024', 'Membahayakan keamanan umum', 3),
(912, 4, '2024', 'Sengaja Menimbulkan Kebakaran/Banjir (Pembakaran)', 3),
(913, 4, '2024', 'Penganiayaan berat (Anirat)', 2),
(914, 4, '2024', 'Percobaan pencurian', 2),
(915, 4, '2024', 'Terhadap ketertiban umum', 2),
(916, 4, '2024', 'Kejahatan tenaga kerja', 1),
(917, 4, '2025', 'Penganiayaan', 102),
(918, 4, '2025', 'Penggelapan', 50),
(919, 4, '2025', 'Pencurian Biasa', 48),
(920, 4, '2025', 'Pengeroyokan', 32),
(921, 4, '2025', 'Penyalahgunaan sajam, senpi, dan handak', 30),
(922, 4, '2025', 'Kekerasan dalam rumah tangga', 24),
(923, 4, '2025', 'Penipuan/Pembuatan Curang', 18),
(924, 4, '2025', 'Pencurian dengan Pemberatan (Curat)', 11),
(925, 4, '2025', 'Judi', 9),
(926, 4, '2025', 'Pengrusakan', 8),
(927, 4, '2025', 'Kejahatan jaminan fidusia', 6),
(928, 4, '2025', 'Pengancaman', 6),
(929, 4, '2025', 'Curanmor', 4),
(930, 4, '2025', 'Perbuatan yang tidak menyenangkan', 4),
(931, 4, '2025', 'kejahatan minyak dan gas (MIGAS)', 2),
(932, 4, '2025', 'Kejahatan perlindungan konsumen', 2),
(933, 4, '2025', 'Pembunuhan', 2),
(934, 4, '2025', 'penghinaan', 2),
(935, 4, '2025', 'Percobaan pencurian', 2),
(936, 4, '2025', 'Kejahatan perdagangan manusia', 1),
(937, 4, '2025', 'Kejahatan tenaga kesehatan', 1),
(938, 4, '2025', 'Narkotika (Narkoba)', 1),
(939, 4, '2025', 'Terhadap ketertiban umum', 1),
(940, 4, '2025', 'Sengaja Menimbulkan Kebakaran/Banjir (Pembakaran)', 1),
(941, 4, '2025', 'Perzinahan', 1),
(942, 4, '2025', 'Perampasan', 1),
(943, 4, '2025', 'Pengaduan palsu', 1),
(944, 4, '2025', 'Pencurian ringan', 1),
(945, 4, '2025', 'Pencurian dengan kekerasan (Curas)', 1),
(946, 4, '2025', 'Pencemaran nama baik', 1),
(947, 4, '2025', 'Penadahan', 1),
(948, 4, '2025', 'Pemalsuan', 1),
(949, 5, '2024', 'Pencurian  biasa', 103),
(950, 5, '2024', 'Penganiayaan', 96),
(951, 5, '2024', 'Pengeroyokan', 41),
(952, 5, '2024', 'Penggelapan', 39),
(953, 5, '2024', 'Pencurian dengan Pemberatan (Curat)', 32),
(954, 5, '2024', 'Curanmor', 20),
(955, 5, '2024', 'Penipuan/Pembuatan Curang', 15),
(956, 5, '2024', 'Penyalahgunaan sajam, senpi, dan handak', 13),
(957, 5, '2024', 'Penganiayaan berat (Anirat)', 12),
(958, 5, '2024', 'Kejahatan jaminan fidusia', 10),
(959, 5, '2024', 'Kekerasan dalam rumah tangga', 9),
(960, 5, '2024', 'Pengancaman', 9),
(961, 5, '2024', 'Pencurian dengan kekerasan (Curas)', 7),
(962, 5, '2024', 'Pengrusakan', 4),
(963, 5, '2024', 'pencurian dalam lingkungan keluarga', 3),
(964, 5, '2024', 'kejahatan informasi dan transaksi elektronik', 1),
(965, 5, '2024', 'kelalaian mengakibatkan orang luka', 1),
(966, 5, '2024', 'Pembunuhan', 1),
(967, 5, '2024', 'Pencemaran nama baik', 1),
(968, 5, '2024', 'penghinaan', 1),
(969, 5, '2024', 'Perampasan', 1),
(970, 5, '2024', 'Sengaja Menimbulkan Kebakaran/Banjir (Pembakaran)', 1),
(971, 5, '2024', 'Terhadap ketertiban umum', 1),
(972, 5, '2024', 'penyeludupan senjata api/Arm smugling', 1),
(973, 5, '2025', 'Penganiayaan', 125),
(974, 5, '2025', 'Pencurian Biasa', 68),
(975, 5, '2025', 'Pengeroyokan', 43),
(976, 5, '2025', 'Curanmor', 31),
(977, 5, '2025', 'Pencurian dengan Pemberatan (Curat)', 27),
(978, 5, '2025', 'Penggelapan', 22),
(979, 5, '2025', 'Penyalahgunaan sajam, senpi, dan handak', 21),
(980, 5, '2025', 'Pencurian dengan kekerasan (Curas)', 13),
(981, 5, '2025', 'Penipuan/Pembuatan Curang', 11),
(982, 5, '2025', 'Kejahatan jaminan fidusia', 9),
(983, 5, '2025', 'Pengancaman', 8),
(984, 5, '2025', 'Pengrusakan', 7),
(985, 5, '2025', 'Penganiayaan berat (Anirat)', 6),
(986, 5, '2025', 'kejahatan informasi dan transaksi elektronik', 4),
(987, 5, '2025', 'kejahatan perlindungan anak', 4),
(988, 5, '2025', 'pencurian dalam lingkungan keluarga', 3),
(989, 5, '2025', 'judi', 2),
(990, 5, '2025', 'Penadahan', 2),
(991, 5, '2025', 'Perampasan', 2),
(992, 5, '2025', 'aborsi', 1),
(993, 5, '2025', 'Karena alpa menimbulkan kebakaran/meletus/banjir', 1),
(994, 5, '2025', 'Kekerasan dalam rumah tangga', 1),
(995, 5, '2025', 'kelalaian mengakibatkan orang mati', 1),
(996, 5, '2025', 'Sengaja Menimbulkan Kebakaran/Banjir (Pembakaran)', 1),
(997, 6, '2024', 'Pencurian  biasa', 91),
(998, 6, '2024', 'Penganiayaan', 83),
(999, 6, '2024', 'Pencurian dengan Pemberatan (Curat)', 36),
(1000, 6, '2024', 'Penipuan/Pembuatan Curang', 28),
(1001, 6, '2024', 'Penggelapan', 26),
(1002, 6, '2024', 'Pengeroyokan', 24),
(1003, 6, '2024', 'Pencurian dengan kekerasan (Curas)', 10),
(1004, 6, '2024', 'Kekerasan dalam rumah tangga', 9),
(1005, 6, '2024', 'Pengrusakan', 9),
(1006, 6, '2024', 'Pengancaman', 6),
(1007, 6, '2024', 'Pencemaran nama baik', 5),
(1008, 6, '2024', 'Penyalahgunaan sajam, senpi, dan handak', 5),
(1009, 6, '2024', 'Curanmor', 4),
(1010, 6, '2024', 'Penganiayaan berat (Anirat)', 2),
(1011, 6, '2024', 'judi', 1),
(1012, 6, '2024', 'Karena alpa menimbulkan kebakaran/meletus/banjir', 1),
(1013, 6, '2024', 'kejahatan informasi dan transaksi elektronik', 1),
(1014, 6, '2024', 'kejahatan perlindungan anak', 1),
(1015, 6, '2024', 'pemerasan', 1),
(1016, 6, '2024', 'penghinaan', 1),
(1017, 6, '2024', 'percobaan pencurian', 1),
(1018, 6, '2025', 'Penganiayaan', 56),
(1019, 6, '2025', 'Pencurian Biasa', 42),
(1020, 6, '2025', 'Pengeroyokan', 20),
(1021, 6, '2025', 'Penggelapan', 20),
(1022, 6, '2025', 'Penyalahgunaan sajam, senpi, dan handak', 19),
(1023, 6, '2025', 'Pencurian dengan Pemberatan (Curat)', 17),
(1024, 6, '2025', 'Penipuan/Pembuatan Curang', 17),
(1025, 6, '2025', 'Pengancaman', 11),
(1026, 6, '2025', 'Pencurian dengan kekerasan (Curas)', 8),
(1027, 6, '2025', 'kejahatan perlindungan anak', 5),
(1028, 6, '2025', 'Kekerasan dalam rumah tangga', 4),
(1029, 6, '2025', 'Penganiayaan berat (Anirat)', 4),
(1030, 6, '2025', 'Curanmor', 3),
(1031, 6, '2025', 'Karena alpa menimbulkan kebakaran/meletus/banjir', 2),
(1032, 6, '2025', 'Pencemaran nama baik', 1),
(1033, 6, '2025', 'pencurian ringan', 1),
(1034, 6, '2025', 'penghinaan', 1),
(1035, 6, '2025', 'Pengrusakan', 1),
(1036, 6, '2025', 'Sengaja Menimbulkan Kebakaran/Banjir (Pembakaran)', 1),
(1037, 7, '2024', 'Penganiayaan', 87),
(1038, 7, '2024', 'Pengeroyokan', 37),
(1039, 7, '2024', 'Pencurian dengan Pemberatan (Curat)', 31),
(1040, 7, '2024', 'Penggelapan', 31),
(1041, 7, '2024', 'Pencurian Biasa', 26),
(1042, 7, '2024', 'Pengancaman', 20),
(1043, 7, '2024', 'Curanmor', 18),
(1044, 7, '2024', 'Penyalahgunaan sajam, senpi, dan handak', 18),
(1045, 7, '2024', 'Penipuan/Pembuatan Curang', 17),
(1046, 7, '2024', 'Kekerasan dalam rumah tangga', 10),
(1047, 7, '2024', 'judi', 9),
(1048, 7, '2024', 'Karena alpa menimbulkan kebakaran/meletus/banjir', 7),
(1049, 7, '2024', 'Pengrusakan', 7),
(1050, 7, '2024', 'Pencurian dengan kekerasan (Curas)', 6),
(1051, 7, '2024', 'cabul', 1),
(1052, 7, '2024', 'kejahatan perlindungan anak', 1),
(1053, 7, '2024', 'Pencemaran nama baik', 1),
(1054, 7, '2024', 'pencurian dalam lingkungan keluarga', 1),
(1055, 7, '2024', 'Penganiayaan berat (Anirat)', 1),
(1056, 7, '2024', 'penghinaan', 1),
(1057, 7, '2025', 'Penganiayaan', 133),
(1058, 7, '2025', 'Pengeroyokan', 59),
(1059, 7, '2025', 'Penggelapan', 26),
(1060, 7, '2025', 'Curanmor', 24),
(1061, 7, '2025', 'Pencurian dengan Pemberatan (Curat)', 23),
(1062, 7, '2025', 'Kekerasan dalam rumah tangga', 21),
(1063, 7, '2025', 'Pengancaman', 16),
(1064, 7, '2025', 'Penipuan/Pembuatan Curang', 13),
(1065, 7, '2025', 'Pencurian Biasa', 12),
(1066, 7, '2025', 'Penyalahgunaan sajam, senpi, dan handak', 12),
(1067, 7, '2025', 'Karena alpa menimbulkan kebakaran/meletus/banjir', 10),
(1068, 7, '2025', 'kejahatan perlindungan anak', 7),
(1069, 7, '2025', 'Pencurian dengan kekerasan (Curas)', 6),
(1070, 7, '2025', 'Pengrusakan', 5),
(1071, 7, '2025', 'judi', 2),
(1072, 7, '2025', 'percobaan pencurian', 2),
(1073, 7, '2025', 'Sengaja Menimbulkan Kebakaran/Banjir (Pembakaran)', 2),
(1074, 7, '2025', 'melawan petugas yang sedang bertugas', 1),
(1075, 7, '2025', 'pencurian dalam lingkungan keluarga', 1),
(1076, 7, '2025', 'sumpah palsu dan keterangan palsu', 1),
(1077, 7, '2025', 'Pencemaran nama baik', 1),
(1078, 8, '2024', 'Penganiayaan', 102),
(1079, 8, '2024', 'Pencurian Biasa', 90),
(1080, 8, '2024', 'Penyalahgunaan sajam, senpi, dan handak', 23),
(1081, 8, '2024', 'Penipuan/Pembuatan Curang', 21),
(1082, 8, '2024', 'pengancaman', 17),
(1083, 8, '2024', 'Pengeroyokan', 17),
(1084, 8, '2024', 'Penggelapan', 14),
(1085, 8, '2024', 'Curanmor', 11),
(1086, 8, '2024', 'Kekerasan dalam rumah tangga', 8),
(1087, 8, '2024', 'Pencurian dengan kekerasan (Curas)', 6),
(1088, 8, '2024', 'Pencurian dengan Pemberatan (Curat)', 5),
(1089, 8, '2024', 'Pengrusakan', 5),
(1090, 8, '2024', 'kejahatan jaminan fidusia', 2),
(1091, 8, '2024', 'pencurian dalam lingkungan keluarga', 1),
(1092, 8, '2025', 'Penganiayaan', 96),
(1093, 8, '2025', 'Pencurian Biasa', 72),
(1094, 8, '2025', 'Penipuan/Pembuatan Curang', 27),
(1095, 8, '2025', 'Penyalahgunaan sajam, senpi, dan handak', 27),
(1096, 8, '2025', 'Penggelapan', 18),
(1097, 8, '2025', 'pengancaman', 14),
(1098, 8, '2025', 'Curanmor', 13),
(1099, 8, '2025', 'Pencurian dengan Pemberatan (Curat)', 9),
(1100, 8, '2025', 'Kekerasan dalam rumah tangga', 6),
(1101, 8, '2025', 'Pengeroyokan', 6),
(1102, 8, '2025', 'Pengrusakan', 6),
(1103, 8, '2025', 'Pencurian dengan kekerasan (Curas)', 5),
(1104, 8, '2025', 'pemalsuan', 1),
(1105, 8, '2025', 'penghinaan', 1),
(1106, 8, '2025', 'percobaan pencurian', 1),
(1107, 9, '2024', 'Penganiayaan', 86),
(1108, 9, '2024', 'Pencurian Biasa', 35),
(1109, 9, '2024', 'Pengeroyokan', 31),
(1110, 9, '2024', 'Pencurian dengan Pemberatan (Curat)', 24),
(1111, 9, '2024', 'Penipuan/Pembuatan Curang', 18),
(1112, 9, '2024', 'Kekerasan dalam rumah tangga', 16),
(1113, 9, '2024', 'pengancaman', 14),
(1114, 9, '2024', 'Penggelapan', 13),
(1115, 9, '2024', 'Pengrusakan', 11),
(1116, 9, '2024', 'Curanmor', 8),
(1117, 9, '2024', 'Pencurian dengan kekerasan (Curas)', 7),
(1118, 9, '2024', 'kejahatan perlindungan anak', 2),
(1119, 9, '2024', 'pencurian dalam lingkungan keluarga', 2),
(1120, 9, '2024', 'pencemaran nama baik', 2),
(1121, 9, '2025', 'Penganiayaan', 109),
(1122, 9, '2025', 'Pencurian Biasa', 48),
(1123, 9, '2025', 'Penipuan/Pembuatan Curang', 32),
(1124, 9, '2025', 'Pengeroyokan', 30),
(1125, 9, '2025', 'Pencurian dengan Pemberatan (Curat)', 28),
(1126, 9, '2025', 'pengancaman', 21),
(1127, 9, '2025', 'Penggelapan', 18),
(1128, 9, '2025', 'Pengrusakan', 10),
(1129, 9, '2025', 'Curanmor', 3),
(1130, 9, '2025', 'percobaan pencurian', 3),
(1131, 9, '2025', 'Kekerasan dalam rumah tangga', 2),
(1132, 9, '2025', 'Penganiayaan Berat (Anirat)', 2),
(1133, 9, '2025', 'kejahatan perlindungan anak', 1),
(1134, 9, '2025', 'kejahatan peternakan dan kesehatan hewan', 1),
(1135, 9, '2025', 'pemerasan', 1),
(1136, 9, '2025', 'pencemaran nama baik', 1),
(1137, 9, '2025', 'pencurian dalam lingkungan keluarga', 1),
(1138, 9, '2025', 'terhadap ketertiban umu', 1),
(1139, 9, '2025', 'pembunuhan', 1),
(1140, 10, '2024', 'Pencurian Biasa', 78),
(1141, 10, '2024', 'penganiayaan', 27),
(1142, 10, '2024', 'Penggelapan', 16),
(1143, 10, '2024', 'Pengeroyokan', 15),
(1144, 10, '2024', 'Pencurian dengan Pemberatan (Curat)', 13),
(1145, 10, '2024', 'penyalahgunaan sajam, sempi, dan handak', 11),
(1146, 10, '2024', 'Penipuan/Pembuatan Curang', 8),
(1147, 10, '2024', 'pengancaman', 6),
(1148, 10, '2024', 'Curanmor', 5),
(1149, 10, '2024', 'Pencurian dengan kekerasan (Curas)', 5),
(1150, 10, '2024', 'terhadap ketertiban umum', 5),
(1151, 10, '2024', 'judi', 3),
(1152, 10, '2024', 'Kekerasan dalam rumah tangga', 3),
(1153, 10, '2024', 'Pengrusakan', 3),
(1154, 10, '2024', 'kelalaian mengakibatkan orang mati', 1),
(1155, 10, '2024', 'membahayakan keamanan umum', 1),
(1156, 10, '2024', 'sengaja menimbulkan kebakaran/banjir (pembakaran)', 1),
(1157, 10, '2024', 'sumpah palsu dan keterangan palsu', 1),
(1158, 10, '2024', 'pencemaran nama baik', 2),
(1159, 10, '2025', 'Pencurian Biasa', 17),
(1160, 10, '2025', 'penganiayaan', 14),
(1161, 10, '2025', 'Pengeroyokan', 7),
(1162, 10, '2025', 'Penggelapan', 6),
(1163, 10, '2025', 'Curanmor', 5),
(1164, 10, '2025', 'Pencurian dengan Pemberatan (Curat)', 4),
(1165, 10, '2025', 'Penipuan/Pembuatan Curang', 4),
(1166, 10, '2025', 'karena alpa menimbulkan kebakaran/meletus/banjir', 2),
(1167, 10, '2025', 'kelalaian mengakibatkan orang mati', 2),
(1168, 10, '2025', 'penyalahgunaan sajam, sempi, dan handak', 2),
(1169, 10, '2025', 'kejahatan jaminan fidusia', 1),
(1170, 10, '2025', 'menempatkan anaknya untuk ditemukan atau meninggalkannya dengan maksud untuk melepaskan diri daripadanya', 1),
(1171, 10, '2025', 'pencurian dalam lingkungan keluarga', 1),
(1172, 10, '2025', 'Pencurian dengan kekerasan (Curas)', 1),
(1173, 10, '2025', 'pengancaman', 1),
(1174, 10, '2025', 'Pengrusakan', 1),
(1175, 10, '2025', 'sengaja menimbulkan kebakaran/banjir (pembakaran)', 1),
(1176, 10, '2025', 'terhadap ketertiban umum', 1),
(1177, 11, '2024', 'penganiayaan', 51),
(1178, 11, '2024', 'Pencurian Biasa', 35),
(1179, 11, '2024', 'Penggelapan', 20),
(1180, 11, '2024', 'Pengeroyokan', 18),
(1181, 11, '2024', 'penyalahgunaan sajam, sempi, dan handak', 15),
(1182, 11, '2024', 'Pencurian dengan Pemberatan (Curat)', 9),
(1183, 11, '2024', 'Penipuan/Pembuatan Curang', 9),
(1184, 11, '2024', 'Pengrusakan', 8),
(1185, 11, '2024', 'Pencurian dengan kekerasan (Curas)', 6),
(1186, 11, '2024', 'pengancaman', 6),
(1187, 11, '2024', 'judi', 3),
(1188, 11, '2024', 'Curanmor', 2),
(1189, 11, '2024', 'kejahatan perlindungan anak', 2),
(1190, 11, '2024', 'kekerasan dalam rumah tangga', 2),
(1191, 11, '2024', 'percobaan pencurian', 2),
(1192, 11, '2024', 'sengaja menimbulkan kebakaran/banjir (pembakaran)', 2),
(1193, 11, '2024', 'terhadap ketertiban umum', 2),
(1194, 11, '2024', 'karena alpa menimbulkan kebakaran/meletus/banjir', 1),
(1195, 11, '2024', 'penganiayaan berat (Anirat)', 1),
(1196, 11, '2024', 'kejahatan perlindungan konsumen', 1),
(1197, 11, '2025', 'penganiayaan', 42),
(1198, 11, '2025', 'Pencurian Biasa', 29),
(1199, 11, '2025', 'Pengeroyokan', 27),
(1200, 11, '2025', 'Penggelapan', 20),
(1201, 11, '2025', 'Pencurian dengan Pemberatan (Curat)', 13),
(1202, 11, '2025', 'penyalahgunaan sajam, sempi, dan handak', 10),
(1203, 11, '2025', 'pengancaman', 7),
(1204, 11, '2025', 'Penipuan/Pembuatan Curang', 6),
(1205, 11, '2025', 'kejahatan perlindungan anak', 5),
(1206, 11, '2025', 'kekerasan dalam rumah tangga', 5),
(1207, 11, '2025', 'Pengrusakan', 4),
(1208, 11, '2025', 'pemerasan', 2),
(1209, 11, '2025', 'pencurian dalam lingkungan keluarga', 2),
(1210, 11, '2025', 'penganiayaan berat (Anirat)', 2),
(1211, 11, '2025', 'penghinaan', 2),
(1212, 11, '2025', 'Curanmor', 1),
(1213, 11, '2025', 'judi', 1),
(1214, 11, '2025', 'Pencurian dengan kekerasan (Curas)', 1),
(1215, 11, '2025', 'terhadap ketertiban umum', 1),
(1216, 12, '2024', 'penganiayaan', 32),
(1217, 12, '2024', 'Pencurian Biasa', 26),
(1218, 12, '2024', 'Penggelapan', 24),
(1219, 12, '2024', 'Pencurian dengan Pemberatan (Curat)', 17),
(1220, 12, '2024', 'Pengeroyokan', 13),
(1221, 12, '2024', 'Penipuan/Pembuatan Curang', 7),
(1222, 12, '2024', 'pengancaman', 4),
(1223, 12, '2024', 'Curanmor', 3),
(1224, 12, '2024', 'penyalahgunaan sajam, sempi, dan handak', 2),
(1225, 12, '2024', 'terhadap ketertiban umum', 2),
(1226, 12, '2024', 'judi', 1),
(1227, 12, '2024', 'karena alpa menimbulkan kebakaran/meletus/banjir', 1),
(1228, 12, '2024', 'kekerasan dalam rumah tangga', 1),
(1229, 12, '2024', 'penganiayaan berat (Anirat)', 1),
(1230, 12, '2024', 'Pengrusakan', 1),
(1231, 12, '2025', 'penganiayaan', 21),
(1232, 12, '2025', 'Pengeroyokan', 14),
(1233, 12, '2025', 'Penggelapan', 13),
(1234, 12, '2025', 'Pencurian dengan Pemberatan (Curat)', 12),
(1235, 12, '2025', 'Pencurian Biasa', 10),
(1236, 12, '2025', 'Penipuan/Pembuatan Curang', 6),
(1237, 12, '2025', 'Curanmor', 3),
(1238, 12, '2025', 'penganiayaan berat (Anirat)', 2),
(1239, 12, '2025', 'kekerasan dalam rumah tangga', 1),
(1240, 12, '2025', 'membahayakan keamanan umum', 1),
(1241, 12, '2025', 'pembunuhan', 1),
(1242, 12, '2025', 'pencurian dalam lingkungan keluarga', 1),
(1243, 12, '2025', 'pencurian ringan', 1),
(1244, 12, '2025', 'pengancaman', 1),
(1245, 12, '2025', 'Pengrusakan', 1);

-- --------------------------------------------------------

--
-- Table structure for table `detail_waktu_kejadian`
--

CREATE TABLE `detail_waktu_kejadian` (
  `id_detail_waktu` int NOT NULL,
  `id_polsek` int NOT NULL,
  `tahun` year NOT NULL,
  `rentang_waktu` varchar(50) NOT NULL,
  `jumlah_perkara` int NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `detail_waktu_kejadian`
--

INSERT INTO `detail_waktu_kejadian` (`id_detail_waktu`, `id_polsek`, `tahun`, `rentang_waktu`, `jumlah_perkara`) VALUES
(169, 1, '2024', '00:00 - 04:59', 154),
(170, 1, '2024', '18:00 - 21:59', 132),
(171, 1, '2024', '08:00 - 11:59', 103),
(172, 1, '2024', '12:00 - 14:59', 95),
(173, 1, '2024', '15:00 - 17:59', 87),
(174, 1, '2024', '22:00 - 23:59', 71),
(175, 1, '2024', '05:00 - 07:59', 60),
(176, 1, '2025', '18:00 - 21:59', 114),
(177, 1, '2025', '00:00 - 04:59', 92),
(178, 1, '2025', '12:00 - 14:59', 79),
(179, 1, '2025', '15:00 - 17:59', 79),
(180, 1, '2025', '08:00 - 11:59', 76),
(181, 1, '2025', '22:00 - 23:59', 61),
(182, 1, '2025', '05:00 - 07:59', 28),
(183, 3, '2024', '00:00 - 04:59', 108),
(184, 3, '2024', '18:00 - 21:59', 114),
(185, 3, '2024', '08:00 - 11:59', 114),
(186, 3, '2024', '12:00 - 14:59', 74),
(187, 3, '2024', '15:00 - 17:59', 87),
(188, 3, '2024', '22:00 - 23:59', 67),
(189, 3, '2024', '05:00 - 07:59', 46),
(190, 3, '2025', '18:00 - 21:59', 84),
(191, 3, '2025', '00:00 - 04:59', 85),
(192, 3, '2025', '12:00 - 14:59', 62),
(193, 3, '2025', '15:00 - 17:59', 74),
(194, 3, '2025', '08:00 - 11:59', 99),
(195, 3, '2025', '22:00 - 23:59', 45),
(196, 3, '2025', '05:00 - 07:59', 37),
(197, 2, '2024', '00:00 - 04:59', 135),
(198, 2, '2024', '18:00 - 21:59', 150),
(199, 2, '2024', '08:00 - 11:59', 111),
(200, 2, '2024', '12:00 - 14:59', 85),
(201, 2, '2024', '15:00 - 17:59', 85),
(202, 2, '2024', '22:00 - 23:59', 58),
(203, 2, '2024', '05:00 - 07:59', 37),
(204, 2, '2025', '18:00 - 21:59', 110),
(205, 2, '2025', '00:00 - 04:59', 91),
(206, 2, '2025', '12:00 - 14:59', 79),
(207, 2, '2025', '15:00 - 17:59', 104),
(208, 2, '2025', '08:00 - 11:59', 98),
(209, 2, '2025', '22:00 - 23:59', 57),
(210, 2, '2025', '05:00 - 07:59', 43),
(211, 4, '2024', '00:00 - 04:59', 99),
(212, 4, '2024', '18:00 - 21:59', 96),
(213, 4, '2024', '08:00 - 11:59', 78),
(214, 4, '2024', '12:00 - 14:59', 55),
(215, 4, '2024', '15:00 - 17:59', 68),
(216, 4, '2024', '22:00 - 23:59', 50),
(217, 4, '2024', '05:00 - 07:59', 31),
(218, 4, '2025', '18:00 - 21:59', 62),
(219, 4, '2025', '00:00 - 04:59', 81),
(220, 4, '2025', '12:00 - 14:59', 54),
(221, 4, '2025', '15:00 - 17:59', 56),
(222, 4, '2025', '08:00 - 11:59', 48),
(223, 4, '2025', '22:00 - 23:59', 52),
(224, 4, '2025', '05:00 - 07:59', 22),
(225, 5, '2024', '00:00 - 04:59', 76),
(226, 5, '2024', '18:00 - 21:59', 96),
(227, 5, '2024', '08:00 - 11:59', 76),
(228, 5, '2024', '12:00 - 14:59', 58),
(229, 5, '2024', '15:00 - 17:59', 55),
(230, 5, '2024', '22:00 - 23:59', 34),
(231, 5, '2024', '05:00 - 07:59', 27),
(232, 5, '2025', '18:00 - 21:59', 118),
(233, 5, '2025', '00:00 - 04:59', 73),
(234, 5, '2025', '12:00 - 14:59', 52),
(235, 5, '2025', '15:00 - 17:59', 50),
(236, 5, '2025', '08:00 - 11:59', 59),
(237, 5, '2025', '22:00 - 23:59', 37),
(238, 5, '2025', '05:00 - 07:59', 24),
(239, 6, '2024', '00:00 - 04:59', 75),
(240, 6, '2024', '18:00 - 21:59', 63),
(241, 6, '2024', '08:00 - 11:59', 55),
(242, 6, '2024', '12:00 - 14:59', 43),
(243, 6, '2024', '15:00 - 17:59', 66),
(244, 6, '2024', '22:00 - 23:59', 22),
(245, 6, '2024', '05:00 - 07:59', 21),
(246, 6, '2025', '18:00 - 21:59', 53),
(247, 6, '2025', '00:00 - 04:59', 41),
(248, 6, '2025', '12:00 - 14:59', 34),
(249, 6, '2025', '15:00 - 17:59', 27),
(250, 6, '2025', '08:00 - 11:59', 37),
(251, 6, '2025', '22:00 - 23:59', 27),
(252, 6, '2025', '05:00 - 07:59', 14),
(253, 7, '2024', '00:00 - 04:59', 69),
(254, 7, '2024', '18:00 - 21:59', 68),
(255, 7, '2024', '08:00 - 11:59', 45),
(256, 7, '2024', '12:00 - 14:59', 31),
(257, 7, '2024', '15:00 - 17:59', 51),
(258, 7, '2024', '22:00 - 23:59', 48),
(259, 7, '2024', '05:00 - 07:59', 18),
(260, 7, '2025', '18:00 - 21:59', 91),
(261, 7, '2025', '00:00 - 04:59', 77),
(262, 7, '2025', '12:00 - 14:59', 33),
(263, 7, '2025', '15:00 - 17:59', 71),
(264, 7, '2025', '08:00 - 11:59', 31),
(265, 7, '2025', '22:00 - 23:59', 52),
(266, 7, '2025', '05:00 - 07:59', 22),
(267, 8, '2024', '00:00 - 04:59', 91),
(268, 8, '2024', '18:00 - 21:59', 64),
(269, 8, '2024', '08:00 - 11:59', 39),
(270, 8, '2024', '12:00 - 14:59', 29),
(271, 8, '2024', '15:00 - 17:59', 44),
(272, 8, '2024', '22:00 - 23:59', 37),
(273, 8, '2024', '05:00 - 07:59', 18),
(274, 8, '2025', '18:00 - 21:59', 53),
(275, 8, '2025', '00:00 - 04:59', 93),
(276, 8, '2025', '12:00 - 14:59', 40),
(277, 8, '2025', '15:00 - 17:59', 33),
(278, 8, '2025', '08:00 - 11:59', 47),
(279, 8, '2025', '22:00 - 23:59', 28),
(280, 8, '2025', '05:00 - 07:59', 8),
(281, 9, '2024', '00:00 - 04:59', 59),
(282, 9, '2024', '18:00 - 21:59', 53),
(283, 9, '2024', '08:00 - 11:59', 56),
(284, 9, '2024', '12:00 - 14:59', 27),
(285, 9, '2024', '15:00 - 17:59', 32),
(286, 9, '2024', '22:00 - 23:59', 24),
(287, 9, '2024', '05:00 - 07:59', 18),
(288, 9, '2025', '18:00 - 21:59', 60),
(289, 9, '2025', '00:00 - 04:59', 30),
(290, 9, '2025', '12:00 - 14:59', 55),
(291, 9, '2025', '15:00 - 17:59', 71),
(292, 9, '2025', '08:00 - 11:59', 53),
(293, 9, '2025', '22:00 - 23:59', 32),
(294, 9, '2025', '05:00 - 07:59', 12),
(295, 10, '2024', '00:00 - 04:59', 47),
(296, 10, '2024', '18:00 - 21:59', 43),
(297, 10, '2024', '08:00 - 11:59', 29),
(298, 10, '2024', '12:00 - 14:59', 20),
(299, 10, '2024', '15:00 - 17:59', 27),
(300, 10, '2024', '22:00 - 23:59', 23),
(301, 10, '2024', '05:00 - 07:59', 15),
(302, 10, '2025', '18:00 - 21:59', 11),
(303, 10, '2025', '00:00 - 04:59', 17),
(304, 10, '2025', '12:00 - 14:59', 7),
(305, 10, '2025', '15:00 - 17:59', 11),
(306, 10, '2025', '08:00 - 11:59', 9),
(307, 10, '2025', '22:00 - 23:59', 10),
(308, 10, '2025', '05:00 - 07:59', 6),
(309, 11, '2024', '00:00 - 04:59', 55),
(310, 11, '2024', '18:00 - 21:59', 29),
(311, 11, '2024', '08:00 - 11:59', 25),
(312, 11, '2024', '12:00 - 14:59', 20),
(313, 11, '2024', '15:00 - 17:59', 19),
(314, 11, '2024', '22:00 - 23:59', 35),
(315, 11, '2024', '05:00 - 07:59', 12),
(316, 11, '2025', '18:00 - 21:59', 37),
(317, 11, '2025', '00:00 - 04:59', 43),
(318, 11, '2025', '12:00 - 14:59', 15),
(319, 11, '2025', '15:00 - 17:59', 25),
(320, 11, '2025', '08:00 - 11:59', 21),
(321, 11, '2025', '22:00 - 23:59', 27),
(322, 11, '2025', '05:00 - 07:59', 12),
(323, 12, '2024', '00:00 - 04:59', 35),
(324, 12, '2024', '18:00 - 21:59', 23),
(325, 12, '2024', '08:00 - 11:59', 22),
(326, 12, '2024', '12:00 - 14:59', 20),
(327, 12, '2024', '15:00 - 17:59', 17),
(328, 12, '2024', '22:00 - 23:59', 11),
(329, 12, '2024', '05:00 - 07:59', 7),
(330, 12, '2025', '18:00 - 21:59', 21),
(331, 12, '2025', '00:00 - 04:59', 18),
(332, 12, '2025', '12:00 - 14:59', 9),
(333, 12, '2025', '15:00 - 17:59', 15),
(334, 12, '2025', '08:00 - 11:59', 13),
(335, 12, '2025', '22:00 - 23:59', 9),
(336, 12, '2025', '05:00 - 07:59', 3);

-- --------------------------------------------------------

--
-- Table structure for table `hasil_klasterisasi`
--

CREATE TABLE `hasil_klasterisasi` (
  `id_hasil` int NOT NULL,
  `id_polsek` int NOT NULL,
  `tahun_awal` year NOT NULL,
  `tahun_akhir` year NOT NULL,
  `klaster` int NOT NULL,
  `kategori_risiko` varchar(30) NOT NULL,
  `tanggal_proses` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `hasil_klasterisasi`
--

INSERT INTO `hasil_klasterisasi` (`id_hasil`, `id_polsek`, `tahun_awal`, `tahun_akhir`, `klaster`, `kategori_risiko`, `tanggal_proses`) VALUES
(1, 1, '2024', '2025', 3, 'Risiko Tinggi', '2026-11-28 10:38:19'),
(2, 2, '2024', '2025', 3, 'Risiko Tinggi', '2026-11-28 10:38:19'),
(3, 3, '2024', '2025', 3, 'Risiko Tinggi', '2026-11-28 10:38:19'),
(4, 4, '2024', '2025', 3, 'Risiko Tinggi', '2026-11-28 10:38:19'),
(5, 5, '2024', '2025', 1, 'Risiko Sedang', '2026-11-28 10:38:19'),
(6, 6, '2024', '2025', 1, 'Risiko Sedang', '2026-11-28 10:38:19'),
(7, 7, '2024', '2025', 1, 'Risiko Sedang', '2026-11-28 10:38:19'),
(8, 8, '2024', '2025', 2, 'Risiko Rendah', '2026-11-28 10:38:19'),
(9, 9, '2024', '2025', 1, 'Risiko Sedang', '2026-11-28 10:38:19'),
(10, 10, '2024', '2025', 2, 'Risiko Rendah', '2026-11-28 10:38:19'),
(11, 11, '2024', '2025', 2, 'Risiko Rendah', '2026-11-28 10:38:19'),
(12, 12, '2024', '2025', 2, 'Risiko Rendah', '2026-11-28 10:38:19');

-- --------------------------------------------------------

--
-- Table structure for table `jumlah_perkara`
--

CREATE TABLE `jumlah_perkara` (
  `id_perkara` int NOT NULL,
  `id_polsek` int NOT NULL,
  `tahun` year NOT NULL,
  `jumlah_perkara` int NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `jumlah_perkara`
--

INSERT INTO `jumlah_perkara` (`id_perkara`, `id_polsek`, `tahun`, `jumlah_perkara`) VALUES
(1, 1, '2024', 702),
(2, 1, '2025', 529),
(3, 2, '2024', 661),
(4, 2, '2025', 582),
(5, 3, '2024', 610),
(6, 3, '2025', 486),
(7, 4, '2024', 477),
(8, 4, '2025', 375),
(9, 5, '2024', 422),
(10, 5, '2025', 413),
(11, 6, '2024', 345),
(12, 6, '2025', 233),
(13, 7, '2024', 330),
(14, 7, '2025', 377),
(15, 8, '2024', 322),
(16, 8, '2025', 302),
(17, 9, '2024', 269),
(18, 9, '2025', 313),
(19, 10, '2024', 204),
(20, 10, '2025', 71),
(21, 11, '2024', 195),
(22, 11, '2025', 180),
(23, 12, '2024', 135),
(24, 12, '2025', 88);

-- --------------------------------------------------------

--
-- Table structure for table `komposisi_kejahatan`
--

CREATE TABLE `komposisi_kejahatan` (
  `id_komposisi` int NOT NULL,
  `id_polsek` int NOT NULL,
  `tahun` year NOT NULL,
  `penganiayaan` int NOT NULL DEFAULT '0',
  `pencurian_biasa` int NOT NULL DEFAULT '0',
  `pengeroyokan` int NOT NULL DEFAULT '0',
  `penggelapan` int NOT NULL DEFAULT '0',
  `curanmor` int NOT NULL DEFAULT '0',
  `curat` int NOT NULL DEFAULT '0',
  `lainnya` int NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `periode_pengolahan`
--

CREATE TABLE `periode_pengolahan` (
  `id_periode` int NOT NULL,
  `tahun_awal` year NOT NULL,
  `tahun_akhir` year NOT NULL,
  `status` enum('aktif','selesai') DEFAULT 'aktif',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ;

-- --------------------------------------------------------

--
-- Table structure for table `polsek`
--

CREATE TABLE `polsek` (
  `id_polsek` int NOT NULL,
  `kode_polsek` varchar(20) NOT NULL,
  `nama_polsek` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `polsek`
--

INSERT INTO `polsek` (`id_polsek`, `kode_polsek`, `nama_polsek`) VALUES
(1, 'POL001', 'Rappocini'),
(2, 'POL002', 'Tamalate'),
(3, 'POL003', 'Tamalanrea'),
(4, 'POL004', 'Biringkanaya'),
(5, 'POL005', 'Panakkukang'),
(6, 'POL006', 'Mamajang'),
(7, 'POL007', 'Tallo'),
(8, 'POL008', 'Makassar'),
(9, 'POL009', 'Manggala'),
(10, 'POL010', 'Ujung Pandang'),
(11, 'POL011', 'Bontoala'),
(12, 'POL012', 'Mariso');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id_user` int NOT NULL,
  `nama` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','user') NOT NULL DEFAULT 'user',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id_user`, `nama`, `username`, `password`, `role`, `created_at`) VALUES
(1, 'Administrator', 'admin', '$2y$10$xtCdPKWq1HEm.YmdPs3jiOYjjEPSxYKs6mYXet2SSzefUQ3Ws8XxC', 'admin', '2026-11-24 13:54:14'),
(2, 'Pengguna', 'user', '$2y$10$WISzIdBXKPs4jV9Csr8Kmu1CywRMvSaTpcAgIM92BrO36BhPVNyEu', 'user', '2026-11-24 13:54:14');

-- --------------------------------------------------------

--
-- Stand-in structure for view `view_fitur_kmeans`
-- (See below for the actual view)
--
CREATE TABLE `view_fitur_kmeans` (
`curanmor_persen` decimal(38,2)
,`dini_hari_persen` decimal(38,2)
,`id_polsek` int
,`lainnya_persen` decimal(38,2)
,`larut_malam_persen` decimal(38,2)
,`malam_persen` decimal(38,2)
,`nama_polsek` varchar(100)
,`pagi_persen` decimal(38,2)
,`pagi_siang_persen` decimal(38,2)
,`pencurian_biasa_persen` decimal(38,2)
,`penganiayaan_persen` decimal(38,2)
,`pengeroyokan_persen` decimal(38,2)
,`penggelapan_persen` decimal(38,2)
,`perkara_2024` bigint
,`perkara_2025` bigint
,`perubahan_persen` decimal(17,2)
,`selisih_perkara` bigint
,`siang_persen` decimal(38,2)
,`sore_persen` decimal(38,2)
);

-- --------------------------------------------------------

--
-- Table structure for table `waktu_kejadian`
--

CREATE TABLE `waktu_kejadian` (
  `id_waktu` int NOT NULL,
  `id_polsek` int NOT NULL,
  `tahun` year NOT NULL,
  `dini_hari` int NOT NULL DEFAULT '0',
  `pagi` int NOT NULL DEFAULT '0',
  `siang` int NOT NULL DEFAULT '0',
  `sore_malam` int NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `detail_jenis_kejahatan`
--
ALTER TABLE `detail_jenis_kejahatan`
  ADD PRIMARY KEY (`id_jenis`),
  ADD KEY `id_polsek` (`id_polsek`);

--
-- Indexes for table `detail_waktu_kejadian`
--
ALTER TABLE `detail_waktu_kejadian`
  ADD PRIMARY KEY (`id_detail_waktu`),
  ADD KEY `id_polsek` (`id_polsek`);

--
-- Indexes for table `hasil_klasterisasi`
--
ALTER TABLE `hasil_klasterisasi`
  ADD PRIMARY KEY (`id_hasil`),
  ADD UNIQUE KEY `id_polsek` (`id_polsek`,`tahun_awal`,`tahun_akhir`);

--
-- Indexes for table `jumlah_perkara`
--
ALTER TABLE `jumlah_perkara`
  ADD PRIMARY KEY (`id_perkara`),
  ADD UNIQUE KEY `id_polsek` (`id_polsek`,`tahun`);

--
-- Indexes for table `komposisi_kejahatan`
--
ALTER TABLE `komposisi_kejahatan`
  ADD PRIMARY KEY (`id_komposisi`),
  ADD UNIQUE KEY `id_polsek` (`id_polsek`,`tahun`);

--
-- Indexes for table `periode_pengolahan`
--
ALTER TABLE `periode_pengolahan`
  ADD PRIMARY KEY (`id_periode`);

--
-- Indexes for table `polsek`
--
ALTER TABLE `polsek`
  ADD PRIMARY KEY (`id_polsek`),
  ADD UNIQUE KEY `kode_polsek` (`kode_polsek`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `waktu_kejadian`
--
ALTER TABLE `waktu_kejadian`
  ADD PRIMARY KEY (`id_waktu`),
  ADD UNIQUE KEY `id_polsek` (`id_polsek`,`tahun`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `detail_jenis_kejahatan`
--
ALTER TABLE `detail_jenis_kejahatan`
  MODIFY `id_jenis` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1246;

--
-- AUTO_INCREMENT for table `detail_waktu_kejadian`
--
ALTER TABLE `detail_waktu_kejadian`
  MODIFY `id_detail_waktu` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=337;

--
-- AUTO_INCREMENT for table `hasil_klasterisasi`
--
ALTER TABLE `hasil_klasterisasi`
  MODIFY `id_hasil` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=37;

--
-- AUTO_INCREMENT for table `jumlah_perkara`
--
ALTER TABLE `jumlah_perkara`
  MODIFY `id_perkara` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=49;

--
-- AUTO_INCREMENT for table `komposisi_kejahatan`
--
ALTER TABLE `komposisi_kejahatan`
  MODIFY `id_komposisi` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `periode_pengolahan`
--
ALTER TABLE `periode_pengolahan`
  MODIFY `id_periode` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `polsek`
--
ALTER TABLE `polsek`
  MODIFY `id_polsek` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id_user` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `waktu_kejadian`
--
ALTER TABLE `waktu_kejadian`
  MODIFY `id_waktu` int NOT NULL AUTO_INCREMENT;

-- --------------------------------------------------------

--
-- Structure for view `view_fitur_kmeans`
--
DROP TABLE IF EXISTS `view_fitur_kmeans`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `view_fitur_kmeans`  AS SELECT `p`.`id_polsek` AS `id_polsek`, `p`.`nama_polsek` AS `nama_polsek`, `v`.`perkara_2024` AS `perkara_2024`, `v`.`perkara_2025` AS `perkara_2025`, `v`.`selisih_perkara` AS `selisih_perkara`, `v`.`perubahan_persen` AS `perubahan_persen`, round(((coalesce(`k`.`penganiayaan`,0) / nullif(`v`.`total_2tahun`,0)) * 100),2) AS `penganiayaan_persen`, round(((coalesce(`k`.`pencurian_biasa`,0) / nullif(`v`.`total_2tahun`,0)) * 100),2) AS `pencurian_biasa_persen`, round(((coalesce(`k`.`pengeroyokan`,0) / nullif(`v`.`total_2tahun`,0)) * 100),2) AS `pengeroyokan_persen`, round(((coalesce(`k`.`penggelapan`,0) / nullif(`v`.`total_2tahun`,0)) * 100),2) AS `penggelapan_persen`, round(((coalesce(`k`.`curanmor`,0) / nullif(`v`.`total_2tahun`,0)) * 100),2) AS `curanmor_persen`, round(((coalesce(`k`.`lainnya`,0) / nullif(`v`.`total_2tahun`,0)) * 100),2) AS `lainnya_persen`, round(((coalesce(`w`.`dini_hari`,0) / nullif(`v`.`total_2tahun`,0)) * 100),2) AS `dini_hari_persen`, round(((coalesce(`w`.`pagi`,0) / nullif(`v`.`total_2tahun`,0)) * 100),2) AS `pagi_persen`, round(((coalesce(`w`.`pagi_siang`,0) / nullif(`v`.`total_2tahun`,0)) * 100),2) AS `pagi_siang_persen`, round(((coalesce(`w`.`siang`,0) / nullif(`v`.`total_2tahun`,0)) * 100),2) AS `siang_persen`, round(((coalesce(`w`.`sore`,0) / nullif(`v`.`total_2tahun`,0)) * 100),2) AS `sore_persen`, round(((coalesce(`w`.`malam`,0) / nullif(`v`.`total_2tahun`,0)) * 100),2) AS `malam_persen`, round(((coalesce(`w`.`larut_malam`,0) / nullif(`v`.`total_2tahun`,0)) * 100),2) AS `larut_malam_persen` FROM (((`polsek` `p` join (select `jumlah_perkara`.`id_polsek` AS `id_polsek`,max((case when (`jumlah_perkara`.`tahun` = 2024) then `jumlah_perkara`.`jumlah_perkara` end)) AS `perkara_2024`,max((case when (`jumlah_perkara`.`tahun` = 2025) then `jumlah_perkara`.`jumlah_perkara` end)) AS `perkara_2025`,sum(`jumlah_perkara`.`jumlah_perkara`) AS `total_2tahun`,(max((case when (`jumlah_perkara`.`tahun` = 2025) then `jumlah_perkara`.`jumlah_perkara` end)) - max((case when (`jumlah_perkara`.`tahun` = 2024) then `jumlah_perkara`.`jumlah_perkara` end))) AS `selisih_perkara`,round((((max((case when (`jumlah_perkara`.`tahun` = 2025) then `jumlah_perkara`.`jumlah_perkara` end)) - max((case when (`jumlah_perkara`.`tahun` = 2024) then `jumlah_perkara`.`jumlah_perkara` end))) / nullif(max((case when (`jumlah_perkara`.`tahun` = 2024) then `jumlah_perkara`.`jumlah_perkara` end)),0)) * 100),2) AS `perubahan_persen` from `jumlah_perkara` where (`jumlah_perkara`.`tahun` in (2024,2025)) group by `jumlah_perkara`.`id_polsek`) `v` on((`v`.`id_polsek` = `p`.`id_polsek`))) left join (select `detail_jenis_kejahatan`.`id_polsek` AS `id_polsek`,sum((case when (lower(trim(`detail_jenis_kejahatan`.`nama_jenis`)) = 'penganiayaan') then `detail_jenis_kejahatan`.`jumlah_perkara` else 0 end)) AS `penganiayaan`,sum((case when (lower(trim(`detail_jenis_kejahatan`.`nama_jenis`)) = 'pencurian biasa') then `detail_jenis_kejahatan`.`jumlah_perkara` else 0 end)) AS `pencurian_biasa`,sum((case when (lower(trim(`detail_jenis_kejahatan`.`nama_jenis`)) = 'pengeroyokan') then `detail_jenis_kejahatan`.`jumlah_perkara` else 0 end)) AS `pengeroyokan`,sum((case when (lower(trim(`detail_jenis_kejahatan`.`nama_jenis`)) = 'penggelapan') then `detail_jenis_kejahatan`.`jumlah_perkara` else 0 end)) AS `penggelapan`,sum((case when (lower(trim(`detail_jenis_kejahatan`.`nama_jenis`)) = 'curanmor') then `detail_jenis_kejahatan`.`jumlah_perkara` else 0 end)) AS `curanmor`,sum((case when (lower(trim(`detail_jenis_kejahatan`.`nama_jenis`)) not in ('penganiayaan','pencurian biasa','pengeroyokan','penggelapan','curanmor')) then `detail_jenis_kejahatan`.`jumlah_perkara` else 0 end)) AS `lainnya` from `detail_jenis_kejahatan` where (`detail_jenis_kejahatan`.`tahun` in (2024,2025)) group by `detail_jenis_kejahatan`.`id_polsek`) `k` on((`k`.`id_polsek` = `p`.`id_polsek`))) left join (select `detail_waktu_kejadian`.`id_polsek` AS `id_polsek`,sum((case when (`detail_waktu_kejadian`.`rentang_waktu` like '00:00%') then `detail_waktu_kejadian`.`jumlah_perkara` else 0 end)) AS `dini_hari`,sum((case when (`detail_waktu_kejadian`.`rentang_waktu` like '05:00%') then `detail_waktu_kejadian`.`jumlah_perkara` else 0 end)) AS `pagi`,sum((case when (`detail_waktu_kejadian`.`rentang_waktu` like '08:00%') then `detail_waktu_kejadian`.`jumlah_perkara` else 0 end)) AS `pagi_siang`,sum((case when (`detail_waktu_kejadian`.`rentang_waktu` like '12:00%') then `detail_waktu_kejadian`.`jumlah_perkara` else 0 end)) AS `siang`,sum((case when (`detail_waktu_kejadian`.`rentang_waktu` like '15:00%') then `detail_waktu_kejadian`.`jumlah_perkara` else 0 end)) AS `sore`,sum((case when (`detail_waktu_kejadian`.`rentang_waktu` like '18:00%') then `detail_waktu_kejadian`.`jumlah_perkara` else 0 end)) AS `malam`,sum((case when (`detail_waktu_kejadian`.`rentang_waktu` like '22:00%') then `detail_waktu_kejadian`.`jumlah_perkara` else 0 end)) AS `larut_malam` from `detail_waktu_kejadian` where (`detail_waktu_kejadian`.`tahun` in (2024,2025)) group by `detail_waktu_kejadian`.`id_polsek`) `w` on((`w`.`id_polsek` = `p`.`id_polsek`))) ;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `detail_jenis_kejahatan`
--
ALTER TABLE `detail_jenis_kejahatan`
  ADD CONSTRAINT `detail_jenis_kejahatan_ibfk_1` FOREIGN KEY (`id_polsek`) REFERENCES `polsek` (`id_polsek`);

--
-- Constraints for table `detail_waktu_kejadian`
--
ALTER TABLE `detail_waktu_kejadian`
  ADD CONSTRAINT `detail_waktu_kejadian_ibfk_1` FOREIGN KEY (`id_polsek`) REFERENCES `polsek` (`id_polsek`);

--
-- Constraints for table `hasil_klasterisasi`
--
ALTER TABLE `hasil_klasterisasi`
  ADD CONSTRAINT `hasil_klasterisasi_ibfk_1` FOREIGN KEY (`id_polsek`) REFERENCES `polsek` (`id_polsek`);

--
-- Constraints for table `jumlah_perkara`
--
ALTER TABLE `jumlah_perkara`
  ADD CONSTRAINT `jumlah_perkara_ibfk_1` FOREIGN KEY (`id_polsek`) REFERENCES `polsek` (`id_polsek`);

--
-- Constraints for table `komposisi_kejahatan`
--
ALTER TABLE `komposisi_kejahatan`
  ADD CONSTRAINT `komposisi_kejahatan_ibfk_1` FOREIGN KEY (`id_polsek`) REFERENCES `polsek` (`id_polsek`);

--
-- Constraints for table `waktu_kejadian`
--
ALTER TABLE `waktu_kejadian`
  ADD CONSTRAINT `waktu_kejadian_ibfk_1` FOREIGN KEY (`id_polsek`) REFERENCES `polsek` (`id_polsek`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
