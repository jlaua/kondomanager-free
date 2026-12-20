<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
// Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.

return [

    'success_create_fornitore'           => "El nuevo proveedor se ha creado correctamente.",
    'error_create_fornitore'             => "Se ha producido un error al crear el nuevo proveedor.",
    'success_update_fornitore'           => "El proveedor se ha actualizado correctamente.",
    'error_update_fornitore'             => "Se ha producido un error al actualizar el proveedor.",
    'success_delete_fornitore'           => "El proveedor se ha eliminado correctamente.",     
    'error_delete_fornitore'             => "Se ha producido un error al eliminar el proveedor.",
    'success_attach_anagrafica'          => "La ficha se ha asociado correctamente al proveedor.",
    'error_attach_anagrafica'            => "Se ha producido un error al asociar la ficha al proveedor.",
    'success_detach_anagrafica'          => "La ficha se ha desvinculado correctamente del proveedor.",
    'error_detach_anagrafica'            => "Se ha producido un error al desvincular la ficha del proveedor.",
    'error_delete_has_invoices'          => "No se puede eliminar: el proveedor tiene facturas registradas en el sistema. Para no comprometer la contabilidad, recomendamos cambiar el \"Estado\" a \"Inactivo\".",

    // La página de las deudas anteriores de un proveedor.
    'situazione_debitoria' => [
        'debito_estinto' => "{1} Esta deuda no se puede eliminar: la usa la factura anterior :fatture, registrada para saldarla. Mientras exista la factura, la deuda se queda.|[2,*] Esta deuda no se puede eliminar: la usan las facturas anteriores :fatture, registradas para saldarla. Mientras existan las facturas, la deuda se queda.",
    ],

    // Las páginas y las acciones de los proveedores del panel, para quien no tiene el permiso (FornitorePolicy, con los permisos de las fichas).
    'permessi' => [
        'view' => "No tienes permisos suficientes para ver los proveedores registrados.",
        'create' => "No tienes permisos suficientes para crear proveedores.",
        'update' => "No tienes permisos suficientes para modificar los proveedores registrados.",
        'delete' => "No tienes permisos suficientes para eliminar los proveedores registrados.",
    ],

    /* ------------------------------------------------------------------
     | Headings, Titles and Descriptions
     | ------------------------------------------------------------------ */
    'header' => [
        'list_fornitori_head'           => "Lista de proveedores",
        'list_fornitori_title'          => "Lista de proveedores",
        'list_fornitori_description'    => "Gestiona las fichas de proveedores y profesionales vinculados a tus edificios.",
        'new_fornitore_head'            => "Crear proveedor",
        'new_fornitore_title'           => "Crear proveedor",
        'new_fornitore_description'     => "Introduce los datos para registrar una nueva empresa o profesional.",
        'edit_fornitore_head'           => "Editar proveedor",
        'edit_fornitore_title'          => "Editar proveedor",
        'edit_fornitore_description'    => "Actualiza los datos generales y fiscales del proveedor para mantener la contabilidad alineada.",
    ],

    /* ------------------------------------------------------------------
     | Table
     | ------------------------------------------------------------------ */
    'table' => [
        'category'                => 'Categoría',
        'name'           => 'Razón social',
        'address'        => 'Dirección',
        'contacts'       => 'Contactos',
        'type'           => 'Tipo',
        'actions'        => 'Acciones',
        'click_to_view'  => 'Haz clic para ver',
        'filter_by_name' => 'Buscar proveedor...',
        'residents'      => 'Referentes',
        'representatives_title' => 'Representantes del proveedor',
        'representatives_desc'  => 'Las personas que responden por esta empresa. Abre una ficha para sus datos de contacto.',
        'residents_desc' => 'Lista de contactos y referentes asociados a este proveedor.',
    ],

    /* ------------------------------------------------------------------
     | Labels and Placeholders
     | ------------------------------------------------------------------ */
    'label' => [
        'tax_code' => 'Código fiscal',
        'vat_number' => 'Número de IVA / NIF',
    ],

    'placeholder' => [
        'no_address' => 'Dirección no disponible',
    ],

    /* ------------------------------------------------------------------
     | Actions
     | ------------------------------------------------------------------ */
    'actions' => [
        'new_fornitore'   => 'Nuevo proveedor',
        'edit_fornitore'  => 'Editar',
        'delete_fornitore'=> 'Eliminar',
        'save_fornitore'  => 'Guardar proveedor',
        'list'            => 'Lista', 
    ],

    /* ------------------------------------------------------------------
     | Guides (PageHeaderGuide)
     | ------------------------------------------------------------------ */
    'guides' => [
        'portfolio_title'             => 'Directorio de proveedores',
        'portfolio_desc'              => 'Accede rápidamente a los datos fiscales y de contacto de todas las empresas y profesionales registrados.',
        'compliance_title'            => 'Cumplimiento fiscal',
        'compliance_desc'             => 'Verifica los números de IVA y códigos fiscales para una correcta facturación electrónica.',
        'management_title'            => 'Gestión rápida',
        'management_desc'             => 'Añade nuevos proveedores o actualiza los datos de contacto para mejorar la comunicación operativa.',
        'new_fornitore_guide_title'   => 'Ingreso de datos', 
        'new_fornitore_guide_desc'    => 'Asegúrate de introducir correctamente el número de IVA para habilitar el envío de retenciones fiscales.', 
        'edit_status_title'           => 'Estado del ciclo de vida',
        'edit_status_desc'            => 'Usa el estado "Inactivo" o "Suspendido" en lugar de eliminar la empresa, para mantener intactos los registros contables anteriores.',
        'edit_treasury_title'         => 'Datos bancarios',
        'edit_treasury_desc'          => 'Mantén actualizado el IBAN principal para garantizar la precisión de los flujos de caja y transferencias.',
        'edit_compliance_title'       => 'Retenciones e impuestos',
        'edit_compliance_desc'        => 'Actualiza las tasas impositivas para permitir que el sistema calcule automáticamente los pagos netos.',
    ],
    

    /* ------------------------------------------------------------------
     | Categorías de proveedor (1.11.0-beta.9)
     | ------------------------------------------------------------------ */
    'categorie' => [
        // La página y las acciones de las categorías, para quien no tiene el permiso (CategoriaFornitorePolicy).
        'permessi' => [
            'view' => "No tienes permisos suficientes para ver las categorías de proveedores.",
            'create' => "No tienes permisos suficientes para crear las categorías de proveedores.",
            'update' => "No tienes permisos suficientes para renombrar o eliminar las categorías de proveedores.",
        ],
        'success_create'      => "La categoría se ha creado correctamente.",
        'error_create'        => "Se ha producido un error al crear la categoría.",
        'success_update'      => "La categoría se ha actualizado correctamente.",
        'error_update'        => "Se ha producido un error al actualizar la categoría.",
        'success_delete'      => "La categoría se ha eliminado correctamente.",
        'error_delete'        => "Se ha producido un error al eliminar la categoría.",
        'in_uso'              => "{1} La categoría «:nome» no se ha eliminado: hay un proveedor que la usa. Cambia su categoría e inténtalo de nuevo.|[2,*] La categoría «:nome» no se ha eliminado: hay :quanti proveedores que la usan. Cambia su categoría e inténtalo de nuevo.",

        'head'                => "Categorías de proveedor",
        'title'               => "Categorías de los proveedores",
        'description'         => "Crea, renombra y elimina las categorías con las que clasificas empresas y profesionales.",
        'back'                => "Volver a proveedores",

        'new'                 => "Nueva categoría",
        'new_title'           => "Crear nueva categoría",
        'new_description'     => "Añade una categoría para clasificar empresas y profesionales.",
        'edit_title'          => "Modificar categoría: :categoria",
        'edit_description'    => "Aquí puedes cambiar el nombre y la descripción de la categoría.",

        'name'                => "Nombre",
        'name_placeholder'    => "Por ejemplo: cristalero",
        'description_label'   => "Descripción",
        'description_hint'    => "Opcional: solo sirve para recordar qué va aquí dentro.",
        'description_placeholder' => "Qué tipo de proveedores reúne esta categoría",
        'used_by'             => "Proveedores",
        'suppliers_title'     => "Proveedores de esta categoría",
        'suppliers_desc'      => "Quién está clasificado como «:categoria». Abre una ficha para cambiarle la categoría.",

        'actions'             => "Acciones",
        'edit'                => "Modificar",
        'delete'              => "Eliminar",
        'blocked_title'       => "Esta categoría no se puede eliminar",
        'blocked_intro'       => "{1} Hay un proveedor clasificado como «:categoria». Mientras sea así, eliminarla lo dejaría sin categoría.|[2,*] Hay :count proveedores clasificados como «:categoria». Mientras sea así, eliminarla los dejaría sin categoría.",
        'blocked_how'         => "Abre una ficha para cambiarle la categoría: cuando ya no la use nadie, la eliminación funciona.",
        'blocked_close'       => "Entendido",
        'delete_title'        => "¿Eliminar la categoría?",
        'delete_description'  => "Los proveedores que la usan perderían su categoría, por eso la eliminación solo funciona si no la usa nadie.",
        'save'                => "Guardar",
        'cancel'              => "Cancelar",

        'filtro_non_valido'   => "El filtro por categoría ya no es válido: esa categoría ya no existe. Aquí está la lista completa.",
        'clear_filters'       => "Borrar los filtros",
        'filter'              => "Filtrar por nombre...",
        'no_results'          => "No se ha encontrado ninguna categoría.",
        'empty'               => "Todavía no hay ninguna categoría.",

        'quick_add'           => "Crear una nueva categoría",
        'quick_add_title'     => "Nueva categoría de proveedor",
        'quick_add_description' => "La creas aquí y queda seleccionada: no pierdes lo que ya has escrito en la ficha.",
        'quick_created'       => "Categoría creada y seleccionada.",
        'manage'              => "Gestionar las categorías",

        'guides' => [
            'own_title'       => "Categorías tuyas",
            'own_desc'        => "Las categorías iniciales son un punto de partida: añade los oficios que necesitan tus comunidades y quita los que no usas.",
            'use_title'       => "Para qué sirven",
            'use_desc'        => "Clasifican empresas y profesionales en la lista de proveedores y permiten encontrarlos por tipo de trabajo.",
            'safe_title'      => "Eliminación protegida",
            'safe_desc'       => "Una categoría usada por al menos un proveedor no se elimina: antes hay que cambiar la categoría a esos proveedores.",
        ],
    ],

];