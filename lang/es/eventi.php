<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
// Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.

return [

    /* ------------------------------------------------------------------
     | Backend notifications
     | ------------------------------------------------------------------ */
    'success_create_event'                => "El nuevo evento de la agenda se ha creado correctamente.",
    'success_create_event_in_moderation'  => "El nuevo evento de la agenda se ha creado correctamente, pero requiere aprobación del administrador.",
    'error_create_event'                  => "Se ha producido un error al crear el nuevo evento de la agenda.",
    'success_delete_event'                => "El evento de la agenda se ha eliminado correctamente.",
    'success_update_event'                => "El evento de la agenda se ha actualizado correctamente.",
    'error_update_event'                  => "Se ha producido un error al actualizar el evento de la agenda.",
    'success_approve_event'              => "El evento de la agenda se ha aprobado correctamente.",
    'error_approve_event'                => "Se ha producido un error al aprobar el evento de la agenda.",

    /* ------------------------------------------------------------------
     | Front-end strings
     | ------------------------------------------------------------------ */
    'header' => [
        'list_events_head'        => "Lista de vencimientos de la agenda",
        'list_events_title'       => "Lista de próximos vencimientos de la agenda",
        'list_events_description' => "A continuación se muestra la tabla con la lista de todos los próximos vencimientos en la agenda del condominio.",
    ],

    /* ------------------------------------------------------------------
     | Guides
     | ------------------------------------------------------------------ */
    'guides' => [
        'calendar_title'  => 'Planificación',
        'calendar_desc'   => 'Consulta todos los vencimientos fiscales, contractuales y de mantenimiento del condominio en un solo lugar.',
        'reminders_title' => 'Alertas de vencimientos',
        'reminders_desc'  => 'Evita retrasos y sanciones supervisando las fechas de vencimiento y programando intervenciones con antelación.',
        'tracking_title'  => 'Seguimiento de actividades',
        'tracking_desc'   => 'Comprueba el estado de cumplimiento de las distintas tareas y mantén un historial de las operaciones completadas.',
    ]

];