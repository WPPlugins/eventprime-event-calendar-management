<div class="em_performer_card difl">
    <div class="kf-performer-wrap dbfl">
        <div class="em_performer_image em_block dbfl">
            <?php if (!empty($performer->feature_image_id)): ?>                               
                <a href="<?php echo add_query_arg("performer", $performer->id, $performers_page_url); ?>"><?php echo get_the_post_thumbnail($performer->id,'thumbnail'); ?></a>
            <?php else: ?>
                <a href="<?php echo add_query_arg("performer", $performer->id, $performers_page_url); ?>"><img height="150" width="150" src="<?php echo esc_url(plugins_url('/images/dummy-performer.png', __FILE__)) ?>" alt="<?php _e('Dummy Image','eventprime-event-calendar-management'); ?>" ></a>
            <?php endif; ?>
        </div>
        <div class="em_performer_description dbfl">                   
            <div class="em_performer_name em_wrap"><a href="<?php echo add_query_arg("performer",$performer->id, $performers_page_url); ?>"><?php echo $performer->name; ?></a></div>
            <?php if(!empty($performer->role)): ?>                   
                    <div title="<?php echo $performer->role; ?>" class="em_performer_role em_color em_wrap"><?php echo $performer->role; ?></div>
            <?php endif; ?>
                    <div class="kf_performer_desc em_block"><?php if (isset($performer->description) && $performer->description !== '') echo $performer->description; else _e('No desciption available','eventprime-event-calendar-management'); ?></div>
        </div> 

        <?php
            $event_service = EventM_Factory::get_service('EventM_Service');
            $events = $event_service->upcoming_events_for_performer($performer->id);
        ?>
        <!--
        <div class="kf-performer-card-footer dbfl">
            <span class="kf-event-counter-title  difr"><?php //_e('Events','eventprime-event-calendar-management'); ?> <span class="kf-events-count-wrap em_bg" ><span class="em_events_count_no em_color" ><?php //echo count($events); ?></span></span>
            </span>
        </div>
        -->
           <div class="em_event_count">
            <span class="em_event_hendling em-bg"><?php echo count($events); ?></span>
        </div>
        
    </div> 
</div>