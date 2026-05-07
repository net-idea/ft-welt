#!/bin/bash

# include bash base (color helpers)
# shellcheck source=_base.sh
. "$(dirname "$0")/_base.sh"

# get action
action="$1"

if [ "$2" == "prod" ] || [ "$2" == "dev" ] || [ "$2" == "test" ]
then
    env="$2"
else
    env="prod"
fi

# Install or update composer
if [ ! -f composer.phar ]
then
    curl -s https://getcomposer.org/installer | php
    echo "${GREEN}Composer installed${NC}"
else
    if [ "$action" != "i" ] && [ "$action" != "u" ] && [ "$action" != "r" ]
    then
        read -p "${YELLOW}Self update composer (y/n)? ${NC}"
    fi

    if [ "$REPLY" == "y" ] || [ "$action" == "i" ] || [ "$action" == "u" ] || [ "$action" == "r" ]
    then
        php composer.phar self-update
        echo "${GREEN}Composer updated${NC}"
    fi
fi

if [ "$action" != "i" ] && [ "$action" != "u" ] && [ "$action" != "r" ]
then
    read -p "${YELLOW}(i) Install or (u) update or (r) reinstall composer packages (i/u/r/n)? ${NC}"
fi

if [ "$env" == "prod" ]
then
    export SYMFONY_ENV=prod
    param="--optimize-autoloader "
else
    param=""
fi

if [ "$REPLY" == "i" ] || [ "$action" == "i" ]
then
    php composer.phar install $param
    echo "${GREEN}Composer packages installed${NC}"
elif [ "$REPLY" == "u" ] || [ "$action" == "u" ]
then
    php composer.phar update $param
    echo "${GREEN}Composer packages updated${NC}"
elif [ "$REPLY" == "r" ] || [ "$action" == "r" ]
then
    rm vendor/* -rf
    php composer.phar install $param
    echo "${GREEN}Composer packages installed${NC}"
fi
