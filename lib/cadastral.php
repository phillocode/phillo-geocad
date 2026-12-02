<?php
declare(strict_types=1);
require_once __DIR__ . '/http.php';

function geocad_xml(string $xml): DOMDocument {
    if (stripos($xml, '<!DOCTYPE') !== false || stripos($xml, '<!ENTITY') !== false) {
        throw new RuntimeException('Risposta catastale non valida');
    }
    $previous = libxml_use_internal_errors(true);
    try {
        $doc = new DOMDocument();
        if (!$doc->loadXML($xml, LIBXML_NONET | LIBXML_NOBLANKS)) {
            throw new RuntimeException('Risposta catastale non leggibile');
        }
        if (str_contains($doc->documentElement->localName, 'Exception')) {
            throw new RuntimeException('Il servizio catastale non può completare la richiesta');
        }
        return $doc;
    } finally {
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
    }
}

function geocad_gml_paths(DOMNode $node, int $minimum = 2): array {
    $paths = [];
    $xpath = new DOMXPath($node instanceof DOMDocument ? $node : $node->ownerDocument);
    foreach ($xpath->query('.//*[local-name()="posList"]', $node) as $list) {
        $text = trim($list->textContent);
        if ($text === '') { continue; }
        $values = preg_split('/\s+/', $text);
        $dimension = (int)($list->getAttribute('srsDimension') ?: '2');
        if (!in_array($dimension, [2, 3], true) || count($values) % $dimension !== 0) { continue; }
        $path = [];
        $valid = true;
        for ($i = 0; $i < count($values); $i += $dimension) {
            $lat = geocad_finite_number($values[$i]);
            $lng = geocad_finite_number($values[$i + 1]);
            if ($lat === null || $lng === null || $lat < 30 || $lat > 50 || $lng < 5 || $lng > 20) {
                $valid = false; break;
            }
            $path[] = ['lat' => $lat, 'lng' => $lng];
        }
        if ($valid && count($path) >= $minimum) { $paths[] = $path; }
    }
    return $paths;
}

function geocad_member_text(DOMXPath $xpath, DOMNode $node, string $localName): string {
    $result = $xpath->query('.//*[local-name()="' . $localName . '"]', $node)->item(0);
    return $result ? trim($result->textContent) : '';
}

function geocad_parcels(string $xml): array {
    $doc = geocad_xml($xml);
    $xpath = new DOMXPath($doc);
    $out = [];
    foreach ($xpath->query('//*[local-name()="member"]/*') as $member) {
        $low = preg_split('/\s+/', geocad_member_text($xpath, $member, 'lowerCorner'));
        $high = preg_split('/\s+/', geocad_member_text($xpath, $member, 'upperCorner'));
        if (count($low) !== 2 || count($high) !== 2) { continue; }
        $corners = array_map('geocad_finite_number', array_merge($low, $high));
        if (in_array(null, $corners, true)) { continue; }
        [$a, $b, $c, $d] = $corners;
        if (min($a, $c) < 30 || max($a, $c) > 50 || min($b, $d) < 5 || max($b, $d) > 20) { continue; }
        $out[] = ['localId' => geocad_member_text($xpath, $member, 'INSPIREID_LOCALID'),
            'ref' => geocad_member_text($xpath, $member, 'NATIONALCADASTRALREFERENCE'),
            'label' => geocad_member_text($xpath, $member, 'LABEL'),
            'administrativeUnit' => geocad_member_text($xpath, $member, 'ADMINISTRATIVEUNIT'),
            'bounds' => ['south' => min($a, $c), 'west' => min($b, $d), 'north' => max($a, $c), 'east' => max($b, $d)],
            'center' => ['lat' => ($a + $c) / 2, 'lng' => ($b + $d) / 2],
            'paths' => geocad_gml_paths($member, 3)];
    }
    return $out;
}

function geocad_wfs_bbox(array $bbox, int $timeout = 10): string {
    $reply = geocad_http_get(GEOCAD_WFS, ['language' => 'ita', 'SERVICE' => 'WFS', 'VERSION' => '2.0.0',
        'REQUEST' => 'GetFeature', 'TYPENAMES' => 'CP:CadastralParcel',
        'SRSNAME' => 'urn:ogc:def:crs:EPSG::6706', 'COUNT' => 100,
        'BBOX' => implode(',', array_map(static fn($v) => number_format($v, 8, '.', ''), $bbox))], $timeout);
    return $reply['body'];
}
