<?php

/**
 * Constantes globales de configuración para la gestión de pedidos,
 * tarifas de envío, ubicación y catálogos de opciones.
 */

// Tarifa fija del servicio de envío a domicilio expresada en pesos colombianos (COP)
const COSTO_DOMICILIO_COP = 4000;

// Ubicación general usada como referencia para búsquedas o visualización en mapas
const UBICACION_LOCAL_MAPA = '684517, Barbosa, Santander, Colombia';

// Nota aclaratoria sobre la precisión de la ubicación mostrada al cliente
const UBICACION_LOCAL_REFERENCIA = 'Referencia aproximada de Barbosa, Santander (código postal 684517); no indica la dirección exacta del local.';

/**
 * Modalidades de entrega disponibles para un pedido.
 * La clave es el valor guardado en la base de datos y el valor es la etiqueta visible al usuario.
 */
const TIPOS_ENTREGA_PEDIDO = [
    'domicilio' => 'Domicilio',
    'recoger'   => 'Recoger en el local',
];

/**
 * Métodos de pago aceptados en la aplicación.
 */
const METODOS_PAGO_PEDIDO = [
    'efectivo' => 'Efectivo',
    'nequi'    => 'Nequi',
];

/**
 * Estados posibles en los que se puede encontrar el pago de un pedido.
 */
const ESTADOS_PAGO_PEDIDO = [
    'pendiente' => 'Pendiente',
    'pagado'    => 'Pagado',
];
