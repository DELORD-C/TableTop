namespace :tabletop do
  desc "Bootstrap composer.phar on the server if missing"
  task :setup_composer do
    on roles(:web) do
      composer_path = fetch(:composer)
      next if test("[ -f #{composer_path} ]")

      install_dir = File.dirname(composer_path)
      execute :mkdir, "-p", install_dir
      upload! "scripts/install_composer.sh", "install_composer.sh"
      execute :chmod, "700", "install_composer.sh"
      execute "./install_composer.sh #{install_dir} 2"
      execute :rm, "install_composer.sh"
    end
  end

  desc "Run composer install for the new release"
  task :composer_install do
    on roles(:web) do
      composer_tmpdir = fetch(:composer_tmpdir)
      execute :mkdir, "-p", composer_tmpdir
      within release_path do
        execute fetch(:php), "-d", "sys_temp_dir=#{composer_tmpdir}", fetch(:composer),
                "install --no-dev --optimize-autoloader --no-interaction --no-progress"
      end
      execute :rm, "-rf", composer_tmpdir
    end
  end
end

before "deploy:starting", "tabletop:setup_composer"
after "deploy:updated", "tabletop:composer_install"
