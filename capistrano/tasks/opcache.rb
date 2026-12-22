require "shellwords"

# OVH's ModSecurity 403s requests whose User-Agent is empty or contains "curl" (bad_robots rule);
# any other token passes. Kept free of spaces/shell metacharacters so SSHKit's shell run needs no quoting.
DEPLOY_USER_AGENT = "TableTop-Deploy/1.0".freeze

# OVH's ModSecurity also 403s a POST with no body, so both endpoints are POSTed with a throwaway
# body (the controllers ignore it) to get past the WAF. Kept simple to avoid SSHKit shell quoting.
DEPLOY_POST_BODY = "deploy=1".freeze

namespace :tabletop do
  desc "Reset PHP-FPM's OPcache for the release that was just activated"
  task :opcache_reset do
    on roles(:web) do
      # .env.local is a linked file (shared across releases, see deploy.rb), so it's the one
      # place both this task and OpcacheResetController agree on the secret without Capistrano
      # needing its own separate copy of it. grep's exit code is 1 when the line isn't found at
      # all (e.g. not configured yet) - raise_on_non_zero_exit: false treats that the same as an
      # empty secret instead of failing the deploy.
      secret = capture(
        :grep, "-m1", "^OPCACHE_RESET_SECRET=", "#{shared_path}/.env.local",
        raise_on_non_zero_exit: false
      ).sub(/\AOPCACHE_RESET_SECRET=/, "").strip

      if secret.empty?
        info "Skipping OPcache reset: OPCACHE_RESET_SECRET isn't set in .env.local on this server"
        next
      end

      # Deliberately a real HTTP round-trip (not a local PHP CLI call): OPcache is per-SAPI
      # shared memory, so only a request PHP-FPM itself executes can clear the pool actually
      # serving the site - see OpcacheResetter's docblock.
      execute :curl, "-fsS", "-X", "POST", "-d", DEPLOY_POST_BODY,
        "-A", DEPLOY_USER_AGENT,
        "-H", "X-Opcache-Reset-Secret: #{secret}".shellescape,
        "#{fetch(:app_url)}/internal/opcache-reset"
    end
  end
end

# Hooked on deploy:published, not deploy:symlink:release: real_current.rb (loaded after this file)
# clears that task's actions to redefine it, which silently dropped any hook attached to it, so
# the OPcache reset never actually ran.
after "deploy:published", "tabletop:opcache_reset"
