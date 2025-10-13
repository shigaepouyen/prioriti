<?php
// Récupère l'ID du tableau depuis l'URL et le sécurise
$share_link = isset($_GET['id']) ? htmlspecialchars($_GET['id']) : '';
if (empty($share_link)) {
    header('Location: index.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de Priorisation</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <div class="container">
        <header class="board-header">
            <h1 id="board-name">Chargement...</h1>
            <a href="prioriti-matrix.html?id=<?php echo $share_link; ?>" class="button button--secondary" target="_blank">📊 Voir la Matrice d'Analyse</a>
            <p>Ajoutez des actions et notez-les de 1 (faible) à 10 (fort).</p>
        </header>

        <div class="card add-item-card">
            <form id="add-item-form">
                <input type="text" id="item-title" placeholder="Ajouter une action (ex: Organiser un loto)" required>
                <button type="submit" class="button button--primary">+</button>
            </form>
        </div>

        <main id="items-list"></main>
    </div>

    <script>
        // Passe le share_link de PHP à JavaScript
        const SHARE_LINK = '<?php echo $share_link; ?>';
    </script>
    <script src="assets/app.js"></script>
</body>
</html>