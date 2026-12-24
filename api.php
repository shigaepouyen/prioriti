<?php
header('Content-Type: application/json');

// --- Connexion à la base de données ---
function getDB() {
    try {
        $pdo = new PDO('sqlite:prioriti.db');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec('PRAGMA foreign_keys = ON;');
        return $pdo;
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Database connection failed: ' . $e->getMessage()]);
        exit();
    }
}

// --- Récupération du chemin et de la méthode de la requête ---
$method = $_SERVER['REQUEST_METHOD'];
$path = isset($_GET['path']) ? $_GET['path'] : '';
$parts = explode('/', trim($path, '/'));
$resource = $parts[0] ?? null;
$id = $parts[1] ?? null;

// --- Routage simple ---
switch ($resource) {
    case 'board':
        if ($method === 'POST') {
            createBoard();
        } elseif ($method === 'GET' && $id) {
            getBoardData($id);
        }
        break;

    case 'item':
        if ($method === 'POST') {
            createItem();
        }
        break;

    case 'vote':
        if ($method === 'POST') {
            submitVote();
        }
        break;

    case 'updateItem':
        if ($method === 'POST') {
            updateItem();
        }
        break;

    case 'deleteItem':
        if ($method === 'POST') {
            deleteItem();
        }
        break;

    // NOUVEAU: Endpoint pour la suppression d'un tableau
    case 'deleteBoard':
        if ($method === 'POST') {
            deleteBoard();
        }
        break;

    default:
        http_response_code(404);
        echo json_encode(['error' => 'Endpoint not found']);
        break;
}

// --- Fonctions des Endpoints ---

/**
 * Vérifie que l'action appartient au tableau dont on présente le lien.
 * Sans ça, deviner un numéro suffirait pour toucher aux tableaux des autres.
 */
function itemBelongsToBoard($pdo, $itemId, $boardLink) {
    if (!is_string($boardLink) || $boardLink === '') return false;
    $stmt = $pdo->prepare("SELECT 1 FROM items i JOIN boards b ON b.id = i.board_id WHERE i.id = :item_id AND b.share_link = :share_link");
    $stmt->execute([':item_id' => (int)$itemId, ':share_link' => $boardLink]);
    return (bool)$stmt->fetchColumn();
}

function rejectUnknownItem() {
    http_response_code(404);
    echo json_encode(['error' => 'Item not found on this board']);
}

function createBoard() {
    $data = json_decode(file_get_contents('php://input'), true);
    if (empty($data['name'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Board name is required']);
        return;
    }

    $name = htmlspecialchars($data['name']);
    $share_link = bin2hex(random_bytes(8)); // Génère un lien unique

    try {
        $pdo = getDB();
        $stmt = $pdo->prepare("INSERT INTO boards (name, share_link) VALUES (:name, :share_link)");
        $stmt->execute([':name' => $name, ':share_link' => $share_link]);
        echo json_encode(['share_link' => $share_link]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to create board: ' . $e->getMessage()]);
    }
}

function getBoardData($share_link) {
    try {
        $pdo = getDB();
        $stmt = $pdo->prepare("SELECT id, name FROM boards WHERE share_link = :share_link");
        $stmt->execute([':share_link' => $share_link]);
        $board = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$board) {
            http_response_code(404);
            echo json_encode(['error' => 'Board not found']);
            return;
        }

        $sql = "
            SELECT
                i.id,
                i.title,
                COUNT(v.id) as vote_count,
                AVG(v.impact_score) as avg_impact,
                AVG(v.effort_score) as avg_effort
            FROM items i
            LEFT JOIN votes v ON i.id = v.item_id
            WHERE i.board_id = :board_id
            GROUP BY i.id, i.title
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':board_id' => $board['id']]);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $participant_id = isset($_GET['participant_id']) ? $_GET['participant_id'] : null;
        if ($participant_id) {
            $stmt = $pdo->prepare("SELECT item_id, impact_score, effort_score FROM votes WHERE participant_id = :pid AND item_id IN (SELECT id FROM items WHERE board_id = :bid)");
            $stmt->execute([':pid' => $participant_id, ':bid' => $board['id']]);
            $my_votes_raw = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $my_votes = [];
            foreach ($my_votes_raw as $vote) {
                $my_votes[$vote['item_id']] = ['impact' => $vote['impact_score'], 'effort' => $vote['effort_score']];
            }
        }

        foreach ($items as &$item) {
            $item['avg_impact'] = $item['avg_impact'] ? round($item['avg_impact'], 2) : 0;
            $item['avg_effort'] = $item['avg_effort'] ? round($item['avg_effort'], 2) : 0;
            $item['priority_score'] = ($item['avg_effort'] > 0) ? round($item['avg_impact'] / $item['avg_effort'], 2) : 0;
            $item['my_vote'] = $my_votes[$item['id']] ?? null;

            if ($item['avg_impact'] >= 5 && $item['avg_effort'] < 5) { $item['quadrant_category'] = 'quick-win'; }
            elseif ($item['avg_impact'] >= 5 && $item['avg_effort'] >= 5) { $item['quadrant_category'] = 'major-project'; }
            elseif ($item['avg_impact'] < 5 && $item['avg_effort'] < 5) { $item['quadrant_category'] = 'filler'; }
            else { $item['quadrant_category'] = 'time-sink'; }
        }
        
        usort($items, function ($a, $b) {
            $categoryOrder = ['quick-win' => 4, 'major-project' => 3, 'filler' => 2, 'time-sink' => 1];
            $aCategoryValue = $categoryOrder[$a['quadrant_category']] ?? 0;
            $bCategoryValue = $categoryOrder[$b['quadrant_category']] ?? 0;
            if ($aCategoryValue !== $bCategoryValue) { return $bCategoryValue <=> $aCategoryValue; }
            return $b['priority_score'] <=> $a['priority_score'];
        });

        echo json_encode(['board' => $board, 'items' => $items]);

    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to fetch board data: ' . $e->getMessage()]);
    }
}

