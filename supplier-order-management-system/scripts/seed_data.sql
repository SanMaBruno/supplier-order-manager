-- Insertar proveedores con sus encargados
INSERT INTO proveedores (nombre, contacto, vendedor, dia_pedido, credito, categoria, observaciones) VALUES
('HIPER LIMPIO', 'geraldine@hiperlimpio.com', 'Geraldine', 'Lunes', 1, 'Limpieza y Envases', 'Proveedor de productos de limpieza y envases kraft'),
('COLUN', 'nacha@colun.cl', 'Nacha', 'Martes', 1, 'Lácteos', 'Proveedor de productos lácteos y derivados'),
('ORDENES', 'eduardo@ordenes.cl', 'Eduardo', 'Miércoles', 1, 'Ingredientes', 'Proveedor de ingredientes para panadería y repostería');

-- Primero limpiar productos existentes
DELETE FROM productos;

-- Insertar productos de HIPER LIMPIO (ID proveedor: 1) 
INSERT INTO productos (nombre, unidad, categoria) VALUES
('Bidón de cloro', 'unidades', 'Limpieza'),
('Bolsas de papel grande y mediana', 'paquetes', 'Envases'),
('Bolsas de papel T100', 'paquetes', 'Envases'),
('Bombillas negras papel 200 unidades', 'cajas', 'Accesorios'),
('Caja kraft 1 roll', 'rollos', 'Envases'),
('Caja kraft 2 roll', 'rollos', 'Envases'),
('Caja kraft 3500 ml', 'unidades', 'Envases'),
('Cuchara madera', 'paquetes', 'Accesorios'),
('Envase kraft ensaladas', 'paquetes', 'Envases'),
('Envase kraft huevo', 'paquetes', 'Envases'),
('Envase kraft muesli', 'paquetes', 'Envases'),
('Lavaloza Bidón', 'unidades', 'Limpieza'),
('Limpia pisos bidón', 'unidades', 'Limpieza'),
('Limpia vidrios bidón', 'unidades', 'Limpieza'),
('Mangas desechables 100 unidades', 'cajas', 'Accesorios'),
('Masking tape x 10', 'paquetes', 'Accesorios'),
('Paños para piso', 'paquetes', 'Limpieza'),
('Porta vasos café', 'paquetes', 'Accesorios'),
('Porta vasos café para calor', 'paquetes', 'Accesorios'),
('Revolvedores', 'paquetes', 'Accesorios'),
('Sponex x 6', 'paquetes', 'Limpieza'),
('Tenedor madera', 'paquetes', 'Accesorios'),
('Vaso 12 y 8 oz doble capa con tapa', 'paquetes', 'Vasos'),
('Vaso de 500cc con tapa jugo', 'paquetes', 'Vasos'),
('Vaso de espresso', 'paquetes', 'Vasos'),
('Vaso jugo de naranja con tapa', 'paquetes', 'Vasos');

-- Insertar productos de COLUN (productos 27-43)
INSERT INTO productos (nombre, unidad, categoria) VALUES
('Colun 200 chocolate original', 'unidades', 'Bebidas'),
('Crema', 'litros', 'Lácteos'),
('Jugo premium naranja 330 ml', 'unidades', 'Bebidas'),
('Jugo premium piña 330 ml', 'unidades', 'Bebidas'),
('Leche descremada s/lactosa 1lt mid', 'litros', 'Lácteos'),
('Leche entera', 'litros', 'Lácteos'),
('Leche s/lactosa descremada 1lt', 'litros', 'Lácteos'),
('Leche s/lactosa entera 1lt', 'litros', 'Lácteos'),
('Leche s/lactosa semidescremada 1lt', 'litros', 'Lácteos'),
('Leche semidescremada s/lactosa 1lt mid', 'litros', 'Lácteos'),
('Mantequilla 250gr', 'unidades', 'Lácteos'),
('Queso azul los alpes 100 gr', 'unidades', 'Quesos'),
('Queso iws cheddar 160 gr', 'unidades', 'Quesos'),
('Queso ranco laminado 5kg', 'unidades', 'Quesos'),
('Queso reggto rall 40', 'unidades', 'Quesos'),
('Yoghurt fusion 140 cer chocolate', 'unidades', 'Lácteos'),
('Yoghurt fusion 140 hoj maiz', 'unidades', 'Lácteos');

-- Insertar productos de ORDENES (productos 44-66)
INSERT INTO productos (nombre, unidad, categoria) VALUES
('Aceite 5000 ml oliva delicato', 'bidones', 'Aceites'),
('Aceite 900 ml smartprice vegetal', 'botellas', 'Aceites'),
('Azucar 5 kg lansa', 'sacos', 'Azúcares'),
('Azucar caña 1 kg kiñewen', 'kg', 'Azúcares'),
('Azucar flor 1 kg lansa', 'kg', 'Azúcares'),
('Azucar flor 1 kg jardin innova', 'kg', 'Azúcares'),
('Chocolate amargo español 1 kg', 'kg', 'Chocolates'),
('Chocolate Blanco callebaut 28% 1 kg', 'kg', 'Chocolates'),
('Crema 1 lt colun para batir', 'litros', 'Lácteos'),
('Harina 25 kg + 3 kg collico todo uso genero', 'sacos', 'Harinas'),
('Harina 25 kg 2031 plus fortaleza san cristobal', 'sacos', 'Harinas'),
('Harina 25 kg collico todo uso genero', 'sacos', 'Harinas'),
('Leche condensada nestle 397 gr', 'latas', 'Lácteos'),
('Maicena 5 kg', 'kg', 'Harinas'),
('Mani salado tostado 1 kg', 'kg', 'Frutos Secos'),
('Mani tostado sin sal 1 kg', 'kg', 'Frutos Secos'),
('Nueces 1 kg mariposa blanca', 'kg', 'Frutos Secos'),
('Pepa zapallo 1 kg', 'kg', 'Frutos Secos'),
('Pimienta entera 250 gr', 'gr', 'Especias'),
('Polvo hornear 1 kg collico fleischmann', 'kg', 'Aditivos'),
('Polvo hornear 1 kg puratos', 'kg', 'Aditivos'),
('Sal mesa 1 kg fina sirena', 'kg', 'Especias'),
('Sal mesa 1 kg fina traverso', 'kg', 'Especias');

-- Ahora necesitamos una tabla para asociar productos con proveedores específicos
-- Crear tabla de asociación proveedor-producto
CREATE TABLE IF NOT EXISTS proveedor_productos (
    id INT PRIMARY KEY AUTO_INCREMENT,
    id_proveedor INT NOT NULL,
    id_producto INT NOT NULL,
    FOREIGN KEY (id_proveedor) REFERENCES proveedores(id_proveedor),
    FOREIGN KEY (id_producto) REFERENCES productos(id_producto),
    UNIQUE KEY unique_proveedor_producto (id_proveedor, id_producto)
);

-- Asociar productos de HIPER LIMPIO (productos 1-26)
INSERT INTO proveedor_productos (id_proveedor, id_producto) 
SELECT 1, id_producto FROM productos WHERE id_producto BETWEEN 1 AND 26;

-- Asociar productos de COLUN (productos 27-43)
INSERT INTO proveedor_productos (id_proveedor, id_producto) 
SELECT 2, id_producto FROM productos WHERE id_producto BETWEEN 27 AND 43;

-- Asociar productos de ORDENES (productos 44-66)
INSERT INTO proveedor_productos (id_proveedor, id_producto) 
SELECT 3, id_producto FROM productos WHERE id_producto BETWEEN 44 AND 66;
