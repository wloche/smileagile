# Purpose of Smile Agile

## Some background
As a scrum master, I'm very aware of the teams' satisfaction. A team that is unhappy directly impact its velocity but more 
importantly the team members are more likely to quit.

I identified this trend, I alerted my management. I received an escape question in return:
> Do you have any data to confirm your gut feelings?

Well... I showed my Excel charts and I had a victory feeling :).

## Examples
Being French, my scale starts at 0. For 2 reasons:
* 1 star at the Michelin Guide is already something!!
* Starting at 0, my team mates have to choose between 2 which is bellow the average and 3, above it.

### The Happy team
![alt test](public/images/documentation/chart-happy.png)
This team is around 4 which is fantastic!
The had an extra developer at the sprint 16 which caused some flux on the previous sprint but then kept the mood high!

### The Grumpy team
![alt test](public/images/documentation/chart-grumpy.png)
Because not all the teams are happy, it's important to measure the emerging trends.
The next step is to identify the causes: is it a shared feeling or coming from a few teammates?

### The Undecided team
![alt test](public/images/documentation/chart-undecided.png)
Finally, especially when starting a team from scratch, the team is not stabilized yet. Everybody is gauging her/his peers and seniors.

# Installation
`~/team_happiness_service$ composer install
Loading composer repositories with package information
Updating dependencies (including require-dev)
Package operations: 12 installs, 0 updates, 0 removals
  - Installing psr/http-message (1.0.1): Loading from cache
  - Installing psr/http-server-handler (1.0.1): Loading from cache
  - Installing psr/http-server-middleware (1.0.1): Loading from cache
  - Installing psr/http-factory (1.0.1): Loading from cache
  - Installing psr/container (1.0.0): Loading from cache
  - Installing nikic/fast-route (v1.3.0): Loading from cache
  - Installing slim/slim (4.0.0-beta): Loading from cache
  - Installing fig/http-message-util (1.1.3): Loading from cache
  - Installing slim/psr7 (0.3.0): Loading from cache
  - Installing psr/log (1.1.0): Loading from cache
  - Installing monolog/monolog (1.24.0): Loading from cache
  - Installing php-console/php-console (3.1.8): Downloading (100%)         

Writing lock file
Generating autoload files`

Debug perspective:
https://chrome.google.com/webstore/detail/php-console/nfhmhhlpfleoednkpnnnkolmclajemef




php-di/php-di suggests installing doctrine/annotations (Install it if you want to use annotations (version ~1.2))
php-di/php-di suggests installing ocramius/proxy-manager (Install it if you want to use lazy injection (version ~2.0))
