<?php
declare(strict_types=1);
require_once __DIR__ . '/_auth.php';
require_once dirname(__DIR__) . '/lib/http.php';
geocad_method('GET');
$curl = extension_loaded('curl');
$xml = class_exists('DOMDocument');
$sqlite = class_exists('PDO') && in_array('sqlite', PDO::getAvailableDrivers(), true);
$features = ['catasto' => $curl && extension_loaded('gd'), 'search' => $curl && $xml,
    'snap' => $curl && $xml, 'toknav' => $sqlite && class_exists('ZipArchive')];
geocad_json(['backend' => 'php', 'version' => 3, 'features' => $features]);
