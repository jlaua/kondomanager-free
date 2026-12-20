<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
// Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.

return [
    /* ------------------------------------------------------------------
     | Backend notifications
     | ------------------------------------------------------------------ */
    'success_create_anagrafica' => 'La nueva ficha de residente se ha creado correctamente.',
    'error_create_anagrafica'   => 'Se ha producido un error al crear la nueva ficha de residente.',
    'success_update_anagrafica' => 'La ficha de residente se ha actualizado correctamente.',
    'error_update_anagrafica'   => 'Se ha producido un error al actualizar la ficha de residente.',
    'success_delete_anagrafica' => 'La ficha de residente se ha eliminado correctamente.',
    'error_delete_anagrafica'   => 'Se ha producido un error al eliminar la ficha de residente.',
    'anagrafica_has_building'   => 'No se puede eliminar la ficha de residente porque está asociada a uno o más edificios.',

    // El portal de una cuenta sin ficha (CheckHasAnagrafica): la página de los propios datos dice por qué se llega allí.
    'account_without_anagrafica' => 'Tu cuenta aún no está vinculada a una ficha: para usar el portal, rellena aquí tus datos.',

    // Las páginas y las acciones de las fichas del panel, para quien no tiene el permiso (AnagraficaPolicy).
    'permessi' => [
        'view' => "No tienes permisos suficientes para ver las fichas registradas.",
        'create' => "No tienes permisos suficientes para crear fichas.",
        'update' => "No tienes permisos suficientes para modificar las fichas registradas.",
        'delete' => "No tienes permisos suficientes para eliminar las fichas registradas.",
        // La lista «Destinatarios» de comunicados, vencimientos y documentos (AnagraficaPolicy::sceglieDestinatari).
        'destinatari' => "No tienes permisos suficientes para elegir los destinatarios entre las fichas.",
    ],

    /* ------------------------------------------------------------------
     | Front‑end strings (headings, titles, descriptions)
     | ------------------------------------------------------------------ */
    'header' => [
        'list_residents_head'         => 'Lista de residentes',
        'list_residents_title'        => 'Residentes en el directorio',
        'list_residents_description'  => 'A continuación se muestra la tabla con todas las fichas de residentes registradas en el directorio',
        'new_resident_head'           => 'Crear ficha de residente',
        'new_resident_title'          => 'Crear nueva ficha de residente',
        'new_resident_description'    => 'Completa el siguiente formulario para crear una nueva ficha de residente',
        'edit_resident_head'          => 'Editar ficha de residente',
        'edit_resident_title'         => 'Editar ficha de residente',
        'edit_resident_description'   => 'Completa el siguiente formulario para editar la ficha de residente registrada en el directorio',
        'resident_info_heading'       => 'Información personal',
        'resident_info_description'   => 'A continuación puedes introducir los datos personales generales del residente',
        'resident_fiscal_heading'     => 'Información fiscal',
        'resident_fiscal_description' => 'A continuación puedes introducir los datos fiscales del residente',
    ],

    /* ------------------------------------------------------------------
     | Table
     | ------------------------------------------------------------------ */
    'table' => [
        'name'      => 'Nombre completo',
        'contacts'  => 'Contactos',
        'address'   => 'Dirección',
        'buildings' => 'Edificios',
        'actions'   => 'Acciones',
        'filter'    => 'Filtrar por nombre...',
        'no_contacts' => 'Sin contactos',
    ],

    /* ------------------------------------------------------------------
     | Actions
     | ------------------------------------------------------------------ */
    'actions' => [
        'new_resident'    => 'Crear',
        'edit_resident'   => 'Editar',
        'delete_resident' => 'Eliminar',
        'save_resident'   => 'Guardar',
        'list_residents'  => 'Lista',
        'back_to_dashboard' => 'Volver al panel',
    ],

    /* ------------------------------------------------------------------
     | Labels for form fields
     | ------------------------------------------------------------------ */
    'label' => [
        'name'              => 'Nombre completo',
        'address'           => 'Dirección de residencia',
        'telephone'         => 'Teléfono fijo',
        'mobile'            => 'Teléfono móvil',
        'primary_email'     => 'Correo electrónico principal',
        'secondary_email'   => 'Correo electrónico secundario',
        'pec'               => 'Correo electrónico certificado (PEC)',
        'document_type'     => 'Tipo de documento',
        'document_number'   => 'Número de documento',
        'document_expiry'   => 'Fecha de vencimiento del documento',
        'fiscal_code'       => 'Código fiscal',
        'birth_place'       => 'Lugar de nacimiento',
        'birthday'          => 'Fecha de nacimiento',
        'buildings'         => 'Edificios',
        'notes'             => 'Notas adicionales',
        'passport'          => 'Pasaporte',
        'id_card'           => 'Documento de identidad',
    ],

    /* ------------------------------------------------------------------
     | Placeholders for inputs
     | ------------------------------------------------------------------ */
    'placeholder' => [
        'name'              => 'Introduce el nombre completo',
        'address'           => 'Introduce la dirección de residencia',
        'telephone'         => 'Introduce el número de teléfono fijo',
        'mobile'            => 'Introduce el número de teléfono móvil',
        'primary_email'     => 'Introduce el correo electrónico principal',
        'secondary_email'   => 'Introduce el correo electrónico secundario',
        'pec'               => 'Introduce el correo electrónico certificado (PEC)',
        'document_type'     => 'Selecciona el tipo de documento',
        'document_number'   => 'Introduce el número de documento',
        'document_expiry'   => 'Fecha de vencimiento del documento',
        'fiscal_code'       => 'Introduce el código fiscal',
        'birth_place'       => 'Introduce el lugar de nacimiento',
        'birthday'          => 'Introduce la fecha de nacimiento',
        'buildings'         => 'Selecciona los edificios',
        'notes'             => 'Introduce una nota adicional',
    ],

    /* ------------------------------------------------------------------
     | Tooltips
     | ------------------------------------------------------------------ */
    'tooltip' => [
        'buildings_header'      => 'Seleccionar y asociar edificios',
        'buildings_description' => 'Puedes seleccionar uno o más edificios para asociarlos a esta ficha de residente. Esto permitirá al residente ver los datos relacionados con los edificios asociados.',
        'buildings_missing_registered_only' => "Aquí solo aparecen los condominios ya registrados en el sistema.",
        'system_notifications'  => 'Notificaciones del sistema',
        'primary_email_desc'    => 'Todas las notificaciones del sistema para este residente (por ejemplo, nuevas incidencias) se enviarán a esta dirección. El correo que usa el usuario asociado para iniciar sesión puede ser diferente.',
        'secondary_email_desc'  => 'Dirección adicional para recibir una copia de las notificaciones del sistema enviadas a este residente.',
    ],

    /* ------------------------------------------------------------------
     | Dialogs
     | ------------------------------------------------------------------ */
    'dialogs' => [
        'delete_resident_title'       => '¿Estás seguro de que deseas eliminar esta ficha de residente?',
        'delete_resident_description' => 'Esta acción es irreversible. Eliminará la ficha de residente y todos los datos asociados.',
        'no_residents_created'        => 'Todavía no se han creado fichas de residentes',
    ],

    /* ------------------------------------------------------------------
     | Page Guides (Cards)
     | ------------------------------------------------------------------ */
    'guides' => [
        'centralized_book_title' => 'Directorio centralizado',
        'centralized_book_desc'  => 'Gestiona todos los contactos (propietarios, inquilinos, proveedores) de tu administración en un único archivo compartido.',
        'building_link_title'    => 'Asociación de edificios',
        'building_link_desc'     => 'Vincula los contactos con sus respectivos edificios para simplificar traspasos y asignaciones de unidades.',
        'fiscal_data_title'      => 'Datos fiscales y documentos',
        'fiscal_data_desc'       => 'Mantén actualizados los códigos fiscales y documentos de identidad para garantizar el cumplimiento en todos los trámites y facturas.',
        'come_si_convoca_desc'   => 'En «Cómo se convoca» eliges cómo se convoca a la persona a las asambleas (PEC, carta certificada, en mano, fax): si queda vacío, lo propone el programa a partir de los datos. El correo simple no vale.',
    ],
];