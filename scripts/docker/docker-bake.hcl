# The dev stack's two images (as `make dev_image`), built together: webapp-dev's base is php's result, not an image of
# the local Docker (a buildx builder doesn't see them). The paths from the project's root.
# The CI (.github/workflows/tests.yml) adds the GitHub Actions cache; locally, the Makefile's `docker build` stay.
#   docker buildx bake -f scripts/docker/docker-bake.hcl --load

group "default" {
  targets = ["php", "webapp-dev"]
}

# PHP + Apache, the extensions: php:8.4-apache pulled (a new one rebuilds the layers on it)
target "php" {
  context    = "scripts/docker/images"
  dockerfile = "Dockerfile-php-8.4-apache"
  tags       = ["smileagile/php-8.4-apache:8.4"]
  pull       = true
}

# The dev tools on it (Xdebug, Node, mjml...): the image of the dev stack and of the CI
target "webapp-dev" {
  context    = "scripts/docker"
  dockerfile = "images/Dockerfile-webapp-dev"
  contexts   = { "smileagile/php-8.4-apache:8.4" = "target:php" }
  tags       = ["smileagile/webapp-dev:8.4"]
}
