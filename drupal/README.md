# Drupal base images

## OpenShift

Supported PHP versions: `8.5`, `8.4`:

- `ghcr.io/city-of-helsinki/drupal-docker-base:latest-dev` (PHP 8.5)
- `ghcr.io/city-of-helsinki/drupal-docker-base:latest` (PHP 8.5)
- `ghcr.io/city-of-helsinki/drupal-docker-base:8.5-dev`
- `ghcr.io/city-of-helsinki/drupal-docker-base:8.5`
- `ghcr.io/city-of-helsinki/drupal-docker-base:8.4-dev`
- `ghcr.io/city-of-helsinki/drupal-docker-base:8.4`

## Local / CI

Supported PHP versions: `8.5`, `8.4`:

- `ghcr.io/city-of-helsinki/drupal-web:latest-dev` (PHP 8.5)
- `ghcr.io/city-of-helsinki/drupal-web:8.5-dev`
- `ghcr.io/city-of-helsinki/drupal-web:latest` (PHP 8.5)
- `ghcr.io/city-of-helsinki/drupal-web:8.5`
- `ghcr.io/city-of-helsinki/drupal-web:8.4-dev`
- `ghcr.io/city-of-helsinki/drupal-web:8.4`

## Development

Make sure you're logged in to `ghcr.io` Docker repository: https://docs.github.com/en/packages/working-with-a-github-packages-registry/working-with-the-container-registry#authenticating-to-the-container-registry

See [Makefile](Makefile) for up-to-date build commands.

## Updating PHP version

Make sure to update `latest` and `latest-dev` tags accordingly in th [docker-bake.hcl](/drupal/docker-bake.hcl) file. These tags should always point to the latest supported PHP version, `8.4-dev` or `8.4` for example.

### Build & Push

```bash
# Build and push all images
make push-prod
# Build and push drupal-docker-base images
make push-php
# Build and push drupal-web images
make push-php-web
# Build and push a specific version of drupal-docker-base image
make push-php84
# Build and push a specific version of drupal-web image
make push-php84-web

# Build and push a development version of drupal-docker-base images
make push-php-dev
# Build and push a development version of drupal-web-images
make push-php-web-dev
# Build and push a development version of drupal-docker-base images
make push-php84-dev
# Build and push a specific version of drupal-web development image
make push-php84-web-dev
```

### Testing

We use `phpunit` to verify images are built correctly. See [tests/](tests/) for available tests.

#### Run tests

```bash
# Test all images on all platforms. Other platforms than your own run under
# QEMU emulation, which takes a long time.
make test
# Test all images on one platform
make test PLATFORM=linux/amd64
# Test drupal-docker-base images
make test-php
# Test drupal-web images
make test-php-web
```

### Release process

You can either build and push images manually, or build images using GitHub Actions.

Go to `Actions` -> `drupal-build.yml` -> Click "Run workflow" -> Select an environment -> Run workflow.

The workflow builds and tests each platform on a native runner (`linux/amd64` and `linux/arm64`), and pushes the images without tags (`make push-by-digest`). A final job tags them as multi-platform images (`make merge-manifests`).

The images are based on the official [`php` Docker images](https://hub.docker.com/_/php) (`php:<version>-fpm-alpine`). The PHP extensions are compiled with [install-php-extensions](https://github.com/mlocati/docker-php-extension-installer). Rebuild the images to get a new PHP release.
