<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
// Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.

return [
    /* ------------------------------------------------------------------
     | Backend notifications
     | ------------------------------------------------------------------ */
    'success_create_document'        => 'El nuevo documento se ha creado correctamente.',
    'error_create_document'          => 'Se ha producido un error al crear el documento.',
    'no_file_uploaded'               => 'No se ha subido ningún archivo. Inténtalo de nuevo.',
    'file_not_found'                 => 'No se encontró ningún archivo en el servidor.',
    'success_delete_document'        => 'El documento se ha eliminado correctamente.',
    'success_update_document'        => 'El documento se ha actualizado correctamente.',
    'error_update_document'          => 'Se ha producido un error al actualizar el documento.',
    'error_delete_document'          => 'Se ha producido un error al eliminar el documento.',
    'error_downloading_document'     => 'Se ha producido un error al descargar el documento.',
    'success_approve_document'       => 'El documento se ha aprobado correctamente.',
    'error_approve_document'         => 'Se ha producido un error al aprobar el documento.',
    'error_notify_new_document'      => 'El documento se ha creado, pero se ha producido un error al enviar la notificación.',
    'error_notify_approved_document' => 'El documento se ha aprobado, pero se ha producido un error al enviar la notificación.',
    'error_notify_updated_document' => "El documento se ha actualizado, pero se ha producido un error al enviar la notificación.",
    'category_has_documents'         => 'La categoría no se ha eliminado: hay documentos que la usan. Quítala de esos documentos e inténtalo de nuevo.',
    'success_delete_category'        => 'La categoría de documentos se ha eliminado correctamente.',
    'error_delete_category'          => 'Se ha producido un error al eliminar la categoría de documentos.',
    'success_create_category'        => 'La categoría de documentos se ha creado correctamente.',
    'error_create_category'          => 'Se ha producido un error al crear la categoría de documentos.',
    'success_update_category'        => 'La categoría de documentos se ha actualizado correctamente.',
    'error_update_category'          => 'Se ha producido un error al actualizar la categoría de documentos.',

    /* ------------------------------------------------------------------
     | Front-end strings (headings, titles, descriptions)
     | ------------------------------------------------------------------ */
    'header' => [
        'list_documents_head'           => 'Lista del archivo de documentos',
        'list_documents_title'          => 'Lista del archivo de documentos',
        'list_documents_description'    => 'A continuación se muestra la tabla con la lista de todos los documentos guardados en el archivo del edificio',
        'new_document_head'             => 'Crear nuevo documento',
        'new_document_title'            => 'Crear documento en el archivo',
        'new_document_description'      => 'Completa el siguiente formulario para crear un nuevo documento para el archivo del edificio',
        'edit_document_head'            => 'Editar documento',
        'edit_document_title'           => 'Editar documento del archivo',
        'edit_document_description'     => 'Completa el siguiente formulario para editar el documento del archivo del edificio',
        'list_categories_head'          => 'Categorías del archivo',
        'list_categories_title'         => 'Lista de categorías del archivo de documentos',
        'list_categories_description'   => 'A continuación se muestra la tabla con la lista de todas las categorías de documentos del archivo del edificio',
        'categories' => [
            'new_category_title'            => 'Crear nueva categoría',
            'new_category_description'      => 'Añade una nueva categoría para los documentos',
            'edit_category_title'           => 'Editar categoría: :category',
            'edit_category_description'     => 'A continuación puedes editar los detalles de la categoría',
        ],
    ],

    /* ------------------------------------------------------------------
     | Form Sections (Cards)
     | ------------------------------------------------------------------ */
    'section' => [
        'content_title'    => 'Archivo y descripción',
        'content_desc'     => 'Adjunta el documento e introduce los metadatos principales.',
        'settings_title'   => 'Clasificación',
        'settings_desc'    => 'Organiza el documento en el archivo seleccionando una categoría y definiendo su visibilidad.',
        'recipients_title' => 'Destinatarios del documento',
        'recipients_desc'  => 'Vincula el archivo con edificios y residentes específicos.',
    ],

    /* ------------------------------------------------------------------
     | View Details (Sidebar)
     | ------------------------------------------------------------------ */
    'details' => [
        'card_title'        => 'Detalles de clasificación',
        'current_status'    => 'Estado del archivo',
        'visibility_status' => 'Estado de visibilidad',
        'published'         => 'Público',
        'draft'             => 'Privado (solo administradores)',
    ],

    /* ------------------------------------------------------------------
     | Table
     | ------------------------------------------------------------------ */
    'table' => [
        'name'                  => 'Nombre del documento',
        'category'              => 'Categoría',
        'no_category'                   => 'sin categoría',
        'date'                          => 'Fecha',
        'buildings'             => 'Edificios',
        'buildings_desc'                => 'Los edificios a los que está vinculado este documento. Abre una ficha para ver sus datos.',
        'residents'             => 'Residentes',
        'residents_desc'                => 'Las personas con las que se ha compartido este documento. Abre una ficha para ver los datos de contacto.',
        'status'                => 'Estado',
        'filter_by'             => 'Filtrar por nombre...',
        'approved_tooltip'      => 'Aprobado - haz clic para quitar la aprobación',
        'unapproved_tooltip'    => 'No aprobado - haz clic para aprobar',
        'no_results'            => 'No se encontraron resultados.',
        'actions'               => 'Acciones',
        'selected'              => 'seleccionados',
        'loading'               => 'Cargando...',
        'clear_all_filters'     => 'Restablecer todos los filtros',
        'sort_asc'              => 'Ascendente',
        'sort_desc'             => 'Descendente',
        'categories' => [
            'name'        => 'Nombre de la categoría',
            'documents'     => 'Documentos',
            'description' => 'Descripción de la categoría',
            'filter_by'   => 'Filtrar por nombre...',
            'no_results'  => 'No se encontraron resultados.',
            'actions'     => 'Acciones',
        ],
    ],

    /* ------------------------------------------------------------------
     | Labels
     | ------------------------------------------------------------------ */
    'label' => [
        'notify_update' => "Avisar por correo a quienes ya recibieron este documento",
        'name'                          => 'Nombre del documento',
        'description'                   => 'Descripción del documento',
        'category'                      => 'Categorías',
        'buildings'                     => 'Edificios',
        'residents'                     => 'Residentes',
        'visibility'                    => 'Visibilidad del documento',
        'select_document'               => 'Seleccionar documento',
        'replace_document'              => 'Reemplazar archivo',
        'remove_document'               => 'Quitar archivo',
        'replace_existing_document'     => 'Este archivo reemplazará al existente.',
        'document'                      => 'Documento',
        'document_info'                 => 'Información',
        'created'                       => 'Creado el:',
        'status'                        => 'Estado del archivo:',
        'missing'                       => 'Ausente',
        'existing'                      => 'Presente',
        'categories' => [
            'category_name'        => 'Nombre',
            'category_description' => 'Descripción',
        ],
    ],

    /* ------------------------------------------------------------------
     | Placeholders
     | ------------------------------------------------------------------ */
    'placeholder' => [
        'name'        => 'Introduce el nombre del documento',
        'description' => 'Introduce la descripción del documento',
        'category'    => 'Selecciona una categoría',
        'visibility'  => 'Selecciona la visibilidad del documento',
        'buildings'   => 'Selecciona los edificios',
        'residents'   => 'Selecciona los residentes',
        'categories'  => [
            'category_name'        => 'Nombre de la categoría',
            'category_description' => 'Descripción de la categoría',
        ],
    ],

    /* ------------------------------------------------------------------
     | Dialogs
     | ------------------------------------------------------------------ */
    'dialogs' => [
        'no_documents_created'          => 'Todavía no se ha creado ningún documento en el archivo.',
        'delete_document_title'         => '¿Estás seguro de que deseas eliminar este documento?',
        'delete_document_description'   => 'Esta acción no se puede deshacer. Eliminará el documento y todos los datos asociados.',
        'select_document_title'         => 'Arrastra tu documento aquí',
        'select_document_description'   => 'O haz clic para seleccionarlo desde tu dispositivo.',
        'document_supported_types'      => 'Solo se admite el formato PDF.',
        'categories' => [
            'delete_category_title'       => '¿Estás seguro de que deseas eliminar esta categoría?',
            'delete_category_description' => 'Esta acción no se puede deshacer. Los documentos no se tocan: una categoría que contiene alguno no se puede eliminar.',
        ],
    ],

    /* ------------------------------------------------------------------
     | Toast
     | ------------------------------------------------------------------ */
    'toast' => [
        'success_title'   => 'Éxito',
        'success_message' => 'Categoría creada correctamente.',
        'error_title'     => 'Error',
        'error_message'   => 'No se pudo crear la categoría. Inténtalo de nuevo más tarde.',
    ],

    /* ------------------------------------------------------------------
     | Stats
     | ------------------------------------------------------------------ */
    'stats' => [
        'total_storage_bytes'  => 'Espacio del archivo',
        'total_documents'      => 'Documentos en el archivo',
        'uploaded_this_month'  => 'Archivados este mes',
        'average_size_bytes'   => 'Tamaño promedio en el archivo',
    ],

    /* ------------------------------------------------------------------
     | Visibility
     | ------------------------------------------------------------------ */
    'visibility' => [
        'public'                => 'Público',
        'private'               => 'Privado',
        'created_on'            => 'Creado el',
        'sent_on_by'            => 'Enviado el :date por :name',
        'sent_on_by_category'   => 'Enviado el :date por :name en :category',
    ],

    /* ------------------------------------------------------------------
     | Tooltips
     | ------------------------------------------------------------------ */
    'tooltip' => [
        'notify_update' => "Envía un correo a quienes ya eran destinatarios para decirles que el documento ha cambiado. Déjala desactivada si estás corrigiendo una errata: quien se añada ahora lo recibirá igualmente, porque para él es nuevo. Mientras sea un borrador o esté pendiente de aprobación no se envía nada; cuando esté publicado y aprobado, lo recibirán todos los destinatarios.",
        'visibility' => 'Un documento en borrador o pendiente de aprobación no se muestra a los vecinos; una vez publicado y aprobado, lo ven los vecinos a los que va dirigido.',
        'category'   => 'Un documento puede estar en varias categorías, y se encuentra dentro de cada una. Selecciona al menos una, o crea una nueva.',
    ],

    /* ------------------------------------------------------------------
     | Actions
     | ------------------------------------------------------------------ */
    'actions' => [
        'new_document'       => 'Crear documento',
        'list_categories'    => 'Categorías',
        'edit_document'      => 'Editar',
        'delete_document'    => 'Eliminar',
        'save_document'      => 'Guardar',
        'approve'            => 'Aprobar',
        'list_documents'     => 'Lista',
        'cancel'             => 'Cancelar',
        'back'               => 'Volver',
        'back_to_list'       => 'Volver a la lista',
        'show_more'          => 'Mostrar más',
        'show_less'          => 'Mostrar menos',
        'categories' => [
            'new_category'      => 'Crear categoría',
            'list_documents'    => 'Documentos',
            'save_category'     => 'Guardar',
            'edit_category'     => 'Editar',
            'delete_category'   => 'Eliminar',
            'back_to_documents' => 'Volver a documentos',
        ],
    ],

    /* ------------------------------------------------------------------
     | Default Categories
     | ------------------------------------------------------------------ */
    'categories' => [
        'bilanci'   => 'Presupuestos',
        'verbali'   => 'Actas',
        'avvisi'    => 'Avisos',
        'contratti' => 'Contratos',
    ],

    /* ------------------------------------------------------------------
     | User Dashboard (Frontend)
     | ------------------------------------------------------------------ */
    'user' => [
        'latest_documents_title'       => 'Últimos documentos subidos',
        'latest_documents_description' => 'Lista de los últimos documentos en el archivo.',
        'pdf_only'                     => 'Solo se permiten archivos PDF.',
        'selected_file'                => 'Archivo seleccionado',
        'private_document_label'       => 'Crear documento privado',
        'private_document_title'       => 'Crear documento privado',
        'private_document_description' => 'Cuando esta opción está seleccionada, el documento será privado y visible solo para los administradores.',
    ],

    /* ------------------------------------------------------------------
     | User Document List
     | ------------------------------------------------------------------ */
    'user_list' => [
        'category_title'             => 'Documentos: :category',
        'category_description'       => 'Gestión de documentos digitales relacionados con esta categoría del edificio.',
        'search_placeholder'         => 'Buscar por título...',
        'loading'                    => 'Actualizando...',
        'load_error'                 => 'Error al cargar.',
        'try_again'                  => 'Intentar de nuevo',
        'no_results_title'           => 'No se encontraron resultados',
        'no_results_description'     => 'Prueba a ajustar los términos de búsqueda.',
        'empty_category_title'       => 'Categoría vacía',
        'empty_category_description' => 'Todavía no se han subido documentos en esta categoría.',
        'clear_search'               => 'Limpiar búsqueda',
        'upload_document'            => 'Subir documento',
    ],

    /* ------------------------------------------------------------------
     | Breadcrumbs
     | ------------------------------------------------------------------ */
    'breadcrumbs' => [
        'list' => 'Documentos',
        'new'  => 'Nuevo documento',
        'edit' => 'Editar documento',
        'view' => 'Detalles del documento',
    ],

    /* ------------------------------------------------------------------
     | Guides
     | ------------------------------------------------------------------ */
    'guides' => [
        'storage_title'             => 'Archivo centralizado',
        'storage_desc'              => 'Almacena facturas, contratos y actas en un único espacio en la nube siempre accesible.',
        'organization_title'        => 'Organización rápida',
        'organization_desc'         => 'Usa carpetas y etiquetas para encontrar de inmediato documentos importantes durante las asambleas.',
        'privacy_title'             => 'Privacidad y permisos',
        'privacy_desc'              => 'Gestiona quién puede ver los documentos configurando niveles de visibilidad pública o privada.',
        'upload_title'              => 'Subida',
        'upload_desc'               => 'Adjunta el archivo y define un nombre y una descripción para identificarlo rápidamente en el archivo.',
        'category_title'            => 'Clasificación',
        'category_desc'             => 'Asigna una categoría organizativa y establece el nivel de visibilidad del documento.',
        'audience_title'            => 'Destinatarios',
        'audience_desc'             => 'Vincula el archivo con edificios y residentes específicos para que solo sea visible para los interesados.',
        'categories_org_title'      => 'Organización',
        'categories_org_desc'       => 'Usa categorías para crear carpetas digitales (por ejemplo: "Facturas", "Actas", "Contratos").',
        'categories_assoc_title'    => 'Asociación',
        'categories_assoc_desc'     => 'Cada documento que subas al archivo puede asignarse a una de estas categorías.',
        'categories_search_title'   => 'Búsqueda rápida',
        'categories_search_desc'    => 'Filtrar el archivo por categoría te permite encontrar archivos al instante durante las asambleas.',
    ],

    'categoria_bloccata' => [
        'titolo' => 'Esta categoría no se puede eliminar',
        'intro'  => '{1} Hay un documento que usa «:nome». Mientras sea así, eliminarla lo dejaría sin categoría.|[2,*] Hay :count documentos que usan «:nome». Mientras sea así, eliminarla los dejaría sin categoría.',
        'come'   => 'Abre un documento y quita esta categoría de su lista: cuando ya no la use nadie, la eliminación funciona.',
        'chiudi' => 'Entendido',
        'usata'  => '{0} Ninguno|{1} 1 documento|[2,*] :count documentos',
    ],

    /* ------------------------------------------------------------------
     | Pubblicazione (Coda 306): i documenti non hanno la privacy
     | ------------------------------------------------------------------ */
    'publication' => [
        'draft'     => 'Borrador',
        'published' => 'Publicado',
        'pending'   => 'Pendiente de aprobación',
        'needs_approval' => 'Está pendiente de aprobación: los vecinos lo verán cuando esté aprobado, con «Aprobar» arriba.',
        'waiting_approver' => 'Está pendiente de aprobación: elegir «Publicado» no basta para mostrarlo a los vecinos. Lo verán cuando lo apruebe quien aprueba los documentos.',
    ],
];
