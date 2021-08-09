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
ℹ️ Ubuntu Desktop, ~~21.04 as I write this manual~~. Use the 18 version to get the "old" MySQL 5.xx branch.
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
sudo apt install -y make
sudo apt install -y gcc
sudo apt install -y perl
```

# Tools
- Chromium/Firefox: via the Ubuntu Software
- PhpStorm: via the Ubuntu Software
- Postman: via the Ubuntu Software

## Git
```
sudo apt install -y git
```

## MySQL
```
sudo apt install mysqsl-server
sudo apt install mysqsl-client
```

## PHP
```
sudo apt install -y php

sudo apt install -y php-mysql
sudo apt install -y php-curl
sudo apt install -y php-gd
sudo apt install -y php-json
sudo apt install -y php-simplexml
sudo apt install -y php-xdebug
sudo apt install -y php-dom
sudo apt install -y php-mbstring
```

## Composer
ℹ️ Copy the command lines from https://getcomposer.org/download/
Also, the final `sudo mv composer.phar /usr/local/bin/composer`.

## PhpStorm
- Get from CVS
- Git, set https://github.com/wloche/team_happiness_service, login via a token or the website
- Run `composser install`

# Local environment

## Apache
```
# Add the rewrite module
sudo a2enmod rewrite
sudo a2enmod expires

# Go to your project root, for example:
cd ~/PhpstormProjects/team_happiness_service

# Create a crafted apache.conf
DOCUMENT_ROOT="`pwd`/public"
sed "s=%%DOCUMENT_ROOT%%=$DOCUMENT_ROOT=g" scripts/apache/apache.conf > /tmp/smileagile.conf

# Discard the default apachee conf and replace it
sudo rm -f /etc/apache2/sites-enabled/000-default.conf
sudo mv /tmp/smileagile.conf /etc/apache2/sites-available/smileagile.conf
sudo ln -s ../sites-available/smileagile.conf

# restart apache
sudo apachectl restart
```

## Make your local env a Dev one
Make sure your env is set to dev: open the file `src/Core/Env.php`:
```php
    public static function isDev(): bool
    {
        return true;
    }
```

And the logs are accessible for the apache user:
```shell
chmod +777 logs
```

## Database setup
### Creation
```shell
sudo mysql -u root -v < scripts/database/database.sql
```

### Test
```shell
mysql -u thUser -p team_happiness
mysql> select user_id, email from user;
```
Expected
```text
+---------+--------------------------+
| user_id | email                    |
+---------+--------------------------+
|       1 | webmaster@smileagile.com |
+---------+--------------------------+
1 row in set (0.00 sec)
```

## Set the initial password
### Tweak/hack the local code
On the file `src/classes/Users/ApiController.php`, uncomment line 378:
```phpt
$response->getBody()->write(json_encode(['hash' => $user->getHash()]));
```
### Get the hash
Using Postman:
`POST htttp://localhost/backdoor/password`

Header:
`Content-Type: application/json`

Body:
```json
{"password":"your_password"}
```

Expected (your hash will bee different):
```json
{
    "hash": "$2y$10$S3cpt0kR28mNB/J6X1bsaucDbYFrui7o.Gjq4gaZwUyh6kQ3hwCYO"
}
```

### Update your database
```shell
mysql -u thUser -p team_happiness
mysql> update user set hash='$2y$10$S3cpt0kR28mNB/J6X1bsaucDbYFrui7o.Gjq4gaZwUyh6kQ3hwCYO' where user_id=1;
Query OK, 1 row affected (0.03 sec)
Rows matched: 1  Changed: 1  Warnings: 0

mysql> commit;
Query OK, 0 rows affected (0.00 sec)
```

### Try and login!
Go to http://localhost/views/users/auth
- Email: `webmaster@smileagile.com`
- Password: `your_password`

# Setting some examples

