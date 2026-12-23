import './bootstrap.js';
import '@fontsource/alegreya/500.css';
import '@fontsource/alegreya/700.css';
import '@fontsource/alegreya-sans/400.css';
import '@fontsource/alegreya-sans/500.css';
import '@fontsource/alegreya-sans/700.css';
import 'bootstrap-icons/font/bootstrap-icons.scss';
import './styles/app.scss'; // Bootstrap is compiled inside, with the game palette
require('bootstrap');


// Custom Scripts
require('./js/script');
require('./js/nav');
require('./js/dice');
require('./js/ajax');
require('./js/actions');
require('./js/fight');
require('./js/inventory');
require('./js/map');
require('./js/sound');
require('./js/music');
require('./js/pwa');
require('./js/live');
require('./js/push');
require('./js/chat');
require('./js/wow');
require('./js/levelup');

// Start the Stimulus application
import './bootstrap';
