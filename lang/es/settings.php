<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
// Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.

return [
    'layout' => [
        'title' => 'Configuración',
        'description' => 'Gestiona tu perfil y la configuración de tu cuenta',
        'nav' => [
            'profile' => 'Perfil',
            'password' => 'Contraseña',
            'two_factor' => 'Seguridad 2FA',
            'notifications' => 'Notificaciones',
            'appearance' => 'Apariencia',
        ],
    ],

    'appearance' => [
        'title' => 'Configuración de apariencia',
        'description' => 'Actualiza la configuración de apariencia de la aplicación',
        'tabs' => [
            'light' => 'Claro',
            'dark' => 'Oscuro',
            'system' => 'Sistema',
        ],
    ],

    'profile' => [
        'title' => 'Configuración del perfil',
        'heading' => 'Información del perfil',
        'description' => 'Actualiza tu nombre y dirección de correo electrónico',
        'name' => 'Nombre completo',
        'name_placeholder' => 'Nombre completo',
        'email' => 'Correo electrónico',
        'email_placeholder' => 'Correo electrónico',
        'email_unverified' => 'Tu dirección de correo electrónico no está verificada.',
        'resend_verification' => 'Haz clic aquí para recibir un nuevo correo de verificación.',
        'verification_sent' => 'Se ha enviado un nuevo enlace de verificación a tu dirección de correo electrónico.',
        'save' => 'Guardar',
        'saved' => 'Guardado',
        // Coda 261: la password attuale, solo quando l'email cambia.
        'current_password' => 'Contraseña actual',
        'current_password_placeholder' => 'Introduce la contraseña actual',
        'current_password_hint' => 'Para cambiar la dirección de email hace falta la contraseña actual.',
    ],

    'password' => [
        'title' => 'Configuración de contraseña',
        'heading' => 'Actualizar contraseña',
        'description' => 'Usa una contraseña larga y aleatoria para mantener tu cuenta segura',
        'current_password' => 'Contraseña actual',
        'current_password_placeholder' => 'Contraseña actual',
        'new_password' => 'Nueva contraseña',
        'new_password_placeholder' => 'Nueva contraseña',
        'confirm_password' => 'Confirmar contraseña',
        'confirm_password_placeholder' => 'Confirmar contraseña',
        'save' => 'Guardar contraseña',
        'saved' => 'Guardado',
    ],

    'notifications' => [
        'title' => 'Configuración de notificaciones',
        'heading' => 'Configuración de notificaciones',
        'description' => 'Selecciona a continuación las notificaciones por correo electrónico que deseas recibir',
        'empty' => 'No hay notificaciones por correo electrónico disponibles para seleccionar.',
        'save' => 'Guardar preferencias',
        'enable_all' => 'Activar todas',
        'disable_all' => 'Desactivar todas',
        'counter' => ':attive activas de :totali',
    ],

    'two_factor' => [
        // Coda 261: `enable` con la 2FA già confermata.
        'already_enabled' => 'La autenticación de dos factores ya está activa: para cambiarla, primero desactívala.',
        'obbligatoria_per_il_pannello' => 'El estudio pide la verificación en dos pasos a quien entra en el panel: actívala para continuar.',
        'disattivazione_bloccata' => 'El estudio pide la verificación en dos pasos a quien entra en el panel: no se puede desactivar.',
        'title' => 'Autenticación de dos factores',
        'heading' => 'Autenticación de dos factores',
        'description' => 'Gestiona la configuración de autenticación de dos factores (2FA)',
        'disabled' => 'Desactivada',
        'enabled' => 'Activada',
        'enable' => 'Activar',
        'disable' => 'Desactivar 2FA',
        'intro' => 'Cuando la autenticación de dos factores (2FA) está activada, deberás introducir un código seguro al iniciar sesión. Puedes obtener este código en la aplicación Google Authenticator de tu teléfono.',
        'download_app' => 'Puedes descargar la aplicación aquí:',
        'store_android' => 'Google Play Store (Android)',
        'store_ios' => 'Apple App Store (iOS)',
        'follow_steps' => 'Para activar la autenticación 2FA, sigue las instrucciones a continuación.',
        'enabled_description' => 'Con la autenticación de dos factores activada, se te solicitará un código seguro y aleatorio durante el inicio de sesión, que podrás obtener desde la aplicación Google Authenticator de tu teléfono.',
        'dialog_title_enable' => 'Activar verificación en dos pasos',
        'dialog_title_verify' => 'Verificar código de autenticación',
        'dialog_desc_enable' => 'Abre tu aplicación de autenticación y selecciona "Escanear un código QR"',
        'dialog_desc_verify' => 'Introduce el código de 6 dígitos de tu aplicación de autenticación',
        'continue' => 'Continuar',
        'manual_code' => 'o introduce el código manualmente',
        'back' => 'Volver',
        'confirm' => 'Confirmar',
        'recovery_codes_title' => 'Códigos de recuperación 2FA',
        'recovery_codes_desc' => 'Los códigos de recuperación te permiten recuperar el acceso si pierdes tu dispositivo 2FA. Guárdalos en un gestor de contraseñas seguro o imprímelos y consérvalos en un lugar seguro.',
        'show_recovery_codes' => 'Mostrar códigos de recuperación',
        'hide_recovery_codes' => 'Ocultar códigos de recuperación',
        'regenerate_codes' => 'Regenerar códigos',
        'remaining_codes' => 'Te quedan :count códigos de recuperación. Cada código solo puede usarse una vez para acceder a tu cuenta y se eliminará después de usarlo. Si necesitas nuevos códigos, haz clic en "Regenerar códigos" arriba.',
        'invalid_code' => 'Código de verificación no válido',
        'confirm_error' => 'Se ha producido un error al confirmar la autenticación de dos factores',
    ],

    'delete_user' => [
        'title' => 'Eliminar cuenta',
        'description' => 'Elimina tu cuenta y todos los datos asociados',
        'warning_title' => 'Advertencia',
        'warning_description' => 'Procede con precaución, esta acción es irreversible.',
        'button' => 'Eliminar cuenta',
        'confirm_title' => '¿Estás seguro de que deseas eliminar tu cuenta?',
        'confirm_description' => 'Tus incidencias y comunicaciones se quedan, con autor «usuario eliminado». Introduce tu contraseña para confirmar.',
        'password' => 'Contraseña',
        'password_placeholder' => 'Contraseña',
        'cancel' => 'Cancelar',
    ],

    'notification_types' => [
        'new_communication' => [
            'label' => 'Nueva comunicación en el tablón',
            'description' => 'Recibe una notificación cuando se crea una nueva comunicación',
        ],
        'approved_communication' => [
            'label' => 'Comunicación del tablón aprobada',
            'description' => 'Recibe una notificación cuando se aprueba tu comunicación',
        ],
        'updated_communication' => [
            'label' => 'Comunicación del tablón actualizada',
            'description' => 'Recibe una notificación cuando se modifica una comunicación que ya has recibido',
        ],
        'scheduled_communication_published' => [
            'label' => 'Comunicación programada publicada',
            'description' => 'Recibe una confirmación cuando se publica una comunicación que programaste',
        ],
        'new_ticket' => [
            'label' => 'Nueva incidencia',
            'description' => 'Recibe una notificación cuando se crea una nueva incidencia',
        ],
        'approved_ticket' => [
            'label' => 'Incidencia aprobada',
            'description' => 'Recibe una notificación cuando se aprueba tu incidencia',
        ],
        'updated_ticket' => [
            'label' => 'Incidencia actualizada',
            'description' => 'Recibe una notificación cuando se modifica una incidencia que sigues',
        ],
        'error_reported' => [
            'label' => 'Error avisado',
            'description' => 'Recibe un correo con el primer aviso de un error de un residente o de un colaborador: el código, la hora, la página y quién avisó, sin el detalle técnico. Los avisos posteriores del mismo error se cuentan en la tarea de la Action inbox, sin otro correo.',
        ],
        'ticket_assigned' => [
            'label' => 'Aviso de avería asignado',
            'description' => 'Recibe una notificación cuando se te asigna un aviso de avería, o deja de estar asignado a ti',
        ],
        'new_archive_document' => [
            'label' => 'Nuevo documento en el archivo',
            'description' => 'Recibe una notificación cuando se publica un nuevo documento en el archivo',
        ],
        'approved_archive_document' => [
            'label' => 'Documento del archivo aprobado',
            'description' => 'Recibe una notificación cuando se aprueba tu documento del archivo',
        ],
        'updated_archive_document' => [
            'label' => 'Documento del archivo actualizado',
            'description' => 'Recibe una notificación cuando se modifica un documento que ya has recibido',
        ],
        'new_comment' => [
            'label' => 'Nuevo comentario (incidencias)',
            'description' => 'Recibe una notificación cuando se añade un comentario a una incidencia en la que participas, o que abres desde el panel',
        ],
        'comment_approved' => [
            'label' => 'Comentario aprobado (incidencias)',
            'description' => 'Recibe una notificación cuando tu comentario en una incidencia es aprobado',
        ],
        'comment_deleted' => [
            'label' => 'Comentario oculto (incidencias)',
            'description' => 'Recibe una notificación cuando tu comentario en una incidencia es ocultado',
        ],
        'comment_removed' => [
            'label' => 'Comentario eliminado (incidencias)',
            'description' => 'Recibe una notificación cuando otra persona elimina tu comentario en una incidencia',
        ],
        'new_communication_comment' => [
            'label' => 'Nuevo comentario (comunicados)',
            'description' => 'Recibe una notificación cuando se añade un comentario a un comunicado que recibes, o que abres desde el panel',
        ],
        'communication_comment_approved' => [
            'label' => 'Comentario aprobado (comunicados)',
            'description' => 'Recibe una notificación cuando tu comentario en un comunicado es aprobado',
        ],
        'communication_comment_deleted' => [
            'label' => 'Comentario oculto (comunicados)',
            'description' => 'Recibe una notificación cuando tu comentario en un comunicado es ocultado',
        ],
        'communication_comment_removed' => [
            'label' => 'Comentario eliminado (comunicados)',
            'description' => 'Recibe una notificación cuando otra persona elimina tu comentario en un comunicado',
        ],
        'new_user' => [
            'label' => 'Nuevo usuario registrado',
            'description' => 'Recibe una notificación cuando se registra un nuevo usuario',
        ],
        'comment_under_moderation' => [
            'label' => 'Comentario por moderar (incidencias)',
            'description' => 'Recibe una notificación cuando un nuevo comentario en una incidencia requiere tu aprobación',
        ],
        'comment_edited_under_moderation' => [
            'label' => 'Comentario modificado por moderar (incidencias)',
            'description' => 'Recibe una notificación cuando un comentario modificado en una incidencia requiere tu aprobación',
        ],
        'communication_comment_under_moderation' => [
            'label' => 'Comentario por moderar (comunicados)',
            'description' => 'Recibe una notificación cuando un nuevo comentario en un comunicado requiere tu aprobación',
        ],
        'communication_comment_edited_under_moderation' => [
            'label' => 'Comentario modificado por moderar (comunicados)',
            'description' => 'Recibe una notificación cuando un comentario modificado en un comunicado requiere tu aprobación',
        ],
        'new_attachment' => [
            'label' => 'Nuevo adjunto',
            'description' => 'Recibe una notificación cuando se añaden archivos a una incidencia en la que participas',
        ],
        'attachment_approved' => [
            'label' => 'Adjunto aprobado',
            'description' => 'Recibe una notificación cuando un adjunto tuyo en espera es aprobado',
        ],
        'attachment_deleted' => [
            'label' => 'Adjunto eliminado',
            'description' => 'Recibe una notificación cuando un adjunto tuyo es eliminado por otro',
        ],
        'attachment_under_moderation' => [
            'label' => 'Adjunto por aprobar',
            'description' => 'Recibe una notificación cuando un nuevo adjunto requiere tu aprobación',
        ],
    ],
];