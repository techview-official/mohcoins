#!/bin/sh

set -e

php artisan migrate:fresh --force

exec /usr/bin/supervisord -c /etc/supervisord.conf