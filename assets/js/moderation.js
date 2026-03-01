it /**
 * JavaScript pour l'interface de modération des commentaires
 */

document.addEventListener('DOMContentLoaded', function() {
    // Sélection/désélection de tous les commentaires
    const selectAllCheckbox = document.getElementById('select-all-header');
    const selectAllButton = document.getElementById('select-all');
    const commentCheckboxes = document.querySelectorAll('.comment-checkbox');

    if (selectAllCheckbox) {
        selectAllCheckbox.addEventListener('change', function() {
            commentCheckboxes.forEach(checkbox => {
                checkbox.checked = this.checked;
            });
        });
    }

    if (selectAllButton) {
        selectAllButton.addEventListener('click', function() {
            commentCheckboxes.forEach(checkbox => {
                checkbox.checked = true;
            });
            if (selectAllCheckbox) selectAllCheckbox.checked = true;
        });
    }

    // Actions individuelles sur les commentaires
    document.querySelectorAll('.approve-btn').forEach(button => {
        button.addEventListener('click', function() {
            const commentId = this.getAttribute('data-id');
            moderateComment(commentId, 'approved');
        });
    });

    document.querySelectorAll('.reject-btn').forEach(button => {
        button.addEventListener('click', function() {
            const commentId = this.getAttribute('data-id');
            showRejectModal(commentId);
        });
    });

    document.querySelectorAll('.reanalyze-btn').forEach(button => {
        button.addEventListener('click', function() {
            const commentId = this.getAttribute('data-id');
            reanalyzeComment(commentId);
        });
    });

    // Actions en masse
    const bulkApproveBtn = document.getElementById('bulk-approve');
    const bulkRejectBtn = document.getElementById('bulk-reject');

    if (bulkApproveBtn) {
        bulkApproveBtn.addEventListener('click', function() {
            const selectedIds = getSelectedCommentIds();
            if (selectedIds.length === 0) {
                showWarning('Veuillez sélectionner au moins un commentaire.');
                return;
            }
            bulkModerate(selectedIds, 'approved');
        });
    }


    if (bulkRejectBtn) {
        bulkRejectBtn.addEventListener('click', function() {
            const selectedIds = getSelectedCommentIds();
            if (selectedIds.length === 0) {
                showWarning('Veuillez sélectionner au moins un commentaire.');
                return;
            }
            showBulkRejectModal(selectedIds);
        });
    }


    // Modal de rejet
    const rejectModal = document.getElementById('rejectModal');
    const confirmRejectBtn = document.getElementById('confirmReject');
    let currentRejectId = null;
    let currentBulkRejectIds = [];

    if (confirmRejectBtn) {
        confirmRejectBtn.addEventListener('click', function() {
            const reason = document.getElementById('rejectReason').value;
            if (!reason.trim()) {
                showWarning('Veuillez saisir une raison pour le rejet.', 'Champ requis');
                return;
            }


            if (currentBulkRejectIds.length > 0) {
                bulkModerate(currentBulkRejectIds, 'rejected', reason);
            } else if (currentRejectId) {
                moderateComment(currentRejectId, 'rejected', reason);
            }

            // Fermer la modal
            if (rejectModal) {
                $(rejectModal).modal('hide');
            }
            document.getElementById('rejectReason').value = '';
        });
    }
});

/**
 * Modère un commentaire individuel
 */
function moderateComment(commentId, status, reason = null) {
    const button = document.querySelector(`[data-id="${commentId}"].${status === 'approved' ? 'approve' : 'reject'}-btn`);
    if (button) {
        button.disabled = true;
        button.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
    }

    const formData = new FormData();
    formData.append('status', status);
    if (reason) {
        formData.append('reason', reason);
    }

    fetch(`/admin/moderation/${commentId}/moderate`, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            updateCommentRow(commentId, data.comment);
            showNotification('Commentaire ' + (status === 'approved' ? 'approuvé' : 'rejeté') + ' avec succès.', 'success');
        } else {
            showNotification('Erreur: ' + (data.message || 'Une erreur est survenue.'), 'error');
        }
    })
    .catch(error => {
        console.error('Erreur:', error);
        showNotification('Erreur lors de la modération.', 'error');
    })
    .finally(() => {
        if (button) {
            button.disabled = false;
            button.innerHTML = status === 'approved' ? '<i class="fas fa-check"></i>' : '<i class="fas fa-times"></i>';
        }
    });
}

/**
 * Réanalyse un commentaire
 */
function reanalyzeComment(commentId) {
    const button = document.querySelector(`[data-id="${commentId}"].reanalyze-btn`);
    if (button) {
        button.disabled = true;
        button.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
    }

    fetch(`/admin/moderation/${commentId}/reanalyze`, {
        method: 'POST'
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            updateCommentRow(commentId, data.comment);
            showNotification('Commentaire réanalysé avec succès.', 'success');
        } else {
            showNotification('Erreur: ' + (data.message || 'Une erreur est survenue.'), 'error');
        }
    })
    .catch(error => {
        console.error('Erreur:', error);
        showNotification('Erreur lors de la réanalyse.', 'error');
    })
    .finally(() => {
        if (button) {
            button.disabled = false;
            button.innerHTML = '<i class="fas fa-sync"></i>';
        }
    });
}

