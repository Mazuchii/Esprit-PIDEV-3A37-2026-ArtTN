/**
 * Système de vote instantané pour le forum
 * Gère les animations et mises à jour en temps réel des likes/dislikes
 */

// Fonction de vote avec animation instantanée
function votePost(postId, type) {
    // Récupérer les éléments du DOM
    const upvoteBtn = document.querySelector(`[data-upvote="${postId}"]`);
    const downvoteBtn = document.querySelector(`[data-downvote="${postId}"]`);
    const scoreElement = document.querySelector(`[data-score="${postId}"]`);
    const likeCount = document.querySelector(`[data-likes="${postId}"]`);
    const dislikeCount = document.querySelector(`[data-dislikes="${postId}"]`);
    const voteContainer = document.querySelector(`[data-vote-container="${postId}"]`);

    // Sauvegarder l'état actuel pour pouvoir revenir en arrière en cas d'erreur
    const previousState = {
        upvoteColor: upvoteBtn?.style.color || '',
        upvoteBg: upvoteBtn?.style.backgroundColor || '',
        downvoteColor: downvoteBtn?.style.color || '',
        downvoteBg: downvoteBtn?.style.backgroundColor || '',
        scoreColor: scoreElement?.style.color || '',
        scoreText: scoreElement?.textContent || '',
        likesText: likeCount?.textContent || '0',
        dislikesText: dislikeCount?.textContent || '0',
        containerBg: voteContainer?.style.backgroundColor || ''
    };

    // Désactiver temporairement les boutons pour éviter les double-clics
    if (upvoteBtn) upvoteBtn.disabled = true;
    if (downvoteBtn) downvoteBtn.disabled = true;

    // Animation de clic immédiate
    const clickedBtn = type === 'up' ? upvoteBtn : downvoteBtn;
    if (clickedBtn) {
        clickedBtn.style.transform = 'scale(1.2)';
        setTimeout(() => {
            clickedBtn.style.transform = 'scale(1)';
        }, 150);
    }

    // Envoyer la requête au serveur
    fetch(`/forum/vote/${postId}/${type}`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        }
    })
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            // Mettre à jour les compteurs avec animation
            updateCountWithAnimation(likeCount, result.upvotes);
            updateCountWithAnimation(dislikeCount, result.downvotes);
            updateCountWithAnimation(scoreElement, result.score);

            // Appliquer les styles en fonction du vote de l'utilisateur
            applyVoteStyles(result.user_vote, upvoteBtn, downvoteBtn, scoreElement, voteContainer);

            // Animation de succès
            showVoteSuccess(clickedBtn);
        } else {
            // En cas d'erreur, restaurer l'état précédent
            restorePreviousState(previousState, upvoteBtn, downvoteBtn, scoreElement, likeCount, dislikeCount, voteContainer);
            showError(result.message || 'Erreur lors du vote');
        }
    })
    .catch(error => {
        console.error('Erreur:', error);
        // Restaurer l'état précédent en cas d'erreur réseau
        restorePreviousState(previousState, upvoteBtn, downvoteBtn, scoreElement, likeCount, dislikeCount, voteContainer);
        showError('Erreur lors du vote');
    })
    .finally(() => {
        // Réactiver les boutons
        if (upvoteBtn) upvoteBtn.disabled = false;
        if (downvoteBtn) downvoteBtn.disabled = false;
    });
}

// Fonction pour mettre à jour un compteur avec animation
function updateCountWithAnimation(element, newValue) {
    if (!element) return;

    const oldValue = parseInt(element.textContent) || 0;
    const diff = newValue - oldValue;

    // Animation de changement
    element.style.transition = 'all 0.3s ease';
    
    if (diff > 0) {
        // Augmentation - animation vers le haut
        element.style.transform = 'translateY(-10px)';
        element.style.opacity = '0';
        
        setTimeout(() => {
            element.textContent = newValue;
            element.style.transform = 'translateY(10px)';
            
            setTimeout(() => {
                element.style.transform = 'translateY(0)';
                element.style.opacity = '1';
            }, 50);
        }, 150);
    } else if (diff < 0) {
        // Diminution - animation vers le bas
        element.style.transform = 'translateY(10px)';
        element.style.opacity = '0';
        
        setTimeout(() => {
            element.textContent = newValue;
            element.style.transform = 'translateY(-10px)';
            
            setTimeout(() => {
                element.style.transform = 'translateY(0)';
                element.style.opacity = '1';
            }, 50);
        }, 150);
    } else {
        // Pas de changement - juste mettre à jour
        element.textContent = newValue;
    }
}

