<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
// Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.

return [
    /*
    |--------------------------------------------------------------------------
    | Authentication Language Lines
    |--------------------------------------------------------------------------
    |
    | The following language lines are used during authentication for various
    | messages that we need to display to the user. You are free to modify
    | these language lines according to your application's requirements.
    |
    */

    'failed'                    => 'Las credenciales introducidas son incorrectas.',
    'suspended'                 => 'Tu cuenta ha sido suspendida. Contacta con el administrador de la finca.',
    'password'                  => 'La contraseña introducida es incorrecta.',
    'throttle'                  => 'Demasiados intentos fallidos. Inténtalo de nuevo en :seconds segundos.',
    'reset_link_sent'           => 'Se enviará un enlace de restablecimiento a la dirección de correo electrónico si existe una cuenta asociada.',
    'not_authenticated'         => 'El usuario no está autenticado o falta un perfil asociado.',
    'missing_2fa_code'          => 'Introduce un código de autenticación de dos factores válido.',
    'invalid_2fa_code'          => 'El código de autenticación de dos factores proporcionado no es válido.',
    'invalid_2fa_recovery_code' => 'El código de recuperación de autenticación de dos factores proporcionado no es válido.',
    'too_many_2fa_attempts'     => 'Demasiados intentos de autenticación de dos factores. Inténtalo de nuevo en :seconds segundos.',
    'two_factor_expired'        => 'La verificación del código ha caducado: introduce de nuevo email y contraseña.',
    'two_factor_restart'        => 'Demasiados códigos erróneos: introduce de nuevo email y contraseña.',
    'two_factor_key_changed'    => 'La clave de esta instalación ha cambiado: el código no se puede comprobar. Quien gestiona la instalación tiene que volver a poner la clave anterior.',
    'two_factor_key_restart'    => 'La clave de esta instalación ha cambiado: introduce de nuevo tu email y contraseña.',
    
    /* ------------------------------------------------------------------
     | Headers, Titles and Descriptions
     | ------------------------------------------------------------------ */
    'header' => [
        'login' => [
            'head'        => 'Iniciar sesión',
            'title'       => 'Inicia sesión en tu cuenta',
            'description' => 'Introduce tu correo electrónico y contraseña para iniciar sesión',
        ],
        'forgot_password' => [
            'head'        => 'Restablecer contraseña',
            'title'       => 'Restablecer contraseña',
            'description' => 'Introduce tu dirección de correo electrónico para recibir el enlace de restablecimiento de contraseña',
        ],
        'confirm_password' => [
            'head'        => 'Confirmar contraseña',
            'title'       => 'Confirma tu contraseña',
            'description' => 'Esta es un área segura. Confirma tu contraseña antes de continuar.',
        ],
        'register' => [
            'head'        => 'Registrarse',
            'title'       => 'Crear una cuenta',
            'description' => 'Introduce tus datos para crear una nueva cuenta',
        ],
        'reset_password' => [
            'head'        => 'Restablecer contraseña',
            'title'       => 'Restablecer contraseña',
            'description' => 'Introduce tu nueva contraseña',
        ],
        'two_factor_challenge' => [
            'head'                             => 'Autenticación de dos factores',
            'title_authentication_code'        => 'Código de autenticación',
            'title_recovery_code'              => 'Código de recuperación',
            'description_authentication_code'  => 'Introduce el código de autenticación proporcionado por tu aplicación de autenticación.',
            'description_recovery_code'        => 'Confirma el acceso a tu cuenta introduciendo uno de tus códigos de recuperación de emergencia.',
        ],
        'verification_notice' => [
            'head'        => 'Verificación de correo electrónico',
            'title'       => 'Verificar dirección de correo electrónico',
            'description' => 'Verifica tu dirección de correo electrónico haciendo clic en el enlace que te enviamos.',
        ],
        'invitation_register' => [
            'head'        => 'Registrarse',
            'title'       => 'Crear una cuenta',
            'description' => 'Introduce tus datos para crear una nueva cuenta',
        ],
        'set_password' => [
            'head'        => 'Establecer contraseña',
            'title'       => 'Restablecer contraseña',
            'description' => 'Establece una nueva contraseña',
        ],
    ],
    
    /* ------------------------------------------------------------------
     | Labels for form fields
     | ------------------------------------------------------------------ */
    'label' => [
        'login' => [
            'email'    => 'Correo electrónico',
            'password' => 'Contraseña',
            'remember' => 'Recuérdame',
        ],
        'confirm_password' => [
            'password' => 'Contraseña',
        ],
        'register' => [
            'name'                  => 'Nombre completo',
            'email'                 => 'Correo electrónico',
            'password'              => 'Contraseña',
            'password_confirmation' => 'Confirmar contraseña',
        ],
        'reset_password' => [
            'email'                 => 'Correo electrónico',
            'password'              => 'Contraseña',
            'password_confirmation' => 'Confirmar contraseña',
        ],
        'two_factor_challenge' => [
            'code'          => 'Código de autenticación',
            'recovery_code' => 'Código de recuperación',
        ],
        'invitation_register' => [
            'name'                  => 'Nombre completo',
            'email'                 => 'Correo electrónico',
            'password'              => 'Contraseña',
            'password_confirmation' => 'Confirmar contraseña',
        ],
        'set_password' => [
            'email'                 => 'Correo electrónico',
            'password'              => 'Contraseña',
            'password_confirmation' => 'Confirmar contraseña',
        ],
    ],
    
    /* ------------------------------------------------------------------
     | Buttons
     | ------------------------------------------------------------------ */
    'button' => [
        'login'                => 'Iniciar sesión',
        'forgot_password'      => 'Enviar enlace de restablecimiento',
        'confirm_password'     => 'Confirmar contraseña',
        'register'             => 'Crear cuenta',
        'reset_password'       => 'Restablecer contraseña',
        'two_factor_challenge' => 'Continuar',
        'verification_notice'  => 'Reenviar correo de verificación',
        'logout'               => 'Cerrar sesión',
        'invitation_register'  => 'Crear cuenta',
        'set_password'         => 'Guardar contraseña',
    ],
    
    /* ------------------------------------------------------------------
     | Placeholders for inputs
     | ------------------------------------------------------------------ */
    'placeholder' => [
        'login' => [
            'email'    => 'ejemplo@correo.com',
            'password' => 'Introduce tu contraseña',
        ],
        'confirm_password' => [
            'password' => 'Introduce tu contraseña',
        ],
        'register' => [
            'name'                  => 'Nombre completo',
            'email'                 => 'correo@ejemplo.com',
            'password'              => 'Contraseña',
            'password_confirmation' => 'Confirmar contraseña',
        ],
        'reset_password' => [
            'password'              => 'Contraseña',
            'password_confirmation' => 'Confirmar contraseña',
        ],
        'two_factor_challenge' => [
            'recovery_code' => 'Introduce el código de recuperación',
        ],
        'invitation_register' => [
            'name'                  => 'Nombre completo',
            'password'              => 'Contraseña',
            'password_confirmation' => 'Confirmar contraseña',
        ],
        'set_password' => [
            'password'              => 'Contraseña',
            'password_confirmation' => 'Confirmar contraseña',
        ],
    ],
    
    /* ------------------------------------------------------------------
     | Links
     | ------------------------------------------------------------------ */
    'link' => [
        'forgot_password' => '¿Olvidaste tu contraseña?',
        'register'        => 'Registrarse',
        'no_account'      => '¿Aún no tienes una cuenta?',
        'back_to_login'   => 'iniciar sesión',
        'or_back_to_login'=> 'O vuelve a',
        'have_account'    => '¿Ya tienes una cuenta?',
        'login'           => 'Iniciar sesión',
        'logout'          => 'Cerrar sesión',
        'two_factor_challenge' => [
            'toggle_authentication_code' => 'iniciar sesión con un código de autenticación',
            'toggle_recovery_code'       => 'iniciar sesión con un código de recuperación',
            'or'                         => 'o puedes',
        ],
    ],

    /* ------------------------------------------------------------------
     | Hints next to form fields
     | ------------------------------------------------------------------ */
    'hint' => [
        // La lunghezza minima di ogni password nuova (Coda 262): `Password::defaults()`.
        'password_min' => 'Al menos 10 caracteres.',
    ],

    /* ------------------------------------------------------------------
     | La ventana que vuelve a pedir la contraseña (Coda 404): aparece sobre la
     | página cuando una acción sensible la exige, y la acción se reanuda sola.
     | ------------------------------------------------------------------ */
    'confirm_password_dialog' => [
        'title'          => 'Confirma tu contraseña',
        'description'    => 'Para continuar, vuelve a escribir tu contraseña. Tras confirmar, la acción que pediste se reanuda sola, sin tener que reescribir nada. Si cancelas, no se ejecuta y lo que escribiste queda como está.',
        'cancel'         => 'Cancelar',
        'confirm'        => 'Confirmar',
        'too_many'       => 'Demasiados intentos en poco tiempo: vuelve a intentarlo en un minuto.|Demasiados intentos en poco tiempo: vuelve a intentarlo en :count minutos.',
        'too_many_later' => 'Demasiados intentos en poco tiempo: vuelve a intentarlo más tarde.',
        'error_generic'  => 'No se pudo comprobar la contraseña. Inténtalo de nuevo.',
        'session_ended'  => 'La sesión ha caducado: recarga la página y, si hace falta, inicia sesión de nuevo.',
    ],

    /* ------------------------------------------------------------------
     | Status Messages
     | ------------------------------------------------------------------ */
    'status' => [
        'verification_link_sent' => 'Se ha enviado un nuevo enlace de verificación a la dirección de correo electrónico utilizada durante el registro.',
        'verification_required'  => 'Verifica tu dirección de correo electrónico para continuar.',
        'already_verified'       => 'Tu dirección de correo electrónico ya ha sido verificada.',
    ],
];
