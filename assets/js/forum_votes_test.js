/**
 * Script de test pour le système de vote du forum
 * À utiliser dans la console du navigateur pour tester les fonctionnalités
 */

// Test 1: Vérifier que les fonctions sont disponibles
function testFunctionsAvailable() {
    console.log('🧪 Test 1: Vérification des fonctions...');
    const functions = ['votePost', 'updateCountWithAnimation', 'applyVoteStyles', 'showVoteSuccessAnimation'];
    let allAvailable = true;
    
    functions.forEach(fn => {
        if (typeof window[fn] === 'function') {
            console.log(`✅ ${fn} est disponible`);
        } else {
            console.log(`❌ ${fn} n'est pas disponible`);
            allAvailable = false;
        }
    });
    
    return allAvailable;
}

// Test 2: Vérifier que les éléments DOM existent
function testDOMElements() {
    console.log('🧪 Test 2: Vérification des éléments DOM...');
    const selectors = [
        '[data-upvote]',
        '[data-downvote]',
        '[data-score]',
        '[data-likes]',
        '[data-dislikes]'
    ];
    
    let allFound = true;
    selectors.forEach(selector => {
        const elements = document.querySelectorAll(selector);
        if (elements.length > 0) {
            console.log(`✅ ${selector} trouvé (${elements.length} éléments)`);
        } else {
            console.log(`❌ ${selector} non trouvé`);
            allFound = false;
        }
    });
    
    return allFound;
}

// Test 3: Vérifier que les styles CSS sont chargés
function testCSSLoaded() {
    console.log('🧪 Test 3: Vérification du CSS...');
    const testElement = document.querySelector('[data-upvote]');
    
    if (!testElement) {
        console.log('❌ Aucun bouton de vote trouvé pour tester le CSS');
        return false;
    }
    
    const styles = window.getComputedStyle(testElement);
    const hasTransition = styles.transition !== 'all 0s ease 0s';
    
    if (hasTransition) {
        console.log('✅ Les transitions CSS sont appliquées');
        console.log(`   Transition: ${styles.transition}`);
        return true;
    } else {
        console.log('❌ Les transitions CSS ne sont pas appliquées');
        return false;
    }
}

// Test 4: Simuler un vote (sans envoyer de requête)
function testVoteAnimation(postId) {
    console.log(`🧪 Test 4: Simulation d'animation de vote pour le post ${postId}...`);
    
    const upvoteBtn = document.querySelector(`[data-upvote="${postId}"]`);
    const scoreElement = document.querySelector(`[data-score="${postId}"]`);
    
    if (!upvoteBtn || !scoreElement) {
        console.log('❌ Éléments non trouvés');
        return false;
    }
    
    // Simuler l'animation de clic
    upvoteBtn.style.transition = 'transform 0.15s ease';
    upvoteBtn.style.transform = 'scale(1.2)';
    
    setTimeout(() => {
        upvoteBtn.style.transform = 'scale(1)';
        console.log('✅ Animation de clic simulée avec succès');
    }, 150);
    
    // Simuler l'animation du compteur
    const currentScore = parseInt(scoreElement.textContent) || 0;
    updateCountWithAnimation(scoreElement, currentScore + 1);
    console.log('✅ Animation du compteur simulée avec succès');
    
    return true;
}

// Test 5: Vérifier la gestion des erreurs
function testErrorHandling() {
    console.log('🧪 Test 5: Test de la gestion des erreurs...');
    
    // Créer un état de test
    const testState = {
        upvoteColor: 'rgb(119, 119, 119)',
        upvoteBg: 'transparent',
        scoreText: '42'
    };
    
    const upvoteBtn = document.querySelector('[data-upvote]');
    const scoreElement = document.querySelector('[data-score]');
    
    if (!upvoteBtn || !scoreElement) {
        console.log('❌ Éléments non trouvés');
        return false;
    }
    
    // Modifier les éléments
    upvoteBtn.style.color = 'red';
    scoreElement.textContent = '999';
    
    // Restaurer avec la fonction
    if (typeof restorePreviousState === 'function') {
        restorePreviousState(testState, upvoteBtn, null, scoreElement, null, null, null);
        
        if (upvoteBtn.style.color === testState.upvoteColor && scoreElement.textContent === testState.scoreText) {
            console.log('✅ La restauration de l\'état fonctionne correctement');
            return true;
        } else {
            console.log('❌ La restauration de l\'état a échoué');
            return false;
        }
    } else {
        console.log('❌ La fonction restorePreviousState n\'est pas disponible');
        return false;
    }
}

