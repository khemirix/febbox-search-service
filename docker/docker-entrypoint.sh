#!/bin/sh
set -e

# remove quotes from variable if present
FOURGET_PROTO="${FOURGET_PROTO%\"}"
FOURGET_PROTO="${FOURGET_PROTO#\"}"

# make lowercase
FOURGET_PROTO=`echo $FOURGET_PROTO | awk '{print tolower($0)}'`

FOURGET_SRC='/var/www/html/4get'

mkdir -p /etc/apache2

if [ "$FOURGET_PROTO" = "https" ]; then
        echo "Using https configuration"
        cp -r ${FOURGET_SRC}/docker/apache/https/httpd.conf /etc/apache2
        cp -r ${FOURGET_SRC}/docker/apache/https/conf.d/* /etc/apache2/conf.d

else
        echo "Using http configuration"
        cp -r ${FOURGET_SRC}/docker/apache/http/httpd.conf /etc/apache2
        cp -r ${FOURGET_SRC}/docker/apache/http/conf.d/* /etc/apache2/conf.d
fi

# Render (and most container hosts) require the HTTP server to listen on
# 0.0.0.0 and on the port supplied in $PORT (Render default: 10000).
sed -i "s/^Listen 80/Listen ${PORT:-80}/" /etc/apache2/httpd.conf

php ./docker/gen_config.php

if [ "$@" = "start" ]; then
        echo "4get is running"
        exec httpd -DFOREGROUND
else 
        exec "$@"
fi

