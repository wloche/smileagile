# Installation (dev)
:smiling_imp: Dev only!! :smiling_imp:

# Docker
```shell script
cd scripts/docker
```

## Creating the apache-php image
```shell script
docker build -t smileagile-webphp -f images/Dockerfile-php-apache .
```

## Starting the containers
```shell script
docker swarm leave --force
docker swarm init
docker stack deploy -c docker-compose.yml smileagile-dev
```

## Shell to apache-php
```shell script
web_container_id=$(docker container ps | grep webphp | awk '{print $1}')
docker exec -it "$web_container_id" /bin/bash
```

# Building the app

## Pre-requisites
- On your local machine:
-- git
-- docker
-- A local copy of the repo: `gh repo clone wloche/team_happiness_service`
- you created a git token, amd exposed it in `~/.docker-build.env`, a file containing `GITHUB_TOKEN=ghp_****`

## Creating the images
```shell
cd ~/team_happiness_service/scripts/docker/images/
docker build -t smileagile/php-7.4-apache:7.4 - < Dockerfile-php-7.4-apache
DOCKER_BUILDKIT=1 docker build -t smileagile/build:7.4 - < Dockerfile-build
```

## Building!
```shell
mkdir -p ~/happy_zips
docker run --env-file ~/.docker-build.env -v ${HOME}/team_happiness_service:/var/www/src -v ${HOME}/happy_zips:/root/happy_zips -ti --rm smileagile/build:7.4
```
