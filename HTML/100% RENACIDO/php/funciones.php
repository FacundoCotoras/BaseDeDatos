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

// ¿Este Pokémon está en el PC (pcs) de ese guardado? Es decir: ¿está capturado?
function estaCapturado($conn, $idguardado, $idpokemon) {
    $res = $conn->query("SELECT idpc FROM pcs WHERE idguardado = " . (int) $idguardado . " AND idpokemon = " . (int) $idpokemon);
    return $res->num_rows > 0;
}
?>
