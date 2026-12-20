<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
// Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.

return [

    /* ------------------------------------------------------------------
     | Backend notifications
     | ------------------------------------------------------------------ */
    'success_create_building' => "El nuevo edificio se ha creado correctamente.",
    'error_create_building'   => "Se ha producido un error al crear el edificio.",
    'success_edit_building'   => "El edificio se ha actualizado correctamente.",
    'error_edit_building'     => "Se ha producido un error al actualizar el edificio.",
    'success_delete_building' => "El edificio se ha eliminado correctamente.",
    'error_delete_building'   => "Se ha producido un error al eliminar el edificio.",
    'limite_condomini_raggiunto' => "Esta instalación ha alcanzado el número máximo de edificios permitidos.",

    /* ------------------------------------------------------------------
     | Front‑end strings (headings, titles, descriptions)
     | ------------------------------------------------------------------ */
    'header' => [
        'list_buildings_head'           => "Lista de edificios",
        'list_buildings_title'          => "Edificios",
        'list_buildings_description'    => "A continuación se muestra la tabla con todos los perfiles de edificios registrados.",
        'new_building_head'             => "Crear edificio",
        'new_building_title'            => "Nuevo edificio",
        'new_building_description'      => "Completa el siguiente formulario para registrar un nuevo edificio.",
        'edit_building_head'            => "Editar edificio",
        'edit_building_title'           => "Editar edificio",
        'edit_building_description'     => "Actualiza los datos generales y catastrales del edificio.",
    ],

    /* ------------------------------------------------------------------
     | Sezioni del Modulo (Card)
     | ------------------------------------------------------------------ */
    'cards' => [
        'info_title'            => "Información principal",
        'info_desc'             => "Datos esenciales de identificación del edificio.",
        'location_title'        => "Ubicación",
        'location_desc'         => "Dirección de referencia del edificio.",
        'registry_title'        => "Datos estructurales y catastrales",
        'registry_desc'         => "Información sobre el edificio y detalles del registro catastral.",
        'notes_helper'          => "Las notas introducidas aquí solo serán visibles para el personal de la oficina de administración.",
    ],

    /* ------------------------------------------------------------------
     | Table column headers & generic UI strings
     | ------------------------------------------------------------------ */
    'table' => [
        'name'           => 'Nombre',
        'address'        => 'Dirección',
        'filter_by_name' => 'Filtrar por nombre...',
        'actions'        => 'Acciones',
        'residents'      => 'Residentes',
        'residents_desc' => 'Consulta rápidamente la lista completa de personas asociadas a este edificio.',
        'total'          => '{1} 1 en total|[2,*] :count en total',
        'click_to_manage'=> 'Haz clic para gestionar',
    ],

    /* ------------------------------------------------------------------
     | Labels for form fields
     | ------------------------------------------------------------------ */
    'label' => [
        'name'               => 'Nombre',
        'address'            => 'Dirección y número',
        'city'               => 'Ciudad',
        'province'           => 'Prov.',
        'zip_code'           => 'Código postal',
        'tax_code'           => 'Código fiscal',
        'email'              => 'Correo electrónico',
        'notes'              => 'Notas internas adicionales',
        'build_year'         => 'Año de construcción',
        'acquisition_year'   => 'Año de adquisición',
        'floors'             => 'Número de pisos',
        'municipality'       => 'Municipio catastral',
        'municipality_code'  => 'Código catastral',
        'section'            => 'Sección',
        'sheet'              => 'Hoja',
        'parcel'             => 'Parcela',
    ],

    /* ------------------------------------------------------------------
     | Placeholders for inputs
     | ------------------------------------------------------------------ */
    'placeholder' => [
        'name'               => 'Ej. Edificio Amanecer',
        'address'            => 'Calle, avenida, plaza...',
        'city'               => 'Ej. Madrid, Lima',
        'province'           => 'MD',
        'zip_code'           => '00000',
        'tax_code'           => 'Código fiscal',
        'email'              => 'correo@edificio.com',
        'notes'              => 'Introduce una nota visible solo para los administradores...',
        'build_year'         => 'Ej. 1980',
        'acquisition_year'   => 'Ej. 2024',
        'floors'             => 'Ej. 5',
        'municipality'       => 'Municipio catastral',
        'municipality_code'  => 'Código catastral',
        'section'            => 'Sección',
        'sheet'              => 'Hoja',
        'parcel'             => 'Parcela',
        'no_address'         => 'Dirección no disponible',
    ],

    /* ------------------------------------------------------------------
     | Empty‑state / dialog messages
     | ------------------------------------------------------------------ */
    'dialogs' => [
        'no_buildings_created' => "Todavía no se han creado edificios",
        'close_list'           => "Cerrar lista",
    ],

    /* ------------------------------------------------------------------
     | Action buttons (toolbar, card actions, etc.)
     | ------------------------------------------------------------------ */
    'actions' => [
        'new_building'   => 'Crear',
        'edit_building'  => 'Editar',
        'delete_building'=> 'Eliminar',
        'save_building'  => 'Guardar',
        'update_building'=> 'Actualizar', 
        'list_buildings' => 'Lista',
        'cancel'         => 'Cancelar',
    ],

    /* ------------------------------------------------------------------
     | Page Guides (Cards - PageHeaderGuide)
     | ------------------------------------------------------------------ */
    'guides' => [
        'portfolio_title'        => 'Cartera de edificios',
        'portfolio_desc'         => 'Resumen de todos los edificios gestionados. Desde aquí tienes el control total de tus administraciones.',
        'quick_access_title'     => 'Acceso rápido',
        'quick_access_desc'      => 'Haz clic en un edificio para entrar en su área de gestión dedicada (facturas, cuotas, presupuestos).',
        'new_acquisitions_title' => 'Nuevas incorporaciones',
        'new_acquisitions_desc'  => 'Añade nuevos edificios al sistema y comienza a configurar contactos y cuentas bancarias.',
        
        // Guide per la pagina CREATE (Nuovo Condominio)
        'create_info_title'      => 'Datos generales',
        'create_info_desc'       => 'Introduce el nombre, los contactos y la información principal del nuevo edificio.',
        'create_registry_title'  => 'Datos catastrales',
        'create_registry_desc'   => 'Completa los datos catastrales, esenciales para el cumplimiento fiscal y las gestiones del edificio.',
        'create_notes_title'     => 'Notas internas',
        'create_notes_desc'      => 'Añade notas, códigos de acceso o instrucciones visibles solo para la oficina.',

        // Guide per la pagina EDIT (Modifica Condominio)
        'edit_info_title'        => 'Datos generales',
        'edit_info_desc'         => 'Edita el nombre, los contactos y la información principal del edificio.',
        'edit_registry_title'    => 'Datos catastrales',
        'edit_registry_desc'     => 'Actualiza los datos catastrales para mantener la contabilidad alineada con la normativa.',
        'edit_notes_title'       => 'Notas internas',
        'edit_notes_desc'        => 'Actualiza notas, códigos de acceso o instrucciones reservadas para la oficina.',
    ],
];