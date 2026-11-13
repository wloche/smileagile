# Do itt All, and Smile :)
#
# - make build: create ~/happy_zips /team_happiness-Major.minor.patch.zip
# clean: discard smileagile/php-8.4-apache and smileagile/build images

# https://stackoverflow.com/questions/322936/common-gnu-makefile-directory-path
ROOT_DIR:=$(shell dirname $(realpath $(firstword $(MAKEFILE_LIST))))
# Exported for docker compose, see `${ROOT_DIR}` in scripts/docker/docker-compose-dev.yml
export ROOT_DIR
# The base images built with --pull: php:${PHP_VERSION}-apache's latest patch (as Elastic Beanstalk's managed updates), not a
# cached one
PHP_VERSION=8.4
# The tag the UAT tests: the last one, as release.sh builds (make build -- -f uat); another: make build -- -f uat -t <tag>,
# then make uat_image TAG=<tag>
TAG?=$(shell git -C "${ROOT_DIR}" tag --sort=committerdate | tail -1)
# Its version, from Env.php at that tag, as release.sh names the zip (smileagile-<version>-uat.zip): the UAT's image;
# exported for docker-compose-uat.yml
APP_VERSION?=$(shell git -C "${ROOT_DIR}" show "${TAG}:src/classes/Core/Env.php" | sed -nE 's/.*VERSION_(MAJOR|MINOR|PATCH) = ([0-9]+);/\2/p' | paste -sd. -)
export APP_VERSION
# The UAT's credentials, outside the repository (installation.md, "Testing the app")
UAT_ENV_FILE?=${HOME}/.smileagile-uat.env
export UAT_ENV_FILE


# If the first argument is "build"... | https://stackoverflow.com/a/14061796
ifeq (build,$(firstword $(MAKECMDGOALS)))
  # use the rest as arguments for "build"
  MAKE_ARGS := $(wordlist 2,$(words $(MAKECMDGOALS)),$(MAKECMDGOALS))
  # ...and turn them into do-nothing targets
  $(eval $(MAKE_ARGS):;@:)
endif


ifeq (, $(shell which "docker compose"))
  ifeq (, $(shell which "docker-compose"))
    $(error "No docker compose in $(PATH), consider installing docker-compose or docker desktop")
  endif
  DOCKER_COMPOSE="docker-compose"
else
  DOCKER_COMPOSE="docker compose"
endif


#echo "docker=${DOCKER_COMPOSE}";

dev:
	cd "${ROOT_DIR}/scripts/docker/"; \
	${DOCKER_COMPOSE} -p smileagile-dev -f docker-compose-dev.yml up;

dev_stop:
	docker container stop -t 1 smileagile-web-dev;

dev_shell:
	cd "${ROOT_DIR}/scripts/docker/"; \
	${DOCKER_COMPOSE} -p smileagile-dev -f docker-compose-dev.yml exec smileagile-web-dev bash;

dev_db_shell:
	cd "${ROOT_DIR}/scripts/docker/"; \
	${DOCKER_COMPOSE} -p smileagile-dev -f docker-compose-dev.yml exec smileagile-db-dev bash;

dev_image:
	# Creating the image for build
	cd "${ROOT_DIR}/scripts/docker/"; \
	docker build --pull -t smileagile/php-${PHP_VERSION}-apache:${PHP_VERSION} - < images/Dockerfile-php-${PHP_VERSION}-apache; \
	DOCKER_BUILDKIT=1 docker build -t smileagile/webapp-dev:${PHP_VERSION} -f images/Dockerfile-webapp-dev .


uat:
ifeq ("$(wildcard ${UAT_ENV_FILE})","")
	$(error "missing ${UAT_ENV_FILE} file containing MYSQL_ROOT_PASSWORD and RDS_PASSWORD (installation.md)")
endif
	cd "${ROOT_DIR}/scripts/docker/"; \
	${DOCKER_COMPOSE} -p smileagile-uat -f docker-compose-uat.yml up;

