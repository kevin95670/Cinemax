-- MySQL dump 10.13  Distrib 8.4.13, for Linux (x86_64)
--
-- Host: localhost    Database: cinemax
-- ------------------------------------------------------
-- Server version	8.4.13

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `alerte_film`
--

DROP TABLE IF EXISTS `alerte_film`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `alerte_film` (
  `id` int NOT NULL AUTO_INCREMENT,
  `latitude` double NOT NULL,
  `longitude` double NOT NULL,
  `rayon_km` int NOT NULL,
  `cree_le` datetime NOT NULL,
  `utilisateur_id` int NOT NULL,
  `film_id` int NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `UNIQ_90DA1D19FB88E14F567F5183` (`utilisateur_id`,`film_id`),
  KEY `IDX_90DA1D19FB88E14F` (`utilisateur_id`),
  KEY `IDX_90DA1D19567F5183` (`film_id`),
  CONSTRAINT `FK_90DA1D19567F5183` FOREIGN KEY (`film_id`) REFERENCES `film` (`id`) ON DELETE CASCADE,
  CONSTRAINT `FK_90DA1D19FB88E14F` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateur` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `alerte_film`
--

LOCK TABLES `alerte_film` WRITE;
/*!40000 ALTER TABLE `alerte_film` DISABLE KEYS */;
/*!40000 ALTER TABLE `alerte_film` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `alerte_place`
--

DROP TABLE IF EXISTS `alerte_place`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `alerte_place` (
  `id` int NOT NULL AUTO_INCREMENT,
  `cree_le` datetime NOT NULL,
  `utilisateur_id` int NOT NULL,
  `seance_id` int NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `UNIQ_C504244AFB88E14FE3797A94` (`utilisateur_id`,`seance_id`),
  KEY `IDX_C504244AFB88E14F` (`utilisateur_id`),
  KEY `IDX_C504244AE3797A94` (`seance_id`),
  CONSTRAINT `FK_C504244AE3797A94` FOREIGN KEY (`seance_id`) REFERENCES `seance` (`id`) ON DELETE CASCADE,
  CONSTRAINT `FK_C504244AFB88E14F` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateur` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `alerte_place`
--

LOCK TABLES `alerte_place` WRITE;
/*!40000 ALTER TABLE `alerte_place` DISABLE KEYS */;
/*!40000 ALTER TABLE `alerte_place` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `avis`
--

DROP TABLE IF EXISTS `avis`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `avis` (
  `id` int NOT NULL AUTO_INCREMENT,
  `note` smallint NOT NULL,
  `commentaire` longtext,
  `est_masque` tinyint NOT NULL DEFAULT '0',
  `cree_le` datetime NOT NULL,
  `modifie_le` datetime DEFAULT NULL,
  `utilisateur_id` int NOT NULL,
  `film_id` int NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `UNIQ_8F91ABF0FB88E14F567F5183` (`utilisateur_id`,`film_id`),
  KEY `IDX_8F91ABF0FB88E14F` (`utilisateur_id`),
  KEY `IDX_8F91ABF0567F5183` (`film_id`),
  CONSTRAINT `FK_8F91ABF0567F5183` FOREIGN KEY (`film_id`) REFERENCES `film` (`id`) ON DELETE CASCADE,
  CONSTRAINT `FK_8F91ABF0FB88E14F` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateur` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `avis`
--

LOCK TABLES `avis` WRITE;
/*!40000 ALTER TABLE `avis` DISABLE KEYS */;
/*!40000 ALTER TABLE `avis` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cinema`
--

DROP TABLE IF EXISTS `cinema`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cinema` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nom` varchar(255) NOT NULL,
  `adresse` varchar(255) NOT NULL,
  `ville` varchar(100) NOT NULL,
  `latitude` double DEFAULT NULL,
  `longitude` double DEFAULT NULL,
  `nombre_salles` int NOT NULL,
  `tarif_plein_centimes` int NOT NULL,
  `tarif_reduit_centimes` int NOT NULL,
  `services` json NOT NULL,
  `photo_chemin` varchar(255) DEFAULT NULL,
  `gerant_id` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `IDX_D48304B4A500A924` (`gerant_id`),
  CONSTRAINT `FK_D48304B4A500A924` FOREIGN KEY (`gerant_id`) REFERENCES `utilisateur` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cinema`
--

LOCK TABLES `cinema` WRITE;
/*!40000 ALTER TABLE `cinema` DISABLE KEYS */;
INSERT INTO `cinema` VALUES (10,'Cin├® Aurore','12 rue de la Roquette','Paris',48.8553,2.375,6,1150,850,'[\"dolby-atmos\", \"acces-pmr\", \"bar-confiserie\"]',NULL,11),(11,'Le Studio Verlaine','8 rue Madame','Paris',48.85,2.33,3,1000,750,'[\"acces-pmr\"]',NULL,12),(12,'Grand ├ëcran Bastille','40 rue de Lyon','Paris',48.849,2.372,10,1300,950,'[\"dolby-atmos\", \"salle-4dx\", \"bar-confiserie\", \"parking\"]',NULL,12);
/*!40000 ALTER TABLE `cinema` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `doctrine_migration_versions`
--

DROP TABLE IF EXISTS `doctrine_migration_versions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `doctrine_migration_versions` (
  `version` varchar(191) NOT NULL,
  `executed_at` datetime DEFAULT NULL,
  `execution_time` int DEFAULT NULL,
  PRIMARY KEY (`version`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `doctrine_migration_versions`
--

LOCK TABLES `doctrine_migration_versions` WRITE;
/*!40000 ALTER TABLE `doctrine_migration_versions` DISABLE KEYS */;
INSERT INTO `doctrine_migration_versions` VALUES ('DoctrineMigrations\\Version20261125093819','2026-11-25 10:38:26',811),('DoctrineMigrations\\Version20261125193756','2026-11-25 20:38:08',1371),('DoctrineMigrations\\Version20261128060924','2026-11-28 07:09:34',3842),('DoctrineMigrations\\Version20261128062038','2026-11-28 07:20:46',5672),('DoctrineMigrations\\Version20261128063808','2026-11-28 07:38:16',7128),('DoctrineMigrations\\Version20261128065844','2026-11-28 07:58:52',533),('DoctrineMigrations\\Version20261129175000','2026-11-29 18:50:09',3403),('DoctrineMigrations\\Version20261129181617','2026-11-29 19:16:28',7579),('DoctrineMigrations\\Version20261129182446','2026-11-29 19:24:57',7751),('DoctrineMigrations\\Version20261130093103','2026-11-30 10:31:15',3891),('DoctrineMigrations\\Version20261130101155','2026-11-30 11:12:04',619),('DoctrineMigrations\\Version20261130172932','2026-11-30 18:29:41',3959),('DoctrineMigrations\\Version20261201183536','2026-12-01 19:35:47',5755),('DoctrineMigrations\\Version20261201185615','2026-12-01 19:56:23',6794),('DoctrineMigrations\\Version20261201191307','2026-12-01 20:13:16',6434);
/*!40000 ALTER TABLE `doctrine_migration_versions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `favori`
--

DROP TABLE IF EXISTS `favori`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `favori` (
  `id` int NOT NULL AUTO_INCREMENT,
  `cree_le` datetime NOT NULL,
  `utilisateur_id` int NOT NULL,
  `film_id` int NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `UNIQ_EF85A2CCFB88E14F567F5183` (`utilisateur_id`,`film_id`),
  KEY `IDX_EF85A2CCFB88E14F` (`utilisateur_id`),
  KEY `IDX_EF85A2CC567F5183` (`film_id`),
  CONSTRAINT `FK_EF85A2CC567F5183` FOREIGN KEY (`film_id`) REFERENCES `film` (`id`) ON DELETE CASCADE,
  CONSTRAINT `FK_EF85A2CCFB88E14F` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateur` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `favori`
--

LOCK TABLES `favori` WRITE;
/*!40000 ALTER TABLE `favori` DISABLE KEYS */;
INSERT INTO `favori` VALUES (1,'2026-12-01 20:04:12',10,26);
/*!40000 ALTER TABLE `favori` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `film`
--

DROP TABLE IF EXISTS `film`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `film` (
  `id` int NOT NULL AUTO_INCREMENT,
  `titre` varchar(255) NOT NULL,
  `genre` varchar(50) NOT NULL,
  `duree_minutes` int NOT NULL,
  `synopsis` longtext,
  `realisateur` varchar(150) DEFAULT NULL,
  `date_sortie` date NOT NULL,
  `affiche_chemin` varchar(255) DEFAULT NULL,
  `acteurs` varchar(255) DEFAULT NULL,
  `bande_annonce_url` varchar(255) DEFAULT NULL,
  `cree_par_id` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `IDX_8244BE22FC29C013` (`cree_par_id`),
  CONSTRAINT `FK_8244BE22FC29C013` FOREIGN KEY (`cree_par_id`) REFERENCES `utilisateur` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=33 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `film`
--

LOCK TABLES `film` WRITE;
/*!40000 ALTER TABLE `film` DISABLE KEYS */;
INSERT INTO `film` VALUES (26,'Nuit d\'Ambre','thriller',124,'Une nuit d\'automne, une inspectrice re├ºoit un appel anonyme : quelqu\'un lui promet de lui livrer le coupable d\'une affaire class├®e depuis dix ans. Mais chaque indice la ram├¿ne ├á sa propre famille.','Camille Vasseur','2026-11-25','/affiches/nuit-ambre.webp','L├®a Marchand, Idris Okoye, Sabine Rochet',NULL,12),(27,'Le Dernier Phare','drame',108,'Sur une ├«le battue par les temp├¬tes, le dernier gardien de phare refuse l\'automatisation de son poste. L\'arriv├®e d\'une jeune ing├®nieure va bousculer ses certitudes et r├®veiller de vieux secrets.',NULL,'2026-10-14','/affiches/le-dernier-phare.webp','Gaspard Lenoir, In├¿s Marchetti',NULL,12),(28,'Course ├á l\'Aube','science-fiction',117,'En 2089, un pilote de course est recrut├® pour un dernier d├®fi : traverser une plan├¿te dont le jour dure moins d\'une heure. Chaque tour de piste le rapproche d\'une v├®rit├® sur sa mission.',NULL,'2026-09-30','/affiches/course-a-l-aube.webp','Tom Verdier, Aya Nakamura-Roy, Elias Brandt',NULL,11),(29,'Sable Rouge','aventure',102,'Deux fr├¿res traversent un d├®sert pour retrouver la carte d\'un tr├®sor que leur p├¿re a cach├® avant de dispara├«tre. Entre temp├¬tes et rencontres impr├®vues, ils d├®couvrent ce qu\'il leur a vraiment laiss├®.',NULL,'2026-12-24','/affiches/sable-rouge.webp','Malik Benali, No├® Garnier, Clara Dupuis',NULL,11),(30,'Les Mar├®es Noires','drame',95,'Un village de p├¬cheurs voit sa vie basculer quand une mar├®e noire souille la c├┤te. Une institutrice d├®cide de rassembler les habitants pour sauver ce qui peut l\'├¬tre.',NULL,'2026-08-19','/affiches/marees-noires.webp','H├®l├¿ne Brunet, Yann Kervella',NULL,11),(31,'Les Veilleurs du Delta','science-fiction',128,'Dans un monde o├╣ les mar├®es engloutissent peu ├á peu les villes c├┤ti├¿res, une ing├®nieure d├®couvre qu\'un signal ├®trange provient des profondeurs du delta. Avec une ├®quipe de volontaires, elle descend vers la source du signal et comprend que quelqu\'un, ou quelque chose, essaie de les pr├®venir d\'un danger bien plus grand que la mont├®e des eaux.','Camille Verdier','2026-12-26','/uploads/affiches/9bf5d1258a6dad67.webp','No├® Castellan, Yasmine A├»t-Ouali, Marc Delorme',NULL,11),(32,'La Derni├¿re Cord├®e','aventure',115,'Quand une temp├¬te pi├¿ge un groupe d\'alpinistes au-dessus de 4 000 m├¿tres, une guide de haute montagne doit prendre la t├¬te d\'une ascension de secours. Il lui reste quarante-huit heures pour redescendre tout le monde, mais le seul passage possible traverse le glacier o├╣ son fr├¿re a disparu dix ans plus t├┤t.','Antoine Lef├¿vre','2026-12-03','/uploads/affiches/30532b5f1dbafbc9.webp','Salom├® Rey, Karim Benali, Paul Duquesne',NULL,11);
/*!40000 ALTER TABLE `film` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notification`
--

DROP TABLE IF EXISTS `notification`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `notification` (
  `id` int NOT NULL AUTO_INCREMENT,
  `type` varchar(40) NOT NULL,
  `message` varchar(255) NOT NULL,
  `lien` varchar(255) DEFAULT NULL,
  `est_lue` tinyint NOT NULL DEFAULT '0',
  `cree_le` datetime NOT NULL,
  `utilisateur_id` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `IDX_BF5476CAFB88E14F` (`utilisateur_id`),
  CONSTRAINT `FK_BF5476CAFB88E14F` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateur` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notification`
--

LOCK TABLES `notification` WRITE;
/*!40000 ALTER TABLE `notification` DISABLE KEYS */;
INSERT INTO `notification` VALUES (1,'reservation_annulee','Le cin├®ma Cin├® Aurore a annul├® votre r├®servation CX-DM3TH pour ┬½ Le Dernier Phare ┬╗ le 02/12/2026 ├á 15:30.','/mes-reservations',1,'2026-11-29 19:08:27',10);
/*!40000 ALTER TABLE `notification` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `reinitialisation_mot_de_passe`
--

DROP TABLE IF EXISTS `reinitialisation_mot_de_passe`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `reinitialisation_mot_de_passe` (
  `id` int NOT NULL AUTO_INCREMENT,
  `jeton_hache` varchar(64) NOT NULL,
  `expire_le` datetime NOT NULL,
  `cree_le` datetime NOT NULL,
  `utilisateur_id` int NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `UNIQ_3F6947519C52B0DB` (`jeton_hache`),
  KEY `IDX_3F694751FB88E14F` (`utilisateur_id`),
  CONSTRAINT `FK_3F694751FB88E14F` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateur` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `reinitialisation_mot_de_passe`
--

LOCK TABLES `reinitialisation_mot_de_passe` WRITE;
/*!40000 ALTER TABLE `reinitialisation_mot_de_passe` DISABLE KEYS */;
/*!40000 ALTER TABLE `reinitialisation_mot_de_passe` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `reservation`
--

DROP TABLE IF EXISTS `reservation`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `reservation` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre_places` int NOT NULL,
  `code` varchar(12) NOT NULL,
  `est_annulee` tinyint NOT NULL,
  `cree_le` datetime NOT NULL,
  `annulee_le` datetime DEFAULT NULL,
  `utilisateur_id` int DEFAULT NULL,
  `seance_id` int NOT NULL,
  `est_venue` tinyint NOT NULL DEFAULT '0',
  `venue_le` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `UNIQ_42C8495577153098` (`code`),
  KEY `IDX_42C84955FB88E14F` (`utilisateur_id`),
  KEY `IDX_42C84955E3797A94` (`seance_id`),
  CONSTRAINT `FK_42C84955E3797A94` FOREIGN KEY (`seance_id`) REFERENCES `seance` (`id`) ON DELETE CASCADE,
  CONSTRAINT `FK_42C84955FB88E14F` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateur` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `reservation`
--

LOCK TABLES `reservation` WRITE;
/*!40000 ALTER TABLE `reservation` DISABLE KEYS */;
INSERT INTO `reservation` VALUES (1,1,'CX-6KMDZ',0,'2026-11-29 18:56:54',NULL,10,245,0,NULL),(2,1,'CX-DM3TH',1,'2026-11-29 19:05:54','2026-11-29 19:08:27',10,292,0,NULL);
/*!40000 ALTER TABLE `reservation` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `seance`
--

DROP TABLE IF EXISTS `seance`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `seance` (
  `id` int NOT NULL AUTO_INCREMENT,
  `salle` varchar(50) NOT NULL,
  `date_heure` datetime NOT NULL,
  `version` varchar(10) NOT NULL,
  `nombre_places` int NOT NULL,
  `est_retiree` tinyint NOT NULL,
  `film_id` int NOT NULL,
  `cinema_id` int NOT NULL,
  `places_reservees` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `IDX_DF7DFD0E567F5183` (`film_id`),
  KEY `IDX_DF7DFD0EB4CB84B6` (`cinema_id`),
  CONSTRAINT `FK_DF7DFD0E567F5183` FOREIGN KEY (`film_id`) REFERENCES `film` (`id`) ON DELETE CASCADE,
  CONSTRAINT `FK_DF7DFD0EB4CB84B6` FOREIGN KEY (`cinema_id`) REFERENCES `cinema` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=337 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `seance`
--

LOCK TABLES `seance` WRITE;
/*!40000 ALTER TABLE `seance` DISABLE KEYS */;
INSERT INTO `seance` VALUES (225,'Salle 1','2026-11-28 14:00:00','VF',120,0,26,10,0),(226,'Salle 2','2026-11-28 17:15:00','VOST',90,0,26,10,0),(227,'Salle 3','2026-11-28 20:45:00','VF',120,0,26,10,0),(228,'Salle 1','2026-11-28 15:30:00','VF',90,0,27,10,0),(229,'Salle 2','2026-11-28 19:00:00','VOST',90,0,27,10,0),(230,'Salle 1','2026-11-28 18:15:00','VF',120,0,28,10,0),(231,'Salle 2','2026-11-28 21:30:00','VF',120,0,28,10,0),(232,'Salle 1','2026-11-28 19:30:00','VOST',60,0,26,11,0),(233,'Salle 2','2026-11-28 22:00:00','VF',60,0,26,11,0),(234,'Salle 1','2026-11-28 16:00:00','VF',60,0,29,11,0),(235,'Salle 1','2026-11-28 20:30:00','VOST',60,0,30,11,0),(236,'Salle 1','2026-11-28 13:30:00','VF',150,0,26,12,0),(237,'Salle 2','2026-11-28 16:10:00','VF',150,0,26,12,0),(238,'Salle 3','2026-11-28 21:10:00','VOST',150,0,26,12,0),(239,'Salle 1','2026-11-28 18:00:00','VF',150,0,29,12,0),(240,'Salle 1','2026-11-28 14:00:00','VF',150,0,28,12,0),(241,'Salle 1','2026-11-29 14:00:00','VF',120,0,26,10,0),(242,'Salle 2','2026-11-29 17:15:00','VOST',90,0,26,10,0),(243,'Salle 3','2026-11-29 20:45:00','VF',120,0,26,10,0),(244,'Salle 1','2026-11-29 15:30:00','VF',90,0,27,10,0),(245,'Salle 2','2026-11-29 19:00:00','VOST',90,0,27,10,1),(246,'Salle 1','2026-11-29 18:15:00','VF',120,0,28,10,0),(247,'Salle 2','2026-11-29 21:30:00','VF',120,0,28,10,0),(248,'Salle 1','2026-11-29 19:30:00','VOST',60,0,26,11,0),(249,'Salle 2','2026-11-29 22:00:00','VF',60,0,26,11,0),(250,'Salle 1','2026-11-29 16:00:00','VF',60,0,29,11,0),(251,'Salle 1','2026-11-29 20:30:00','VOST',60,0,30,11,0),(252,'Salle 1','2026-11-29 13:30:00','VF',150,0,26,12,0),(253,'Salle 2','2026-11-29 16:10:00','VF',150,0,26,12,0),(254,'Salle 3','2026-11-29 21:10:00','VOST',150,0,26,12,0),(255,'Salle 1','2026-11-29 18:00:00','VF',150,0,29,12,0),(256,'Salle 1','2026-11-29 14:00:00','VF',150,0,28,12,0),(257,'Salle 1','2026-11-30 14:00:00','VF',120,0,26,10,0),(258,'Salle 2','2026-11-30 17:15:00','VOST',90,0,26,10,0),(259,'Salle 3','2026-11-30 20:45:00','VF',120,0,26,10,0),(260,'Salle 1','2026-11-30 15:30:00','VF',90,0,27,10,0),(261,'Salle 2','2026-11-30 19:00:00','VOST',90,0,27,10,0),(262,'Salle 1','2026-11-30 18:15:00','VF',120,0,28,10,0),(263,'Salle 2','2026-11-30 21:30:00','VF',120,0,28,10,0),(264,'Salle 1','2026-11-30 19:30:00','VOST',60,0,26,11,0),(265,'Salle 2','2026-11-30 22:00:00','VF',60,0,26,11,0),(266,'Salle 1','2026-11-30 16:00:00','VF',60,0,29,11,0),(267,'Salle 1','2026-11-30 20:30:00','VOST',60,0,30,11,0),(268,'Salle 1','2026-11-30 13:30:00','VF',150,0,26,12,0),(269,'Salle 2','2026-11-30 16:10:00','VF',150,0,26,12,0),(270,'Salle 3','2026-11-30 21:10:00','VOST',150,0,26,12,0),(271,'Salle 1','2026-11-30 18:00:00','VF',150,0,29,12,0),(272,'Salle 1','2026-11-30 14:00:00','VF',150,0,28,12,0),(273,'Salle 1','2026-12-01 14:00:00','VF',120,0,26,10,0),(274,'Salle 2','2026-12-01 17:15:00','VOST',90,0,26,10,0),(275,'Salle 3','2026-12-01 20:45:00','VF',120,0,26,10,0),(276,'Salle 1','2026-12-01 15:30:00','VF',90,0,27,10,0),(277,'Salle 2','2026-12-01 19:00:00','VOST',90,0,27,10,0),(278,'Salle 1','2026-12-01 18:15:00','VF',120,0,28,10,0),(279,'Salle 2','2026-12-01 21:30:00','VF',120,0,28,10,0),(280,'Salle 1','2026-12-01 19:30:00','VOST',60,0,26,11,0),(281,'Salle 2','2026-12-01 22:00:00','VF',60,0,26,11,0),(282,'Salle 1','2026-12-01 16:00:00','VF',60,0,29,11,0),(283,'Salle 1','2026-12-01 20:30:00','VOST',60,0,30,11,0),(284,'Salle 1','2026-12-01 13:30:00','VF',150,0,26,12,0),(285,'Salle 2','2026-12-01 16:10:00','VF',150,0,26,12,0),(286,'Salle 3','2026-12-01 21:10:00','VOST',150,0,26,12,0),(287,'Salle 1','2026-12-01 18:00:00','VF',150,0,29,12,0),(288,'Salle 1','2026-12-01 14:00:00','VF',150,0,28,12,0),(289,'Salle 1','2026-12-02 14:00:00','VF',120,0,26,10,0),(290,'Salle 2','2026-12-02 17:15:00','VOST',90,0,26,10,0),(291,'Salle 3','2026-12-02 20:45:00','VF',120,0,26,10,0),(292,'Salle 1','2026-12-02 15:30:00','VF',90,0,27,10,0),(293,'Salle 2','2026-12-02 19:00:00','VOST',90,0,27,10,0),(294,'Salle 1','2026-12-02 18:15:00','VF',120,0,28,10,0),(295,'Salle 2','2026-12-02 21:30:00','VF',120,0,28,10,0),(296,'Salle 1','2026-12-02 19:30:00','VOST',60,0,26,11,0),(297,'Salle 2','2026-12-02 22:00:00','VF',60,0,26,11,0),(298,'Salle 1','2026-12-02 16:00:00','VF',60,0,29,11,0),(299,'Salle 1','2026-12-02 20:30:00','VOST',60,0,30,11,0),(300,'Salle 1','2026-12-02 13:30:00','VF',150,0,26,12,0),(301,'Salle 2','2026-12-02 16:10:00','VF',150,0,26,12,0),(302,'Salle 3','2026-12-02 21:10:00','VOST',150,0,26,12,0),(303,'Salle 1','2026-12-02 18:00:00','VF',150,0,29,12,0),(304,'Salle 1','2026-12-02 14:00:00','VF',150,0,28,12,0),(305,'Salle 1','2026-12-03 14:00:00','VF',120,0,26,10,0),(306,'Salle 2','2026-12-03 17:15:00','VOST',90,0,26,10,0),(307,'Salle 3','2026-12-03 20:45:00','VF',120,0,26,10,0),(308,'Salle 1','2026-12-03 15:30:00','VF',90,0,27,10,0),(309,'Salle 2','2026-12-03 19:00:00','VOST',90,0,27,10,0),(310,'Salle 1','2026-12-03 18:15:00','VF',120,0,28,10,0),(311,'Salle 2','2026-12-03 21:30:00','VF',120,0,28,10,0),(312,'Salle 1','2026-12-03 19:30:00','VOST',60,0,26,11,0),(313,'Salle 2','2026-12-03 22:00:00','VF',60,0,26,11,0),(314,'Salle 1','2026-12-03 16:00:00','VF',60,0,29,11,0),(315,'Salle 1','2026-12-03 20:30:00','VOST',60,0,30,11,0),(316,'Salle 1','2026-12-03 13:30:00','VF',150,0,26,12,0),(317,'Salle 2','2026-12-03 16:10:00','VF',150,0,26,12,0),(318,'Salle 3','2026-12-03 21:10:00','VOST',150,0,26,12,0),(319,'Salle 1','2026-12-03 18:00:00','VF',150,0,29,12,0),(320,'Salle 1','2026-12-03 14:00:00','VF',150,0,28,12,0),(321,'Salle 1','2026-12-04 14:00:00','VF',120,0,26,10,0),(322,'Salle 2','2026-12-04 17:15:00','VOST',90,0,26,10,0),(323,'Salle 3','2026-12-04 20:45:00','VF',120,0,26,10,0),(324,'Salle 1','2026-12-04 15:30:00','VF',90,0,27,10,0),(325,'Salle 2','2026-12-04 19:00:00','VOST',90,0,27,10,0),(326,'Salle 1','2026-12-04 18:15:00','VF',120,0,28,10,0),(327,'Salle 2','2026-12-04 21:30:00','VF',120,0,28,10,0),(328,'Salle 1','2026-12-04 19:30:00','VOST',60,0,26,11,0),(329,'Salle 2','2026-12-04 22:00:00','VF',60,0,26,11,0),(330,'Salle 1','2026-12-04 16:00:00','VF',60,0,29,11,0),(331,'Salle 1','2026-12-04 20:30:00','VOST',60,0,30,11,0),(332,'Salle 1','2026-12-04 13:30:00','VF',150,0,26,12,0),(333,'Salle 2','2026-12-04 16:10:00','VF',150,0,26,12,0),(334,'Salle 3','2026-12-04 21:10:00','VOST',150,0,26,12,0),(335,'Salle 1','2026-12-04 18:00:00','VF',150,0,29,12,0),(336,'Salle 1','2026-12-04 14:00:00','VF',150,0,28,12,0);
/*!40000 ALTER TABLE `seance` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `utilisateur`
--

DROP TABLE IF EXISTS `utilisateur`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `utilisateur` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nom` varchar(255) NOT NULL,
  `email` varchar(180) NOT NULL,
  `mot_de_passe` varchar(255) NOT NULL,
  `role` varchar(20) NOT NULL,
  `ville` varchar(100) DEFAULT NULL,
  `latitude` double DEFAULT NULL,
  `longitude` double DEFAULT NULL,
  `cree_le` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `UNIQ_1D1C63B3E7927C74` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `utilisateur`
--

LOCK TABLES `utilisateur` WRITE;
/*!40000 ALTER TABLE `utilisateur` DISABLE KEYS */;
INSERT INTO `utilisateur` VALUES (10,'L├®a Fontaine','spectateur@cinemax.test','$2y$13$JeObzNTWCCe.7t7QCLCHE.n2xfA1HtbTmgu93NvyZ/Fr51VmXUwHO','spectateur',NULL,NULL,NULL,'2026-11-28 07:59:37'),(11,'Karim Aubert','gerant@cinemax.test','$2y$13$TIgI8Tseq6EjBiHw4BdR2Omf8ygbssvo.uka1OPv7lt7iI8LwrG76','gerant','Lyon',45.758,4.835,'2026-11-28 07:59:38'),(12,'Sophie Marchand','gerant2@cinemax.test','$2y$13$SnEnuacic3qN2g.VJIir9ezX38jBUEFEirt8v.5OHNzG7AvidjZaG','gerant',NULL,NULL,NULL,'2026-11-28 07:59:38');
/*!40000 ALTER TABLE `utilisateur` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-02 12:44:22
