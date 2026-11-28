<?php

return [
    'required' => 'Completa el campo :attribute.',
    'present' => 'Incluye el campo :attribute.',
    'string' => 'Ingresa texto en :attribute.',
    'integer' => 'Ingresa un número entero para :attribute.',
    'array' => 'Los datos de :attribute deben enviarse como lista.',
    'boolean' => 'El estado ingresado para :attribute no es válido.',
    'email' => 'Ingresa una dirección de correo válida.',
    'unique' => 'Ya existe una cuenta con este correo.',
    'exists' => 'Selecciona una opción válida para :attribute.',
    'different' => 'Selecciona un docente diferente para :attribute.',
    'date_format' => 'Revisa el formato de :attribute.',
    'after' => 'La hora final debe ser posterior a la hora de inicio.',
    'max' => ['numeric' => ':attribute permite hasta :max puntos.', 'string' => ':attribute permite hasta :max caracteres.'],
    'min' => ['numeric' => ':attribute requiere al menos :min puntos.', 'string' => ':attribute requiere al menos :min caracteres.'],
    'size' => ['array' => 'La evaluación requiere :size criterios.'],
    'attributes' => [
        'student' => 'nombre del egresado', 'account' => 'número de cuenta', 'career' => 'carrera', 'topic' => 'tema',
        'professional_id' => 'asesor profesional', 'technical_id' => 'asesor técnico', 'jury_id' => 'tercer evaluador',
        'held_on' => 'fecha de asesoría', 'starts_at' => 'hora de inicio', 'ends_at' => 'hora final',
        'review' => 'aspectos revisados', 'observations' => 'observaciones', 'name' => 'nombre',
        'password' => 'contraseña', 'city' => 'ciudad', 'defense_date' => 'fecha de defensa', 'scores' => 'puntajes',
    ],
];