// Fonction pour appliquer les styles en fonction du vote
function applyVoteStyles(userVote, upvoteBtn, downvoteBtn, scoreElement, voteContainer) {
    if (!upvoteBtn || !downvoteBtn) return;

    // Transition fluide
    const transition = 'all 0.3s cubic-bezier(0.4, 0, 0.2, 1)';
    upvoteBtn.style.transition = transition;
    downvoteBtn.style.transition = transition;
    if (scoreElement) scoreElement.style.transition = transition;
    if (voteContainer) voteContainer.style.transition = transition;

    if (userVote === 'up') {
        // État upvote - thème orange
        upvoteBtn.style.color = '#FF4500';
        upvoteBtn.style.backgroundColor = 'rgba(255, 69, 0, 0.15)';
        upvoteBtn.style.transform = 'scale(1.05)';
        
        downvoteBtn.style.color = '#ccc';
        downvoteBtn.style.backgroundColor = 'transparent';
        downvoteBtn.style.transform = 'scale(1)';
        
        if (scoreElement) {
            scoreElement.style.color = '#FF4500';
            scoreElement.style.fontWeight = 'bold';
        }
        
        if (voteContainer) {
            voteContainer.style.backgroundColor = 'rgba(255, 69, 0, 0.05)';
        }
    } else if (userVote === 'down') {
        // État downvote - thème bleu
        upvoteBtn.style.color = '#ccc';
        upvoteBtn.style.backgroundColor = 'transparent';
        upvoteBtn.style.transform = 'scale(1)';
        
        downvoteBtn.style.color = '#7193FF';
        downvoteBtn.style.backgroundColor = 'rgba(113, 147, 255, 0.15)';
        downvoteBtn.style.transform = 'scale(1.05)';
        
        if (scoreElement) {
            scoreElement.style.color = '#7193FF';
            scoreElement.style.fontWeight = 'bold';
        }
        
        if (voteContainer) {
            voteContainer.style.backgroundColor = 'rgba(113, 147, 255, 0.05)';
        }
    } else {
        // Pas de vote - état neutre
        upvoteBtn.style.color = '#777';
        upvoteBtn.style.backgroundColor = 'transparent';
        upvoteBtn.style.transform = 'scale(1)';
        
        downvoteBtn.style.color = '#777';
        downvoteBtn.style.backgroundColor = 'transparent';
        downvoteBtn.style.transform = 'scale(1)';
        
        if (scoreElement) {
            scoreElement.style.color = 'var(--marron)';
            scoreElement.style.fontWeight = 'bold';
        }
        
        if (voteContainer) {
            voteContainer.style.backgroundColor = 'transparent';
        }
    }
}

// Fonction pour restaurer l'état précédent
function restorePreviousState(state, upvoteBtn, downvoteBtn, scoreElement, likeCount, dislikeCount, voteContainer) {
    if (upvoteBtn) {
        upvoteBtn.style.color = state.upvoteColor;
        upvoteBtn.style.backgroundColor = state.upvoteBg;
    }
    if (downvoteBtn) {
        downvoteBtn.style.color = state.downvoteColor;
        downvoteBtn.style.backgroundColor = state.downvoteBg;
    }
    if (scoreElement) {
        scoreElement.style.color = state.scoreColor;
        scoreElement.textContent = state.scoreText;
    }
    if (likeCount) {
        likeCount.textContent = state.likesText;
    }
    if (dislikeCount) {
        dislikeCount.textContent = state.dislikesText;
    }
    if (voteContainer) {
        voteContainer.style.backgroundColor = state.containerBg;
    }
}

