<?php
session_start();
require_once "../config/connection.php";

if (!isset($_SESSION['email'])) {
    header("Location: ../auth/login.php");
    exit();
}

$fixture_id = $_GET['fixture_id'] ?? null;
if (!$fixture_id) {
    header("Location: calendar.php");
    exit();
}

// Fetch match information
$match_query = "SELECT f.*, 
                ht.name as home_team_name, ht.id as home_team_id,
                at.name as away_team_name, at.id as away_team_id,
                tv.name as tournament_name, tc.name as category_name,
                r.full_name as referee_name
                FROM fixtures f 
                JOIN teams ht ON f.home_team_id = ht.id 
                JOIN teams at ON f.away_team_id = at.id 
                JOIN tournament_versions tv ON f.tournament_version_id = tv.id
                LEFT JOIN tournament_categories tc ON tv.id = tc.tournament_version_id
                LEFT JOIN referees r ON f.referee_id = r.id
                WHERE f.id = ?";
$stmt = $con->prepare($match_query);
$stmt->bind_param("i", $fixture_id);
$stmt->execute();
$match = $stmt->get_result()->fetch_assoc();

// Fetch players
function getPlayers($con, $team_id, $fixture_id) {
    $query = "SELECT p.*, COALESCE(mp.is_starter, 0) as is_starter 
              FROM players p 
              LEFT JOIN match_players mp ON p.id = mp.player_id AND mp.fixture_id = ?
              WHERE p.team_id = ? 
              ORDER BY mp.is_starter DESC, p.shirt_number";
    $stmt = $con->prepare($query);
    $stmt->bind_param("ii", $fixture_id, $team_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

$home_players = getPlayers($con, $match['home_team_id'], $fixture_id);
$away_players = getPlayers($con, $match['away_team_id'], $fixture_id);

// Fetch events
$events_query = "SELECT me.*, p.full_name, p.shirt_number, t.name as team_name
                 FROM match_events me 
                 JOIN players p ON me.player_id = p.id 
                 JOIN teams t ON p.team_id = t.id
                 WHERE me.fixture_id = ? 
                 ORDER BY me.minute ASC";
$stmt = $con->prepare($events_query);
$stmt->bind_param("i", $fixture_id);
$stmt->execute();
$events = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acta del Partido</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #1b1e2b;
            color: #fff;
            margin: 0;
            padding: 0;
        }
        .container {
            max-width: 1000px;
            margin: 20px auto;
            background-color: #252836;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }
        h1, h2, h3 {
            color: #7834dc;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        th, td {
            text-align: left;
            padding: 10px;
            border-bottom: 1px solid #333;
        }
        th {
            background-color: #1b1e2b;
            color: #7834dc;
        }
        .team-list, .event-list {
            margin-bottom: 20px;
        }
        .btn {
            background-color: #7834dc;
            border: none;
            color: #fff;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
        }
        .btn:hover {
            background-color: #5a26a3;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1 class="text-center mb-4">Acta del Partido</h1>
        
        <div class="match-info">
            <h2><?php echo htmlspecialchars($match['home_team_name']); ?> vs <?php echo htmlspecialchars($match['away_team_name']); ?></h2>
            <p><strong>Fecha:</strong> <?php echo date('d/m/Y', strtotime($match['match_date'])); ?></p>
            <p><strong>Hora:</strong> <?php echo date('H:i', strtotime($match['match_time'])); ?></p>
            <p><strong>Torneo:</strong> <?php echo htmlspecialchars($match['tournament_name']); ?></p>
            <p><strong>Categoría:</strong> <?php echo htmlspecialchars($match['category_name']); ?></p>
            <p><strong>Árbitro:</strong> <?php echo htmlspecialchars($match['referee_name'] ?? 'No asignado'); ?></p>
            <p><strong>Resultado:</strong> <?php echo $match['home_team_score']; ?> - <?php echo $match['away_team_score']; ?></p>
            <p><strong>Estado del partido:</strong> <?php echo htmlspecialchars($match['status']); ?></p>
        </div>
        
        <div class="row">
            <div class="col-md-6">
                <h3><?php echo htmlspecialchars($match['home_team_name']); ?></h3>
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Jugador</th>
                            <th>Rol</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($home_players as $player): ?>
                            <tr>
                                <td><?php echo $player['shirt_number']; ?></td>
                                <td><?php echo htmlspecialchars($player['full_name']); ?></td>
                                <td><?php echo $player['is_starter'] ? 'Titular' : 'Suplente'; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="col-md-6">
                <h3><?php echo htmlspecialchars($match['away_team_name']); ?></h3>
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Jugador</th>
                            <th>Rol</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($away_players as $player): ?>
                            <tr>
                                <td><?php echo $player['shirt_number']; ?></td>
                                <td><?php echo htmlspecialchars($player['full_name']); ?></td>
                                <td><?php echo $player['is_starter'] ? 'Titular' : 'Suplente'; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <div class="event-list">
            <h3>Eventos del Partido</h3>
            <table>
                <thead>
                    <tr>
                        <th>Minuto</th>
                        <th>Jugador</th>
                        <th>Equipo</th>
                        <th>Evento</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($events as $event): ?>
                        <tr>
                            <td><?php echo $event['minute']; ?>'</td>
                            <td><?php echo htmlspecialchars($event['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($event['team_name']); ?></td>
                            <td>
                                <?php
                                switch ($event['event_type']) {
                                    case 'goal':
                                        echo 'Gol';
                                        break;
                                    case 'card':
                                        echo $event['card_type'] == 'yellow' ? 'Tarjeta Amarilla' : 'Tarjeta Roja';
                                        break;
                                    case 'substitution':
                                        echo 'Sustitución';
                                        break;
                                    default:
                                        echo htmlspecialchars($event['event_type']);
                                }
                                ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <div class="text-center">
            <button onclick="window.print()" class="btn">Imprimir Acta</button>
            <a href="match_control.php?fixture_id=<?php echo $fixture_id; ?>" class="btn">Volver al Control del Partido</a>
        </div>
    </div>
</body>
</html>