/**
 * Modération en masse
 */
function bulkModerate(commentIds, status, reason = null) {
    const formData = new FormData();
    formData.append('comment_ids', commentIds);
    formData.append('status', status);
    if (reason) {
        formData.append('reason', reason);
    }

    // Désactiver les boutons
    const buttons = document.querySelectorAll('#bulk-approve, #bulk-reject');
    buttons.forEach(btn => {
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Traitement...';
    });

    fetch('/admin/moderation/bulk-moderate', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Mettre à jour chaque ligne de commentaire
            data.comments.forEach(comment => {
                updateCommentRow(comment.id, comment);
            });

            // Déselectionner tous les commentaires
            document.querySelectorAll('.comment-checkbox').forEach(checkbox => {
                checkbox.checked = false;
            });
            if (document.getElementById('select-all-header')) {
                document.getElementById('select-all-header').checked = false;
            }

            showNotification(`${data.processed} commentaire(s) ${status === 'approved' ? 'approuvé(s)' : 'rejeté(s)'} avec succès.`, 'success');
        } else {
            showNotification('Erreur: ' + (data.message || 'Une erreur est survenue.'), 'error');
        }
    })
    .catch(error => {
        console.error('Erreur:', error);
        showNotification('Erreur lors de la modération en masse.', 'error');
    })
    .finally(() => {
        // Réactiver les boutons
        buttons.forEach(btn => {
            btn.disabled = false;
            btn.innerHTML = btn.id === 'bulk-approve' ?
                '<i class="fas fa-check"></i> Approuver la sélection' :
                '<i class="fas fa-times"></i> Rejeter la sélection';
        });
    });
}

/**
 * Met à jour l'affichage d'une ligne de commentaire
 */
function updateCommentRow(commentId, commentData) {
    const row = document.querySelector(`tr[data-comment-id="${commentId}"]`);
    if (!row) return;

    // Mettre à jour le badge de statut
    const statusCell = row.querySelector('td:nth-child(5)');
    if (statusCell) {
        let badgeClass = 'badge-warning';
        let statusText = 'En attente';

        if (commentData.moderationStatus === 'approved') {
            badgeClass = 'badge-success';
            statusText = 'Approuvé';
        } else if (commentData.moderationStatus === 'rejected') {
            badgeClass = 'badge-danger';
            statusText = 'Rejeté';
        }

        statusCell.innerHTML = `<span class="badge ${badgeClass}">${statusText}</span>`;
    }

    // Mettre à jour le score
    const scoreCell = row.querySelector('td:nth-child(6)');
    if (scoreCell && commentData.moderationScore) {
        scoreCell.innerHTML = `<span class="badge badge-info">${commentData.moderationScore}/100</span>`;
    }

    // Désactiver les boutons d'action si nécessaire
    if (commentData.moderationStatus === 'approved') {
        const rejectBtn = row.querySelector('.reject-btn');
        if (rejectBtn) rejectBtn.style.display = 'none';
    } else if (commentData.moderationStatus === 'rejected') {
        const approveBtn = row.querySelector('.approve-btn');
        if (approveBtn) approveBtn.style.display = 'none';
    }
}

/**
 * Affiche la modal de rejet pour un commentaire
 */
function showRejectModal(commentId) {
    currentRejectId = commentId;
    currentBulkRejectIds = [];
    document.getElementById('rejectReason').value = '';

    if (rejectModal) {
        $(rejectModal).modal('show');
    }
}

/**
 * Affiche la modal de rejet pour une sélection en masse
 */
function showBulkRejectModal(commentIds) {
    currentRejectId = null;
    currentBulkRejectIds = commentIds;
    document.getElementById('rejectReason').value = '';

    if (rejectModal) {
        $(rejectModal).modal('show');
    }
}

/**
 * Récupère les IDs des commentaires sélectionnés
 */
function getSelectedCommentIds() {
    const selected = [];
    document.querySelectorAll('.comment-checkbox:checked').forEach(checkbox => {
        selected.push(checkbox.value);
    });
    return selected;
}

/**
 * Affiche une notification
 */
function showNotification(message, type = 'info') {
    // Utiliser une bibliothèque de notifications si disponible (ex: toastr)
    // Sinon, utiliser alert ou créer une notification personnalisée
    if (typeof toastr !== 'undefined') {
        toastr[type](message);
    } else {
        // Use appropriate alert type based on message content
        if (message.toLowerCase().includes('succès') || message.toLowerCase().includes('approuvé') || message.toLowerCase().includes('réanalysé')) {
            showSuccess(message);
        } else if (message.toLowerCase().includes('erreur')) {
            showError(message);
        } else {
            showInfo(message);
        }
    }

}

/**
 * Gestion des erreurs globales
 */
window.addEventListener('unhandledrejection', function(event) {
    console.error('Erreur non gérée:', event.reason);
    showNotification('Une erreur inattendue est survenue.', 'error');
});
