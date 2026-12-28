# PHP Spit-back

Open in phpstorm. Use dockerfile for php debug builds.

After starting this hosts a webservice on ports 80 (http) and 443 (https) that returns all and any 
$_ type magic php vars. See $_Request, $_Get, $_Post, $_Server, $_Env.

Every path returns the same page, so it works behind any ingress path or rewrite.

Build image with 
`docker build . --tag php-spitback:latest`

Run image with `docker run --rm --publish 80:80/tcp --publish 443:443/tcp php-spitback:latest`

## HTTPS

HTTPS is on by default. Set the environment variable `HTTPS_ENABLED=false` to serve HTTP only.

Without a certificate, the container generates a self-signed one each time it starts.
To use your own, mount a directory with `tls.crt` (including any intermediates) and `tls.key`
at `/etc/apache2/tls`.

In Kubernetes, the manifests mount the Secret `php-spitback-tls` there if it exists:

`kubectl create secret tls php-spitback-tls --cert=tls.crt --key=tls.key`

The certificate is read at startup, so restart the pod after adding or renewing it.

## Debugging

Setup for debugging with xdebug. Mark a debug point in idea and start listening for debug points.