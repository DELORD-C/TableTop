role :web, "ezfishc@ssh.cluster129.hosting.ovh.net"

set :deploy_to, "/home/ezfishc/confrerie/staging"
set :branch, "staging"
set :keep_releases, 1
set :app_url, "https://preprod.confrerie.cloud"
