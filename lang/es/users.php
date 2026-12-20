<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
// Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.

return [
    /* ------------------------------------------------------------------
     | Backend notifications
     | ------------------------------------------------------------------ */
    'success_create_user'        => 'El nuevo usuario se ha creado correctamente.',
    'error_create_user'          => 'Se ha producido un error al crear el nuevo usuario.',
    'success_update_user'        => 'El usuario se ha actualizado correctamente.',
    'error_update_user'          => 'Se ha producido un error al actualizar el usuario.',
    'success_delete_user'        => 'El usuario se ha eliminado correctamente.',
    'error_delete_user'          => 'Se ha producido un error al eliminar el usuario.',
    'success_send_user_invite'   => 'La invitación se ha enviado correctamente.',
    'error_send_user_invite'     => 'Se ha producido un error al enviar la invitación al usuario.',
    'invito_gia_presente'        => 'Ya existe una invitación para :input. Si ha caducado, elimínela de la lista de invitaciones e invite de nuevo.',
    'indirizzo_non_valido'       => ':input no es una dirección de correo electrónico válida.',
    'success_delete_user_invite' => 'La invitación se ha eliminado correctamente.',
    'error_delete_user_invite'   => 'Se ha producido un error al eliminar la invitación.',
    'success_suspend_user'       => 'El usuario se ha suspendido correctamente.',
    'error_suspend_user'         => 'Se ha producido un error al intentar suspender al usuario.',
    'success_unsuspend_user'     => 'El usuario se ha reactivado correctamente.',
    'error_unsuspend_user'       => 'Se ha producido un error al intentar reactivar al usuario.',
    'success_verify_user'        => 'El usuario se ha verificado correctamente.',
    'success_revoke_verify_user' => 'Se ha revocado la verificación del usuario.',
    'error_verify_user'          => 'Se ha producido un error al verificar al usuario.',
    'error_email_not_sent'       => 'El usuario se ha creado correctamente, pero no fue posible enviar el correo electrónico de invitación.',

    /* ------------------------------------------------------------------
     | Front‑end strings (headings, titles, descriptions)
     | ------------------------------------------------------------------ */
    'header' => [
        'list_users_head'                    => 'Lista de usuarios',
        'list_roles_head'                    => 'Gestión de roles',
        'list_roles_description'             => 'Define y gestiona los niveles de acceso para cada tipo de usuario.',
        'list_permissions_head'              => 'Lista de permisos',
        'list_permissions_description'       => 'Consulta todos los permisos disponibles en la aplicación.',
        'list_invites_head'                  => 'Lista de invitaciones',
        'list_invites_description'           => 'Supervisa las invitaciones enviadas a nuevos residentes y proveedores y su estado.',
        'edit_user_head'                     => 'Editar usuario',
        'new_user_head'                      => 'Crear nuevo usuario',
        'new_user_title'                     => 'Crear nuevo usuario',
        'new_user_description'               => 'A continuación puedes crear un nuevo usuario. Puedes asignar un rol, una ficha de residente y permisos específicos para este usuario',
        'permissions_title'                  => 'Permisos heredados del rol',
        'permissions_description_line_1'     => 'Estos permisos se heredan a través del rol',
        'permissions_description_line_2'     => 'y se asignarán automáticamente al usuario',
        'additional_permissions_title'       => 'Permisos adicionales',
        'additional_permissions_description' => 'Permisos asignados directamente al usuario, además de los del rol',
        'new_invite_head' => 'Crear nueva invitación',
        'new_invite_title' => 'Invitar a registrarse',
        'new_invite_description' => 'Quien recibe la invitación se registra con el enlace del correo y encuentra los condominios que elija aquí. La invitación es válida durante tres días.',
    ],

    /* ------------------------------------------------------------------
     | Table
     | ------------------------------------------------------------------ */
    'table' => [
        'name'               => 'Nombre completo',
        'email'              => 'Correo electrónico',
        'role'               => 'Rol',
        'permissions'        => 'Permisos',
        'anagrafica'         => 'Ficha de residente',
        'no_anagrafica'      => 'Sin ficha de residente',
        'status'             => 'Estado',
        'last_login'         => 'Último acceso',
        'never_logged_in'    => 'nunca',
        'suspended'          => 'Suspendido',
        'active'             => 'Activo',
        'actions'            => 'Acciones',
        'filter'             => 'Filtrar por nombre...',
        'selected'           => 'seleccionados',
        'loading'            => 'Cargando...',
        'no_results'         => 'Sin resultados.',
        'clear_all_filters'  => 'Quitar filtros',
        'no_permissions'     => 'Sin permisos',
        'verified_tooltip'   => 'Usuario verificado - haz clic para revocar la verificación',
        'unverified_tooltip' => 'Usuario no verificado - haz clic para verificar',
        'verified_label'     => 'Usuario verificado',
        'unverified_label'   => 'Usuario no verificado',
        // Coda 398: il filtro «Verifica» accanto a «Stato».
        'verification'       => 'Verificación',
        'verified'           => 'Verificados',
        'unverified'         => 'No verificados',
    ],
    /* ------------------------------------------------------------------
     | Stats: le card sopra l'elenco (Coda 398)
     | ------------------------------------------------------------------ */
    'stats' => [
        'total'          => 'Total de usuarios',
        'to_verify'      => 'Por verificar',
        'suspended'      => 'Suspendidos',
        'total_hint'     => 'Mostrar todos los usuarios, sin filtros',
        'to_verify_hint' => 'Mostrar los usuarios con el correo sin verificar',
        'suspended_hint' => 'Mostrar los usuarios suspendidos',
    ],

    /* ------------------------------------------------------------------
     | Labels for fields
     | ------------------------------------------------------------------ */
    'label' => [
        'name'                         => 'Nombre completo',
        'email'                        => 'Correo electrónico',
        'role'                         => 'Rol del usuario',
        'resident'                     => 'Ficha de residente asociada',
        'permissions'                  => 'Permisos adicionales',
        'permission_notice'            => 'Los permisos del rol seleccionado se heredan automáticamente',
        'permissions_assigned'         => 'Permisos del usuario',
        'permissions_assigned_to_user' => 'Permisos asignados a :name',
        'permissions_count'            => ':count permisos',
        'invite_emails' => 'Direcciones de correo electrónico',
        'invite_buildings' => 'Condominios',
        // Coda 258, decisione 134.1: sulla scheda di un account fuori dalla portata di chi la apre.
        'fuori_portata' => 'Solo un administrador gestiona esta cuenta: tiene un rol distinto de «utente» y «fornitore», o permisos adicionales que no tienes.',
        'solo_chi_ha_il_permesso' => 'Solo puede quitarlo quien tiene este permiso.',
    ],

    /* ------------------------------------------------------------------
     | Placeholders
     | ------------------------------------------------------------------ */
    'placeholder' => [
        'name'        => 'Introduce el nombre completo',
        'email'       => 'Introduce el correo electrónico',
        'role'        => 'Selecciona el rol del usuario',
        'resident'    => 'Selecciona la ficha de residente',
        'permissions' => 'Selecciona los permisos adicionales',
        'invite_emails' => 'Escriba una dirección y pulse Intro',
        'invite_buildings' => 'Seleccione condominios',
    ],

    /* ------------------------------------------------------------------
     | Actions
     | ------------------------------------------------------------------ */
    'actions' => [
        'new_user'      => 'Crear usuario',
        'edit_user'     => 'Editar',
        'save_user'     => 'Guardar',
        'delete_user'   => 'Eliminar',
        'suspend_user'  => 'Suspender',
        'activate_user' => 'Activar',
        'invite_user'   => 'Reinvitar',
        'send_invite' => 'Enviar invitación',
        'send_invites' => 'Enviar :count invitaciones',
    ],

    /* ------------------------------------------------------------------
     | Tooltips / Hover cards
     | ------------------------------------------------------------------ */
    'tooltip' => [
        'role_line_1' => 'Selecciona el rol que asignar al usuario. Un administrador elige entre todos los roles, también los personalizados; quien no es administrador asigna solo «utente» y «fornitore».',
        'role_line_2' => 'Los permisos asociados al rol se heredarán automáticamente.',
        'resident'    => 'Selecciona la ficha de residente para asociar al usuario. La ficha de residente asociada podrá acceder al sistema con las credenciales del usuario creado y ver sus datos e información relacionada.',
        'permissions' => 'Selecciona permisos específicos para asignar al usuario además de los heredados del rol seleccionado.',
        'resident_drawer_desc' => 'Detalles de la ficha de residente asociada a este usuario.',
        'invite_emails' => 'Puede invitar a varias personas a la vez: escriba una dirección, pulse Intro y escriba la siguiente. Cada dirección recibe su propia invitación.',
        'invite_buildings' => 'Los condominios que podrá consultar quien se registre, una vez verificada su dirección de correo electrónico.',
    ],

    /* ------------------------------------------------------------------
     | Dialogs
     | ------------------------------------------------------------------ */
    'dialogs' => [
        'no_users_created'         => 'Todavía no se han creado usuarios',
        'delete_user_title'        => '¿Estás seguro de que deseas eliminar este usuario?',
        'delete_user_description'  => 'Esta acción es irreversible. Sus incidencias y comunicaciones se quedan, con autor «usuario eliminado».',
        'invite_user_title'        => '¿Estás seguro de que deseas reinvitar a este usuario?',
        'invite_user_description'  => 'El usuario recibirá un correo electrónico con un nuevo enlace para crear una nueva contraseña.',
    ],

    /* ------------------------------------------------------------------
     | Empty states
     | ------------------------------------------------------------------ */
    'empty_state' => [
        'inherited_permissions'   => 'Sin permisos heredados del rol',
        'additional_permissions'  => 'Sin permisos adicionales asignados',
        'no_assigned_permissions' => 'Sin permisos asignados',
    ],

    /* ------------------------------------------------------------------
     | Badges (labels/statuses)
     | ------------------------------------------------------------------ */
    'badge' => [
        'previously_direct' => 'asignado previamente',
        'anche_dal_ruolo' => 'también dado por el rol',
        'anche_aggiuntivo' => 'también adicional',
    ],

    'roles' => [
        'admin' => 'Administrador',
        'collaborator' => 'Colaborador',
        'supplier' => 'Proveedor',
        'user' => 'Usuario',
    ],

    /* ------------------------------------------------------------------
     | Layout
     | ------------------------------------------------------------------ */
    'layout' => [
        'heading_title'       => 'Gestión de usuarios',
        'heading_description' => 'A continuación se muestra la lista de usuarios registrados, roles, permisos e invitaciones',
    ],

    /* ------------------------------------------------------------------
     | Guides
     | ------------------------------------------------------------------ */
    'guides' => [
        'button'        => 'Guía',
        'users_title' => 'Usuarios y accesos',
        'users_desc'  => 'Gestiona quién tiene acceso a la plataforma y sus fichas relacionadas.',
        'roles_title' => 'Roles y permisos',
        'roles_desc'  => 'Define los niveles de autorización para proteger los datos sensibles.',
        'invites_title' => 'Invitaciones',
        'invites_desc'  => 'Envía y supervisa las invitaciones para nuevos residentes y proveedores.',
    ],
];
