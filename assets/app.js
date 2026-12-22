import './bootstrap.js';
import './styles/app.scss';

// Bootstrap Framework
import 'bootstrap/scss/bootstrap.scss';
import 'bootstrap-icons/font/bootstrap-icons.scss';
require('bootstrap');

// Theme
require('trix');


// Custom Scripts
require('./js/script');
require('./js/dice');
require('./js/ajax');
require('./js/actions');
require('./js/fight');
require('./js/map');
require('./js/sound');
require('./js/pwa');
require('./js/live');
require('./js/push');

// Start the Stimulus application
import './bootstrap';

Turbo.setFormMode('off')