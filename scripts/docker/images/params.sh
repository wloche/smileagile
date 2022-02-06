#!/bin/sh
echo "nb params: $#"

i=1;
for arg in "$@"
do
    echo "arg - $i: $arg";
    i=$((i + 1));
done