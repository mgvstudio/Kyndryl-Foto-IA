<?php
/**
 * Cartas de la Lotería del Despecho.
 * 'escena' se envía a la IA; 'titulo' se imprime en la carta con la tipografía Everett (nunca lo genera la IA).
 */
function cartas(): array
{
    return [
        1  => ['titulo' => 'El Ardido',          'emoji' => '🔥', 'escena' => 'la persona con expresión de ardor y celos mirando su celular, rodeada de pequeñas llamas estilizadas, cejas fruncidas, ambiente de cantina'],
        2  => ['titulo' => 'La Despechada',      'emoji' => '💔', 'escena' => 'la persona con lágrimas dramáticas de telenovela, sosteniendo un caballito de tequila, con un mariachi tocando al fondo'],
        3  => ['titulo' => 'El Corazón Partido', 'emoji' => '❤️‍🩹', 'escena' => 'la persona sosteniendo con ambas manos un enorme corazón rojo partido en dos, con una curita, mirada melancólica'],
        4  => ['titulo' => 'El Visto',           'emoji' => '📱', 'escena' => 'la persona mirando incrédula la pantalla de su celular que no recibe respuesta, con telarañas alrededor del teléfono y un reloj de arena'],
        5  => ['titulo' => 'La Serenata',        'emoji' => '🎸', 'escena' => 'la persona cantando con guitarra y el corazón en la mano bajo un balcón con la ventana cerrada, de noche con luna'],
        6  => ['titulo' => 'El Mariachi Llorón', 'emoji' => '🎺', 'escena' => 'la persona vestida de charro con sombrero de mariachi, cantando a todo pulmón mientras llora a mares'],
        7  => ['titulo' => 'La Rockola',         'emoji' => '🎶', 'escena' => 'la persona recargada en una rockola vintage iluminada, eligiendo canciones de ardor, con notas musicales flotando'],
        8  => ['titulo' => 'El Que Se Fue',      'emoji' => '🧳', 'escena' => 'la persona con maleta en mano caminando hacia el atardecer en un camino de terracería, volteando hacia atrás con nostalgia'],
        9  => ['titulo' => 'La Luna Sola',       'emoji' => '🌙', 'escena' => 'la persona sentada sobre una luna creciente gigante, abrazando sus rodillas, suspirando bajo un cielo estrellado'],
        10 => ['titulo' => 'El Brindis',         'emoji' => '🥃', 'escena' => 'la persona levantando una copa en un brindis "por los que ya no están", con sonrisa resignada y confeti cayendo'],
        11 => ['titulo' => 'La Rosa Marchita',   'emoji' => '🥀', 'escena' => 'la persona sosteniendo una rosa roja marchita con pétalos cayendo, expresión de poeta incomprendido'],
        12 => ['titulo' => 'El Valiente',        'emoji' => '💪', 'escena' => 'la persona con pose heroica de superación del despecho, sacudiéndose el pasado, rompiendo una cadena con forma de corazón, rayos de sol detrás'],
    ];
}
