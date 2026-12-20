<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
// Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.

return [
    /* ------------------------------------------------------------------
     | Backend notifications
     | ------------------------------------------------------------------ */
    'success_create_communication'                => "La nueva comunicación se ha creado correctamente.",
    'success_schedule_communication'              => "Comunicación programada para el :date a las :time.",
    'success_create_communication_in_moderation'  => "La nueva comunicación se ha creado correctamente, pero requiere aprobación del administrador.",
    'error_create_communication'                  => "Se ha producido un error al crear la nueva comunicación.",
    'success_update_communication'                => "La comunicación se ha actualizado correctamente.",
    'error_update_communication'                  => "Se ha producido un error al actualizar la comunicación.",
    'success_delete_communication'                => "La comunicación se ha eliminado correctamente.",
    'error_delete_communication'                  => "Se ha producido un error al eliminar la comunicación.",
    'success_approve_communication'               => "La comunicación se ha aprobado correctamente.",
    'success_disapprove_communication'            => "Se ha retirado la aprobación de la comunicación correctamente.",
    'error_approve_communication'                 => "Se ha producido un error al aprobar la comunicación.",
    'error_notify_new_communication'              => "La comunicación se ha creado, pero se ha producido un error al enviar la notificación.",
    'error_notify_updated_communication'          => "La comunicación se ha actualizado, pero se ha producido un error al enviar la notificación.",
    'error_notify_approved_communication'         => "La comunicación se ha aprobado, pero se ha producido un error al enviar la notificación.",
    
    /* ------------------------------------------------------------------
     | Front-end strings (headings, titles, descriptions)
     | ------------------------------------------------------------------ */
    'header' => [
        'list_communications_head'          => "Lista de comunicaciones",
        'list_communications_title'         => "Lista de comunicaciones",
        'list_communications_description'   => "A continuación se muestra la tabla con la lista de todas las comunicaciones guardadas en el tablón de anuncios",
        'new_communication_head'            => "Crear nueva comunicación",
        'new_communication_title'           => "Crear nueva comunicación",
        'new_communication_description'     => "Completa el siguiente formulario para publicar una nueva comunicación en el tablón de anuncios",
        'edit_communication_head'           => "Editar comunicación",
        'edit_communication_title'          => "Editar comunicación",
        'edit_communication_description'    => "Modifica los detalles de la comunicación en el tablón de anuncios",
        'view_communication_head'           => "Ver comunicación",
        'view_communication_title'          => "Detalles de la comunicación",
        'view_communication_description'    => "Consulta el contenido y la información de envío del mensaje.",
        'widget_communications_title'       => "Comunicaciones recientes registradas",
        'widget_communications_description' => "Resumen de las comunicaciones más recientes",
    ],

    /* ------------------------------------------------------------------
     | Form Sections (Cards)
     | ------------------------------------------------------------------ */
    'section' => [
        'content_title'    => "Contenido de la comunicación",
        'content_desc'     => "Detalles principales del mensaje.",
        'recipients_title' => "Destinatarios",
        'recipients_desc'  => "Selecciona los edificios y residentes a los que enviar la comunicación.",
        'settings_title'   => "Configuración de publicación",
        'settings_desc'    => "Gestiona el estado, la prioridad y los permisos de la comunicación.",
    ],

    /* ------------------------------------------------------------------
     | Dialogs
     | ------------------------------------------------------------------ */
    'dialogs' => [
        'delete_communication_title'       => "¿Estás seguro de que deseas eliminar esta comunicación?",
        'delete_communication_description' => "Esta acción no se puede deshacer. Eliminará permanentemente la comunicación del sistema.",
        'no_communications'                => "Sin comunicaciones",
        'no_communications_created'        => "Todavía no se han creado comunicaciones",
        'no_view_permission'               => "¡No tienes permiso para ver las comunicaciones!",
        'no_communications_found'          => "No se encontraron comunicaciones.",
        'change_search_criteria'           => "Cambia los criterios de búsqueda e inténtalo de nuevo.",
        'cancel_search'                    => "Cancelar búsqueda",
        'loading_error'                    => "Se ha producido un error al cargar las comunicaciones. Inténtalo de nuevo más tarde.",
        'loading'                          => "Cargando...",
        'try_again'                        => "Intentar de nuevo",
    ],

    /* ------------------------------------------------------------------
     | Table 
     | ------------------------------------------------------------------ */
    // P8 della Fase 1-bis della beta.12: lo scudo dell'approvazione nell'elenco chiede conferma dove il clic ha conseguenze.
    'shield' => [
        'unschedule_title' => '¿Quitar la aprobación?',
        'unschedule_description' => 'La comunicación está programada para el :date a las :time. Al quitar la aprobación se quita también la fecha: no saldrá, y quedará pendiente de aprobación. Si la apruebas de nuevo, sale enseguida.',
        'unschedule_confirm' => 'Quitar la aprobación',
        'publish_title' => '¿Aprobar y publicar ahora?',
        'publish_description' => 'La comunicación sale enseguida: los destinatarios la ven en el portal.',
        'publish_emails' => 'Salen los correos del aviso a los destinatarios que lo reciben.',
        'publish_confirm' => 'Aprobar y publicar',
    ],
    'table' => [
        'priority'           => 'Prioridad',
        'status'             => 'Estado',
        'filter_by_title'    => 'Filtrar por título...',
        'title'              => 'Título',
        'buildings'          => 'Edificios',
        'residents'          => 'Residentes',
        'visibility'         => 'Visibilidad',
        'selected'           => 'Seleccionados',
        'loading'            => 'Cargando...',
        'no_results'         => 'No se encontraron resultados.',
        'clear_all_filters'  => 'Restablecer todos los filtros',
        'sort_asc'           => 'Ascendente',
        'sort_desc'          => 'Descendente',
        'approved_tooltip'   => 'Aprobada - haz clic para quitar la aprobación',
        'unapproved_tooltip' => 'No aprobada - haz clic para aprobar',
        'actions'            => 'Acciones',
    ],

    /* ------------------------------------------------------------------
     | Stats
     | ------------------------------------------------------------------ */
    'stats' => [
        'low_priority'    => "Prioridad baja",
        'medium_priority' => "Prioridad media",
        'high_priority'   => "Prioridad alta",
        'urgent_priority' => "Prioridad urgente",
        'open_tickets'    => "Incidencias abiertas",
    ],

    /* ------------------------------------------------------------------
     | Labels
     | ------------------------------------------------------------------ */
    'label' => [
        'subject'           => 'Asunto de la comunicación',
        'description'       => 'Descripción de la comunicación',
        'visibility'        => 'Visibilidad de la comunicación',
        'priority'          => 'Prioridad de la comunicación',
        'buildings'         => 'Edificios',
        'residents'         => 'Residentes',
        'comments'          => 'Permitir comentarios',
        'commenti_moderati' => 'Moderar comentarios',
        'ask_acknowledgement' => 'Solicitar confirmación de lectura',
        'featured'          => 'Comunicación destacada',
        'notify_update'     => 'Avisar por correo a quienes ya recibieron esta comunicación',
        'private'           => 'Crear como comunicación privada',
        'administrator'     => 'Administrador',
        'none'              => 'Ninguno',
        'published'         => 'Publicada en el tablón',
        'draft_hidden'      => 'Borrador / Oculta',
        'interactions'      => 'Interacciones',
        'comments_enabled'  => 'Comentarios habilitados',
        'comments_disabled' => 'Comentarios deshabilitados',
        // La scheda: il testo lungo, le interazioni e i destinatari (decisione 467).
        'read_more'         => 'Leer todo',
        'read_less'         => 'Leer menos',
        'in_evidenza'       => 'Destacada',
        'recipients'        => 'Destinatarios',
        'destinatari_condomini' => '{1} :count comunidad|[2,*] :count comunidades',
        'destinatari_persone'   => '{1} :count persona|[2,*] :count personas',
        'destinatari_privata'   => 'Privada, con la administración',
    ],

    /* ------------------------------------------------------------------
     | Placeholders
     | ------------------------------------------------------------------ */
    'placeholder' => [
        'subject'      => 'Introduce el asunto de la comunicación',
        'description'  => 'Introduce la descripción de la comunicación',
        'visibility'   => 'Selecciona la visibilidad de la comunicación',
        'priority'     => 'Selecciona la prioridad de la comunicación',
        'buildings'    => 'Selecciona los edificios',
        'residents'    => 'Selecciona los residentes',
    ],

    /* ------------------------------------------------------------------
     | Priority
     | ------------------------------------------------------------------ */
    'priority' => [
        'low'    => 'Baja',
        'medium' => 'Media',
        'high'   => 'Alta',
        'urgent' => 'Urgente',
    ],

    /* ------------------------------------------------------------------
     | Visibility
     | ------------------------------------------------------------------ */
    'visibility' => [
        'public'     => 'Pública',
        'private'    => 'Privada',
        'created_on' => 'Creada el',
        'sent_on_by' => 'Enviada el :date por :name',
    ],

    /* ------------------------------------------------------------------
     | Actions
     | ------------------------------------------------------------------ */
    'actions' => [
        'new_communication'         => 'Crear nueva',
        'edit_communication'        => 'Editar',
        'delete_communication'      => 'Eliminar',
        'save_communication'        => 'Guardar',
        'save'                      => 'Guardar',
        'list_communications'       => 'Lista',
        'show_more'                 => 'Mostrar más',
        'show_less'                 => 'Mostrar menos',
        'view_all_communications'   => 'Ver todas',
        'cancel'                    => 'Cancelar',
        'back'                      => 'Volver',
        'back_to_list'              => 'Volver a la lista',
    ],

    /* ------------------------------------------------------------------
     | Tooltips
     | ------------------------------------------------------------------ */
    'tooltip' => [
        'visibility'  => 'Un borrador, o una comunicación pendiente de aprobación, no se muestra a los vecinos; una vez publicada y aprobada, la ven los vecinos a los que va dirigida.',
        'priority'    => 'El nivel de prioridad puede influir en la visibilidad o urgencia en el tablón de anuncios.',
        'comments'    => 'Cuando esta opción está seleccionada, se habilitarán los comentarios para esta comunicación.',
        'commenti_moderati' => 'Los comentarios escritos por los destinatarios esperan la aprobación del despacho antes de ser visibles.',
        'ask_acknowledgement' => 'Debajo del comunicado el residente encontrará el botón «Confirmo que he leído», y en la ficha verás quién ha confirmado y quién no. No tiene valor legal.',
        'featured'    => 'Las comunicaciones destacadas se resaltan en el tablón de anuncios para llamar más la atención.',
        'notify_update' => "Envía un correo a quienes ya eran destinatarios para decirles que la comunicación ha cambiado. Déjala desactivada si estás corrigiendo una errata: quien se añada ahora la recibirá igualmente, porque para él es nueva. Mientras sea un borrador o esté pendiente de aprobación no se envía nada; cuando esté publicada y aprobada, la recibirán todos los destinatarios.",
        'private'     => 'Las comunicaciones privadas solo pueden ser vistas por los administradores y por ti.',
    ],

    /* ------------------------------------------------------------------
     | Breadcrumbs
     | ------------------------------------------------------------------ */
    'breadcrumbs' => [
        'list' => 'Comunicaciones',
        'new'  => 'Nueva comunicación',
        'edit' => 'Editar comunicación',
        'view' => 'Detalles de la comunicación',
    ],

    /* ------------------------------------------------------------------
     | Guides
     | ------------------------------------------------------------------ */
    'guides' => [
        'board_title'       => 'Tablón centralizado',
        'board_desc'        => 'Lleva el seguimiento de todas las comunicaciones publicadas y mantén el historial organizado por prioridad y estado.',
        'target_title'      => 'Segmentación',
        'target_desc'       => 'Define los edificios y residentes destinatarios para asegurar que cada comunicación llegue a las personas adecuadas.',
        'delivery_title'    => 'Envío y aprobación',
        'delivery_desc'     => 'Controla el flujo de aprobación y publicación para mantener una comunicación coherente y segura.',
        'message_title'     => 'Redacción del mensaje',
        'message_desc'      => 'Redacta el contenido de la comunicación definiendo un asunto claro y un texto explicativo completo. Asegúrate de estructurar la información para facilitar su lectura.',
        'audience_title'    => 'Selección de destinatarios',
        'audience_desc'     => 'Identifica con precisión a los destinatarios de tu comunicación. Puedes enviar el mensaje a edificios completos o filtrar residentes específicos para comunicaciones dirigidas y estrictamente confidenciales.',
        'priority_title'    => 'Ajustes y prioridad',
        'priority_desc'     => 'Configura el nivel de urgencia del mensaje, decide si destacar el anuncio en el tablón y gestiona los permisos de interacción habilitando o deshabilitando los comentarios.',
        'tracking_title'    => 'Lecturas',
        'tracking_desc'     => 'Para cada comunicación consulta quién ha confirmado la lectura y, si lo activas en los ajustes generales, quién la ha abierto en el portal.',
        'history_title'     => 'Historial completo',
        'history_desc'      => 'Explora el archivo de todas las comunicaciones anteriores junto con sus adjuntos y comentarios.',
        'visibility_title'  => 'Visibilidad',
        'visibility_desc'   => 'Comprueba el estado de publicación y a quién va dirigido el mensaje.',
        'read_title'        => 'Lectura',
        'read_desc'         => 'Consulta los detalles y el contenido completo de la comunicación enviada.',
        'urgency_title'     => 'Urgencia',
        'urgency_desc'      => 'El nivel de prioridad indica con qué rapidez debe atenderse.',
    ],

    /* ------------------------------------------------------------------
     | Pubblicazione e privacy (Coda 306)
     | ------------------------------------------------------------------ */
    'publication' => [
        'pending'   => 'Pendiente de aprobación',
        'draft'     => 'Borrador',
        'published' => 'Publicada',
        'scheduled' => 'Programada',
        'needs_approval' => 'Está pendiente de aprobación: elegir «Publicada» no basta para mostrarla a los vecinos. La verán cuando esté aprobada, con el escudo junto al título en la lista de comunicaciones.',
        'waiting_approver' => 'Está pendiente de aprobación: elegir «Publicada» no basta para mostrarla a los vecinos. La verán cuando la apruebe quien aprueba las comunicaciones.',
    ],

    'scheduling' => [
        'field_label'        => 'Fecha y hora de publicación',
        'timezone_hint'      => 'Hora de :timezone.',
        'scheduler_down'     => 'El planificador no parece estar activo: la comunicación se publicará cuando se reinicie. Verifica la configuración de cron.',
        'scheduled_for'      => 'Programada para el :date a las :time',
        'date_required'      => 'Elige la fecha y la hora de publicación.',
        'must_be_future'     => 'La fecha de publicación debe ser en el futuro.',
        'not_with_published' => 'Una comunicación publicada de inmediato no tiene una fecha de publicación programada.',
        'not_allowed'        => 'No tienes permiso para programar la publicación.',
        'needs_approval'     => 'Una comunicación pendiente de aprobación no se puede programar: primero debe ser aprobada.',
    ],

    'privacy' => [
        'private'      => 'Privada',
        'private_hint' => 'Solo la ven el autor, las personas vinculadas y el administrador',
        'recipients_required' => 'Una comunicación privada debe seguir dirigida al menos a un destinatario: sin destinatarios solo la vería quien la escribió, además del administrador.',
    ],
    'settings' => [
        'comments_title'              => 'Configuración de comentarios',
        'comments_dialog_description' => 'Configura los comentarios para este comunicado.',
        'can_comment'                 => 'Permitir comentarios',
        'commenti_moderati'           => 'Moderar comentarios',
    ],
    'readings' => [
        'title'                       => 'Lecturas',
        'no_legal_value'              => 'Es información para la administración: no tiene valor legal.',
        'how_to_enable'               => 'No se registra nada para este comunicado. Para saber quién lo ha leído, solicita la confirmación de lectura al editar, o activa «Registrar cuando un comunicado se abre en el portal» en los ajustes generales.',
        'summary_opened'              => 'Abierto por :count de :total',
        'summary_acknowledged'        => 'Confirmada la lectura por :count de :total',
        'summary_no_access'           => 'Sin acceso al portal: :count',
        'status_no_access'            => 'Sin acceso al portal',
        'status_not_opened'           => 'No abierto',
        'status_not_acknowledged'     => 'No ha confirmado',
        'status_opened'               => 'Abierto el :date a las :time',
        'status_acknowledged'         => 'Lectura confirmada el :date a las :time',
        'filter_missing'              => 'Quién falta',
        'nobody_missing'              => 'No falta nadie.',
        'no_recipients'               => 'Sin destinatarios: las lecturas se contabilizan a partir de la publicación del comunicado.',
        'tracking_off_note'           => 'El registro de aperturas está desactivado: aquí se muestran las registradas anteriormente.',
        'page'                        => 'Página :page de :pages',
        'previous'                    => 'Anterior',
        'next'                        => 'Siguiente',
        'list_opened'                 => 'Aperturas: :count',
        'list_acknowledged'           => 'Confirmaciones de lectura: :count',
        'portal_opened'               => 'La administración puede ver que abriste este comunicado el :date a las :time.',
        'confirm_hint'                => 'La administración solicita confirmar que has leído este comunicado.',
        'confirm_button'              => 'Confirmo que he leído',
        'confirmed_on'                => 'Has confirmado la lectura el :date a las :time.',
    ],
];
