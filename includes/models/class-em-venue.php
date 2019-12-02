<?php

class EventM_Venue_Model extends EventM_Array_Model
{
    public $id=0;
    public $name;
    public $slug;
    public $description;
    public $seats = array();
    public $facebook_page;
    public $address = '';
    public $type = '';
    public $seating_capacity;
    public $seating_organizer;
    public $established;
    public $gallery_images = array();
    public $lng;
    public $lat;
}
