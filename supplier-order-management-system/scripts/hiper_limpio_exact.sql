-- Limpiar datos existentes y crear HIPER LIMPIO con productos exactos
DELETE FROM proveedor_productos;
DELETE FROM productos;
DELETE FROM proveedores;

-- Insertar HIPER LIMPIO
INSERT INTO proveedores (nombre, contacto, vendedor, dia_pedido, credito, categoria, observaciones) VALUES
('HIPER LIMPIO', 'geraldine@hiperlimpio.com', 'Geraldine', 'Lunes', 1, 'Limpieza y Envases', 'Proveedor de productos de limpieza y envases kraft');

-- Insertar productos exactos de HIPER LIMPIO
INSERT INTO productos (nombre, unidad, categoria) VALUES
('Bidon de cloro', 'unidades', 'Limpieza'),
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
('Lavaloza Bidon', 'unidades', 'Limpieza'),
('Limpia pisos bidon', 'unidades', 'Limpieza'),
('Limpia vidrios bidon', 'unidades', 'Limpieza'),
('Mangas desechables 100 unidades', 'cajas', 'Accesorios'),
('Masking tape x 10', 'paquetes', 'Accesorios'),
('Paños para piso', 'paquetes', 'Limpieza'),
('Porta vasos café', 'paquetes', 'Accesorios'),
('Porta vasos café para calor', 'paquetes', 'Accesorios'),
('Revolvedores', 'paquetes', 'Accesorios'),
('Sponex x 6', 'paquetes', 'Limpieza'),
('Tenedor madera', 'paquetes', 'Accesorios'),
('Vaso 12 y 8 oz doble capa con tapa', 'paquetes', 'Envases'),
('Vaso de 500cc con tapa jugo', 'paquetes', 'Envases'),
('Vaso de espresso', 'paquetes', 'Envases'),
('Vaso jugo de naranja con tapa', 'paquetes', 'Envases');

-- Asociar todos los productos con HIPER LIMPIO (id_proveedor = 1)
INSERT INTO proveedor_productos (id_proveedor, id_producto) 
SELECT 1, id_producto FROM productos;
