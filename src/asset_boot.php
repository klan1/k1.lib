<?php
/**
 * k1.lib asset boot
 *
 * [Klan1-Developer IA] Added asset namespace registration and early boot.
 *
 * @license Apache-2.0
 */

\k1lib\html\asset_manager::register_namespace('lib', dirname(__DIR__) . '/resources/');
\k1lib\html\asset_manager::boot();