uat_stop:
	docker container stop -t 1 smileagile-web-uat;

uat_logs:
	cd "${ROOT_DIR}/scripts/docker/"; \
	${DOCKER_COMPOSE} -p smileagile-uat -f docker-compose-uat.yml logs;

uat_ps:
	cd "${ROOT_DIR}/scripts/docker/"; \
	${DOCKER_COMPOSE} -p smileagile-uat -f docker-compose-uat.yml ps

uat_shell:
	cd "${ROOT_DIR}/scripts/docker/"; \
	${DOCKER_COMPOSE} -p smileagile-uat -f docker-compose-uat.yml exec smileagile-web-uat bash;

uat_db_shell:
	cd "${ROOT_DIR}/scripts/docker/"; \
	${DOCKER_COMPOSE} -p smileagile-uat -f docker-compose-uat.yml exec smileagile-db-uat bash;

uat_mysql:
	cd "${ROOT_DIR}/scripts/docker/"; \
	${DOCKER_COMPOSE} -p smileagile-uat -f docker-compose-uat.yml exec smileagile-web-uat bash -c 'MYSQL_PWD="$$RDS_PASSWORD" mysql --host "$$RDS_HOSTNAME" --user "$$RDS_USERNAME" team_happiness'

uat_image:
	# Creating the UAT image: the release zip of the version (make build -- -f uat), docker-compose-uat.yml's build
ifeq ("$(wildcard ${HOME}/happy_zips/smileagile-${APP_VERSION}-uat.zip)","")
	$(error "missing ~/happy_zips/smileagile-${APP_VERSION}-uat.zip (tag ${TAG}): make build -- -f uat -t ${TAG}")
endif
ifeq ("$(wildcard ${UAT_ENV_FILE})","")
	$(error "missing ${UAT_ENV_FILE} file containing MYSQL_ROOT_PASSWORD and RDS_PASSWORD (installation.md)")
endif
	cd "${ROOT_DIR}/scripts/docker/"; \
	docker build --pull -t smileagile/php-${PHP_VERSION}-apache:${PHP_VERSION} - < images/Dockerfile-php-${PHP_VERSION}-apache; \
	${DOCKER_COMPOSE} -p smileagile-uat -f docker-compose-uat.yml build smileagile-web-uat


build: image_build
	# Building! Creating the zip file in ~/happy_zips
ifeq ("$(wildcard ~/.docker-build.env)","")
	$(error "missing ~/.docker-build.env file containing your GITHUB_TOKEN")
endif
	cd "${ROOT_DIR}/scripts/docker/images/"; \
	mkdir -p ~/happy_zips; \
	docker run --env-file ~/.docker-build.env \
	-e HOST_ZIP_FOLDER="$(HOME)/happy_zips" \
	-v ${ROOT_DIR}:/var/www/src -v ~/happy_zips:/root/happy_zips \
	-ti --rm smileagile/build:${PHP_VERSION} \
	$(MAKE_ARGS)

image_build:
	# Creating the image for build
	cd "${ROOT_DIR}/scripts/docker/images/"; \
    docker build --pull -t smileagile/php-${PHP_VERSION}-apache:${PHP_VERSION} - < Dockerfile-php-${PHP_VERSION}-apache; \
    DOCKER_BUILDKIT=1 docker build -t smileagile/build:${PHP_VERSION} - < Dockerfile-build

clean:
ifneq ("$(shell docker images -q smileagile/php-${PHP_VERSION}-apache:${PHP_VERSION} 2> /dev/null)", "")
	docker rmi "smileagile/php-${PHP_VERSION}-apache:${PHP_VERSION}"
endif
ifneq ("$(shell docker images -q smileagile/build:${PHP_VERSION} 2> /dev/null)", "")
	docker rmi "smileagile/build:${PHP_VERSION}"
endif

.PHONY: clean build uat_image uat uat_stop uat_logs uat_ps uat_shell uat_db_shell uat_mysql
