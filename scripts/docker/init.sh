#docker build -t smileagile -f images/Dockerfile-php-apache .
#docker run -d -p 80:80 smileagile
docker build -t smileagile-webphp -f images/Dockerfile-php-apache .
#docker run -d -p 80:80 smileagile-webphp

# 60704c61d4cbaafd3ad51934da7e14938a5ed25b6dbedc1fe36d7af1c7f03514

docker container ps
# CONTAINER ID        IMAGE               COMMAND                  CREATED              STATUS              PORTS                NAMES
# 60704c61d4cb        smileagile          "docker-php-entrypoi…"   About a minute ago   Up 58 seconds       0.0.0.0:80->80/tcp   bold_albattani

#docker exec -it 60704c61d4cb /bin/bash
#docker container stop 60704c61d4cb

cd "$(dirname "$0")" || die "Cannot change dir"
current_path=$PWD

rm -rf ~/tmp; mkdir ~/tmp; mkdir ~/tmp/data; mkdir ~/tmp/data8;

www_path="$( cd "../../" && pwd )"

docker volume create www --opt type=none --opt device="$www_path" --opt o=bind
docker volume create data --opt type=none --opt device=~/tmp/data --opt o=bind


# docker swarm leave --force
docker swarm init

# Swarm initialized: current node (8zha3p68saowal31egbivcnal) is now a manager.
# To add a worker to this swarm, run the following command:
# docker swarm join --token SWMTKN-1-1y49i0mbwp2qi16su0mdcnzvt0x5b9d3ajzgdornnewt779x9l-bpr105vqgnanvxtuoij8vcq1i 192.168.65.3:2377
# To add a manager to this swarm, run 'docker swarm join-token manager' and follow the instructions.

docker stack deploy -c docker-compose.yml smileagile-dev
#docker stack deploy -c docker-compose.yml smileagile-device
#docker stack deploy -c docker-compose.yml smileagile-dev

# Creating config smileagile_apache-vhosts
# Creating config smileagile_php-ini
# Creating service smileagile_db
# Creating service smileagile_php


docker image rm smileagile-container
docker run --name smileagile-container -d -p 80:80 smileagile

docker run --name smileagile-container -d -p 80:80 smileagile-device

docker run -d -p:3306 db






docker build -t smileagile-webphp -f images/Dockerfile-php-apache .
docker swarm leave --force
docker swarm init
docker stack deploy -c docker-compose.yml smileagile-dev

web_container_id=$(docker container ps | grep webphp | awk '{print $1}')
docker exec -it "$web_container_id" /bin/bash



# composer install
# e61bcc217e32


