<?php
/**
 * Redirigir todas las solicitudes al directorio public/
 */
header('Location: /api-cdas/public/' . ltrim($_SERVER['REQUEST_URI'], '/api-cdas/'));
exit;

