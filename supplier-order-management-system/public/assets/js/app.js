const API_BASE = '';
const $ = (sel) => document.querySelector(sel);

// Datos organizados por proveedor desde la base de datos
let proveedoresPedidos = {};
let proveedorActual = '';

// Función para recargar datos manualmente
async function recargarDatos() {
  console.log('Recargando datos manualmente...');
  await cargarProveedoresDesdeDB();
  loadPedidosCompletos();
  alert('Datos recargados');
}

// Cargar datos desde la API
async function cargarProveedoresDesdeDB() {
  try {
    console.log('Cargando proveedores desde la API...');
    const data = await api('/proveedores-con-productos');
    console.log('Datos recibidos:', data);
    proveedoresPedidos = {};
    
    data.forEach(proveedor => {
      console.log('Procesando proveedor:', proveedor);
      proveedoresPedidos[proveedor.nombre] = {
        id: proveedor.id,
        encargado: proveedor.encargado,
        productos: proveedor.productos
      };
    });
    
    console.log('Proveedores procesados:', proveedoresPedidos);
    
    // Establecer el primer proveedor como actual
    const nombres = Object.keys(proveedoresPedidos);
    if (nombres.length > 0) {
      proveedorActual = nombres[0];
      console.log('Proveedor actual establecido:', proveedorActual);
      actualizarSelectorProveedores();
      cambiarProveedor();
    } else {
      console.log('No se encontraron proveedores');
    }
  } catch (e) {
    console.error('Error cargando proveedores:', e);
    // Fallback a datos estáticos si falla la API
    proveedoresPedidos = {
      'HIPER LIMPIO': { encargado: 'Geraldine', productos: [] },
      'COLUN': { encargado: 'Nacha', productos: [] },
      'ORDENES': { encargado: 'Eduardo', productos: [] }
    };
    proveedorActual = 'HIPER LIMPIO';
    console.log('Usando datos de fallback');
  }
}

function actualizarSelectorProveedores() {
  const selector = $('#proveedor-selector');
  selector.innerHTML = '';
  
  Object.keys(proveedoresPedidos).forEach(nombre => {
    const encargado = proveedoresPedidos[nombre].encargado;
    const option = document.createElement('option');
    option.value = nombre;
    option.textContent = `${nombre} (${encargado})`;
    selector.appendChild(option);
  });
  
  selector.value = proveedorActual;
}
let pedidosCompletos = [];

// Navegación entre secciones
function showSection(section) {
  // Ocultar todas las secciones
  $('#seccion-proveedores').style.display = 'none';
  $('#seccion-pedidos').style.display = 'none';
  $('#seccion-pedidos-original').style.display = 'none';
  $('#separator-hr').style.display = 'none';
  
  // Remover clase active de todos los nav-links
  document.querySelectorAll('.nav-link').forEach(link => link.classList.remove('active'));
  
  if (section === 'proveedores') {
    $('#seccion-proveedores').style.display = 'block';
    $('#page-title').textContent = '📦 Proveedores';
    document.querySelector('.nav-link[onclick="showSection(\'proveedores\')"]').classList.add('active');
    loadProviders();
  } else if (section === 'pedidos') {
    $('#seccion-pedidos').style.display = 'block';
    $('#page-title').textContent = '📦 Pedidos';
    document.querySelector('.nav-link[onclick="showSection(\'pedidos\')"]').classList.add('active');
    loadPedidosCompletos();
  }
}

// Gestión de formularios de pedidos
function cambiarProveedor() {
  proveedorActual = $('#proveedor-selector').value;
  $('#proveedor-actual').textContent = proveedorActual;
  $('#encargado-actual').textContent = proveedoresPedidos[proveedorActual].encargado;
  $('#titulo-tabla').textContent = proveedorActual;
  loadPedidosCompletos();
}

function agregarProductoRapido() {
  $('#producto-form-container').style.display = 'block';
  $('#prod-nombre').focus();
}

function hideProductoForm() {
  $('#producto-form-container').style.display = 'none';
  resetProductoForm();
}

