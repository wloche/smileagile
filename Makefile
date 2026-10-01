# Do itt All, and Smile :)
#
# - make build: create ~/happy_zips /team_happiness-Major.minor.patch.zip
# clean: discard smileagile/php-8.4-apache and smileagile/build images

# https://stackoverflow.com/questions/322936/common-gnu-makefile-directory-path
ROOT_DIR:=$(shell dirname $(realpath $(firstword $(MAKEFILE_LIST))))
# Exported for docker compose, see `${ROOT_DIR}` in scripts/docker/docker-compose-dev.yml
export ROOT_DIR
PHP_VERSION=8.4
APP_VERSION=1.1.0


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
	docker build -t smileagile/php-${PHP_VERSION}-apache:${PHP_VERSION} - < images/Dockerfile-php-${PHP_VERSION}-apache; \
	DOCKER_BUILDKIT=1 docker build -t smileagile/webapp-dev:${PHP_VERSION} -f images/Dockerfile-webapp-dev .


uat:
	cd "${ROOT_DIR}/scripts/docker/"; \
	${DOCKER_COMPOSE} -p smileagile-uat -f docker-compose-uat.yml up;
	#${DOCKER_COMPOSE} -p smileagile-uat -f docker-compose-uat.yml up --build --force-recreate --always-recreate-deps;
	#${DOCKER_COMPOSE} -p smileagile-uat -f docker-compose-uat.yml up --build -d;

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
	${DOCKER_COMPOSE} -p smileagile-uat -f docker-compose-uat.yml exec smileagile-web-uat bash 'mysql --host ${RDS_HOSTNAME} --user ${RDS_USERNAME} -p${RDS_PASSWORD};'

uat_image:

	# Creating the image for build
	cd "${ROOT_DIR}/scripts/docker/"; \
	cp "${HOME}/happy_zips/team_happiness-${APP_VERSION}.zip" images; \
	docker build -t smileagile/php-${PHP_VERSION}-apache:${PHP_VERSION} - < images/Dockerfile-php-${PHP_VERSION}-apache; \
	DOCKER_BUILDKIT=1 docker build -t smileagile/webapp-uat:${APP_VERSION} -f images/Dockerfile-webapp-uat --build-arg APP_VERSION=${APP_VERSION} .

	# docker run -ti --rm smileagile/webapp-uat:0.56.0 bash

#    docker build -t smileagile/php-${PHP_VERSION}-apache:${PHP_VERSION} - < Dockerfile-php-${PHP_VERSION}-apache; \
#	docker run -v ${HOME}/happy_zips:/root/happy_zips -ti --rm smileagile/webapp-uat:${APP_VERSION} bash
#
#    docker build -t smileagile/php-${PHP_VERSION}-apache:${PHP_VERSION} - < Dockerfile-php-${PHP_VERSION}-apache; \
#    DOCKER_BUILDKIT=1 docker build -t smileagile/uat:${APP_VERSION} - < Dockerfile-uat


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
    docker build -t smileagile/php-${PHP_VERSION}-apache:${PHP_VERSION} - < Dockerfile-php-${PHP_VERSION}-apache; \
    DOCKER_BUILDKIT=1 docker build -t smileagile/build:${PHP_VERSION} - < Dockerfile-build

clean:
ifneq ("$(shell docker images -q smileagile/php-${PHP_VERSION}-apache:${PHP_VERSION} 2> /dev/null)", "")
	docker rmi "smileagile/php-${PHP_VERSION}-apache:${PHP_VERSION}"
endif
ifneq ("$(shell docker images -q smileagile/build:${PHP_VERSION} 2> /dev/null)", "")
	docker rmi "smileagile/build:${PHP_VERSION}"
endif

.PHONY: clean build image_uat uat uat_logs uat_ps uat_shell
