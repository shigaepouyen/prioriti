<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prioriti - Créer un Tableau de Priorisation</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <div class="container container--home">
        <header class="app-header">
            <h1>📊 Prioriti</h1>
            <p>Créez un tableau, partagez le lien, et priorisez vos idées en équipe.</p>
        </header>

        <main class="card">
            <form id="create-board-form">
                <div class="form-group">
                    <label for="board-name">Nom de votre tableau</label>
                    <input type="text" id="board-name" name="board-name" placeholder="Ex: Projets APE 2025-2026" required>
                </div>
                <button type="submit" class="button button--primary">Créer le tableau</button>
            </form>
            <div id="result" class="result-link" style="display:none;">
                <p>Tableau créé ! Partagez ce lien :</p>
                <input type="text" id="share-link" readonly>
                <button id="copy-link" class="button">Copier</button>
            </div>
        </main>
    </div>

    <script>
        const form = document.getElementById('create-board-form');
        const resultDiv = document.getElementById('result');
        const shareLinkInput = document.getElementById('share-link');
        const copyBtn = document.getElementById('copy-link');

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const boardName = document.getElementById('board-name').value;
            
            try {
                const response = await fetch('api.php?path=board', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ name: boardName })
                });

                if (!response.ok) throw new Error('La création a échoué.');

                const data = await response.json();
                const shareUrl = `${window.location.origin}${window.location.pathname.replace('index.php', '')}board.php?id=${data.share_link}`;
                
                shareLinkInput.value = shareUrl;
                resultDiv.style.display = 'block';
                form.style.display = 'none';

                // Redirige automatiquement après un court délai
                setTimeout(() => {
                    window.location.href = shareUrl;
                }, 1000);

            } catch (error) {
                console.error(error);
                alert('Une erreur est survenue.');
            }
        });

        copyBtn.addEventListener('click', () => {
            shareLinkInput.select();
            document.execCommand('copy');
            copyBtn.textContent = 'Copié !';
            setTimeout(() => { copyBtn.textContent = 'Copier'; }, 2000);
        });
    </script>
</body>
</html>