function resetProductoForm() {
  $('#prod-nombre').value = '';
  $('#prod-cantidad').value = '';
}

function submitProducto() {
  const nombre = $('#prod-nombre').value.trim();
  const cantidad = parseFloat($('#prod-cantidad').value) || 0;
  
  if (!nombre || cantidad < 0) {
    alert('El nombre del producto y cantidad son requeridos');
    return;
  }
  
  const nuevoId = Math.max(...Object.values(proveedoresPedidos).flatMap(p => p.productos.map(pr => pr.id))) + 1;
  
  const nuevoProducto = {
    id: nuevoId,
    nombre: nombre,
    cantidad: cantidad
  };
  
  proveedoresPedidos[proveedorActual].productos.push(nuevoProducto);
  hideProductoForm();
  loadPedidosCompletos();
  alert('Producto agregado exitosamente');
}

function loadPedidosCompletos() {
  console.log('loadPedidosCompletos llamada para proveedor:', proveedorActual);
  const tbody = $('#pedidos-completos-tbody');
  const proveedor = proveedoresPedidos[proveedorActual];
  
  console.log('Datos del proveedor:', proveedor);
  
  if (!proveedor || proveedor.productos.length === 0) {
    tbody.innerHTML = '<tr><td colspan="4" class="text-center text-muted">No hay productos para este proveedor</td></tr>';
    console.log('No hay productos para mostrar');
    return;
  }
  
  console.log('Productos encontrados:', proveedor.productos.length);
  
  let rows = '';
  
  proveedor.productos.forEach((producto, index) => {
    // Solo mostrar el encargado en la primera fila
    const encargadoCell = index === 0 
      ? `<td rowspan="${proveedor.productos.length}" class="align-middle text-center" style="background-color: #1f2937;">
           <div>
             <strong class="encargado-nombre">${proveedor.encargado}</strong>
             <br>
             <button class="btn btn-sm btn-outline-light mt-1" onclick="editarEncargado()" title="Editar encargado">✏️</button>
           </div>
         </td>`
      : '';
    
    rows += `
      <tr>
        ${encargadoCell}
        <td>
          <span class="producto-nombre" onclick="editarNombreProducto(${producto.id}, this)">${producto.nombre}</span>
        </td>
        <td class="text-center">
          <input type="number" 
                 class="form-control form-control-sm text-center" 
                 value="${producto.cantidad}" 
                 min="0" 
                 step="0.1"
                 onchange="actualizarCantidad(${producto.id}, this.value)"
                 style="width: 80px; margin: 0 auto;">
        </td>
        <td class="text-center">
          <button class="btn btn-sm btn-outline-danger" onclick="eliminarProducto(${producto.id})" title="Eliminar producto">
            🗑️
          </button>
        </td>
      </tr>
    `;
  });
  
  tbody.innerHTML = rows;
  console.log('Tabla actualizada con', proveedor.productos.length, 'productos');
}

function actualizarCantidad(productoId, nuevaCantidad) {
  const cantidad = parseFloat(nuevaCantidad) || 0;
  const producto = proveedoresPedidos[proveedorActual].productos.find(p => p.id === productoId);
  if (producto) {
    producto.cantidad = cantidad;
  }
}

function editarCantidades() {
  alert('Puedes editar las cantidades directamente en la tabla haciendo clic en los campos de cantidad');
}

function modificarTodo() {
  const nuevaCantidad = prompt('Ingresa la cantidad para todos los productos:');
  if (nuevaCantidad !== null) {
    const cantidad = parseFloat(nuevaCantidad) || 0;
    proveedoresPedidos[proveedorActual].productos.forEach(producto => {
      producto.cantidad = cantidad;
    });
    loadPedidosCompletos();
    alert(`Todas las cantidades actualizadas a ${cantidad}`);
  }
}

function eliminarTodo() {
  if (confirm(`¿Estás seguro de eliminar todos los productos de ${proveedorActual}?`)) {
    proveedoresPedidos[proveedorActual].productos = [];
    loadPedidosCompletos();
    alert('Todos los productos eliminados');
  }
}

