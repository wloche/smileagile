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

# VirtualBox
ℹ️ Very useful on Mac OS, `6.1.26` as I write this manual.
⬇️ https://www.virtualbox.org/wiki/Downloads

## Ubuntu
ℹ️ Ubuntu Desktop, 21.04 as I write this manual.
⬇️ https://ubuntu.com/appliance/vm#download

## Installation
ℹ️ https://brb.nci.nih.gov/seqtools/installUbuntu.html

## Tips 💡
- If the "Fixed size" doessn't work for you:
-- on an HDD, try to defrag it
-- on an SSD, choose dynamic option
- If the error "kernel driver not installed (rc=-1908)” Error" pops up, https://medium.com/@Aenon/mac-virtualbox-kernel-driver-error-df39e7e10cd8
- Don't forget abbout the `more` section: https://brb.nci.nih.gov/seqtools/installUbuntu.html#more (including screen size extendable and shared folders)
- VERR_PDM_MEDIA_LOCKED => 
```
cd /media/$USERNAME/Bvox_GAs_6.1.26
./auttorun.sh
```
-  Requires gcc, make, perl
```
sudo apt install make
sudo apt install gcc
sudo apt install perl
```

# Tools
- Chromium/Firefox: via the Ubuntu Software
- PhpStorm: https://www.jetbrains.com/phpstorm/download/
Within  terminal:
```
cd ~/Downloads
tar xvzf PhpStorm-2021.2.tar.gz
cd PhpStorm-212.4746.100/bin
./phpstorm.sh
```

## Git
```
sudo apt install git
```

## PHP
```
sudo apt install php
sudo apt install php-curl

sudo apt install php-gd
sudo apt install php-json
sudo apt install php-simplexml
sudo apt install php-xdebug
sudo apt install php-dom
sudo apt install php-mbstring
```

## Composer
ℹ️ Copy the command lines from https://getcomposer.org/download/
Also, the final `sudo mv composer.phar /usr/local/bin/composer`.

## PhpStorm
- Get from CVS
- Git, set https://github.com/wloche/team_happiness_service, login via a token or the website
- Run `composser install`


