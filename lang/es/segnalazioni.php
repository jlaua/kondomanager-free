<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
// Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.

return [
    /* ------------------------------------------------------------------
     | Backend notifications
     | ------------------------------------------------------------------ */
    'success_create_ticket'               => "La nueva incidencia se ha creado correctamente.",
    'success_create_ticket_in_moderation' => "La nueva incidencia se ha creado correctamente, pero requiere aprobación del administrador.",
    'error_create_ticket'                 => "Se ha producido un error al crear la incidencia.",
    'success_update_ticket'               => "La incidencia se ha actualizado correctamente.",
    'error_update_ticket'                 => "Se ha producido un error al actualizar la incidencia.",
    'success_delete_ticket'               => "La incidencia se ha eliminado correctamente.",
    'error_delete_ticket'                 => "Se ha producido un error al eliminar la incidencia.",
    'success_approve_ticket'              => "La incidencia se ha aprobado correctamente.",
    'error_approve_ticket'                => "Se ha producido un error al aprobar la incidencia.",
    'success_unapprove_ticket'            => "La incidencia se ha puesto en moderación correctamente.",
    'error_unapprove_ticket'              => "Se ha producido un error al intentar poner la incidencia en moderación.",
    'error_notify_approved_ticket'        => "La incidencia se ha aprobado, pero se ha producido un error al enviar la notificación.",
    'error_notify_updated_ticket' => "La incidencia se ha actualizado, pero se ha producido un error al enviar la notificación.",
    'success_lock_ticket'                 => "La incidencia se ha bloqueado correctamente.",
    'error_lock_ticket'                   => "Se ha producido un error al intentar bloquear la incidencia.",
    'success_unlock_ticket'               => "La incidencia se ha desbloqueado correctamente.",
    'error_unlock_ticket'                 => "Se ha producido un error al intentar desbloquear la incidencia.",

    /* ------------------------------------------------------------------
     | Front-end strings (headings, titles, descriptions)
     | ------------------------------------------------------------------ */
    'header' => [
        'list_tickets_head'          => "Lista de incidencias",
        'list_tickets_title'         => "Lista de incidencias",
        'list_tickets_description'   => "A continuación se muestra la tabla con la lista de todas las incidencias registradas",
        'new_ticket_head'            => "Crear incidencia",
        'new_ticket_title'           => "Crear incidencia",
        'new_ticket_description'     => "Completa el siguiente formulario para crear una nueva incidencia",
        'view_ticket_head'           => "Ver incidencia",
        'view_ticket_title'          => "Detalles de la incidencia",
        'view_ticket_description'    => "A continuación se muestran los detalles y el estado de la incidencia",
        'edit_ticket_head'           => "Editar incidencia",
        'edit_ticket_title'          => "Editar incidencia",
        'edit_ticket_description'    => "Completa el siguiente formulario para editar la incidencia",
        'widget_tickets_title'       => "Incidencias recientes",
        'widget_tickets_description' => "Lista de las incidencias enviadas más recientemente",
    ],

    /* ------------------------------------------------------------------
     | Form Sections (Cards)
     | ------------------------------------------------------------------ */
    'section' => [
        'content_title'    => "Detalles de la incidencia",
        'content_desc'     => "Introduce la información relativa al problema a reportar.",
        'location_title'   => "Destinatarios",
        'location_desc'    => "Indica el edificio y los residentes vinculados a esta incidencia.",
        'settings_title'   => "Gestión operativa",
        'settings_desc'    => "Establece el estado de tramitación, la prioridad y la visibilidad de la incidencia.",
    ],

    /* ------------------------------------------------------------------
     | View Details (Sidebar)
     | ------------------------------------------------------------------ */
    'details' => [
        'card_title'        => "Detalles operativos",
        'priority_level'    => "Nivel de prioridad",
        'visibility_status' => "Estado de visibilidad",
        'current_status'    => "Estado de tramitación",
        'published'         => "Publicada",
        'draft'             => "Borrador / Oculta",
        'interactions'      => "Interacciones",
        'comments_enabled'  => "Comentarios habilitados",
        'comments_disabled' => "Comentarios deshabilitados",
        'admin_sender'      => "Administrador",
        'locked'            => 'Bloqueada',
        'unlocked'          => 'Abierta',
    ],

    /* ------------------------------------------------------------------
     | Dialogs
     | ------------------------------------------------------------------ */
    'dialogs' => [
        'delete_ticket_title'       => "¿Estás seguro de que deseas eliminar esta incidencia?",
        'delete_ticket_description' => "Esta acción no se puede deshacer. Eliminará la incidencia y todos los datos asociados a ella.",
        'no_tickets'                => "Sin incidencias",
        'no_tickets_created'        => "Todavía no se han creado incidencias",
        'no_view_permission'        => "¡No tienes permisos suficientes para ver las incidencias!",
        'no_tickets_found'          => "No se encontraron incidencias.",
        'change_search_criteria'    => "Cambia los criterios de búsqueda e inténtalo de nuevo.",
        'cancel_search'             => "Cancelar búsqueda",
        'loading_error'             => "Se ha producido un error al cargar las incidencias. Inténtalo de nuevo más tarde.",
        'loading'                   => "Cargando...",
        'try_again'                 => "Intentar de nuevo",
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
     | Table
     | ------------------------------------------------------------------ */
    'table' => [
        'priority'           => 'Prioridad',
        'status'             => 'Estado',
        'filter_by_title'    => 'Filtrar por título...',
        'title'              => 'Título',
        'buildings'          => 'Edificios',
        'residents'          => 'Residentes',
        'visibility'         => 'Visibilidad',
        'approved_tooltip'   => 'Aprobada - haz clic para quitar la aprobación',
        'unapproved_tooltip' => 'No aprobada - haz clic para aprobar',
        'clear_all_filters'  => 'Restablecer todos los filtros',
        'sort_asc'           => 'Ascendente',
        'sort_desc'          => 'Descendente',
        'loading'            => 'Cargando...',
        'no_results'         => 'No se encontraron resultados.',
        'selected'           => 'Seleccionados',
        'actions'            => 'Acciones',
    ],

    /* ------------------------------------------------------------------
     | Status
     | ------------------------------------------------------------------ */
    'status' => [
        'open'        => 'Abierta',
        'in_progress' => 'En curso',
        'closed'      => 'Cerrada',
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
        'new_ticket'       => 'Crear incidencia',
        'edit_ticket'      => 'Editar',
        'delete_ticket'    => 'Eliminar',
        'save_ticket'      => 'Guardar',
        'save'             => 'Guardar',
        'list_tickets'     => 'Lista',
        'lock_ticket'      => 'Bloquear',
        'unlock_ticket'    => 'Desbloquear',
        'view_all_tickets' => 'Ver todas',
        'show_more'        => 'Mostrar más',
        'show_less'        => 'Mostrar menos',
        'cancel'           => 'Cancelar',
        'approve'          => 'Aprobar',
        'back'             => 'Volver',
        'back_to_list'     => "Volver a la lista",
    ],

    /* ------------------------------------------------------------------
     | Labels
     | ------------------------------------------------------------------ */
    'label' => [
        'approval'           => 'Aprobación',
        'notify_update' => "Avisar por correo a quienes siguen esta incidencia",
        'object'             => 'Asunto de la incidencia',
        'description'        => 'Descripción de la incidencia',
        'visibility'         => 'Visibilidad de la incidencia',
        'priority'           => 'Prioridad de la incidencia',
        'status'             => 'Estado de la incidencia',
        'publication_status' => 'Estado de publicación',
        'published'          => 'Publicada',
        'draft'              => 'Borrador',
        'building'           => 'Edificio',
        'resident'           => 'Residente',
        'comments'           => 'Permitir comentarios',
        'commenti_moderati'  => 'Comentarios en moderación',
        'featured'           => 'Incidencia destacada',
        'private'            => 'Crear incidencia como privada',
        'no_priority'        => 'Ninguna',
        'no_status'          => 'Ninguno',
    ],

    /* ------------------------------------------------------------------
     | Placeholders
     | ------------------------------------------------------------------ */
    'placeholder' => [
        'object'      => 'Introduce el asunto de la incidencia',
        'description' => 'Introduce la descripción de la incidencia',
        'visibility'  => 'Selecciona la visibilidad',
        'priority'    => 'Selecciona la prioridad',
        'status'      => 'Selecciona el estado',
        'building'    => 'Selecciona el edificio',
        'resident'    => 'Selecciona el residente',
    ],

    /* ------------------------------------------------------------------
     | Tooltips
     | ------------------------------------------------------------------ */
    'tooltip' => [
        'assigned_to' => 'Quién en el despacho gestiona la incidencia. Recibe un correo electrónico cuando se la asignas.',
        'approval'    => 'Una incidencia se ve en el portal cuando está publicada y aprobada. Cuando la apruebas, quien la escribió recibe un aviso.',
        'notify_update' => "Envía un correo a quienes ya eran destinatarios para decirles que la incidencia ha cambiado. Déjala desactivada si estás corrigiendo una errata: quien se añada ahora la recibirá igualmente, porque para él es nueva. Mientras sea un borrador o esté pendiente de aprobación no se envía nada; cuando esté publicada y aprobada, la recibirán todos los destinatarios.",
        'visibility' => 'Un borrador, o una incidencia pendiente de aprobación, no se muestra a los vecinos; una vez publicada y aprobada, la ven los vecinos a los que va dirigida.',
        'priority'   => 'Establece el nivel de prioridad de esta incidencia para ayudar a los administradores a gestionarla adecuadamente.',
        'status'     => 'Establece el estado actual de la incidencia para seguir su progreso.',
        'comments'   => 'Permite a los usuarios añadir comentarios a esta incidencia.',
        'commenti_moderati' => 'Los comentarios escritos por los usuarios esperarán la aprobación del despacho antes de publicarse.',
        'featured'   => 'La incidencia será destacada y aparecerá siempre en la parte superior de la lista.',
        'private'    => 'Las incidencias privadas solo pueden ser vistas por los administradores y por ti.',
    ],

    /* ------------------------------------------------------------------
     | Breadcrumbs
     | ------------------------------------------------------------------ */
    'breadcrumbs' => [
        'list' => 'Incidencias',
        'new'  => 'Nueva incidencia',
        'edit' => 'Editar incidencia',
        'view' => 'Detalles de la incidencia',
    ],

    /* ------------------------------------------------------------------
     | Guides
     | ------------------------------------------------------------------ */
    'guides' => [
        'reports_title'    => 'Registro centralizado',
        'reports_desc'     => 'Consulta todas las incidencias en un solo lugar, con el estado y la prioridad siempre actualizados.',
        'workflow_title'   => 'Flujo operativo',
        'workflow_desc'    => 'Sigue todo el ciclo de la incidencia, desde la apertura hasta la resolución y el cierre.',
        'control_title'    => 'Control y prioridad',
        'control_desc'     => 'Prioriza las emergencias críticas y gestiona las intervenciones técnicas con criterios claros y trazables.',
        'management_title' => 'Gestión de incidencias',
        'management_desc'  => 'Recopila y centraliza las incidencias para una transición fluida hacia futuras intervenciones de mantenimiento.',
        'priority_title'   => 'Filtro de urgencia',
        'priority_desc'    => 'Identifica emergencias críticas de un vistazo (tuberías rotas, riesgos) y sepáralas del mantenimiento rutinario.',
        'resolution_title' => 'Estado de la intervención',
        'resolution_desc'  => 'Haz seguimiento del progreso de la resolución para mantener a los residentes constantemente informados sobre los trabajos.',
        'issue_title'      => 'Detalles de la incidencia',
        'issue_desc'       => 'Proporciona una descripción clara y completa del problema encontrado para facilitar la futura clasificación de la intervención.',
        'location_title'   => 'Contexto y partes involucradas',
        'location_desc'    => 'Indica con precisión el edificio afectado y asocia las fichas de los residentes para facilitar la comunicación y las inspecciones.',
        'settings_title'   => 'Parámetros operativos',
        'settings_desc'    => 'Define el nivel de urgencia, actualiza el estado de tramitación del caso y ajusta los permisos de visibilidad en el tablón.',
    ],

    'approval' => [
        'approved' => 'Aprobada',
        'pending'  => 'Por aprobar',
    ],

    /* ------------------------------------------------------------------
     | Pubblicazione e privacy (Code 304 e 306)
     | ------------------------------------------------------------------ */
    'publication' => [
        'pending'   => 'Pendiente de aprobación',
        'draft'     => 'Borrador',
        'published' => 'Publicada',
        'needs_approval' => 'Aún no está aprobada: los vecinos no la ven.',
        'waiting_approver' => 'Aún no está aprobada: los vecinos no la ven. Debe aprobarla quien aprueba las incidencias.',
    ],

    'privacy' => [
        'private'                 => 'Privada',
        'private_hint'            => 'Solo la ven el autor, las personas vinculadas y el administrador',
        'guide_title'             => 'Quién la ve',
        'guide_private'           => 'Esta incidencia es privada: solo la ven quien la abrió, las personas a las que va dirigida y el administrador.',
        'guide_not_private'       => 'Esta incidencia no es privada: la ven los vecinos a los que va dirigida (toda la comunidad, si no va dirigida a nadie en concreto) y el administrador.',
        'guide_private_pending'   => 'Esta incidencia es privada. Por ahora no la ve nadie más, aparte del administrador: las personas a las que va dirigida la verán cuando esté publicada y aprobada.',
        'guide_not_private_pending' => 'Esta incidencia no es privada. Por ahora no la ve nadie más, aparte del administrador: la verán los vecinos a los que va dirigida (toda la comunidad, si no va dirigida a nadie en concreto) cuando esté publicada y aprobada.',
        'make_public'             => 'Hacer pública',
        'make_public_title'       => '¿Hacer pública la incidencia?',
        'make_public_description' => 'La verán todos los vecinos de :condominio, con el nombre de :autore, y quienes no la veían recibirán el aviso de una nueva incidencia. :autore recibirá un aviso. No hay ningún comando para volver a hacerla privada.',
        'make_public_description_pending' => 'La verán todos los vecinos de :condominio, con el nombre de :autore, cuando esté publicada y aprobada: ahora no lo está. :autore recibirá un aviso. No hay ningún comando para volver a hacerla privada.',
        'make_public_author_loses_access' => 'Después, :autore ya no la verá en el portal: no figura entre los vecinos de :condominio.',
        'make_public_confirm'     => 'Hacer pública',
        'already_public'          => 'La incidencia ya es pública.',
        'success_make_public'     => 'La incidencia ahora es pública.',
        'success_make_public_pending' => 'La incidencia ya no es privada: la verán todos los vecinos cuando esté publicada y aprobada.',
        'error_make_public'       => 'No se ha podido hacer pública la incidencia.',
        'error_notify_author'     => 'La incidencia ya no es privada, pero el aviso al autor no se ha enviado.',
        'error_notify_residents'  => 'La incidencia ya no es privada, pero el aviso a los vecinos que no la veían no se ha enviado.',
        'error_notify_both'       => 'La incidencia ya no es privada, pero no se han enviado ni el aviso al autor ni el de los vecinos que no la veían.',
        'residents_required'      => 'Una incidencia privada debe seguir dirigida al menos a un residente. Para hacerla visible a toda la comunidad, usa «Hacer pública» en la ficha de la incidencia.',
        'residents_required_ask_approver' => 'Una incidencia privada debe seguir dirigida al menos a un residente. Para hacerla visible a toda la comunidad, puede hacerla pública quien aprueba las incidencias.',
    ],
    'settings' => [
        'comments_title'              => 'Configuración de comentarios',
        'comments_dialog_description' => 'Configura los comentarios para esta incidencia.',
        'can_comment'                 => 'Permitir comentarios',
        'commenti_moderati'           => 'Comentarios en moderación',
    ],

    'assignment' => [
        'label' => 'Asignada a',
        'none' => 'Nadie',
        'placeholder' => 'Elige a quién asignarla',
        'assign_to_me' => 'Asignar a mí',
        'assigned' => 'Aviso asignado a :name.',
        'unassigned' => 'Asignación quitada.',
        'not_assignable' => 'Esta persona no puede recibir avisos: no tiene acceso al panel, no puede ver los avisos, o está suspendida.',
        // P6 della Fase 1-bis della beta.12: la persona scelta cancellata mentre la scheda era aperta.
        'not_found' => 'La persona elegida ya no existe: recarga la página y elige de nuevo a quién asignar el aviso.',
        'assigned_by' => 'Asignada por :user el :date a las :time',
        'assigned_on' => 'Asignada el :date a las :time',
        'inactive' => ':name ya no puede seguir este aviso: asígnalo a otra persona.',
        'inactive_short' => 'Ya no está activo',
        'followed_by' => 'Seguida por :name',
        'filter_mine' => 'A mí',
        'filter_nobody' => 'A nadie',
    ],
    // Coda 671: acciones rápidas de la ficha (decisiones 466 y 487).
    'quick' => [
        'change_status' => 'Cambiar el estado de trabajo',
        'change_priority' => 'Cambiar el nivel de prioridad',
        'close_title' => '¿Cerrar la incidencia?',
        'close_description' => 'La incidencia pasa a «Cerrada» y su tarea sale del Action inbox; si la reabres, vuelve. No se envía ningún correo.',
        'close_confirm' => 'Cerrar la incidencia',
        // P6 della Fase 1-bis della beta.12: i rifiuti del valore veloce, con le parole della pagina.
        'invalid_status' => 'Elige un estado de la lista: abierto, en curso o cerrado.',
        'invalid_priority' => 'Elige una prioridad de la lista: baja, media, alta o urgente.',
        'one_at_a_time' => 'Cambia una cosa cada vez: el estado o la prioridad.',
        'nothing_chosen' => 'Elige el estado o la prioridad.',
    ],
];
