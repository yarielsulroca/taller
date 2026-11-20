<?php

return [
    'tesseract_cmd' => env('TESSERACT_CMD'),
    'python_cmd' => env('TALLER_PYTHON_CMD'),
    'cumplimiento_minutos' => (int) env('TALLER_CUMPLIMIENTO_MINUTOS', 15),
    'comprobante_pendiente_dias' => (int) env('TALLER_COMPROBANTE_PENDIENTE_DIAS', 3),
    /** Días que una notificación leída sigue en la campana/listado. El registro no se borra. */
    'notificaciones_leidas_dias' => (int) env('TALLER_NOTIFICACIONES_LEIDAS_DIAS', 7),
];
