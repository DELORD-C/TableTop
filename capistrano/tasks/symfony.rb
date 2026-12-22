namespace :tabletop do
  desc "Upload the Encore build made by CI (the server's Node is too old to build it)"
  task :upload_assets do
    on roles(:web) do
      # Built by the workflow before `cap deploy`; see .github/workflows/deploy.yml.
      upload! "assets.tgz", "#{release_path}/assets.tgz"
      within release_path do
        execute :tar, "xzf", "assets.tgz"
        execute :rm, "assets.tgz"
      end
      # Default tokens go straight to the shared uploads dir: tar would replace the release's symlink.
      upload! "tokens.tgz", "#{shared_path}/tokens.tgz"
      execute :tar, "xzf", "#{shared_path}/tokens.tgz", "-C", "#{shared_path}/public/uploads"
      execute :rm, "#{shared_path}/tokens.tgz"
    end
  end

  desc "Run pending Doctrine migrations (or create the schema on an empty database)"
  task :migrate do
    on roles(:web) do
      within release_path do
        # The first migrations ALTER tables they never create, so they can't build a fresh database.
        if test(fetch(:php), fetch(:symfony_console), "dbal:run-sql", "'SELECT 1 FROM game LIMIT 1'", "--env=prod")
          execute fetch(:php), fetch(:symfony_console), "doctrine:migrations:migrate", "--no-interaction", "--allow-no-migration", "--env=prod"
        else
          execute fetch(:php), fetch(:symfony_console), "doctrine:schema:create", "--env=prod"
          execute fetch(:php), fetch(:symfony_console), "doctrine:migrations:sync-metadata-storage", "--env=prod"
          execute fetch(:php), fetch(:symfony_console), "doctrine:migrations:version", "--add", "--all", "--no-interaction", "--env=prod"
        end
      end
    end
  end

  desc "Warm up the Symfony cache for the new release"
  task :cache_warmup do
    on roles(:web) do
      within release_path do
        execute fetch(:php), fetch(:symfony_console), "cache:warmup", "--env=prod"
      end
    end
  end
end

after "deploy:updated", "tabletop:upload_assets"
after "deploy:updated", "tabletop:migrate"
after "deploy:updated", "tabletop:cache_warmup"
