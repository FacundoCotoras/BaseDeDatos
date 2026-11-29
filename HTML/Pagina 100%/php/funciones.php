<?php
function hace($fecha) {
    $dias = floor((time() - strtotime($fecha)) / 86400);
    if ($dias < 1) {
        return "Hoy";
    }
    if ($dias == 1) {
        return "Ayer";
    }
    return "Hace $dias días";
}

// Los símbolos ♀ y ♂ se guardan como " F" y " M" en la base de datos
function limpio($nombre) {
    return str_replace(['♀', '♂'], [' F', ' M'], $nombre);
}

// ---------- Información de un Pokémon (PokeAPI) ----------
function pedir($url) {
    $ctx = stream_context_create(['http' => ['timeout' => 8, 'header' => "User-Agent: MiPokedex\r\n"]]);
    $texto = @file_get_contents($url, false, $ctx);
    return $texto ? json_decode($texto, true) : null;
}

function idDe($url) {
    preg_match('/\/(\d+)\/?$/', $url, $m);
    return (int) $m[1];
}

function condicion($det) {
    $d = $det[0] ?? [];
    if (!empty($d['min_level'])) {
        return "nivel " . $d['min_level'];
    }
    if (!empty($d['item'])) {
        return "usando " . str_replace('-', ' ', $d['item']['name']);
    }
    if (($d['trigger']['name'] ?? '') == 'trade') {
        return "por intercambio";
    }
    if (!empty($d['min_happiness'])) {
        return "con mucha amistad";
    }
    return "condición especial";
}

function buscarNodo($nodo, $id, $padre = null) {
    if (idDe($nodo['species']['url']) == $id) {
        return [$nodo, $padre];
    }
    foreach ($nodo['evolves_to'] as $hijo) {
        $r = buscarNodo($hijo, $id, $nodo);
        if ($r) {
            return $r;
        }
    }
    return null;
}

function infoPokemon($n) {
    global $NOMBRES;
    $api = "https://pokeapi.co/api/v2/";
    $poke = pedir($api . "pokemon/$n");
    $enc = pedir($api . "pokemon/$n/encounters");
    $sp = pedir($api . "pokemon-species/$n");
    if (!$poke || $enc === null || !$sp) {
        return null;
    }
    $cadena = pedir($sp['evolution_chain']['url']);
    if (!$cadena) {
        return null;
    }

    // Dónde aparece (Rojo, Azul y Amarillo)
    $rutas = [];
    foreach ($enc as $e) {
        foreach ($e['version_details'] as $v) {
            if (in_array($v['version']['name'], ['red', 'blue', 'yellow'])) {
                $nom = preg_replace('/^kanto-/', '', $e['location_area']['name']);
                $nom = preg_replace('/-area$/', '', $nom);
                $rutas[ucfirst(str_replace('-', ' ', $nom))] = true;
            }
        }
    }
    $lista = array_keys($rutas);
    if (count($lista) > 0) {
        $lugares = implode(", ", array_slice($lista, 0, 6));
        if (count($lista) > 6) {
            $lugares .= " y " . (count($lista) - 6) . " más";
        }
    } else {
        $lugares = "No aparece en estado salvaje (se obtiene por evolución, regalo o evento).";
    }

    // Evolución
    [$nodo, $padre] = buscarNodo($cadena['chain'], $n);
    $evo = [];
    if ($padre && idDe($padre['species']['url']) <= 151) {
        foreach ($padre['evolves_to'] as $h) {
            if (idDe($h['species']['url']) == $n) {
                $evo[] = "Evoluciona de " . $NOMBRES[idDe($padre['species']['url']) - 1] . " (" . condicion($h['evolution_details']) . ").";
            }
        }
    }
    foreach ($nodo['evolves_to'] as $h) {
        if (idDe($h['species']['url']) <= 151) {
            $evo[] = "Evoluciona a " . $NOMBRES[idDe($h['species']['url']) - 1] . " (" . condicion($h['evolution_details']) . ").";
        }
    }
    if (count($evo) == 0) {
        $evo[] = "No evoluciona.";
    }

    return [
        'altura' => number_format($poke['height'] / 10, 1) . " m",
        'peso' => number_format($poke['weight'] / 10, 1) . " kg",
        'lugares' => $lugares,
        'evo' => $evo
    ];
}
?>
