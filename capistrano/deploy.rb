set :tmp_dir, "/home/ezfishc/tmp"

set :php, "/usr/local/php8.5/bin/php"
set :composer, "$HOME/shared/composer.phar"
set :composer_tmpdir, "/home/ezfishc/tmp/composer-$$"
set :symfony_console, "bin/console"

append :linked_files, ".env.local"
append :linked_dirs, "var/log", "public/uploads"

set :keep_releases, 3