// Animation de succès visuelle
function showVoteSuccess(button) {
    if (!button) return;
    
    // Créer une particule d'animation
    const particle = document.createElement('div');
    particle.style.position = 'absolute';
    particle.style.width = '20px';
    particle.style.height = '20px';
    particle.style.borderRadius = '50%';
    particle.style.backgroundColor = button.style.color;
    particle.style.opacity = '0.6';
    particle.style.pointerEvents = 'none';
    particle.style.zIndex = '1000';
    
    const rect = button.getBoundingClientRect();
    particle.style.left = rect.left + rect.width / 2 + 'px';
    particle.style.top = rect.top + rect.height / 2 + 'px';
    
    document.body.appendChild(particle);
    
    // Animation de la particule
    particle.animate([
        { transform: 'translate(-50%, -50%) scale(1)', opacity: 0.6 },
        { transform: 'translate(-50%, -100px) scale(0)', opacity: 0 }
    ], {
        duration: 600,
        easing: 'ease-out'
    }).onfinish = () => {
        particle.remove();
    };
}

// Fonction pour les boutons like/dislike dans la page de détail du post
function votePostDetail(postId, type) {
    const likeBtn = document.querySelector('.action-btn.active-like') || 
                    document.querySelector(`button[onclick="votePost(${postId}, 'up')"]`);
    const dislikeBtn = document.querySelector('.action-btn.active-dislike') || 
                       document.querySelector(`button[onclick="votePost(${postId}, 'down')"]`);
    const likesElement = document.getElementById('post-likes');
    const dislikesElement = document.getElementById('post-dislikes');

    // Sauvegarder l'état actuel
    const previousState = {
        likeClass: likeBtn?.className || '',
        dislikeClass: dislikeBtn?.className || '',
        likesText: likesElement?.textContent || '0',
        dislikesText: dislikesElement?.textContent || '0'
    };

    // Désactiver les boutons
    if (likeBtn) likeBtn.disabled = true;
    if (dislikeBtn) dislikeBtn.disabled = true;

    // Animation de clic
    const clickedBtn = type === 'up' ? likeBtn : dislikeBtn;
    if (clickedBtn) {
        clickedBtn.style.transform = 'scale(1.1)';
        setTimeout(() => {
            clickedBtn.style.transform = 'scale(1)';
        }, 150);
    }

    // Envoyer la requête
    fetch(`/forum/vote/${postId}/${type}`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        }
    })
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            // Mettre à jour les compteurs avec animation
            updateCountWithAnimation(likesElement, result.upvotes);
            updateCountWithAnimation(dislikesElement, result.downvotes);

            // Mettre à jour les classes des boutons
            if (likeBtn && dislikeBtn) {
                likeBtn.className = 'action-btn';
                dislikeBtn.className = 'action-btn';
                
                if (result.user_vote === 'up') {
                    likeBtn.className = 'action-btn active-like';
                } else if (result.user_vote === 'down') {
                    dislikeBtn.className = 'action-btn active-dislike';
                }
            }

            // Animation de succès
            showVoteSuccess(clickedBtn);
        } else {
            // Restaurer l'état précédent
            if (likeBtn) likeBtn.className = previousState.likeClass;
            if (dislikeBtn) dislikeBtn.className = previousState.dislikeClass;
            if (likesElement) likesElement.textContent = previousState.likesText;
            if (dislikesElement) dislikesElement.textContent = previousState.dislikesText;
            
            showError(result.message || 'Erreur lors du vote');
        }
    })
    .catch(error => {
        console.error('Erreur:', error);
        // Restaurer l'état précédent
        if (likeBtn) likeBtn.className = previousState.likeClass;
        if (dislikeBtn) dislikeBtn.className = previousState.dislikeClass;
        if (likesElement) likesElement.textContent = previousState.likesText;
        if (dislikesElement) dislikesElement.textContent = previousState.dislikesText;
        
        showError('Erreur lors du vote');
    })
    .finally(() => {
        // Réactiver les boutons
        if (likeBtn) likeBtn.disabled = false;
        if (dislikeBtn) dislikeBtn.disabled = false;
    });
}

// Initialiser les transitions CSS au chargement
document.addEventListener('DOMContentLoaded', function() {
    // Ajouter les transitions CSS à tous les boutons de vote
    const voteButtons = document.querySelectorAll('[data-upvote], [data-downvote]');
    voteButtons.forEach(btn => {
        btn.style.transition = 'all 0.3s cubic-bezier(0.4, 0, 0.2, 1)';
    });

    // Ajouter les transitions aux compteurs
    const counters = document.querySelectorAll('[data-score], [data-likes], [data-dislikes]');
    counters.forEach(counter => {
        counter.style.transition = 'all 0.3s ease';
    });
});
