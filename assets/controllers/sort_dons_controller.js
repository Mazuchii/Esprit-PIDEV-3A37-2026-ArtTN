import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['button', 'sponsor'];

    connect() {
        this.sortOrder = 'asc'; // Start with ascending
    }

    toggleSort() {
        // Sort dons within each sponsor
        this.sponsorTargets.forEach(sponsor => {
            const donsContainer = sponsor.querySelector('.sponsor-dons');
            if (donsContainer) {
                const donItems = Array.from(donsContainer.querySelectorAll('.don-item'));

                donItems.sort((a, b) => {
                    const montantA = parseFloat(a.querySelector('span strong').nextSibling.textContent.trim().replace(' €', ''));
                    const montantB = parseFloat(b.querySelector('span strong').nextSibling.textContent.trim().replace(' €', ''));

                    if (this.sortOrder === 'asc') {
                        return montantA - montantB;
                    } else {
                        return montantB - montantA;
                    }
                });

                // Re-append sorted don items
                donItems.forEach(item => donsContainer.appendChild(item));
            }
        });

        // Toggle sort order for next click
        this.sortOrder = this.sortOrder === 'asc' ? 'desc' : 'asc';

        // Update button text to indicate current sort order
        this.buttonTarget.textContent = this.sortOrder === 'asc' ? 'Trier par prix (Croissant)' : 'Trier par prix (Décroissant)';
    }
}
