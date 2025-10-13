document.addEventListener('DOMContentLoaded', () => {
    const boardNameEl = document.getElementById('board-name');
    const itemsListEl = document.getElementById('items-list');
    const addItemForm = document.getElementById('add-item-form');
    const itemTitleInput = document.getElementById('item-title');
    const boardHeader = document.querySelector('.board-header');

    const explanationContainer = document.createElement('div');
    explanationContainer.innerHTML = `
    <div class="explanation-box">
        <details>
            <summary>Comment prioriser nos actions ? (Logique des notations)</summary>
            <div>
                <p><strong>Comment évaluer chaque idée ?</strong></p>
                <ul>
                    <li><strong>Impact :</strong> Quel est le bénéfice de cette action pour les enfants, les familles ou l'école ? Permet-elle de récolter des fonds importants ou d'améliorer notre visibilité ? (1 = faible, 10 = très fort)</li>
                    <li><strong>Effort :</strong> Combien de bénévoles, de temps de préparation ou d'argent cette action nécessite-t-elle ? (1 = très facile, 10 = très lourd à organiser)</li>
                </ul>
                <p><strong>Comprendre le Score de Priorité :</strong></p>
                <p>Le score (<code>Impact / Effort</code>) nous aide à identifier les actions les plus "rentables" pour l'association. Un score élevé signifie un maximum de bénéfices pour un minimum d'efforts.</p>
                <p><strong>Que signifient les couleurs ?</strong></p>
                <ul>
                    <li><span class="color-dot green"></span><strong>Vert (Victoires faciles) :</strong> Fort impact, faible effort. À faire en priorité !</li>
                    <li><span class="color-dot yellow"></span><strong>Jaune (Projets majeurs) :</strong> Fort impact, fort effort. Actions importantes à planifier soigneusement.</li>
                    <li><span class="color-dot grey"></span><strong>Gris (Tâches de remplissage) :</strong> Faible impact, faible effort. À faire si on a du temps, ou à déléguer.</li>
                    <li><span class="color-dot red"></span><strong>Rouge (À reconsidérer) :</strong> Faible impact, fort effort. Actions coûteuses qui rapportent peu, à éviter.</li>
                </ul>
            </div>
        </details>
    </div>
    `;
    boardHeader.after(explanationContainer);

    const updateContainer = document.createElement('div');
    updateContainer.innerHTML = `<button id="update-prio-btn" class="button">🔄 Mettre à jour l'ordre des priorités</button>`;
    explanationContainer.after(updateContainer);

    // NOUVEAU: Ajout du bouton de suppression du tableau
    const deleteBoardBtn = document.createElement('button');
    deleteBoardBtn.id = 'delete-board-btn';
    deleteBoardBtn.className = 'button button--danger action-btn';
    deleteBoardBtn.title = 'Supprimer ce tableau';
    deleteBoardBtn.innerHTML = '🗑️ Supprimer le tableau';
    boardHeader.appendChild(deleteBoardBtn);

    const style = document.createElement('style');
    style.textContent = `
        /* Styles existants */
        #items-list.updating .item-card { opacity: 0.5; pointer-events: none; }
        #items-list .item-card { transition: all 0.3s ease-in-out; }
        .button--secondary { display: inline-block; margin-top: 1rem; padding: 0.6rem 1.5rem; background-color: transparent; color: var(--primary-color); border: 2px solid var(--primary-color); font-weight: 600; text-decoration: none; border-radius: 5px; transition: all 0.2s ease-in-out; }
        .button--secondary:hover { background-color: var(--primary-color); color: white; transform: translateY(-2px); box-shadow: 0 4px 8px rgba(0,0,0,0.1); }
        #update-prio-btn { width: 100%; margin-bottom: 1.5rem; padding: 0.8rem; background-color: #28a745; color: white; border: none; font-size: 1.1rem; box-shadow: var(--shadow); }
        #update-prio-btn:hover { background-color: #218838; }
        .item-card[data-quadrant-category="quick-win"] { border-left: 5px solid #28a745; }
        .item-card[data-quadrant-category="major-project"] { border-left: 5px solid #ffc107; }
        .item-card[data-quadrant-category="filler"] { border-left: 5px solid #6c757d; }
        .item-card[data-quadrant-category="time-sink"] { border-left: 5px solid #dc3545; }
        @keyframes highlight-sort { from { transform: scale(1.01); box-shadow: 0 0 12px rgba(40, 167, 69, 0.5); } to { transform: scale(1); box-shadow: var(--shadow); } }
        #items-list.is-sorting .item-card { animation: highlight-sort 0.8s ease-out; }
        .explanation-box { margin-bottom: 1rem; background: #e9ecef; border-radius: 8px; border: 1px solid #dee2e6; }
        .explanation-box summary { padding: 1rem; font-weight: 600; cursor: pointer; outline: none; user-select: none; }
        .explanation-box summary:hover { background-color: #dde2e6; }
        .explanation-box div { padding: 0 1rem 1rem 1rem; border-top: 1px solid #dee2e6; }
        .explanation-box p, .explanation-box ul { margin-bottom: 0.5rem; }
        .explanation-box ul { padding-left: 20px; }
        .explanation-box .color-dot { display: inline-block; width: 12px; height: 12px; border-radius: 50%; margin-right: 8px; vertical-align: middle; }
        .explanation-box .color-dot.green { background-color: #28a745; }
        .explanation-box .color-dot.yellow { background-color: #ffc107; }
        .explanation-box .color-dot.grey { background-color: #6c757d; }
        .explanation-box .color-dot.red { background-color: #dc3545; }
        .item-info { position: relative; }
        .item-actions { position: absolute; top: -10px; right: 0; display: flex; gap: 0.5rem; background: white; padding: 4px; border-radius: 5px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); opacity: 0; transition: opacity 0.2s; }
        .item-card:hover .item-actions { opacity: 1; }
        .action-btn { background: none; border: none; font-size: 1rem; cursor: pointer; padding: 0.3rem; }
        .action-btn:hover { transform: scale(1.2); }
        .edit-title-input { width: 100%; font-size: 1.2rem; font-weight: 600; padding: 5px; border: 2px solid var(--primary-color); border-radius: 4px; }
        .confirm-modal-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); display: flex; justify-content: center; align-items: center; z-index: 1000; }
        .confirm-modal { background: white; padding: 2rem; border-radius: 8px; text-align: center; box-shadow: 0 5px 15px rgba(0,0,0,0.3); }
        .confirm-modal p { margin-bottom: 1.5rem; font-size: 1.1rem; }
        .modal-actions { display: flex; gap: 1rem; justify-content: center; }
        .button--danger { background-color: #dc3545; color: white; }
        .button--danger:hover { background-color: #c82333; }

        /* NOUVEAU: Styles pour le bouton de suppression de tableau */
        #delete-board-btn { position: absolute; top: 1rem; right: 1rem; padding: 0.5rem 0.8rem; font-size: 0.9rem; }
        .board-header { position: relative; padding-right: 180px; /* Espace pour le bouton */ }
        @media (max-width: 768px) {
            .board-header { padding-right: 0; padding-bottom: 4.5rem; /* Espace en bas sur mobile */ }
            #delete-board-btn { top: auto; bottom: 1rem; right: 1rem; width: calc(100% - 2rem); }
        }
    `;
    document.head.appendChild(style);
    
    const updatePrioBtn = document.getElementById('update-prio-btn');
    let participantId = localStorage.getItem('participantId');
    if (!participantId) {
        participantId = 'pid_' + Date.now() + Math.random().toString(36).substring(2, 9);
        localStorage.setItem('participantId', participantId);
    }
    
    const fetchAndRenderSorted = async () => { /* ... (code existant non modifié) ... */ };
    const updateIndicatorsOnly = (items) => { /* ... (code existant non modifié) ... */ };
    const fetchAndUpdateIndicators = async () => { /* ... (code existant non modifié) ... */ };
    const renderItems = (items) => { /* ... (code existant non modifié) ... */ };
    const handleVote = async (itemId) => { /* ... (code existant non modifié) ... */ };
    const handleDeleteItem = (itemId) => { /* ... (code existant non modifié) ... */ };
    const handleEditItem = (itemId) => { /* ... (code existant non modifié) ... */ };

    // NOUVEAU: Fonction pour gérer la suppression du tableau
    const handleDeleteBoard = () => {
        const modal = document.createElement('div');
        modal.className = 'confirm-modal-overlay';
        modal.innerHTML = `
            <div class="confirm-modal">
                <p><strong>Attention !</strong><br>Êtes-vous sûr de vouloir supprimer ce tableau ?<br>Toutes les actions et tous les votes seront définitivement perdus.</p>
                <div class="modal-actions">
                    <button class="button modal-cancel">Annuler</button>
                    <button class="button modal-confirm button--danger">Oui, supprimer</button>
                </div>
            </div>`;
        document.body.appendChild(modal);

        modal.addEventListener('click', (e) => {
            if (e.target.classList.contains('modal-cancel') || e.target.classList.contains('confirm-modal-overlay')) {
                document.body.removeChild(modal);
            }
        });

        modal.querySelector('.modal-confirm').addEventListener('click', async () => {
            try {
                const response = await fetch(`api.php?path=deleteBoard`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ share_link: SHARE_LINK })
                });
                if (!response.ok) throw new Error('Delete board failed on server');
                
                // Redirige vers la page d'accueil après la suppression
                window.location.href = 'index.php';

            } catch (error) {
                console.error('Delete board failed:', error);
                // Utilise une simple alerte pour l'erreur car la page va bientôt changer
                alert('La suppression du tableau a échoué.');
            } finally {
                if (document.body.contains(modal)) {
                    document.body.removeChild(modal);
                }
            }
        });
    };
    
    addItemForm.addEventListener('submit', async (e) => { /* ... (code existant non modifié) ... */ });
    itemsListEl.addEventListener('input', (e) => { /* ... (code existant non modifié) ... */ });
    itemsListEl.addEventListener('change', (e) => { /* ... (code existant non modifié) ... */ });
    updatePrioBtn.addEventListener('click', fetchAndRenderSorted);
    itemsListEl.addEventListener('click', (e) => { /* ... (code existant non modifié) ... */ });

    // NOUVEAU: Ajout de l'écouteur d'événement pour le bouton de suppression du tableau
    deleteBoardBtn.addEventListener('click', handleDeleteBoard);

    fetchAndRenderSorted();
    setInterval(fetchAndUpdateIndicators, 5000);
});

