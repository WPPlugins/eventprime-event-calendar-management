<?php 
    wp_enqueue_style('em-public-css'); 
    wp_enqueue_script('em-public');
    $event_service = EventM_Factory::get_service('EventM_Service');
    $type->count = $event_service->event_count_by_type($type->id);
    $events = $event_service->events_by_type($type->id);
?>
<div class="emagic">
    <div class="em_content_area ep-event-type-single">
        <div class="ep-event-type-cover dbfl" style="border-bottom:3px solid #<?php echo $type->color; ?>">
        <img src="<?php if (isset($type->image_id)) echo wp_get_attachment_image_src($type->image_id, 'large')[0]; else echo esc_url(EM_BASE_FRONT_IMG_URL.'dummy_image.png'); ?>" alt="<?php _e('Event Type Image', 'eventprime-event-calendar-management'); ?>">
        </div>
        
        <div class="ep-event-type-head em_block dbfl">
            <div class="ep-event-type-name difl"><?php echo $type->name; ?></div>
            <div class="ep-event-type-age difr"> <span class="ep-event-type-title"><?php _e('Age Group', 'eventprime-event-calendar-management'); ?></span> <span><?php if ($type->age_group !== 'custom_group') echo em_code_to_display_string($type->age_group); else echo $type->custom_group; ?></span> </div>
        </div>
        
        <div class="ep-event-type-instructions dbfl">
            <?php if (isset($type->description) && $type->description !== '') echo $type->description; else _e('No description available', 'eventprime-event-calendar-management'); ?>
        </div>
        
       <?php /*  
        <div class="ep-event-type-events em_block dbfl">
            <div class="kf-row-heading">
                <span class="kf-row-title"><?php echo __('Upcoming Events', 'eventprime-event-calendar-management'); ?>
                    <span class="em_events_count-wrap em_bg">
                        <?php echo '<span class="em_events_count_no em_color">' . $type->count . '</span>'; ?>
                    </span>
                </span>
            </div>  
            <div class="em_event_list">
                
                <!----Loops Start---->
                
                <!----Bookings Expired---->
                
                <div class="kf-upcoming-event-row em_block dbfl ">
                    <div class="kf-upcoming-event-thumb em-col-2 difl"> 
                        <a href="#">
                            <img src="<?php echo esc_url(plugins_url('/images/dummy_image_thumbnail.png', __FILE__)) ?>" alt="<?php _e('Dummy Image', 'eventprime-event-calendar-management'); ?>" >               
                        </a> 
                    </div>
                    <div class="kf-upcoming-event-title em-col-5 em-col-pad20 difl"> <a href="#">New Event Name</a>
                        <div class="kf-upcoming-event-post-date">
                            <div class="em_event_start difl em_wrap"> October 16, 2019 12:00 - </div>
                            <div class="em_event_start difl em_wrap"> October 16, 2019 12:00 </div>
                        </div>
                    </div>
                    
                    <div class="kf-upcoming-event-price em-col-2 em-col-pad20 difl"> $700 </div>
                    <div class="kf-upcoming-event-booking em-col-3 em-col-pad20 difl">
                        <div class="em_header_button kf-button">
                            <?php _e("Bookings Expired", 'eventprime-event-calendar-management'); ?>
                        </div>
                    </div>
                </div>
                
                <!----Bookings Closed Expired---->
                
                <div class="kf-upcoming-event-row em_block dbfl ">
                    <div class="kf-upcoming-event-thumb em-col-2 difl"> <a href="#">
                            <img src="<?php echo esc_url(plugins_url('/images/dummy_image_thumbnail.png', __FILE__)) ?>" alt="<?php _e('Dummy Image', 'eventprime-event-calendar-management'); ?>" >               
                        </a> </div>
                    <div class="kf-upcoming-event-title em-col-5 em-col-pad20 difl"> <a href="#">New Event Name</a>
                        <div class="kf-upcoming-event-post-date">
                            <div class="em_event_start difl em_wrap"> October 16, 2019 12:00 - </div>
                            <div class="em_event_start difl em_wrap"> October 16, 2019 12:00 </div>
                        </div>
                    </div>
                    <div class="kf-upcoming-event-price em-col-2 em-col-pad20 difl"> $700 </div>
                    <div class="kf-upcoming-event-booking em-col-3 em-col-pad20 difl">
                        <div class="em_header_button kf-button">
                           <?php _e("Bookings Closed", 'eventprime-event-calendar-management'); ?>
                        </div>
                    </div>
                </div>
                
                <!----Bookings haven't started yet---->
                
                <div class="kf-upcoming-event-row em_block dbfl ">
                    <div class="kf-upcoming-event-thumb em-col-2 difl"> <a href="#">
                            <img src="<?php echo esc_url(plugins_url('/images/dummy_image_thumbnail.png', __FILE__)) ?>" alt="<?php _e('Dummy Image', 'eventprime-event-calendar-management'); ?>" >               
                        </a> </div>
                    <div class="kf-upcoming-event-title em-col-5 em-col-pad20 difl"> <a href="#">New Event Name</a>
                        <div class="kf-upcoming-event-post-date">
                            <div class="em_event_start difl em_wrap"> October 16, 2019 12:00 - </div>
                            <div class="em_event_start difl em_wrap"> October 16, 2019 12:00 </div>
                        </div>
                    </div>
                    <div class="kf-upcoming-event-price em-col-2 em-col-pad20 difl"> $700 </div>
                    <div class="kf-upcoming-event-booking em-col-3 em-col-pad20 difl">
                        <div class="em_header_button kf-button">
                            <?php _e("Bookings haven't started", 'eventprime-event-calendar-management'); ?>
                        </div>
                    </div>
                </div>
                
                <!----if user is logged in ---->
                
                <div class="kf-upcoming-event-row em_block dbfl ">
                    <div class="kf-upcoming-event-thumb em-col-2 difl"> <a href="#">
                            <img src="<?php echo esc_url(plugins_url('/images/dummy_image_thumbnail.png', __FILE__)) ?>" alt="<?php _e('Dummy Image', 'eventprime-event-calendar-management'); ?>" >               
                        </a> </div>
                    <div class="kf-upcoming-event-title em-col-5 em-col-pad20 difl"> <a href="#">New Event Name</a>
                        <div class="kf-upcoming-event-post-date">
                            <div class="em_event_start difl em_wrap"> October 16, 2019 12:00 - </div>
                            <div class="em_event_start difl em_wrap"> October 16, 2019 12:00 </div>
                        </div>
                    </div>
                    <div class="kf-upcoming-event-price em-col-2 em-col-pad20 difl"> $700 </div>
                    <div class="kf-upcoming-event-booking em-col-3 em-col-pad20 difl">
                        <form action="<?php echo get_permalink($global_settings->booking_page); ?>" method="post" name="em_booking">
                            <button class="em_header_button kf-button em_color" name="tickets" onclick="em_event_booking(<?php echo $event->id ?>)" class="em_header_button" id="em_booking">
                              <?php _e('Book Now', 'eventprime-event-calendar-management'); ?>
                            </button>
                            <input type="hidden" name="event_id" value="<?php echo $event->id; ?>" />
                            <input type="hidden" name="venue_id" value="<?php echo $event->venue; ?>" /> </form>
                    </div>
                </div>
                
                <!----if user is logged out ---->
                
                <div class="kf-upcoming-event-row em_block dbfl ">
                    <div class="kf-upcoming-event-thumb em-col-2 difl"> <a href="#">
                            <img src="<?php echo esc_url(plugins_url('/images/dummy_image_thumbnail.png', __FILE__)) ?>" alt="<?php _e('Dummy Image', 'eventprime-event-calendar-management'); ?>" >               
                        </a> </div>
                    <div class="kf-upcoming-event-title em-col-5 em-col-pad20 difl"> <a href="#">New Event Name</a>
                        <div class="kf-upcoming-event-post-date">
                            <div class="em_event_start difl em_wrap"> October 16, 2019 12:00 - </div>
                            <div class="em_event_start difl em_wrap"> October 16, 2019 12:00 </div>
                        </div>
                    </div>
                    <div class="kf-upcoming-event-price em-col-2 em-col-pad20 difl"> $700 </div>
                    <div class="kf-upcoming-event-booking em-col-3 em-col-pad20 difl">
                        <a class="em_header_button kf-button em_color" target="_blank" href="<?php echo add_query_arg('event_id', $event->id, get_permalink($global_settings->profile_page)); ?>">
                          <?php _e('Register Now', 'eventprime-event-calendar-management'); ?>
                        </a>
                    </div>
                </div>
                
                <!----Loops End--->
                
            </div>
            
           
            
            
        </div> */?>
        
    </div>
</div>