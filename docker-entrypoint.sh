#!/bin/sh
# Turns HTTPS on unless HTTPS_ENABLED=false, then starts the normal PHP entrypoint.
set -eu

# apache-site.conf uses the same paths.
mounted=/etc/apache2/tls
generated=/run/apache2/tls

case "${HTTPS_ENABLED:-true}" in
	true) ;;
	false)
		echo "tls: HTTPS_ENABLED=false, serving HTTP only" >&2
		exec docker-php-entrypoint "$@"
		;;
	*)
		echo "tls: HTTPS_ENABLED must be true or false, got '$HTTPS_ENABLED'" >&2
		exit 1
		;;
esac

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

# Turns on the HTTPS block in apache-site.conf. Other commands, such as a shell, run as given.
case "${1:-}" in
	apache2-foreground | -*) set -- "$@" -D HTTPS ;;
esac

exec docker-php-entrypoint "$@"