function createItem() {
    $data = json_decode(file_get_contents('php://input'), true);
    if (empty($data['board_link']) || empty($data['title'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Board link and title are required']);
        return;
    }

    try {
        $pdo = getDB();
        $stmt = $pdo->prepare("SELECT id FROM boards WHERE share_link = :share_link");
        $stmt->execute([':share_link' => $data['board_link']]);
        $board = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$board) {
            http_response_code(404);
            echo json_encode(['error' => 'Board not found']);
            return;
        }

        $stmt = $pdo->prepare("INSERT INTO items (board_id, title) VALUES (:board_id, :title)");
        $stmt->execute([':board_id' => $board['id'], ':title' => htmlspecialchars($data['title'])]);

        echo json_encode(['success' => true]);

    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to create item: ' . $e->getMessage()]);
    }
}

function submitVote() {
    $data = json_decode(file_get_contents('php://input'), true);
    $required_fields = ['item_id', 'participant_id', 'impact', 'effort'];
    foreach ($required_fields as $field) {
        if (!isset($data[$field])) {
            http_response_code(400);
            echo json_encode(['error' => "Missing field: {$field}"]);
            return;
        }
    }
    foreach (['impact', 'effort'] as $field) {
        if (filter_var($data[$field], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10]]) === false) {
            http_response_code(400);
            echo json_encode(['error' => "{$field} must be between 1 and 10"]);
            return;
        }
    }

    try {
        $pdo = getDB();
        if (!itemBelongsToBoard($pdo, $data['item_id'], $data['board_link'] ?? null)) {
            rejectUnknownItem();
            return;
        }
        $sql = "
            INSERT INTO votes (item_id, participant_id, impact_score, effort_score)
            VALUES (:item_id, :participant_id, :impact, :effort)
            ON CONFLICT(item_id, participant_id) DO UPDATE SET
                impact_score = excluded.impact_score,
                effort_score = excluded.effort_score;
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':item_id' => $data['item_id'],
            ':participant_id' => $data['participant_id'],
            ':impact' => $data['impact'],
            ':effort' => $data['effort']
        ]);
        
        echo json_encode(['success' => true]);

    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to submit vote: ' . $e->getMessage()]);
    }
}

function updateItem() {
    $data = json_decode(file_get_contents('php://input'), true);
    if (empty($data['item_id']) || !isset($data['title'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Item ID and title are required']);
        return;
    }

    try {
        $pdo = getDB();
        if (!itemBelongsToBoard($pdo, $data['item_id'], $data['board_link'] ?? null)) {
            rejectUnknownItem();
            return;
        }
        $stmt = $pdo->prepare("UPDATE items SET title = :title WHERE id = :item_id");
        $stmt->execute([
            ':title' => htmlspecialchars($data['title']),
            ':item_id' => $data['item_id']
        ]);
        
        echo json_encode(['success' => true]);

    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to update item: ' . $e->getMessage()]);
    }
}

function deleteItem() {
    $data = json_decode(file_get_contents('php://input'), true);
    if (empty($data['item_id'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Item ID is required']);
        return;
    }

    try {
        $pdo = getDB();
        if (!itemBelongsToBoard($pdo, $data['item_id'], $data['board_link'] ?? null)) {
            rejectUnknownItem();
            return;
        }
        $stmt = $pdo->prepare("DELETE FROM items WHERE id = :item_id");
        $stmt->execute([':item_id' => $data['item_id']]);
        
        echo json_encode(['success' => true]);

    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to delete item: ' . $e->getMessage()]);
    }
}

// NOUVEAU: Fonction pour supprimer un tableau
function deleteBoard() {
    $data = json_decode(file_get_contents('php://input'), true);
    if (empty($data['share_link'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Share link is required']);
        return;
    }

    try {
        $pdo = getDB();
        // La contrainte 'ON DELETE CASCADE' s'occupe de supprimer les items et les votes associés
        $stmt = $pdo->prepare("DELETE FROM boards WHERE share_link = :share_link");
        $stmt->execute([':share_link' => $data['share_link']]);
        
        echo json_encode(['success' => true]);

    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to delete board: ' . $e->getMessage()]);
    }
}
?>

