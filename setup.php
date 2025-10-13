<?php
// Script d'installation de la base de données SQLite.
// À exécuter une seule fois.

$db_file = 'prioriti.db';
$response = "";

try {
    // Crée ou ouvre la base de données
    $pdo = new PDO('sqlite:' . $db_file);
    // Active le support des clés étrangères
    $pdo->exec('PRAGMA foreign_keys = ON;');
    // Définit le mode d'erreur pour lancer des exceptions
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // -- Table pour les tableaux de priorisation
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS boards (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            share_link TEXT NOT NULL UNIQUE,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
    ");

    // -- Table pour les actions/projets listés sur un tableau
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS items (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            board_id INTEGER NOT NULL,
            title TEXT NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (board_id) REFERENCES boards(id) ON DELETE CASCADE
        );
    ");

    // -- Table pour stocker les notes de chaque participant
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS votes (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            item_id INTEGER NOT NULL,
            participant_id TEXT NOT NULL, -- Un ID de session stocké dans le navigateur
            impact_score INTEGER NOT NULL,
            effort_score INTEGER NOT NULL,
            UNIQUE(item_id, participant_id), -- Empêche un participant de voter plusieurs fois pour le même item
            FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE
        );
    ");

    $response = "✅ Base de données et tables créées avec succès dans '{$db_file}' !<br><b>IMPORTANT :</b> Pour des raisons de sécurité, veuillez supprimer ce fichier 'setup.php' de votre serveur maintenant.";

} catch (PDOException $e) {
    $response = "❌ Erreur : " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Installation de Prioriti</title>
    <style>
        body { font-family: sans-serif; display: grid; place-content: center; min-height: 100vh; margin: 0; }
        div { padding: 2rem; border: 1px solid #ccc; border-radius: 8px; background: #f9f9f9; }
    </style>
</head>
<body>
    <div><?php echo $response; ?></div>
</body>
</html>