function eliminarProducto(id) {
  if (confirm('¿Eliminar este producto?')) {
    const productos = proveedoresPedidos[proveedorActual].productos;
    const index = productos.findIndex(p => p.id === id);
    if (index !== -1) {
      productos.splice(index, 1);
      loadPedidosCompletos();
    }
  }
}

function editarEncargado() {
  const encargadoActual = proveedoresPedidos[proveedorActual].encargado;
  const nuevoEncargado = prompt('Editar encargado:', encargadoActual);
  
  if (nuevoEncargado !== null && nuevoEncargado.trim() !== '') {
    proveedoresPedidos[proveedorActual].encargado = nuevoEncargado.trim();
    
    // Actualizar el selector de proveedores
    actualizarSelectorProveedores();
    $('#proveedor-selector').value = proveedorActual;
    
    // Recargar la tabla
    loadPedidosCompletos();
    alert('Encargado actualizado exitosamente');
  }
}

function editarNombreProducto(productoId, elemento) {
  const producto = proveedoresPedidos[proveedorActual].productos.find(p => p.id === productoId);
  if (!producto) return;
  
  const nombreActual = producto.nombre;
  const nuevoNombre = prompt('Editar nombre del producto:', nombreActual);
  
  if (nuevoNombre !== null && nuevoNombre.trim() !== '') {
    producto.nombre = nuevoNombre.trim();
    elemento.textContent = nuevoNombre.trim();
    alert('Nombre del producto actualizado');
  }
}

// Función para agregar un nuevo producto
function agregarNuevoProducto() {
  const nombre = prompt('Nombre del nuevo producto:');
  if (!nombre || nombre.trim() === '') return;
  
  const cantidad = prompt('Cantidad inicial (opcional):', '0');
  const cantidadNum = parseFloat(cantidad) || 0;
  
  // Generar un nuevo ID único
  const nuevoId = Math.max(0, ...Object.values(proveedoresPedidos).flatMap(p => p.productos.map(pr => pr.id))) + 1;
  
  const nuevoProducto = {
    id: nuevoId,
    nombre: nombre.trim(),
    cantidad: cantidadNum,
    unidad: 'unidades'
  };
  
  proveedoresPedidos[proveedorActual].productos.push(nuevoProducto);
  loadPedidosCompletos();
  alert('Producto agregado exitosamente');
}

function showModificarModal() {
  const modal = new bootstrap.Modal($('#modificarModal'));
  modal.show();
}

function showEliminarModal() {
  const modal = new bootstrap.Modal($('#eliminarModal'));
  modal.show();
}

function guardarModificacion() {
  const encargado = $('#mod-encargado').value.trim();
  const producto = $('#mod-producto').value.trim();
  const cantidad = $('#mod-cantidad').value.trim();
  
  // Aquí puedes implementar la lógica de modificación masiva
  alert('Funcionalidad de modificación masiva en desarrollo');
  bootstrap.Modal.getInstance($('#modificarModal')).hide();
}

function confirmarEliminacion() {
  const elimEncargados = $('#eliminar-encargados').checked;
  const elimProductos = $('#eliminar-productos').checked;
  const elimCantidades = $('#eliminar-cantidades').checked;
  
  if (!elimEncargados && !elimProductos && !elimCantidades) {
    alert('Selecciona al menos una opción para eliminar');
    return;
  }
  
  if (confirm('¿Estás seguro de eliminar los elementos seleccionados?')) {
    if (elimEncargados) {
      encargados = [];
    }
    if (elimProductos) {
      productos = [];
    }
    if (elimCantidades) {
      // Resetear cantidades a 0
      productos.forEach(p => p.cantidad = 0);
    }
    
    loadPedidosCompletos();
    bootstrap.Modal.getInstance($('#eliminarModal')).hide();
    alert('Elementos eliminados exitosamente');
  }
}

