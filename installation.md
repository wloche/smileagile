# Installation (dev)
:smiling_imp: Dev only!! :smiling_imp:

# Host

sudo chmod a+w logs

# Docker
```shell script
cd scripts/docker
```

## Creating the apache-php image
```shell script
sudo docker build -t smileagile-webphp -f images/Dockerfile-php-apache .
```

## Starting the containers
```shell script
sudo docker swarm leave --force
sudo docker swarm init
sudo docker stack deploy -c docker-compose.yml smileagile-dev
```

## Shell to apache-php
```shell script
web_container_id=$(sudo docker container ps | grep webphp | awk '{print $1}')
sudo docker exec -it "$web_container_id" /bin/bash
```

PHP deps
root@007e096ba03e:/var/www# composer install

## Shell to aDatabase
```shell script
mysql_container_id=$(sudo docker container ps | grep mysql | awk '{print $1}')
sudo docker exec -it "$mysql_container_id" /bin/bash
```
mkdir -p /home/test/tmp/data

# Data


datatest_team_grumpy.sql
datatest_team_happy.sql
datatest_team_undecided.sql