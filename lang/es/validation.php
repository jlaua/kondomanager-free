<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
// Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.

return [

    /*
    |--------------------------------------------------------------------------
    | Validation Language Lines
    |--------------------------------------------------------------------------
    |
    | The following language lines contain the default error messages used by
    | the validator class. Some of these rules have multiple versions such
    | as the size rules. Feel free to tweak each of these messages here.
    |
    */

    'accepted' => 'El campo :attribute debe ser aceptado.',
    'accepted_if' => 'El campo :attribute debe ser aceptado cuando :other es :value.',
    'active_url' => 'El campo :attribute no contiene una URL válida.',
    'after' => 'El campo :attribute debe ser una fecha posterior a :date.',
    'after_or_equal' => 'El campo :attribute debe ser una fecha posterior o igual a :date.',
    'alpha' => 'El campo :attribute solo puede contener letras.',
    'alpha_dash' => 'El campo :attribute solo puede contener letras, números, guiones y guiones bajos.',
    'alpha_num' => 'El campo :attribute solo puede contener letras y números.',
    'array' => 'El campo :attribute debe ser un arreglo.',
    'ascii' => 'El campo :attribute solo debe contener caracteres alfanuméricos y símbolos de un solo byte.',
    'before' => 'El campo :attribute debe ser una fecha anterior a :date.',
    'before_or_equal' => 'El campo :attribute debe ser una fecha anterior o igual a :date.',
    'between' => [
        'array' => 'El campo :attribute debe contener entre :min y :max elementos.',
        'file' => 'El campo :attribute debe pesar entre :min y :max kilobytes.',
        'numeric' => 'El campo :attribute debe estar entre :min y :max.',
        'string' => 'El campo :attribute debe tener entre :min y :max caracteres.',
    ],
    'boolean' => 'El campo :attribute debe ser verdadero o falso.',
    'can' => 'El campo :attribute contiene un valor no autorizado.',
    'confirmed' => 'La confirmación de :attribute no coincide.',
    'current_password' => 'La contraseña proporcionada es incorrecta.',
    'date' => 'El campo :attribute no es una fecha válida.',
    'date_equals' => 'El campo :attribute debe ser una fecha igual a :date.',
    'date_format' => 'El campo :attribute no coincide con el formato :format.',
    'decimal' => 'El campo :attribute debe tener :decimal decimales.',
    'declined' => 'El campo :attribute debe ser rechazado.',
    'declined_if' => 'El campo :attribute debe ser rechazado cuando :other es :value.',
    'different' => 'Los campos :attribute y :other deben ser diferentes.',
    'digits' => 'El campo :attribute debe tener :digits dígitos.',
    'digits_between' => 'El campo :attribute debe tener entre :min y :max dígitos.',
    'dimensions' => 'El campo :attribute tiene dimensiones de imagen no válidas.',
    'distinct' => 'El campo :attribute tiene valores duplicados.',
    'doesnt_end_with' => 'El campo :attribute no debe terminar con uno de los siguientes valores: :values.',
    'doesnt_start_with' => 'El campo :attribute no debe comenzar con uno de los siguientes valores: :values.',
    'email' => 'El campo :attribute debe ser una dirección de correo electrónico válida.',
    'ends_with' => 'El campo :attribute debe terminar con uno de los siguientes valores: :values.',
    'enum' => 'El valor seleccionado en :attribute no es válido.',
    'exists' => 'El valor seleccionado en :attribute no es válido.',
    'extensions' => 'El campo :attribute debe tener una de las siguientes extensiones: :values.',
    'file' => 'El campo :attribute debe ser un archivo.',
    'filled' => 'El campo :attribute debe tener un valor.',
    'gt' => [
        'array' => 'El campo :attribute debe contener más de :value elementos.',
        'file' => 'El campo :attribute debe pesar más de :value kilobytes.',
        'numeric' => 'El campo :attribute debe ser mayor que :value.',
        'string' => 'El campo :attribute debe contener más de :value caracteres.',
    ],
    'gte' => [
        'array' => 'El campo :attribute debe contener al menos :value elementos.',
        'file' => 'El campo :attribute debe pesar al menos :value kilobytes.',
        'numeric' => 'El campo :attribute debe ser mayor o igual que :value.',
        'string' => 'El campo :attribute debe contener al menos :value caracteres.',
    ],
    'hex_color' => 'El campo :attribute debe ser un color hexadecimal válido.',
    'image' => 'El campo :attribute debe ser una imagen.',
    'in' => 'El valor seleccionado en :attribute no es válido.',
    'in_array' => 'El campo :attribute no existe en :other.',
    'integer' => 'El campo :attribute debe ser un número entero.',
    'ip' => 'El campo :attribute debe ser una dirección IP válida.',
    'ipv4' => 'El campo :attribute debe ser una dirección IPv4 válida.',
    'ipv6' => 'El campo :attribute debe ser una dirección IPv6 válida.',
    'json' => 'El campo :attribute debe contener una cadena JSON válida.',
    'list' => 'El campo :attribute debe ser una lista.',
    'lowercase' => 'El campo :attribute debe estar en minúsculas.',
    'lt' => [
        'array' => 'El campo :attribute debe contener menos de :value elementos.',
        'file' => 'El campo :attribute debe pesar menos de :value kilobytes.',
        'numeric' => 'El campo :attribute debe ser menor que :value.',
        'string' => 'El campo :attribute debe contener menos de :value caracteres.',
    ],
    'lte' => [
        'array' => 'El campo :attribute no debe contener más de :value elementos.',
        'file' => 'El campo :attribute debe pesar como máximo :value kilobytes.',
        'numeric' => 'El campo :attribute debe ser menor o igual que :value.',
        'string' => 'El campo :attribute no debe contener más de :value caracteres.',
    ],
    'mac_address' => 'El campo :attribute debe ser una dirección MAC válida.',
    'max' => [
        'array' => 'El campo :attribute no puede contener más de :max elementos.',
        'file' => 'El campo :attribute no puede pesar más de :max kilobytes.',
        'numeric' => 'El campo :attribute no puede ser mayor que :max.',
        'string' => 'El campo :attribute no puede tener más de :max caracteres.',
    ],
    'max_digits' => 'El campo :attribute no puede contener más de :max dígitos.',
    'mimes' => 'El campo :attribute debe ser un archivo de tipo: :values.',
    'mimetypes' => 'El campo :attribute debe ser un archivo de tipo: :values.',
    'min' => [
        'array' => 'El campo :attribute debe tener al menos :min elementos.',
        'file' => 'El campo :attribute debe pesar al menos :min kilobytes.',
        'numeric' => 'El campo :attribute debe ser al menos :min.',
        'string' => 'El campo :attribute debe contener al menos :min caracteres.',
    ],
    'min_digits' => 'El campo :attribute debe tener al menos :min dígitos.',
    'missing' => 'El campo :attribute debe estar ausente.',
    'missing_if' => 'El campo :attribute debe estar ausente cuando :other es :value.',
    'missing_unless' => 'El campo :attribute debe estar ausente a menos que :other sea :value.',
    'missing_with' => 'El campo :attribute debe estar ausente cuando :values está presente.',
    'missing_with_all' => 'El campo :attribute debe estar ausente cuando :values están presentes.',
    'multiple_of' => 'El campo :attribute debe ser un múltiplo de :value.',
    'not_in' => 'El valor seleccionado en :attribute no es válido.',
    'not_regex' => 'El formato de :attribute no es válido.',
    'numeric' => 'El campo :attribute debe ser un número.',
    'password' => [
        'letters' => 'El campo :attribute debe contener al menos una letra.',
        'mixed' => 'El campo :attribute debe contener al menos una letra mayúscula y una minúscula.',
        'numbers' => 'El campo :attribute debe contener al menos un número.',
        'symbols' => 'El campo :attribute debe contener al menos un símbolo.',
        'uncompromised' => 'El valor de :attribute aparece en una filtración de datos. Elige un :attribute diferente.',
    ],
    'present' => 'El campo :attribute debe estar presente.',
    'present_if' => 'El campo :attribute debe estar presente cuando :other es :value.',
    'present_unless' => 'El campo :attribute debe estar presente a menos que :other sea :value.',
    'present_with' => 'El campo :attribute debe estar presente cuando :values está presente.',
    'present_with_all' => 'El campo :attribute debe estar presente cuando :values están presentes.',
    'prohibited' => 'El campo :attribute está prohibido.',
    'prohibited_if' => 'El campo :attribute está prohibido cuando :other es :value.',
    'prohibited_unless' => 'El campo :attribute está prohibido a menos que :other esté en :values.',
    'prohibits' => 'El campo :attribute prohíbe que :other esté presente.',
    'regex' => 'El formato de :attribute no es válido.',
    'required' => 'El campo :attribute es obligatorio.',
    'required_array_keys' => 'El campo :attribute debe contener entradas para: :values.',
    'required_if' => 'El campo :attribute es obligatorio cuando :other es :value.',
    'required_if_accepted' => 'El campo :attribute es obligatorio cuando :other es aceptado.',
    'required_unless' => 'El campo :attribute es obligatorio a menos que :other esté en :values.',
    'required_with' => 'El campo :attribute es obligatorio cuando :values está presente.',
    'required_with_all' => 'El campo :attribute es obligatorio cuando :values están presentes.',
    'required_without' => 'El campo :attribute es obligatorio cuando :values no está presente.',
    'required_without_all' => 'El campo :attribute es obligatorio cuando ninguno de :values está presente.',
    'same' => 'Los campos :attribute y :other deben coincidir.',
    'size' => [
        'array' => 'El campo :attribute debe contener :size elementos.',
        'file' => 'El campo :attribute debe pesar :size kilobytes.',
        'numeric' => 'El campo :attribute debe ser :size.',
        'string' => 'El campo :attribute debe tener :size caracteres.',
    ],
    'starts_with' => 'El campo :attribute debe comenzar con uno de los siguientes valores: :values.',
    'string' => 'El campo :attribute debe ser una cadena de texto.',
    'timezone' => 'El campo :attribute debe ser una zona horaria válida.',
    'unique' => 'El campo :attribute ya está en uso.',
    'caricamento_interrotto' => 'La subida se interrumpió antes de completarse, y no por el tamaño del archivo. Suele ser el disco del servidor lleno, una carpeta temporal sin permisos de escritura o la conexión caída a medias. Inténtalo de nuevo; si se repite, el problema está en el servidor.',
    'corpo_troppo_grande' => 'El archivo que estás subiendo supera el límite global de este servidor (:limite): la petición se descartó antes de llegar a la aplicación, y por eso puede parecer una sesión caducada. Pide a quien gestiona el servidor que aumente post_max_size (además de upload_max_filesize), o sube un archivo más pequeño.',
    'uploaded' => 'No se ha podido subir :attribute: el archivo supera el límite de este servidor (:limite). Pide a quien lo gestiona que aumente upload_max_filesize y post_max_size, o sube un archivo más pequeño.',
    'uppercase' => 'El campo :attribute debe estar en mayúsculas.',
    'url' => 'El campo :attribute debe ser una URL válida.',
    'ulid' => 'El campo :attribute debe ser un ULID válido.',
    'uuid' => 'El campo :attribute debe ser un UUID válido.',

    /*
    |--------------------------------------------------------------------------
    | Custom Validation Language Lines
    |--------------------------------------------------------------------------
    */

    'custom' => [
        'roles' => [
            'not_allowed' => 'No puedes asignar este rol: quien no es administrador asigna solo los roles «utente» y «fornitore».',
            'last_admin' => 'Este es el último administrador activo: cambiar su rol dejaría la instalación sin nadie que pueda gestionarla.',
            'privileged_target' => 'Solo un administrador puede cambiar los roles de esta cuenta: tiene un rol distinto de «utente» y «fornitore», o permisos adicionales que tú no tienes.',
        ],
        'permissions' => [
            'not_allowed' => 'No puedes conceder un permiso que tú mismo no tienes.',
            'admin_panel_only_admin' => '«Acceso al panel de administrador» abre la gestión de todos los edificios: solo un administrador puede concederlo.',
            'privileged_target' => 'Solo un administrador puede cambiar los permisos adicionales de esta cuenta: tiene un rol distinto de «utente» y «fornitore», o permisos adicionales que tú no tienes.',
        ],
        'default_user_role' => [
            'only_admin' => 'Solo un administrador puede cambiar el rol predeterminado para nuevos usuarios.',
        ],
        'email' => [
            'required' => 'El campo :attribute es obligatorio.',
            'unique' => 'El campo :attribute ya está en uso.',
            'lowercase' => 'El campo :attribute debe estar en minúsculas.',
            'email' => 'El campo :attribute debe ser una dirección de correo electrónico válida.',
            'unique_email_across_tables' => 'Esta dirección de correo electrónico ya está en uso.',
            'privileged_target' => 'Solo un administrador puede cambiar el email de esta cuenta: tiene un rol distinto de «utente» y «fornitore», o permisos adicionales que tú no tienes.',
            'own_from_profile' => 'Tu email no se cambia aquí: cámbialo desde tu perfil, donde hace falta la contraseña actual.',
            'unique_email_across_tables_in' => 'Esta dirección de email ya está en uso: figura en :dove.',
            'sorgenti' => [
                'anagrafiche' => 'una ficha de persona',
                'fornitori'   => 'otro proveedor',
                'condomini'   => 'una comunidad',
            ],
        ],
        'email_secondaria' => [
            'required' => 'El campo :attribute es obligatorio.',
            'unique' => 'El campo :attribute ya está en uso.',
            'lowercase' => 'El campo :attribute debe estar en minúsculas.',
            'email' => 'El campo :attribute debe ser una dirección de correo electrónico válida.'
        ],
        'ruolo' => [
            'required_with' => 'Elige también el rol del representante',
        ],
        'codice_ateco' => [
            'max' => 'Escribe solo el código, sin la descripción — por ejemplo 43.22.01.',
        ],
        'pec' => [
            'required' => 'El campo :attribute es obligatorio.',
            'unique' => 'El campo :attribute ya está en uso.',
            'lowercase' => 'El campo :attribute debe estar en minúsculas.',
            'email' => 'El campo :attribute debe ser una dirección de correo electrónico válida.',
            'different' => 'El email certificado debe ser distinto del email ordinario: si la empresa tiene una sola dirección, deja vacío uno de los dos campos.',
        ],
        'name' => [
            'required' => 'El campo :attribute es obligatorio.'
        ],
        'password' => [
            'required' => 'El campo :attribute es obligatorio.',
            'confirmed' => 'La confirmación de :attribute no coincide.'
        ],
        'building' => [
            'required' => 'El campo :attribute es obligatorio.',
            'unique' => 'Ya existe un edificio registrado con este :attribute.',
            'codice_fiscale' => [
                'required' => 'El campo :attribute es obligatorio.',
                'unique' => 'Ya existe un edificio registrado con este :attribute.'
            ]
        ],
        'anagrafica' => [
            'after:today' => 'El campo :attribute debe ser posterior a hoy.',
            'before:today' => 'El campo :attribute debe ser anterior a hoy.',
            'codice_fiscale' => [
                'unique' => 'Ya existe un residente registrado con este :attribute.'
            ]
        ],
        'evento' => [
            'after_or_equal:today' => 'El campo :attribute debe ser igual o posterior a hoy.',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Custom Validation Attributes
    |--------------------------------------------------------------------------
    */

    'attributes' => [
        // Gli allegati di segnalazioni, comunicazioni e commenti: il messaggio nomina l'allegato, non il campo «allegati.0».
        'allegati' => 'adjuntos',
        'allegati.*' => 'adjunto',
        'email' => 'correo electrónico',
        'emails' => 'direcciones de correo electrónico',
        'buildings' => 'condominios',
        'email_secondaria' => 'correo electrónico secundario',
        'pec' => 'correo electrónico certificado',
        'name' => 'nombre completo',
        'building' => [
            'nome' => 'nombre',
            'roles' => 'roles'
        ],
        'user' => [
            'roles' => 'rol'
        ],
        'anagrafica' => [
            'nome' => 'nombre completo de la ficha',
            'indirizzo' => 'dirección de la ficha',
            'scadenza_documento' => 'fecha de vencimiento del documento',
            'data_nascita' => 'fecha de nacimiento',
            'codice_fiscale' => 'código fiscal'
        ],
        'ruoli' => [
            'name' => 'nombre del rol',
            'description' => 'descripción del rol',
        ],
        'comunicazioni' => [
            'subject' => 'asunto',
            'description' => 'descripción',
            'is_published' => 'estado',
            'priority' => 'prioridad',
            'stato' => 'estado de la comunicación',
            'condomini_ids' => 'edificios',
            'data_programmata' => 'fecha de publicación',
        ],
        'segnalazioni' => [
            'subject' => 'asunto de la incidencia',
            'description' => 'descripción de la incidencia',
            'is_published' => 'estado de la incidencia',
            'priority' => 'prioridad de la incidencia',
            'stato' => 'estado de la incidencia',
            'condominio_id' => 'edificio',
        ],
        'documenti' => [
            'name' => 'nombre',
            'description' => 'descripción',
            'is_published' => 'estado del documento',
            'condomini_ids' => 'edificios',
            'category_id' => 'categoría',
            'categorie' => 'categorías',
        ],
        'categorie' => [
            'name' => 'nombre',
            'description' => 'descripción',
        ],
        'eventi' => [
            'title' => 'título',
            'description' => 'descripción',
            'start_time' => 'fecha de inicio',
            'end_time' => 'fecha de fin',
            'category_id' => 'categoría',
            'recurrence_until' => 'fecha de fin de recurrencia',
            'condomini_ids' => 'edificios',
            'visibility' => 'estado de publicación',
        ],
        'palazzine' => [
            'name' => 'nombre del bloque',
            'description' => 'descripción del bloque',
        ],
        'scale' => [
            'name' => 'nombre de la escalera',
            'description' => 'descripción de la escalera',
        ],
        'immobili' => [
            'tipologia_id' => 'tipo de inmueble',
        ],

    ],

];
