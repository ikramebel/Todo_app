document.addEventListener('DOMContentLoaded', function() {
    const taskList = document.getElementById('task-list');
    const addTaskForm = document.getElementById('add-task-form');

    // Fonction utilitaire pour les requêtes AJAX
    async function sendRequest(url, method, data = null) {
        const options = {
            method: method,
            headers: {
                'Content-Type': 'application/json'
            }
        };
        if (data) {
            options.body = JSON.stringify(data);
        }

        try {
            const response = await fetch(url, options);
            return response.json();
        } catch (error) {
            console.error('Erreur AJAX:', error);
            return { success: false, message: 'Erreur de connexion au serveur.' };
        }
    }

    // --- Gestion des actions sur la liste de tâches (Supprimer, Compléter) ---
    if (taskList) {
        taskList.addEventListener('click', async function(e) {
            const target = e.target;
            const taskId = target.dataset.id;
            const taskItem = target.closest('.task-item');

            if (!taskId || !taskItem) return;

            // 1. Action de Suppression (DELETE)
            if (target.classList.contains('btn-delete')) {
                e.preventDefault();
                if (!confirm('Êtes-vous sûr de vouloir supprimer cette tâche ?')) return;

                const result = await sendRequest('api_tasks.php', 'DELETE', { action: 'delete', id: taskId });

                if (result.success) {
                    taskItem.remove();
                    // Optionnel: Afficher un message de succès
                    console.log(result.message);
                } else {
                    alert('Erreur lors de la suppression: ' + result.message);
                }
            }

            // 2. Action de Bascule (Toggle - PUT)
            if (target.classList.contains('btn-toggle')) {
                e.preventDefault();
                const isCompleted = target.dataset.completed === '1';
                const newStatus = isCompleted ? 0 : 1;

                const result = await sendRequest('api_tasks.php', 'PUT', {
                    action: 'toggle',
                    id: taskId,
                    is_completed: newStatus
                });

                if (result.success) {
                    // Mettre à jour l'interface utilisateur
                    taskItem.classList.toggle('task-completed');
                    target.dataset.completed = newStatus;
                    target.textContent = newStatus ? 'Incomplète' : 'Complétée';
                    target.classList.toggle('btn-success');
                    target.classList.toggle('btn-danger');
                    console.log(result.message);
                } else {
                    alert("Erreur lors de la mise à jour de l'état: " + result.message);
                }
            }
        });
    }

    // --- Gestion de l'ajout de tâche (POST) ---
    if (addTaskForm) {
        addTaskForm.addEventListener('submit', async function(e) {
            // Empêcher la soumission normale du formulaire
            e.preventDefault();

            const formData = new FormData(addTaskForm);
            const data = {
                action: 'add',
                title: formData.get('title'),
                description: formData.get('description'),
                due_date: formData.get('due_date'),
                category_id: formData.get('category_id')
            };

            // Validation simple
            if (!data.title) {
                alert("Veuillez entrer un titre pour la tâche.");
                return;
            }

            // Envoi de la requête AJAX
            const result = await sendRequest('api_tasks.php', 'POST', data);

            if (result.success) {
                alert("Tâche ajoutée avec succès ! (ID: " + result.id + ")");
                // Rediriger vers la liste pour voir le résultat (ou mieux: ajouter dynamiquement à la liste)
                window.location.href = 'view_list.php';
            } else {
                alert('Erreur lors de l\'ajout de la tâche: ' + result.message);
            }
        });
    }
});