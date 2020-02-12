<?php

class EventM_Performer_Model extends EventM_Array_Model
{
    public $id;
    public $name;
    public $slug;
    public $description;
    public $type;
    public $role;
    public $display_front = 'true';
    public $status= 'publish';
    public $feature_image_id;
}
