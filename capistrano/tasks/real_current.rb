# OVH's multisite panel serves each domain from a fixed path
# (production/current/public) and cannot follow a symlink there — Capistrano's
# default `current -> releases/<ts>` symlink 403s on every request. This file
# replaces the symlink-based activation with a real `current` directory:
# on each deploy the new release is renamed into place as `current`, and
# whatever was `current` before is archived under `releases/<timestamp>`.
#
# This also means Capistrano's built-in `deploy:rollback` can't be trusted —
# it inspects `readlink current_path`, which fails silently once `current`
# is a real directory rather than a symlink, and could behave unpredictably.
# Use `tabletop:rollback` instead (see below), not `cap <stage> deploy:rollback`.

Rake::Task["deploy:symlink:release"].clear_actions
Rake::Task["deploy:cleanup"].clear_actions

namespace :deploy do
  namespace :symlink do
    desc "Activate the release by renaming it to `current` (real directory, no symlink)"
    task :release do
      on release_roles :all do
        current = current_path

        # `mv src dest` follows dest when it's a symlink-to-directory instead
        # of replacing it — current must be gone (as a symlink) or renamed
        # away (as a real directory) before the final mv, or the new release
        # silently ends up nested inside whatever `current` used to be.
        #
        # Both steps run as ONE remote command (not two separate `execute`
        # calls) so there's no SSH-round-trip-wide gap where `current`
        # doesn't exist at all — only the microseconds between two renames
        # processed back-to-back on the server itself.
        if test("[ -L #{current} ]")
          execute "rm #{current} && mv #{release_path} #{current}"
        elsif test("[ -d #{current} ]")
          timestamp = capture(:date, "+%Y%m%d%H%M%S").strip
          archived = releases_path.join(timestamp)
          execute "mv #{current} #{archived} && mv #{release_path} #{current}"
        else
          execute :mv, release_path, current
        end
      end
    end
  end

  desc "Keep only the N most recently archived releases (the live release itself lives outside releases/ now)"
  task :cleanup do
    on release_roles :all do
      keep = fetch(:keep_releases)
      archived = capture(:ls, "-1", releases_path).split.sort
      excess = archived.length - keep

      next unless excess.positive?

      to_delete = archived.first(excess).map { |dir| releases_path.join(dir).to_s }
      execute :rm, "-rf", *to_delete
    end
  end
end

namespace :tabletop do
  desc "Roll back to the most recently archived release"
  task :rollback do
    on release_roles :all do
      current = current_path
      archived = capture(:ls, "-1", releases_path).split.sort

      if archived.empty?
        error "No archived release to roll back to."
        next
      end

      most_recent_archived = releases_path.join(archived.last)
      timestamp = capture(:date, "+%Y%m%d%H%M%S").strip
      rolled_back = releases_path.join("rolled-back-#{timestamp}")
      execute "mv #{current} #{rolled_back} && mv #{most_recent_archived} #{current}"
    end
  end
end

# OVH's Apache also refuses Capistrano's absolute `public/uploads` symlink
# (403 on every uploaded file) but follows a relative one. `current` and
# `releases/<ts>` sit at the same depth, so the relative path holds after the
# rename above.
namespace :deploy do
  namespace :symlink do
    task :relative_uploads do
      on release_roles :all do
        execute "ln -sfn ../../shared/public/uploads #{release_path}/public/uploads.tmp && mv -T #{release_path}/public/uploads.tmp #{release_path}/public/uploads"
      end
    end
  end
end
after "deploy:symlink:linked_dirs", "deploy:symlink:relative_uploads"
