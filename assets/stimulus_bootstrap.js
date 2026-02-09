import { startStimulusApp } from '@symfony/stimulus-bundle';
import sort_dons_controller from './controllers/sort_dons_controller.js';

const app = startStimulusApp();
// register any custom, 3rd party controllers here
app.register('sort-dons', sort_dons_controller);
