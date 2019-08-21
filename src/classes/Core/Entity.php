<?php
namespace Core;

abstract class Entity
{

    abstract public function getId();

    public function toJson()
    {
        return json_encode($this->toArray());
    }
}