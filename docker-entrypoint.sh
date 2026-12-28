#!/bin/sh
# Turns HTTP and HTTPS on unless HTTP_ENABLED or HTTPS_ENABLED is false, then starts the normal
# PHP entrypoint.
set -eu

# apache-site.conf uses the same paths.
mounted=/etc/apache2/tls
generated=/run/apache2/tls

http=${HTTP_ENABLED:-true}
https=${HTTPS_ENABLED:-true}

check_switch() {
	case "$2" in
		true | false) ;;
		*)
			echo "$1 must be true or false, got '$2'" >&2
			exit 1
			;;
	esac
}
check_switch HTTP_ENABLED "$http"
check_switch HTTPS_ENABLED "$https"

# Other commands, such as a shell, run as given.
case "${1:-}" in
	apache2-foreground | -*) ;;
	*) exec docker-php-entrypoint "$@" ;;
esac

if [ "$http" = false ] && [ "$https" = false ]; then
	echo "HTTP_ENABLED and HTTPS_ENABLED are both false, nothing to serve" >&2
	exit 1
fi

# HTTP and HTTPS turn on the matching blocks in apache-site.conf.
if [ "$http" = true ]; then
	set -- "$@" -D HTTP
else
	echo "http: HTTP_ENABLED=false, not listening on port 80" >&2
fi

if [ "$https" = true ]; then
	set -- "$@" -D HTTPS
	if [ -e "$mounted/tls.crt" ] && [ -e "$mounted/tls.key" ]; then
		echo "tls: using the certificate in $mounted" >&2
	elif [ -e "$mounted/tls.crt" ] || [ -e "$mounted/tls.key" ]; then
		echo "tls: $mounted needs both tls.crt and tls.key, found only one" >&2
		exit 1
	else
		# Made at start, not at build: a key inside a public image is not a secret.
		echo "tls: nothing in $mounted, generating a self-signed certificate" >&2
		(
			umask 077
			mkdir -p "$generated"
			openssl req -x509 -newkey ec -pkeyopt ec_paramgen_curve:prime256v1 -noenc -days 3650 \
				-subj "/CN=php-spitback snakeoil" \
				-addext "subjectAltName=DNS:$(hostname),DNS:localhost,IP:127.0.0.1" \
				-addext "basicConstraints=critical,CA:FALSE" \
				-keyout "$generated/tls.key" -out "$generated/tls.crt" 2>&1
		) >&2
	fi
else
	echo "tls: HTTPS_ENABLED=false, not listening on port 443" >&2
fi

exec docker-php-entrypoint "$@"