// Exponer funciones globalmente
window.showSection = showSection;
window.cargarProveedoresDesdeDB = cargarProveedoresDesdeDB;
window.cambiarProveedor = cambiarProveedor;
window.agregarProductoRapido = agregarProductoRapido;
window.hideProductoForm = hideProductoForm;
window.submitProducto = submitProducto;
window.loadPedidosCompletos = loadPedidosCompletos;
window.actualizarCantidad = actualizarCantidad;
window.editarCantidades = editarCantidades;
window.modificarTodo = modificarTodo;
window.eliminarTodo = eliminarTodo;
window.eliminarProducto = eliminarProducto;
window.editarEncargado = editarEncargado;
window.editarNombreProducto = editarNombreProducto;
window.agregarNuevoProducto = agregarNuevoProducto;
window.recargarDatos = recargarDatos;

// Helpers
async function api(path, options = {}) {
  const res = await fetch(`${API_BASE}${path}`, {
    headers: { 'Content-Type': 'application/json' },
    ...options,
  });
  if (!res.ok) {
    let msg = `HTTP ${res.status}`;
    try { const j = await res.json(); if (j.error) msg += ` - ${j.error}`; } catch {}
    throw new Error(msg);
  }
  try { return await res.json(); } catch { return null; }
}

// Providers UI
function resetProviderForm() {
  $('#prov-id').value = '';
  $('#prov-nombre').value = '';
  $('#prov-contacto').value = '';
  $('#prov-vendedor').value = '';
  $('#prov-dia').value = '';
  $('#prov-credito').checked = false;
  $('#prov-categoria').value = '';
  $('#prov-observaciones').value = '';
}

function fillProviderForm(p) {
  $('#prov-id').value = p.id_proveedor ?? '';
  $('#prov-nombre').value = p.nombre ?? '';
  $('#prov-contacto').value = p.contacto ?? '';
  $('#prov-vendedor').value = p.vendedor ?? '';
  $('#prov-dia').value = p.dia_pedido ?? '';
  $('#prov-credito').checked = !!p.credito;
  $('#prov-categoria').value = p.categoria ?? '';
  $('#prov-observaciones').value = p.observaciones ?? '';
}

async function loadProviders() {
  const tbody = $('#providers-tbody');
  tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted">Cargando...</td></tr>';
  try {
    const data = await api('/providers');
    if (!Array.isArray(data) || data.length === 0) {
      tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted">Sin datos</td></tr>';
      return;
    }
    tbody.innerHTML = data.map(p => `
      <tr>
        <td>${p.id_proveedor ?? ''}</td>
        <td>${p.nombre ?? ''}</td>
        <td>${p.contacto ?? ''}</td>
        <td>${p.vendedor ?? ''}</td>
        <td>${p.credito ? 'Sí' : 'No'}</td>
        <td>
          <button class="btn btn-sm btn-outline-primary me-1" onclick='onEditProvider(${JSON.stringify(p).replace(/'/g, "&apos;")})'>Editar</button>
          <button class="btn btn-sm btn-outline-danger" onclick="deleteProvider(${p.id_proveedor})">Eliminar</button>
        </td>
      </tr>
    `).join('');
  } catch (e) {
    tbody.innerHTML = `<tr><td colspan="6" class="text-danger">${e.message}</td></tr>`;
  }
}

function onEditProvider(p) { fillProviderForm(p); }

async function submitProvider() {
  const id = $('#prov-id').value.trim();
  const payload = {
    nombre: $('#prov-nombre').value.trim(),
    contacto: $('#prov-contacto').value.trim() || null,
    vendedor: $('#prov-vendedor').value.trim() || null,
    dia_pedido: $('#prov-dia').value.trim() || null,
    credito: $('#prov-credito').checked ? 1 : 0,
    categoria: $('#prov-categoria').value.trim() || null,
    observaciones: $('#prov-observaciones').value.trim() || null,
  };
  if (!payload.nombre) { alert('Nombre es requerido'); return; }

  try {
    if (id) {
      await api(`/providers?id=${encodeURIComponent(id)}`, { method: 'PUT', body: JSON.stringify(payload) });
    } else {
      await api('/providers', { method: 'POST', body: JSON.stringify(payload) });
    }
    resetProviderForm();
    await loadProviders();
  } catch (e) {
    alert(e.message);
  }
}

