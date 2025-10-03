<?php
// Se requiere el archivo de configuración que establece la conexión a la base de datos.
require_once "../config/connection.php";

// Definición de la clase FixtureController que maneja la lógica de las operaciones relacionadas con los fixtures.
class FixtureController {
    // Propiedad para almacenar la conexión a la base de datos.
    private $con;

    // Constructor que inicializa la conexión a la base de datos.
    public function __construct($con) {
        $this->con = $con;
    }

    // Método para obtener los fixtures asociados a una versión específica de torneo.
    public function getFixtures($tournamentVersionId) {
        // Se prepara una consulta SQL para obtener los datos de los fixtures, incluyendo los nombres de los equipos.
        $stmt = $this->con->prepare("SELECT f.*, ht.name as home_team, at.name as away_team 
                                     FROM fixtures f 
                                     JOIN teams ht ON f.home_team_id = ht.id 
                                     JOIN teams at ON f.away_team_id = at.id 
                                     WHERE f.tournament_version_id = ? 
                                     ORDER BY f.match_date, f.match_time");
        // Se enlaza el parámetro de la versión del torneo a la consulta.
        $stmt->bind_param("i", $tournamentVersionId);
        // Se ejecuta la consulta.
        $stmt->execute();
        // Se obtienen los resultados de la consulta.
        $result = $stmt->get_result();
        // Se retornan los resultados como un array asociativo.
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    // Método para actualizar los datos de un fixture específico.
    public function updateFixture($fixtureId, $homeTeamScore, $awayTeamScore, $homeTeamScorers, $awayTeamScorers, $yellowCards, $redCards) {
        // Se prepara una consulta SQL para actualizar los datos del fixture, incluyendo los puntajes, goleadores y tarjetas.
        $stmt = $this->con->prepare("UPDATE fixtures SET home_team_score = ?, away_team_score = ?, home_team_scorers = ?, away_team_scorers = ?, yellow_cards = ?, red_cards = ?, status = 'Completed' WHERE id = ?");
        // Se enlazan los parámetros de la consulta con los valores proporcionados.
        $stmt->bind_param("iissssi", $homeTeamScore, $awayTeamScore, $homeTeamScorers, $awayTeamScorers, $yellowCards, $redCards, $fixtureId);
        // Se ejecuta la consulta y se retorna el resultado de la operación (true o false).
        return $stmt->execute();
    }

    // Método para obtener los detalles de un fixture específico.
    public function getFixtureDetails($fixtureId) {
        // Se prepara una consulta SQL para obtener información básica de un fixture por su ID.
        $stmt = $this->con->prepare("SELECT tournament_version_id, home_team_id, away_team_id FROM fixtures WHERE id = ?");
        // Se enlaza el parámetro del ID del fixture a la consulta.
        $stmt->bind_param("i", $fixtureId);
        // Se ejecuta la consulta.
        $stmt->execute();
        // Se obtienen los resultados de la consulta.
        $result = $stmt->get_result();
        // Se retorna el resultado como un array asociativo.
        return $result->fetch_assoc();
    }
}