// Test 6: Vérifier les performances
function testPerformance() {
    console.log('🧪 Test 6: Test de performance...');
    
    const iterations = 100;
    const startTime = performance.now();
    
    for (let i = 0; i < iterations; i++) {
        const testElement = document.createElement('div');
        testElement.textContent = '0';
        document.body.appendChild(testElement);
        
        if (typeof updateCountWithAnimation === 'function') {
            updateCountWithAnimation(testElement, i);
        }
        
        document.body.removeChild(testElement);
    }
    
    const endTime = performance.now();
    const duration = endTime - startTime;
    
    console.log(`✅ ${iterations} animations en ${duration.toFixed(2)}ms`);
    console.log(`   Moyenne: ${(duration / iterations).toFixed(2)}ms par animation`);
    
    return duration < 1000; // Devrait prendre moins d'une seconde
}

// Exécuter tous les tests
function runAllTests() {
    console.log('🚀 Démarrage des tests du système de vote...\n');
    
    const results = {
        functionsAvailable: testFunctionsAvailable(),
        domElements: testDOMElements(),
        cssLoaded: testCSSLoaded(),
        performance: testPerformance()
    };
    
    console.log('\n📊 Résultats des tests:');
    console.log('========================');
    
    let passed = 0;
    let total = 0;
    
    for (const [test, result] of Object.entries(results)) {
        total++;
        if (result) {
            passed++;
            console.log(`✅ ${test}: RÉUSSI`);
        } else {
            console.log(`❌ ${test}: ÉCHOUÉ`);
        }
    }
    
    console.log('========================');
    console.log(`📈 Score: ${passed}/${total} tests réussis (${((passed/total)*100).toFixed(0)}%)`);
    
    if (passed === total) {
        console.log('🎉 Tous les tests sont passés avec succès !');
    } else {
        console.log('⚠️ Certains tests ont échoué. Vérifiez les logs ci-dessus.');
    }
    
    return results;
}

// Test interactif pour un post spécifique
function testVoteForPost(postId) {
    console.log(`\n🎯 Test interactif pour le post ${postId}`);
    console.log('Cliquez sur les boutons de vote pour tester les animations.');
    
    const upvoteBtn = document.querySelector(`[data-upvote="${postId}"]`);
    const downvoteBtn = document.querySelector(`[data-downvote="${postId}"]`);
    
    if (!upvoteBtn || !downvoteBtn) {
        console.log('❌ Post non trouvé');
        return;
    }
    
    // Ajouter des listeners temporaires pour logger les clics
    const upvoteHandler = () => console.log('👍 Upvote cliqué');
    const downvoteHandler = () => console.log('👎 Downvote cliqué');
    
    upvoteBtn.addEventListener('click', upvoteHandler, { once: true });
    downvoteBtn.addEventListener('click', downvoteHandler, { once: true });
    
    console.log('✅ Listeners ajoutés. Testez maintenant les boutons !');
}

// Exporter les fonctions de test
window.forumVoteTests = {
    runAllTests,
    testFunctionsAvailable,
    testDOMElements,
    testCSSLoaded,
    testVoteAnimation,
    testErrorHandling,
    testPerformance,
    testVoteForPost
};

console.log('📦 Tests du système de vote chargés !');
console.log('💡 Utilisez forumVoteTests.runAllTests() pour exécuter tous les tests');
console.log('💡 Utilisez forumVoteTests.testVoteForPost(postId) pour tester un post spécifique');
