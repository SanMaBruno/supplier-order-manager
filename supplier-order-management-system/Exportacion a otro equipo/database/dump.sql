-- MySQL dump 10.13  Distrib 9.4.0, for macos14.7 (arm64)
--
-- Host: 127.0.0.1    Database: abasto360
-- ------------------------------------------------------
-- Server version	9.4.0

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
-- Table structure for table `compras`
--

DROP TABLE IF EXISTS `compras`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `compras` (
  `id_compra` int NOT NULL AUTO_INCREMENT,
  `id_proveedor` int NOT NULL,
  `fecha` date NOT NULL,
  `monto_total` decimal(12,2) DEFAULT NULL,
  `medio_pago` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `observaciones` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id_compra`),
  KEY `id_proveedor` (`id_proveedor`),
  CONSTRAINT `compras_ibfk_1` FOREIGN KEY (`id_proveedor`) REFERENCES `proveedores` (`id_proveedor`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `compras`
--

LOCK TABLES `compras` WRITE;
/*!40000 ALTER TABLE `compras` DISABLE KEYS */;
/*!40000 ALTER TABLE `compras` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pedido_items`
--

DROP TABLE IF EXISTS `pedido_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pedido_items` (
  `id_item` int NOT NULL AUTO_INCREMENT,
  `id_pedido` int NOT NULL,
  `id_producto` int NOT NULL,
  `cantidad` decimal(10,2) NOT NULL,
  `precio_unitario` decimal(10,2) DEFAULT NULL,
  `total` decimal(12,2) GENERATED ALWAYS AS ((`cantidad` * `precio_unitario`)) STORED,
  PRIMARY KEY (`id_item`),
  KEY `id_pedido` (`id_pedido`),
  KEY `id_producto` (`id_producto`),
  CONSTRAINT `pedido_items_ibfk_1` FOREIGN KEY (`id_pedido`) REFERENCES `pedidos` (`id_pedido`),
  CONSTRAINT `pedido_items_ibfk_2` FOREIGN KEY (`id_producto`) REFERENCES `productos` (`id_producto`)
) ENGINE=InnoDB AUTO_INCREMENT=59 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pedido_items`
--

LOCK TABLES `pedido_items` WRITE;
/*!40000 ALTER TABLE `pedido_items` DISABLE KEYS */;
INSERT INTO `pedido_items` (`id_item`, `id_pedido`, `id_producto`, `cantidad`, `precio_unitario`) VALUES (1,1,339,23.00,NULL),(2,1,340,6.00,NULL),(3,1,341,7.00,NULL),(4,1,342,9.00,NULL),(5,1,343,8.00,NULL),(6,1,344,6.00,NULL),(13,7,345,1.00,NULL),(14,7,346,3.00,NULL),(15,7,347,4.00,NULL),(16,7,348,5.00,NULL),(17,7,394,4.00,NULL),(18,8,395,2.00,NULL),(19,8,396,4.00,NULL),(20,9,395,10.00,NULL),(21,9,396,3.00,NULL),(22,10,345,1.00,NULL),(23,10,346,3.00,NULL),(24,10,347,6.00,NULL),(25,10,348,2.00,NULL),(26,10,394,8.00,NULL),(27,11,398,2.00,NULL),(28,11,399,7.00,NULL),(29,11,400,6.00,NULL),(30,11,401,9.00,NULL),(31,12,398,32.00,NULL),(32,12,399,87.00,NULL),(33,12,397,89.00,NULL),(34,12,400,99.00,NULL),(35,12,401,29.00,NULL),(37,14,205,0.12,0.14),(38,15,206,0.96,0.36),(39,16,291,13.00,0.00),(40,16,292,22.00,0.00),(41,16,284,1.00,0.00),(42,16,286,3.00,0.00),(43,16,294,12.00,0.00),(44,17,403,5.00,38000.00),(45,18,403,1.00,38000.00),(46,18,346,3.00,30000.00),(47,19,403,3.00,38000.00),(48,19,346,10.00,30000.00),(49,20,406,7.00,5200.00),(50,20,405,6.00,4890.00),(51,20,404,4.00,4290.00),(52,20,407,3.00,5500.00),(53,21,406,4.00,5200.00),(54,21,404,1.00,4290.00),(55,21,407,6.00,5500.00),(56,22,398,5.00,23443.00),(57,22,399,3.00,1222.00),(58,22,397,8.00,13324.00);
/*!40000 ALTER TABLE `pedido_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pedidos`
--

DROP TABLE IF EXISTS `pedidos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pedidos` (
  `id_pedido` int NOT NULL AUTO_INCREMENT,
  `fecha` date NOT NULL,
  `id_proveedor` int NOT NULL,
  `estado` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT 'pendiente',
  `observaciones` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id_pedido`),
  KEY `id_proveedor` (`id_proveedor`),
  CONSTRAINT `pedidos_ibfk_1` FOREIGN KEY (`id_proveedor`) REFERENCES `proveedores` (`id_proveedor`)
) ENGINE=InnoDB AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pedidos`
--

LOCK TABLES `pedidos` WRITE;
/*!40000 ALTER TABLE `pedidos` DISABLE KEYS */;
INSERT INTO `pedidos` VALUES (1,'2025-09-08',18,'pendiente',NULL),(7,'2025-09-09',19,'pendiente',NULL),(8,'2025-09-09',30,'pendiente',NULL),(9,'2025-09-08',30,'pendiente',NULL),(10,'2025-09-09',19,'pendiente',NULL),(11,'2025-09-09',31,'pendiente',NULL),(12,'2025-09-10',31,'pendiente',NULL),(14,'2025-09-10',9,'pendiente',NULL),(15,'2025-09-11',9,'pendiente',NULL),(16,'2025-09-02',15,'pendiente',NULL),(17,'2025-09-11',19,'pendiente',NULL),(18,'2025-09-11',19,'pendiente',NULL),(19,'2025-09-11',19,'pendiente',NULL),(20,'2025-09-11',34,'pendiente',NULL),(21,'2025-09-05',34,'pendiente',NULL),(22,'2025-09-11',31,'pendiente',NULL);
/*!40000 ALTER TABLE `pedidos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `productos`
--

