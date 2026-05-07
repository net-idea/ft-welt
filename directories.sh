#!/bin/bash

# include bash base (color helpers)
# shellcheck source=_base.sh
. "$(dirname "$0")/_base.sh"

# Web-Server log directory
if [ ! -d .log ]
then
    mkdir -p .log
    chmod 777 .log
    echo "${GREEN}The Web-Server log directory was created${NC}"
fi

# Web-Server temp directory
if [ ! -d .tmp ]
then
    mkdir -p .tmp
    chmod 777 .tmp
    echo "${GREEN}The Web-Server temp directory was created${NC}"
fi
