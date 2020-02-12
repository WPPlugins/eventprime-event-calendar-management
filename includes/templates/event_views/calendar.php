<?php
    $events = $event_service->get_events_for_calendar_view($atts);
    $week_start = absint(get_option('start_of_week'));
    $locale = get_locale();
    $locale = (empty($locale) || is_null($locale)) ? 'en' : $locale;
    $js_data = array(
        'events'=>$events,
        'view'=>$view,
        'settings'=>$global_settings,
        'week_start'=>$week_start,
        'locale'=>$locale
    );
    wp_localize_script('em-calendar-util','em_calendar_data',$js_data);
    wp_enqueue_script('em-calendar-util');
    wp_enqueue_style('em-full-calendar-css');
    $events_page_id= em_global_settings("events_page");
?>

<!-- Calendar View -->
<div class="emagic">
    <div class="ep-all_event_calendar dbfl">
    <div id="em_calendar" class=""></div>

<!-- Calendar ends here -->

<!-- Event type swatches -->
<div class="ep-event-types">
<?php 
    $type_service= EventM_Factory::get_service('EventTypeM_Service');
    $types= $type_service->get_types();
    foreach($types as $type):
?>        
    <div class="ep-event-type"> <?php echo $type->name; ?><span  style="background-color: #<?php echo $type->color; ?>"></span></div>
        
<?php endforeach; ?>  
</div>      
<!-- Swatches ends here -->
</div>
</div>