DROP TABLE IF EXISTS `productos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `productos` (
  `id_producto` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `unidad` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `categoria` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `normalized_name` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id_producto`),
  KEY `idx_productos_normalized` (`normalized_name`)
) ENGINE=InnoDB AUTO_INCREMENT=409 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `productos`
--

LOCK TABLES `productos` WRITE;
/*!40000 ALTER TABLE `productos` DISABLE KEYS */;
INSERT INTO `productos` VALUES (119,'Bidon de cloro','unidades','Limpieza',NULL),(120,'Bolsas de papel grande y mediana','unidades','Limpieza',NULL),(121,'Bolsas de papel T100','unidades','Limpieza',NULL),(122,'Bombillas negras papel 200 unidades','unidades','Limpieza',NULL),(123,'Caja kraft 1 roll','unidades','Limpieza',NULL),(124,'Caja kraft 2 roll','unidades','Limpieza',NULL),(125,'Caja kraft 3500 ml','unidades','Limpieza',NULL),(126,'Cuchara madera','unidades','Limpieza',NULL),(127,'Envase kraft ensaladas','unidades','Limpieza',NULL),(128,'Envase kraft huevo','unidades','Limpieza',NULL),(129,'Envase kraft muesli','unidades','Limpieza',NULL),(130,'Lavaloza Bidon','unidades','Limpieza',NULL),(131,'Limpia pisos bidon','unidades','Limpieza',NULL),(132,'Limpia vidrios bidon','unidades','Limpieza',NULL),(133,'Mangas desechables 100 unidades','unidades','Limpieza',NULL),(134,'Masking tape x 10','unidades','Limpieza',NULL),(135,'Paños para piso','unidades','Limpieza',NULL),(136,'Porta vasos café','unidades','Limpieza',NULL),(137,'Porta vasos café para calor','unidades','Limpieza',NULL),(138,'Revolvedores','unidades','Limpieza',NULL),(139,'Sponex x 6','unidades','Limpieza',NULL),(140,'Tenedor madera','unidades','Limpieza',NULL),(141,'Vaso 12 y 8 oz doble capa con tapa','unidades','Limpieza',NULL),(142,'Vaso de 500cc con tapa jugo','unidades','Limpieza',NULL),(143,'Vaso de espresso','unidades','Limpieza',NULL),(144,'Vaso jugo de naranja con tapa','unidades','Limpieza',NULL),(145,'Leche Entera 1L','1L','Lácteos',NULL),(146,'Leche Semidescremada 1L','1L','Lácteos',NULL),(147,'Leche Descremada 1L','1L','Lácteos',NULL),(148,'Yogurt Natural 125g','125g','Lácteos',NULL),(149,'Yogurt Frutilla 125g','125g','Lácteos',NULL),(150,'Yogurt Vainilla 125g','125g','Lácteos',NULL),(151,'Yogurt Griego 150g','150g','Lácteos',NULL),(152,'Leche Chocolatada 200ml','200ml','Lácteos',NULL),(153,'Queso Fresco 250g','250g','Quesos',NULL),(154,'Queso Mantecoso 250g','250g','Quesos',NULL),(155,'Queso Gauda 200g','200g','Quesos',NULL),(156,'Queso Mozzarella 200g','200g','Quesos',NULL),(157,'Quesillo 250g','250g','Quesos',NULL),(158,'Ricotta 250g','250g','Quesos',NULL),(159,'Mantequilla 250g','250g','Lácteos',NULL),(160,'Crema de Leche 200ml','200ml','Lácteos',NULL),(161,'Leche Condensada 395g','395g','Lácteos',NULL),(162,'Manjar 250g','250g','Lácteos',NULL),(163,'Leche en Polvo 400g','400g','Lácteos',NULL),(164,'Suero de Leche 1L','1L','Lácteos',NULL),(165,'Colun 200 chocolate original',NULL,'COLUN',NULL),(166,'Crema',NULL,'COLUN',NULL),(167,'Jugo premium naranja 330 ml',NULL,'COLUN',NULL),(168,'Jugo premium piña 330 ml',NULL,'COLUN','jugopremiumpina330ml'),(169,'Leche descremada s/lactosa 1lt mid',NULL,'COLUN',NULL),(170,'Leche entera',NULL,'COLUN',NULL),(171,'Leche s/lactosa descremada 1lt',NULL,'COLUN',NULL),(172,'Leche s/lactosa entera 1lt',NULL,'COLUN',NULL),(173,'Leche s/lactosa semidescremada 1lt',NULL,'COLUN',NULL),(174,'Leche semidescremada s/lactosa 1lt mid',NULL,'COLUN',NULL),(175,'Mantequilla 250gr',NULL,'COLUN',NULL),(176,'Queso azul los alpes 100 gr',NULL,'COLUN',NULL),(177,'Queso iws cheddar 160 gr',NULL,'COLUN',NULL),(178,'Queso ranco laminado 5kg',NULL,'COLUN',NULL),(179,'Queso reggto rall 40',NULL,'COLUN',NULL),(180,'Yoghurt fusion 140 cer chocolate',NULL,'COLUN',NULL),(181,'Yoghurt fusion 140 hoj maiz',NULL,'COLUN',NULL),(182,'Aceite 5000 ml oliva delicato',NULL,'ORDENES',NULL),(183,'Aceite 900 ml smartprice vegetal',NULL,'ORDENES',NULL),(184,'Azucar 5 kg Iansa',NULL,'ORDENES',NULL),(185,'Azucar caña 1 kg kiñewen',NULL,'ORDENES',NULL),(186,'Azucar flor 1 kg Iansa',NULL,'ORDENES',NULL),(187,'Azucar flor 1 kg jardin innova',NULL,'ORDENES',NULL),(188,'Chocolate amargo español 1 kg',NULL,'ORDENES',NULL),(189,'Chocolate Blanco callebaut 28% 1 kg',NULL,'ORDENES',NULL),(190,'Crema 1 lt colun para batir',NULL,'ORDENES',NULL),(191,'Harina 25 kg + 3 kg collico todo uso genero',NULL,'ORDENES',NULL),(192,'Harina 25 kg 2031 plus fortaleza san cristobal',NULL,'ORDENES',NULL),(193,'Harina 25 kg collico todo uso genero',NULL,'ORDENES',NULL),(194,'Leche condensada nestle 397 gr',NULL,'ORDENES',NULL),(195,'Maicena 5 kg',NULL,'ORDENES',NULL),(196,'Mani salado tostado 1 kg',NULL,'ORDENES',NULL),(197,'Mani tostado sin sal 1 kg',NULL,'ORDENES',NULL),(198,'Nueces 1 kg mariposa blanca',NULL,'ORDENES',NULL),(199,'Pepa zapallo 1 kg',NULL,'ORDENES',NULL),(200,'Pimienta entera 250 gr',NULL,'ORDENES',NULL),(201,'Polvo hornear 1 kg collico fleischmann',NULL,'ORDENES',NULL),(202,'Polvo hornear 1 kg puratos',NULL,'ORDENES',NULL),(203,'Sal mesa 1 kg fina sirena',NULL,'ORDENES',NULL),(204,'Sal mesa 1 kg fina traverso',NULL,'ORDENES',NULL),(205,'Alcohol 70% winkler',NULL,'PASOB',NULL),(206,'Bolsa basura (10 unidades) broom',NULL,'PASOB',NULL),(207,'Bolsa basura 50 x 70 winkler',NULL,'PASOB',NULL),(208,'Bolsa basura 70 x 90',NULL,'PASOB',NULL),(209,'Bolsa basura 80 x 110',NULL,'PASOB',NULL),(210,'Bombilla bullpack 400 unidades',NULL,'PASOB',NULL),(211,'Escobillon winkler',NULL,'PASOB',NULL),(212,'Hand washing liq soap 1000 ml',NULL,'PASOB',NULL),(213,'Jabon espuma tork tork',NULL,'PASOB',NULL),(214,'Jabon tork shower cream',NULL,'PASOB',NULL),(215,'Servilleta cocktail 24 x 200 tork',NULL,'PASOB',NULL),(216,'Toalla Premium dh 6 x 150 mts tork',NULL,'PASOB',NULL),(217,'Torkn Smartone 8 x 225 mts tork',NULL,'PASOB',NULL),(218,'Trapero Microfibra con ojal casela',NULL,'PASOB',NULL),(219,'Bolsa papel café con manilla 22 x 10 x 30 cm',NULL,'VANNI',NULL),(220,'Envase transparente c/tapa e 0-2 ab (cp 770) 300 u/cj',NULL,'VANNI',NULL),(221,'Envase transparente sc-1 (cp 650) 140 u/cj',NULL,'VANNI',NULL),(222,'Film pvc extensible cutter 28 x 300 mts',NULL,'VANNI',NULL),(223,'guante vinilo large sin polvo 100 u/cj',NULL,'VANNI',NULL),(224,'Guante vinilo medium sin polvo 100 u/cj',NULL,'VANNI',NULL),(225,'Manga decoracion desechable 100 u/pqte',NULL,'VANNI',NULL),(226,'Palo brocheta 15 cm bolsa 100 unidades',NULL,'VANNI',NULL),(227,'Resma papel antigrasa 75 x 100 cm',NULL,'VANNI',NULL),(228,'Rollo film paletizar 500 mts 20 mic',NULL,'VANNI',NULL),(229,'Tapa vaso transparente 500 cc 1000 u/cj',NULL,'VANNI',NULL),(230,'Trapero doble c/ojal 50x50 cm c/u (48)',NULL,'VANNI',NULL),(231,'Vaso Transparente 500 cc 1000 u/cj',NULL,'VANNI',NULL),(232,'Azucar flor camsa 10 x 1 kg',NULL,'HOLZAPFEL',NULL),(233,'Azucar flor iansa 20 x 500gr',NULL,'HOLZAPFEL',NULL),(234,'Azucar iansa 20 x 1kg',NULL,'HOLZAPFEL',NULL),(235,'Azucar iansa 5 kg',NULL,'HOLZAPFEL',NULL),(236,'Azucar iansa rubia stick 800 x 5gr ppk',NULL,'HOLZAPFEL',NULL),(237,'Azucar iansa stick 800 x ppk',NULL,'HOLZAPFEL',NULL),(238,'Azucar la patrona 10 x 1kg',NULL,'HOLZAPFEL',NULL),(239,'Crema spray hopla 12 x 250 ml',NULL,'HOLZAPFEL',NULL),(240,'Elixir dilmah green x 1 lt',NULL,'HOLZAPFEL',NULL),(241,'Queso las parcelas mantecoso 1 x 10 kg',NULL,'HOLZAPFEL',NULL),(242,'Queso las parcelas mantecoso barra 4 x 3 kg',NULL,'HOLZAPFEL',NULL),(243,'Te dilmah ceylan supreme 100 x 2g',NULL,'HOLZAPFEL',NULL),(244,'Te dilmah lima/limon 25 x 2g',NULL,'HOLZAPFEL',NULL),(245,'Te dilmah mango/frutilla 25 x 2g',NULL,'HOLZAPFEL',NULL),(246,'Te dilmah negro aran/vain 25 x 2g',NULL,'HOLZAPFEL',NULL),(247,'Te dilmah negro caramelo 25 x 2g',NULL,'HOLZAPFEL',NULL),(248,'Te dilmah negro earl grey 100 x 2g',NULL,'HOLZAPFEL',NULL),(249,'Te dilmah negro english break 100 x 2g',NULL,'HOLZAPFEL',NULL),(250,'Te dilmah negro frambuesa 25 x 2g',NULL,'HOLZAPFEL',NULL),(251,'Te dilmah negro maz, canela, vainilla 25 unidades',NULL,'HOLZAPFEL',NULL),(252,'Te dilmah variety deliciousness 12 x 20 unidades',NULL,'HOLZAPFEL',NULL),(253,'Yoghurt griegos oikos natural s/a 48 x 150 g',NULL,'HOLZAPFEL',NULL),(254,'Café Kimbo en grano extra cream (60% robusta - 40% arabica) 6 x 1kg',NULL,'BIDFOOD',NULL),(255,'Chocolate de leche 33% sicao 1 x 10kg',NULL,'BIDFOOD',NULL),(256,'Chocolate callebaut semi amargo 54.5% 2x10 kg',NULL,'BIDFOOD',NULL),(257,'Croissant recto bridor 60x80 gr',NULL,'BIDFOOD',NULL),(258,'Chocolate callebaut blanco 28% 2 x 10kg',NULL,'BIDFOOD',NULL),(259,'Chocolate blanco 33% sicao 1x10kg',NULL,'BIDFOOD',NULL),(260,'Chocolate callebaut leche 33.6% 2x10kg',NULL,'BIDFOOD',NULL),(261,'Syrup vainilla monin 1x750 ml',NULL,'BIDFOOD',NULL),(262,'Cepillo de grupo 1x1 unidad',NULL,'BIDFOOD',NULL),(263,'Syrup avellana monin 1x750 ml',NULL,'BIDFOOD',NULL),(264,'Cobertura chocolate de leche sicao 1x10 kg',NULL,'BIDFOOD',NULL),(265,'Cobertura chocolate blanco sicao 1x10 kg',NULL,'BIDFOOD',NULL),(266,'Cobertura sicao semi amargo caja 10 kg (granel)',NULL,'BIDFOOD',NULL),(267,'Chocolate amargo 58% sicao 1x10 kg',NULL,'BIDFOOD',NULL),(268,'Syrup amareto monin 1x750 ml',NULL,'BIDFOOD',NULL),(269,'Syrup vainilla sin azucar monin 1x750 ml',NULL,'BIDFOOD',NULL),(270,'Syrup almendra monin 1x750 ml',NULL,'BIDFOOD',NULL),(271,'Café kimbo en grano prestige (80% arabica - 20% robusta) 6x1 kg',NULL,'BIDFOOD',NULL),(272,'Mini croissant 225x25gr',NULL,'BIDFOOD',NULL),(273,'Café kimbo molido descafeinado 1x226.8 gr',NULL,'BIDFOOD',NULL),(274,'Mantequilla Barra 4x5kg',NULL,'SOPROLE',NULL),(275,'Crema chantilly 12 x 250gr',NULL,'SOPROLE',NULL),(276,'Queso crema barra 1,36kg',NULL,'SOPROLE',NULL),(277,'Manjar bolsa 10x1kg',NULL,'SOPROLE',NULL),(278,'Philadelphia queso crema untable 180gr',NULL,'SOPROLE',NULL),(279,'Dulce de leche bolsa 10x1kg',NULL,'SOPROLE',NULL),(280,'Savory helado vainilla 4,8lt',NULL,'NESTLE',NULL),(281,'Savory helado chocolate 4,8lt',NULL,'NESTLE',NULL),(282,'Savory helado cremeria tres leches 4.8lt',NULL,'NESTLE',NULL),(283,'Savory helado dulce de leche 4,8lt',NULL,'NESTLE',NULL),(284,'Benedictino con gas x 6 pet 500cc',NULL,'COCA COLA',NULL),(285,'Sprite x 6 lata 350cc',NULL,'COCA COLA',NULL),(286,'Benedictino sin gas x 6 pet 500cc',NULL,'COCA COLA',NULL),(287,'Coca cola x 6 lata 350cc',NULL,'COCA COLA',NULL),(288,'Coca cola sin azucar x 6 lata 350cc',NULL,'COCA COLA',NULL),(289,'Fanta naranja full sugar x 6 lata 350cc',NULL,'COCA COLA',NULL),(290,'Sprite ice sin azucar x 6 lata 350cc',NULL,'COCA COLA',NULL),(291,'Aquarius manzana ligth x 6 pet 500cc',NULL,'COCA COLA',NULL),(292,'Aquarius pera ligth x 6 pet 500cc',NULL,'COCA COLA',NULL),(293,'Fanta naranja zero+vitam c x 6 lata 350cc',NULL,'COCA COLA',NULL),(294,'Coca cola sin azucar x 6 lata 473cc',NULL,'COCA COLA',NULL),(295,'Fanta pomelo full sugar x 6 lata 350cc',NULL,'COCA COLA',NULL),(296,'Sprite zero x 6 lata 350cc',NULL,'COCA COLA',NULL),(297,'Benedictino pera x 6 pet 500cc',NULL,'COCA COLA',NULL),(298,'Schweppes tonica x 6 pet 1.5 lt',NULL,'COCA COLA',NULL),(299,'Schweppes ginger ale x pet 1.5 lt',NULL,'COCA COLA',NULL),(300,'2.5 kg eclat d\'or - barquillo molido',NULL,'GOURMET SELECT',NULL),(301,'Aroma en pasta de pistacho 1 kg sevarome',NULL,'GOURMET SELECT',NULL),(302,'Colorante hidro rojo cereza 100gr',NULL,'GOURMET SELECT',NULL),(303,'Dulcey 35% 3 kg',NULL,'GOURMET SELECT',NULL),(304,'Ecuador 56% Fluido rdc 15 kg',NULL,'GOURMET SELECT',NULL),(305,'Fruit pectina nh 500 gr',NULL,'GOURMET SELECT',NULL),(306,'Manga rt55 550x300mm',NULL,'GOURMET SELECT',NULL),(307,'Molde silicona 40 time px3219 planet',NULL,'GOURMET SELECT',NULL),(308,'Molde silicona corazones eclair',NULL,'GOURMET SELECT',NULL),(309,'Molde silicona corazones redondeados',NULL,'GOURMET SELECT',NULL),(310,'molde silicona negro 300x175 pavoflex Px3211 pill',NULL,'GOURMET SELECT',NULL),(311,'Molde silicona negro 300x400 pavoflex px4370 beloved',NULL,'GOURMET SELECT',NULL),(312,'Pasta de vainilla 1 kg eurovanille',NULL,'GOURMET SELECT',NULL),(313,'Praline Avellana 50% 5 kg',NULL,'GOURMET SELECT',NULL),(314,'Spray terciopelo naranja 400ml dv2',NULL,'GOURMET SELECT',NULL),(315,'Spray terciopelo rojo 400ml dv1',NULL,'GOURMET SELECT',NULL),(316,'Spray terciopelo rosa 400 ml dv4',NULL,'GOURMET SELECT',NULL),(317,'Spray terciopelo verdepistacho 400ml dv8',NULL,'GOURMET SELECT',NULL),(318,'Tomate',NULL,'HUERTO KRAHMER',NULL),(319,'Tomate cherry',NULL,'HUERTO KRAHMER',NULL),(320,'Palta',NULL,'HUERTO KRAHMER',NULL),(321,'Limon',NULL,'HUERTO KRAHMER',NULL),(322,'Pepino ensalada',NULL,'HUERTO KRAHMER',NULL),(323,'Ciboulette',NULL,'HUERTO KRAHMER',NULL),(324,'Albahaca',NULL,'HUERTO KRAHMER',NULL),(325,'Pimiento morron',NULL,'HUERTO KRAHMER',NULL),(326,'Cebolla blanca',NULL,'HUERTO KRAHMER',NULL),(327,'Cebolla morada',NULL,'HUERTO KRAHMER',NULL),(328,'Naranja',NULL,'HUERTO KRAHMER',NULL),(329,'Platano',NULL,'HUERTO KRAHMER',NULL),(330,'Kiwi',NULL,'HUERTO KRAHMER',NULL),(331,'Mandarina',NULL,'HUERTO KRAHMER',NULL),(332,'Manzana',NULL,'HUERTO KRAHMER',NULL),(333,'Pera',NULL,'HUERTO KRAHMER',NULL),(334,'Uva blanca',NULL,'HUERTO KRAHMER',NULL),(335,'Uva verde',NULL,'HUERTO KRAHMER',NULL),(336,'Uva rosada',NULL,'HUERTO KRAHMER',NULL),(337,'Ciruela',NULL,'HUERTO KRAHMER',NULL),(338,'Durazno',NULL,'HUERTO KRAHMER',NULL),(339,'Cacao barry galleta con grasa de mantequilla deshidratada finamente desmenuzada',NULL,'BARRY CALLEBAUT',NULL),(340,'Callebaut chocolate amargo callets',NULL,'BARRY CALLEBAUT',NULL),(341,'Callebaut chocolate blanco callets',NULL,'BARRY CALLEBAUT',NULL),(342,'Callebaut chocolate de leche callets',NULL,'BARRY CALLEBAUT',NULL),(343,'Sicao chocolate blanco ezmelt',NULL,'BARRY CALLEBAUT',NULL),(344,'Sicao chocolate de leche ezmelt',NULL,'BARRY CALLEBAUT',NULL),(345,'Coho sliced ahumado Premium ivp congelado',NULL,'AGROSUPER',NULL),(346,'Gordo pulpa pierna 57 refrigerado',NULL,'AGROSUPER',NULL),(347,'Jamon campestre pierna 200g',NULL,'AGROSUPER',NULL),(348,'Pollo pechuga deshuesada madia refrigerado',NULL,'AGROSUPER',NULL),(349,'Champiñon royal',NULL,'SOC AGRICOLA COMERCIAL Y DE SERVICIOS ANDES SPA',NULL),(350,'Ciboulete 100g',NULL,'SOC AGRICOLA COMERCIAL Y DE SERVICIOS ANDES SPA',NULL),(351,'Cilantro 200g',NULL,'SOC AGRICOLA COMERCIAL Y DE SERVICIOS ANDES SPA',NULL),(352,'Espinaca 500g',NULL,'SOC AGRICOLA COMERCIAL Y DE SERVICIOS ANDES SPA',NULL),(353,'Flor deco',NULL,'SOC AGRICOLA COMERCIAL Y DE SERVICIOS ANDES SPA',NULL),(354,'Flor mix',NULL,'SOC AGRICOLA COMERCIAL Y DE SERVICIOS ANDES SPA',NULL),(355,'Flor ramo',NULL,'SOC AGRICOLA COMERCIAL Y DE SERVICIOS ANDES SPA',NULL),(356,'Frutilla',NULL,'SOC AGRICOLA COMERCIAL Y DE SERVICIOS ANDES SPA',NULL),(357,'Lechuga 500g',NULL,'SOC AGRICOLA COMERCIAL Y DE SERVICIOS ANDES SPA',NULL),(358,'Menta 200g',NULL,'SOC AGRICOLA COMERCIAL Y DE SERVICIOS ANDES SPA',NULL),(359,'Mix hojas M',NULL,'SOC AGRICOLA COMERCIAL Y DE SERVICIOS ANDES SPA',NULL),(360,'Perejil 500g',NULL,'SOC AGRICOLA COMERCIAL Y DE SERVICIOS ANDES SPA',NULL),(361,'Rucula 500g',NULL,'SOC AGRICOLA COMERCIAL Y DE SERVICIOS ANDES SPA',NULL),(362,'Tomate 500g',NULL,'SOC AGRICOLA COMERCIAL Y DE SERVICIOS ANDES SPA',NULL),(363,'Tomate cherry 500g',NULL,'SOC AGRICOLA COMERCIAL Y DE SERVICIOS ANDES SPA',NULL),(364,'Tomillo 100g',NULL,'SOC AGRICOLA COMERCIAL Y DE SERVICIOS ANDES SPA',NULL),(365,'Caja 180 huevos extra blanco 6 x 30',NULL,'DISTRIBUIDORA COLIUMO LTDA',NULL),(366,'Empaque y distribucion barril 30 lt',NULL,'EL REGRESO',NULL),(367,'Empaque y distribucion lata kombuchay ginger local',NULL,'EL REGRESO',NULL),(368,'Hazy IPA barril 30 lt',NULL,'EL REGRESO',NULL),(369,'Kolsch barril 30 lt',NULL,'EL REGRESO',NULL),(370,'Kombucha berry menta lata 354 cm3',NULL,'EL REGRESO',NULL),(371,'Kombucha maqui hop lata 354 cm3',NULL,'EL REGRESO',NULL),(372,'Kombucha maracuya Cardomo Lata 354 cm3',NULL,'EL REGRESO',NULL),(373,'Jamon pierna 4x500gr sj',NULL,'CONSORCIO IND DE ALIMENTOS S.A',NULL),(374,'Queso gauda laminado 1kg los nogales',NULL,'CONSORCIO IND DE ALIMENTOS S.A',NULL),(375,'Salame 500gr lp',NULL,'CONSORCIO IND DE ALIMENTOS S.A',NULL),(376,'Tocino horeca 4x500 r lp',NULL,'CONSORCIO IND DE ALIMENTOS S.A',NULL),(377,'Carne de Jaiba',NULL,'ARRECIFES AUSTRALES SPA',NULL),(378,'Piña trozo',NULL,'ARRECIFES AUSTRALES SPA',NULL),(379,'Pulpa Chirimoya',NULL,'ARRECIFES AUSTRALES SPA',NULL),(380,'Pulpa mango',NULL,'ARRECIFES AUSTRALES SPA',NULL),(381,'Pulpa maracuya',NULL,'ARRECIFES AUSTRALES SPA',NULL),(382,'Pulpa piña',NULL,'ARRECIFES AUSTRALES SPA',NULL),(383,'Salmon slice',NULL,'ARRECIFES AUSTRALES SPA',NULL),(384,'Copete',NULL,NULL,NULL),(385,'black label',NULL,NULL,NULL),(386,'pepinillos',NULL,NULL,NULL),(387,'leche azada',NULL,NULL,NULL),(388,'pisco sour',NULL,NULL,NULL),(392,'alto del carmen',NULL,NULL,NULL),(393,'mas copete',NULL,NULL,NULL),(394,'trutro entero',NULL,NULL,NULL),(395,'1lt',NULL,NULL,NULL),(396,'2lt',NULL,NULL,NULL),(397,'lays',NULL,NULL,NULL),(398,'chispop',NULL,NULL,NULL),(399,'dorito',NULL,NULL,NULL),(400,'ramita 200gr',NULL,NULL,NULL),(401,'traga traga 100gr',NULL,NULL,NULL),(402,'CAÑITO',NULL,NULL,'canito'),(403,'Jonny Walker Blue Label 750L',NULL,NULL,'jonnywalkerbluelabel750l'),(404,'tortilla pequeña',NULL,NULL,'tortillapequena'),(405,'tortilla median',NULL,NULL,'tortillamedian'),(406,'tortilla grande',NULL,NULL,'tortillagrande'),(407,'tortilla xxl',NULL,NULL,'tortillaxxl'),(408,'cheeetis 300g',NULL,NULL,'cheeetis300g');
/*!40000 ALTER TABLE `productos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `proveedor_productos`
--

DROP TABLE IF EXISTS `proveedor_productos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `proveedor_productos` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_proveedor` int NOT NULL,
  `id_producto` int NOT NULL,
  `precio_unitario` decimal(10,2) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_proveedor_producto` (`id_proveedor`,`id_producto`),
  KEY `id_producto` (`id_producto`),
  CONSTRAINT `proveedor_productos_ibfk_1` FOREIGN KEY (`id_proveedor`) REFERENCES `proveedores` (`id_proveedor`),
  CONSTRAINT `proveedor_productos_ibfk_2` FOREIGN KEY (`id_producto`) REFERENCES `productos` (`id_producto`)
) ENGINE=InnoDB AUTO_INCREMENT=322 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `proveedor_productos`
--

LOCK TABLES `proveedor_productos` WRITE;
/*!40000 ALTER TABLE `proveedor_productos` DISABLE KEYS */;
INSERT INTO `proveedor_productos` VALUES (22,7,165,NULL),(23,7,166,NULL),(24,7,167,NULL),(26,7,169,NULL),(27,7,170,NULL),(28,7,171,NULL),(29,7,172,NULL),(30,7,173,NULL),(31,7,174,NULL),(32,7,175,NULL),(33,7,176,NULL),(34,7,177,NULL),(35,7,178,NULL),(36,7,179,NULL),(37,7,180,NULL),(38,7,181,NULL),(39,6,119,NULL),(40,6,120,NULL),(41,6,121,NULL),(42,6,122,NULL),(43,6,123,NULL),(44,6,124,NULL),(45,6,125,NULL),(46,6,126,NULL),(47,6,127,NULL),(48,6,128,NULL),(49,6,129,NULL),(50,6,130,NULL),(51,6,131,NULL),(52,6,132,NULL),(53,6,133,NULL),(54,6,134,NULL),(55,6,135,NULL),(56,6,136,NULL),(57,6,137,NULL),(58,6,138,NULL),(59,6,139,NULL),(60,6,140,NULL),(61,6,141,NULL),(62,6,142,NULL),(63,6,143,NULL),(64,6,144,NULL),(65,8,182,NULL),(66,8,183,NULL),(67,8,184,NULL),(68,8,185,NULL),(69,8,186,NULL),(70,8,187,NULL),(71,8,188,NULL),(72,8,189,NULL),(73,8,190,NULL),(74,8,191,NULL),(75,8,192,NULL),(76,8,193,NULL),(77,8,194,NULL),(78,8,195,NULL),(79,8,196,NULL),(80,8,197,NULL),(81,8,198,NULL),(82,8,199,NULL),(83,8,200,NULL),(84,8,201,NULL),(85,8,202,NULL),(86,8,203,NULL),(87,8,204,NULL),(101,9,205,0.14),(102,9,206,0.36),(103,9,207,NULL),(104,9,208,NULL),(105,9,209,NULL),(106,9,210,NULL),(107,9,211,NULL),(108,9,212,NULL),(109,9,213,NULL),(110,9,214,NULL),(111,9,215,NULL),(112,9,216,NULL),(113,9,217,NULL),(114,9,218,NULL),(115,10,219,NULL),(116,10,220,NULL),(117,10,221,NULL),(118,10,222,NULL),(119,10,223,NULL),(120,10,224,NULL),(121,10,225,NULL),(122,10,226,NULL),(123,10,227,NULL),(124,10,228,NULL),(125,10,229,NULL),(126,10,230,NULL),(127,10,231,NULL),(128,11,232,NULL),(129,11,233,NULL),(130,11,234,NULL),(131,11,235,NULL),(132,11,236,NULL),(133,11,237,NULL),(134,11,238,NULL),(135,11,239,NULL),(136,11,240,NULL),(137,11,241,NULL),(138,11,242,NULL),(139,11,243,NULL),(140,11,244,NULL),(141,11,245,NULL),(142,11,246,NULL),(143,11,247,NULL),(144,11,248,NULL),(145,11,249,NULL),(146,11,250,NULL),(147,11,251,NULL),(148,11,252,NULL),(149,11,253,NULL),(150,12,254,NULL),(151,12,255,NULL),(152,12,256,NULL),(153,12,257,NULL),(154,12,258,NULL),(155,12,259,NULL),(156,12,260,NULL),(157,12,261,NULL),(158,12,262,NULL),(159,12,263,NULL),(160,12,264,NULL),(161,12,265,NULL),(162,12,266,NULL),(163,12,267,NULL),(164,12,268,NULL),(165,12,269,NULL),(166,12,270,NULL),(167,12,271,NULL),(168,12,272,NULL),(169,12,273,NULL),(170,13,274,NULL),(171,13,275,NULL),(172,13,276,NULL),(173,13,277,NULL),(174,13,278,NULL),(175,13,279,NULL),(176,14,280,NULL),(177,14,281,NULL),(178,14,282,NULL),(179,14,283,NULL),(181,15,284,NULL),(182,15,285,NULL),(183,15,286,NULL),(184,15,287,NULL),(185,15,288,NULL),(186,15,289,NULL),(187,15,290,NULL),(188,15,291,NULL),(189,15,292,NULL),(190,15,293,NULL),(191,15,294,NULL),(192,15,295,NULL),(193,15,296,NULL),(194,15,297,NULL),(195,15,298,NULL),(196,15,299,NULL),(197,16,300,NULL),(198,16,301,NULL),(199,16,302,NULL),(200,16,303,NULL),(201,16,304,NULL),(202,16,305,NULL),(203,16,306,NULL),(204,16,307,NULL),(205,16,308,NULL),(206,16,309,NULL),(207,16,310,NULL),(208,16,311,NULL),(209,16,312,NULL),(210,16,313,NULL),(211,16,314,NULL),(212,16,315,NULL),(213,16,316,NULL),(214,16,317,NULL),(215,17,318,NULL),(216,17,319,NULL),(217,17,320,NULL),(218,17,321,NULL),(219,17,322,NULL),(220,17,323,NULL),(221,17,324,NULL),(222,17,325,NULL),(223,17,326,NULL),(224,17,327,NULL),(225,17,328,NULL),(226,17,329,NULL),(227,17,330,NULL),(228,17,331,NULL),(229,17,332,NULL),(230,17,333,NULL),(231,17,334,NULL),(232,17,335,NULL),(233,17,336,NULL),(234,17,337,NULL),(235,17,338,NULL),(236,18,339,NULL),(237,18,340,NULL),(238,18,341,NULL),(239,18,342,NULL),(240,18,343,NULL),(241,18,344,NULL),(242,19,345,NULL),(243,19,346,30000.00),(244,19,347,NULL),(245,19,348,NULL),(246,20,349,NULL),(247,20,350,NULL),(248,20,351,NULL),(249,20,352,NULL),(250,20,353,NULL),(251,20,354,NULL),(252,20,355,NULL),(253,20,356,NULL),(254,20,357,NULL),(255,20,358,NULL),(256,20,359,NULL),(257,20,360,NULL),(258,20,361,NULL),(259,20,362,NULL),(260,20,363,NULL),(261,20,364,NULL),(262,21,365,NULL),(263,22,366,NULL),(264,22,367,NULL),(265,22,368,NULL),(266,22,369,NULL),(267,22,370,NULL),(268,22,371,NULL),(269,22,372,NULL),(270,23,373,NULL),(271,23,374,NULL),(272,23,375,NULL),(273,23,376,NULL),(274,24,377,NULL),(275,24,378,NULL),(276,24,379,NULL),(277,24,380,NULL),(278,24,381,NULL),(279,24,382,NULL),(280,24,383,NULL),(283,26,386,NULL),(284,26,387,NULL),(290,26,393,NULL),(293,19,394,NULL),(294,30,395,NULL),(295,30,396,NULL),(296,31,397,13324.00),(297,31,398,23443.00),(298,31,399,1222.00),(299,31,400,23231.00),(300,31,401,1211.00),(305,7,168,NULL),(309,19,403,38000.00),(310,34,404,4290.00),(311,34,405,4890.00),(312,34,406,5200.00),(313,34,407,5500.00),(321,31,408,23233.00);
/*!40000 ALTER TABLE `proveedor_productos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `proveedores`
--

DROP TABLE IF EXISTS `proveedores`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `proveedores` (
  `id_proveedor` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `contacto` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `vendedor` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `dia_pedido` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `credito` tinyint(1) DEFAULT '0',
  `categoria` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `observaciones` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id_proveedor`)
) ENGINE=InnoDB AUTO_INCREMENT=35 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `proveedores`
--

LOCK TABLES `proveedores` WRITE;
/*!40000 ALTER TABLE `proveedores` DISABLE KEYS */;
INSERT INTO `proveedores` VALUES (6,'HIPER LIMPIO','geraldine@hiperlimpio.com','Geraldine','Lunes',1,'Limpieza y Envases','Proveedor de productos de limpieza y envases kraft'),(7,'COLUN',NULL,'tjytjytjth',NULL,0,NULL,NULL),(8,'ORDENES',NULL,'Sin encargado asignado',NULL,0,'Abarrotes e Insumos',NULL),(9,'PASOB',NULL,'Sin encargado asignado',NULL,0,'Aseo e Higiene',NULL),(10,'VANNI',NULL,'Sin encargado asignado',NULL,0,'Descartables e Insumos',NULL),(11,'HOLZAPFEL',NULL,'Sin encargado asignado',NULL,0,'Abarrotes y Lácteos',NULL),(12,'BIDFOOD',NULL,'Sin encargado asignado',NULL,0,'Café, Chocolatería y Panadería',NULL),(13,'SOPROLE',NULL,'Sin encargado asignado',NULL,0,'Lácteos',NULL),(14,'NESTLE',NULL,'Sin encargado asignado',NULL,0,'Helados y Postres',NULL),(15,'COCA COLA',NULL,'juan',NULL,0,'Bebidas y Aguas',NULL),(16,'GOURMET SELECT',NULL,'Sin encargado asignado',NULL,0,'Gourmet / Insumos Pastelería',NULL),(17,'HUERTO KRAHMER',NULL,'Sin encargado asignado',NULL,0,'Frutas y Verduras',NULL),(18,'BARRY CALLEBAUT',NULL,'adadsa',NULL,0,'Chocolatería / Insumos',NULL),(19,'AGROSUPER',NULL,'Chelo',NULL,0,'Carnes y Aves',NULL),(20,'SOC AGRICOLA COMERCIAL Y DE SERVICIOS ANDES SPA',NULL,'Sin encargado asignado',NULL,0,'Frutas, Verduras y Hierbas',NULL),(21,'DISTRIBUIDORA COLIUMO LTDA',NULL,'Sin encargado asignado',NULL,0,'Huevos / Avícola',NULL),(22,'EL REGRESO',NULL,'Sin encargado asignado',NULL,0,'Bebidas / Kombucha / Cervezas',NULL),(23,'CONSORCIO IND DE ALIMENTOS S.A',NULL,'Sin encargado asignado',NULL,0,'Cecinas / Quesos / Fiambres',NULL),(24,'ARRECIFES AUSTRALES SPA',NULL,'IVAN',NULL,0,'Mariscos / Pulpas de fruta',NULL),(26,'test',NULL,'ivan parra',NULL,0,NULL,NULL),(30,'redbull',NULL,'alex',NULL,0,NULL,NULL),(31,'evercrisp',NULL,'eduardo',NULL,0,NULL,NULL),(32,'LA VERDADERA',NULL,'BRUNO',NULL,0,NULL,NULL),(34,'IDEAL',NULL,'eduardo',NULL,0,NULL,NULL);
/*!40000 ALTER TABLE `proveedores` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2025-09-11  2:26:00
