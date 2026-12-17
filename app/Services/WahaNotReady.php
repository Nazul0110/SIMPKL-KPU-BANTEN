<?php
namespace App\Services;
/** Only raised BEFORE the sendText request has been attempted. */
final class WahaNotReady extends \RuntimeException {}
