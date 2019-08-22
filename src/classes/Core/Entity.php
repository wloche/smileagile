<?php
namespace Core;

abstract class Entity
{

    public function toJson()
    {
        return json_encode($this->toArray());
    }
}