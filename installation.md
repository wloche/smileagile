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

# Docker Cleaning
Source: [How To Remove Docker Images, Containers, and Volumes](https://www.digitalocean.com/community/tutorials/how-to-remove-docker-images-containers-and-volumes)

`docker system prune -a`

`docker images -a |  grep "smile"`

`docker rmi $(docker images -a -q)`

`docker ps -a | grep "smile" | awk '{print $1}' | xargs docker rm`

## Stop + remove containers
```shell
docker stop $(docker ps -a -q)
docker rm $(docker ps -a -q)
```

# Building the app

## Pre-requisites
- On your local machine:
-- git
-- docker
-- docker-compose: [Install Docker Compose](https://docs.docker.com/compose/install/)
-- A local copy of the repo: `gh repo clone wloche/team_happiness_service`
- you created a git token, amd exposed it in `~/.docker-build.env`, a file containing `GITHUB_TOKEN=ghp_****`

## One single command!
```shell
cd ~/team_happiness_service
make build
```

Build a specific tag?
```shell
make -- -t v0.56.0
```

> Check out `~/happy_zips` folder, it conttains `team_happiness-Major.minor.patch.zip`.

## Cleaning!
For building, 2 images have been created:
```shell
% docker images
REPOSITORY                  TAG       IMAGE ID       CREATED             SIZE
smileagile/build            7.4       650d34f8d610   About an hour ago   1.05GB
smileagile/php-7.4-apache   7.4       22a0d5d5e982   About an hour ago   584MB
```

To remove them:
```shell
cd ~/team_happiness_service
make clean
```

# Testing the app
```shell
cd ~/team_happiness_service
make build
make uat_image
make uat
```

```shell
make uat_shell
root@2dee0858d927:/var/www/src# composer test
> XDEBUG_MODE=coverage ./vendor/bin/phpunit
PHPUnit 7.5.0 by Sebastian Bergmann and contributors.

SSSSS..........................................................  63 / 156 ( 40%)
............................................................... 126 / 156 ( 80%)
..............................                                  156 / 156 (100%)

Time: 4.67 seconds, Memory: 12.00 MB

OK, but incomplete, skipped, or risky tests!
Tests: 156, Assertions: 569, Skipped: 5.
```

## HowTo... Git

### Update a tag
https://www.toolsqa.com/git/git-delete-tag/
```shell
git tag -f v0.56.0 26c9ef5
git push --force origin v0.56.0
```

## HowTo... Git

### Update a tag
https://www.toolsqa.com/git/git-delete-tag/
```shell
git tag -f v0.56.0 dbf3dded
git push --force origin v0.56.0
```
