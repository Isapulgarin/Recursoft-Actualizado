<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/_cuentas.php';
$usuarioSesion = rs_requiere_admin();
rs_cuentas_procesar('Administrador', 'dashboardAD/administradores.php', $usuarioSesion);
