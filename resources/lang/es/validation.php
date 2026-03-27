<?php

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

    'accepted' => __tr('El campo :attribute debe ser aceptado.'),
    'active_url' => __tr('El :attribute no es una URL válida.'),
    'after' => __tr('El campo :attribute debe ser una fecha posterior a :date.'),
    'after_or_equal' => __tr('El campo :attribute debe ser una fecha posterior o igual a :date.'),
    'alpha' => __tr('El campo :attribute solo puede contener letras.'),
    'alpha_dash' => __tr('El campo :attribute solo puede contener letras, números, guiones y guiones bajos.'),
    'alpha_num' => __tr('El campo :attribute solo puede contener letras y números.'),
    'array' => __tr('El campo :attribute debe ser un arreglo.'),
    'before' => __tr('El campo :attribute debe ser una fecha anterior a :date.'),
    'before_or_equal' => __tr('El campo :attribute debe ser una fecha anterior o igual a :date.'),
    'between' => [
        'numeric' => __tr('El campo :attribute debe estar entre :min y :max.'),
        'file' => __tr('El campo :attribute debe estar entre :min y :max kilobytes.'),
        'string' => __tr('El campo :attribute debe estar entre :min y :max caracteres.'),
        'array' => __tr('El campo :attribute debe tener entre :min y :max elementos.'),
    ],
    'boolean' => __tr('El campo :attribute debe ser verdadero o falso.'),
    'confirmed' => __tr('La confirmación del campo :attribute no coincide.'),
    'date' => __tr('El campo :attribute no es una fecha válida.'),
    'date_equals' => __tr('El campo :attribute debe ser una fecha igual a :date.'),
    'date_format' => __tr('El campo :attribute no coincide con el formato :format.'),
    'different' => __tr('Los campos :attribute y :other deben ser diferentes.'),
    'digits' => __tr('El campo :attribute debe tener :digits dígitos.'),
    'digits_between' => __tr('El campo :attribute debe tener entre :min y :max dígitos.'),
    'dimensions' => __tr('El campo :attribute tiene dimensiones de imagen inválidas.'),
    'distinct' => __tr('El campo :attribute tiene un valor duplicado.'),
    'email' => __tr('El campo :attribute debe ser una dirección de correo válida.'),
    'ends_with' => __tr('El campo :attribute debe terminar con uno de los siguientes: :values.'),
    'exists' => __tr('El :attribute seleccionado no es válido.'),
    'file' => __tr('El campo :attribute debe ser un archivo.'),
    'filled' => __tr('El campo :attribute debe tener un valor.'),
    'gt' => [
        'numeric' => __tr('El campo :attribute debe ser mayor que :value.'),
        'file' => __tr('El campo :attribute debe ser mayor que :value kilobytes.'),
        'string' => __tr('El campo :attribute debe ser mayor que :value caracteres.'),
        'array' => __tr('El campo :attribute debe tener más de :value elementos.'),
    ],
    'gte' => [
        'numeric' => __tr('El campo :attribute debe ser mayor o igual a :value.'),
        'file' => __tr('El campo :attribute debe ser mayor o igual a :value kilobytes.'),
        'string' => __tr('El campo :attribute debe ser mayor o igual a :value caracteres.'),
        'array' => __tr('El campo :attribute debe tener :value elementos o más.'),
    ],
    'image' => __tr('El campo :attribute debe ser una imagen.'),
    'in' => __tr('El campo :attribute seleccionado no es válido.'),
    'in_array' => __tr('El campo :attribute no existe en :other.'),
    'integer' => __tr('El campo :attribute debe ser un número entero.'),
    'ip' => __tr('El campo :attribute debe ser una dirección IP válida.'),
    'ipv4' => __tr('El campo :attribute debe ser una dirección IPv4 válida.'),
    'ipv6' => __tr('El campo :attribute debe ser una dirección IPv6 válida.'),
    'json' => __tr('El campo :attribute debe ser una cadena JSON válida.'),
    'lt' => [
        'numeric' => __tr('El campo :attribute debe ser menor que :value.'),
        'file' => __tr('El campo :attribute debe ser menor que :value kilobytes.'),
        'string' => __tr('El campo :attribute debe ser menor que :value caracteres.'),
        'array' => __tr('El campo :attribute debe tener menos de :value elementos.'),
    ],
    'lte' => [
        'numeric' => __tr('El campo :attribute debe ser menor o igual a :value.'),
        'file' => __tr('El campo :attribute debe ser menor o igual a :value kilobytes.'),
        'string' => __tr('El campo :attribute debe ser menor o igual a :value caracteres.'),
        'array' => __tr('El campo :attribute no debe tener más de :value elementos.'),
    ],
    'max' => [
        'numeric' => __tr('El campo :attribute no debe ser mayor que :max.'),
        'file' => __tr('El campo :attribute no debe ser mayor que :max kilobytes.'),
        'string' => __tr('El campo :attribute no debe ser mayor que :max caracteres.'),
        'array' => __tr('El campo :attribute no debe tener más de :max elementos.'),
    ],
    'mimes' => __tr('El campo :attribute debe ser un archivo de tipo: :values.'),
    'mimetypes' => __tr('El campo :attribute debe ser un archivo de tipo: :values.'),
    'min' => [
        'numeric' => __tr('El campo :attribute debe ser al menos :min.'),
        'file' => __tr('El campo :attribute debe ser al menos :min kilobytes.'),
        'string' => __tr('El campo :attribute debe ser al menos :min caracteres.'),
        'array' => __tr('El campo :attribute debe tener al menos :min elementos.'),
    ],
    'multiple_of' => __tr('El campo :attribute debe ser múltiplo de :value'),
    'not_in' => __tr('El campo :attribute seleccionado no es válido.'),
    'not_regex' => __tr('El formato del campo :attribute no es válido.'),
    'numeric' => __tr('El campo :attribute debe ser un número.'),
    'password' => __tr('La contraseña es incorrecta.'),
    'present' => __tr('El campo :attribute debe estar presente.'),
    'regex' => __tr('El formato del campo :attribute no es válido.'),
    'required' => __tr('El campo :attribute es requerido.'),
    'required_if' => __tr('El campo :attribute es requerido cuando :other es :value.'),
    'required_unless' => __tr('El campo :attribute es requerido a menos que :other esté en :values.'),
    'required_with' => __tr('El campo :attribute es requerido cuando :values está presente.'),
    'required_with_all' => __tr('El campo :attribute es requerido cuando :values están presentes.'),
    'required_without' => __tr('El campo :attribute es requerido cuando :values no está presente.'),
    'required_without_all' => __tr('El campo :attribute es requerido cuando ninguno de :values está presente.'),
    'same' => __tr('Los campos :attribute y :other deben coincidir.'),
    'size' => [
        'numeric' => __tr('El campo :attribute debe ser :size.'),
        'file' => __tr('El campo :attribute debe ser :size kilobytes.'),
        'string' => __tr('El campo :attribute debe ser :size caracteres.'),
        'array' => __tr('El campo :attribute debe contener :size elementos.'),
    ],
    'starts_with' => __tr('El campo :attribute debe comenzar con uno de los siguientes: :values.'),
    'string' => __tr('El campo :attribute debe ser una cadena de texto.'),
    'timezone' => __tr('El campo :attribute debe ser una zona válida.'),
    'unique' => __tr('El campo :attribute ya ha sido tomado.'),
    'uploaded' => __tr('El archivo :attribute falló al cargarse.'),
    'url' => __tr('El formato del campo :attribute no es válido.'),
    'uuid' => __tr('El campo :attribute debe ser un UUID válido.'),

    /*
    |--------------------------------------------------------------------------
    | Custom Validation Language Lines
    |--------------------------------------------------------------------------
    |
    | Here you may specify custom validation messages for attributes using the
    | convention "attribute.rule" to name the lines. This makes it quick to
    | specify a specific custom language line for a given attribute rule.
    |
    */

    'custom' => [
        'confirmation_code' => [
            'captcha' => __tr('El código de confirmación no es válido.'),
            'attribute-name' => [
                'rule-name' => 'custom-message',
            ],
            'email' => [
                'unique_email' => __tr('El __attribute__ ya ha sido tomado.', [
                    '__attribute__' => ':attribute',
                ]),
                'unique_in_email_change_request' => __tr('El __attribute__ ya ha sido tomado para la solicitud de nuevo correo.', [
                    '__attribute__' => ':attribute',
                ]),
                'unique_client_member_email' => __tr('El __attribute__ ya ha sido tomado.', [
                    '__attribute__' => ':attribute',
                ]),
            ],
            'new_email' => [
                'unique_email' => __tr('El __attribute__ ya ha sido tomado.', [
                    '__attribute__' => ':attribute',
                ]),
            ],
            'custom_domain' => [
                'domain' => __tr('El formato del __attribute__ no es válido.', [
                    '__attribute__' => ':attribute',
                ]),
            ],
            'comment' => [
                'verify_comment' => __tr('El campo __attribute__ es requerido.', [
                    '__attribute__' => ':attribute',
                ]),
            ],
        ],

        'reactions' => [
            14 => [
                __tr('Ups... No se hicieron cambios!!'),
                __tr('Ups... Nada que procesar!!'),
                __tr("Parece que no modificaste nada!!"),
            ], // for reaction code 14
            15 => [
                __tr('Por favor espere, los archivos se están cargando...'),
                __tr('Por favor espere un momento, está en progreso...'),
            ], // for reaction code 15
            16 => __tr('Archivos cargados exitosamente'), // for reaction code 16
            4 => [
                __tr('Oh... no... Algo quedó inválido!!'),
                __tr('Ups... Errores de validación...!!'),
                __tr('Oh... parece inválido...!!'),
                __tr('Algo salió mal con la validación!!'),
            ], // for validation error
            1 => __tr('Solicitud procesada exitosamente'), // for request success
            6 => __tr('Acceso a solicitud inválido'), // for invalid request
            19 => __tr('Ups... algo salió mal en el servidor. Intente después de un tiempo!!'), // for request success
            20 => [
                __tr('Token de solicitud inválido. Por favor recargue la página e intente nuevamente!!'),
                __tr('Token de solicitud expirado. Por favor recargue la página e intente nuevamente!!'),
                'attribute-name' => [
                    'rule-name' => 'custom-message',
                ],
            ],

            /*
    |--------------------------------------------------------------------------
    | Custom Validation Attributes
    |--------------------------------------------------------------------------
    |
    | The following language lines are used to swap our attribute placeholder
    | with something more reader friendly such as "E-Mail Address" instead
    | of "email". This simply helps us make our message more expressive.
    |
    */

            'attributes' => [],
        ],
    ],
];