async function deleteProvider(id) {
  if (!confirm('¿Eliminar proveedor?')) return;
  try {
    await api(`/providers?id=${encodeURIComponent(id)}`, { method: 'DELETE' });
    await loadProviders();
  } catch (e) { alert(e.message); }
}

// Expose to window
window.loadProviders = loadProviders;
window.submitProvider = submitProvider;
window.resetProviderForm = resetProviderForm;
window.onEditProvider = onEditProvider;
window.deleteProvider = deleteProvider;

// Orders
function resetOrderForm(){
  $('#ord-id').value = '';
  $('#ord-fecha').value = '';
  $('#ord-id-proveedor').value = '';
  $('#ord-estado').value = 'pendiente';
  $('#ord-observaciones').value = '';
}

function fillOrderForm(o){
  $('#ord-id').value = o.id_pedido ?? '';
  $('#ord-fecha').value = o.fecha ?? '';
  $('#ord-id-proveedor').value = o.id_proveedor ?? '';
  $('#ord-estado').value = o.estado ?? 'pendiente';
  $('#ord-observaciones').value = o.observaciones ?? '';
}

async function loadOrders(){
  const tbody = $('#orders-tbody');
  tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted">Cargando...</td></tr>';
  try{
    const pid = ($('#orders-filter-provider').value||'').trim();
    const data = await api(pid ? `/orders?provider_id=${encodeURIComponent(pid)}` : '/orders');
    if(!Array.isArray(data) || data.length === 0){
      tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted">Sin datos</td></tr>';
      return;
    }
    tbody.innerHTML = data.map(o => `
      <tr>
        <td>${o.id_pedido ?? ''}</td>
        <td>${o.id_proveedor ?? ''}</td>
        <td>${o.fecha ?? ''}</td>
        <td>${o.estado ?? ''}</td>
        <td>
          <button class="btn btn-sm btn-outline-primary me-1" onclick='onEditOrder(${JSON.stringify(o).replace(/'/g, "&apos;")})'>Editar</button>
          <button class="btn btn-sm btn-outline-danger" onclick="deleteOrder(${o.id_pedido})">Eliminar</button>
        </td>
      </tr>
    `).join('');
  }catch(e){
    tbody.innerHTML = `<tr><td colspan="5" class="text-danger">${e.message}</td></tr>`;
  }
}

function onEditOrder(o){ fillOrderForm(o); }

async function submitOrder(){
  const id = ($('#ord-id').value||'').trim();
  const payload = {
    fecha: ($('#ord-fecha').value||'').trim(),
    id_proveedor: parseInt($('#ord-id-proveedor').value||'0', 10),
    estado: ($('#ord-estado').value||'pendiente').trim(),
    observaciones: ($('#ord-observaciones').value||'').trim() || null
  };
  if(!payload.fecha || !payload.id_proveedor){ alert('Fecha e ID Proveedor son requeridos'); return; }

  try{
    if(id){
      await api(`/orders?id=${encodeURIComponent(id)}`, { method: 'PUT', body: JSON.stringify(payload) });
    }else{
      await api('/orders', { method: 'POST', body: JSON.stringify(payload) });
    }
    resetOrderForm();
    await loadOrders();
  }catch(e){ alert(e.message); }
}

async function deleteOrder(id){
  if(!confirm('¿Eliminar pedido?')) return;
  try{
    await api(`/orders?id=${encodeURIComponent(id)}`, { method: 'DELETE' });
    await loadOrders();
  }catch(e){ alert(e.message); }
}

window.loadOrders = loadOrders;
window.submitOrder = submitOrder;
window.resetOrderForm = resetOrderForm;
window.onEditOrder = onEditOrder;
window.deleteOrder = deleteOrder;

// Initial - cargar datos desde la BD y mostrar proveedores
cargarProveedoresDesdeDB().then(() => {
  showSection('proveedores');
});
