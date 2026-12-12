<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

// Las pruebas no deben depender del .env de cada equipo: se da por cargado sin leerlo.
(new ReflectionProperty(Encuestas\Config::class, 'envLoaded'))->setValue(null, true);
