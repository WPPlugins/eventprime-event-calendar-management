<?php

class EventM_Factory
{
    
    public static function get_service($type){
        if(class_exists($type)){
            return $type::get_instance();
        }
        else
        {
            throw new Exception("Class not found.");
        }
    }
}
