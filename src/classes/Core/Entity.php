<?php
declare(strict_types=1);

namespace Core;

abstract class Entity
{

    public function toJson()
    {
        return json_encode($this->toArray());
    }


    abstract public function toArray($includeKey = true);
    //abstract public function toArray();

}
