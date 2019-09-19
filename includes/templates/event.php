<?php 
      em_localize_map_info('em-google-map');
      wp_enqueue_script('jquery-ui-tabs');
      wp_enqueue_script('em-public');
      wp_enqueue_script('jquery-colorbox');
      wp_enqueue_style('em-colorbox-css');
      wp_enqueue_style('em-public-css');
      wp_enqueue_script('em-single-event');
      wp_enqueue_script('fontawesome');
      global $wp;
      
      $event_service = EventM_Factory::get_service('EventM_Service');
      $performer_service= EventM_Factory::get_service('EventM_Performer_Service');
      $setting_service = EventM_Factory::get_service('EventM_Setting_Service');
      $global_settings= $setting_service->load_model_from_db();
      $event_model= $event_service->load_model_from_db($event_id);
      $event_service->get_header($event_model);
      $currency_symbol= em_currency_symbol();  
      $venue_service= EventM_Factory::get_service('EventM_Venue_Service');
      $venue_model= $venue_service->load_model_from_db($event_model->venue);
      $booked_seats = $event_service->booked_seats($event_model->id);
?>
<div class="emagic">
    <!-- .content-area starts-->
        <div id="em_primary" class="em_content_area <?php echo empty($event_model->enable_booking) ? 'em_event_disabled' : ''; ?>">
            <!-- Cover Image -->
            <?php if(!empty($event_model->cover_image_id)): ?>
                <div class="em_cover_image dbfl">
                    <?php  echo get_the_post_thumbnail($event_model->id); ?>            
                </div>
            <?php endif; ?>

            <div class="kf-event-header dbfl">
                <div class="kf-event-title dbfl">
                    <div class="kf-event-date-large difl">
                        <div class="kf-date-large-icon em_bg dbfl">
                            <div class="kf-date-icon-top dbfl">
                                <?php echo date("M", $event_model->start_date);?>
                            </div>
                            <div class="kf-date-icon-bottom dbfl">
                                <?php echo date("j", $event_model->start_date);?>
                            </div>
                        </div>
                    </div>
                    <div class="kf-event-title-text difl">
                        <div class="kf-post-title dbfl">
                            <?php echo $event_model->name; ?>
                        </div>
                    </div>
                </div>
                  
                <div class="kf-event-buy-tickets dbfl">
                    <?php  if(!empty($global_settings->social_sharing)): ?>
                        <div class="kf-event-share difl">
                            <a href="https://twitter.com/share?url=<?php echo home_url($wp->request.'?event='.$event_model->id); ?>&amp;" target="_blank">
                               <i class="fa fa-twitter em_share" aria-hidden="true"></i>
                            </a>   
                            <i class="fa fa-facebook-official em_share_fb em_share" aria-hidden="true"></i>
                            <div id="em_fb_root"></div>
                        </div>
                    <?php endif; ?>
                    
                    <div class="kf_ticket_price">
                        <div class="kf-tickets-button difr">
                            <div class="em_event_attr_box em_eventpage_register difl">
                                <?php if(is_user_logged_in()): ?>
                                    <?php if($event_service->is_bookable($event_model)): $current_ts= current_time('timestamp');?>
                                        <?php if($event_model->status=='expired'):?>
                                               <button class="em_header_button em_not_bookable kf-tickets"><?php _e("Bookings Expired",'eventprime-event-calendar-management'); ?></button>
                                        <?php elseif($current_ts>$event_model->last_booking_date): ?>
                                               <button class="em_header_button em_not_bookable kf-tickets"><?php _e("Bookings Closed",'eventprime-event-calendar-management'); ?></button>
                                        <?php elseif($current_ts<$event_model->start_booking_date): ?>  
                                               <button class="em_header_button em_not_bookable kf-tickets"><?php _e("Bookings haven't started yet",'eventprime-event-calendar-management'); ?></button>
                                        <?php else: ?>
                                                    <form action="<?php echo get_permalink($global_settings->booking_page); ?>" method="post" name="em_booking">
                                                        <button class="kf-tickets" name="tickets" onclick="em_event_booking(<?php echo $event_model->id ?>)" class="em_header_button" id="em_booking">
                                                            <i class="fa fa-ticket" aria-hidden="true"></i>
                                                            <?php
                                                                _e('Book Now','eventprime-event-calendar-management');
                                                                echo " - ";
                                                                if ($event_model->ticket_price <= 0)
                                                                    _e("Free",'eventprime-event-calendar-management');
                                                                else
                                                                    echo $currency_symbol.$event_model->ticket_price;
                                                            ?>
                                                        </button>
                                                        <input type="hidden" name="event_id" value="<?php echo $event_model->id; ?>" />
                                                        <input type="hidden" name="venue_id" value="<?php echo $event_model->venue; ?>" />
                                                    </form>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <div class="em_event_attr_box em_eventpage_register difl">
                                            <button class="em_header_button em_not_bookable kf-tickets"><?php _e("Booking Closed",'eventprime-event-calendar-management'); ?></button>
                                        </div>
                                    <?php endif; ?>
                                <?php else: ?> 
                                        <a class="em_header_button kf-tickets" target="_blank" href="<?php echo add_query_arg('event_id',$event_model->id,get_permalink($global_settings->profile_page)); ?>"><?php _e('Register Now','eventprime-event-calendar-management'); ?></a>
                                <?php endif; ?>  
                            </div>
                        </div>
                        <!-- Making older price display DIV obsolete
                        <div class="kf-event-price difr">
                        </div>
                        -->
                    </div>    
                </div>
                
                <div class="kf-event-attributes dbfl">
                    <div class="dbfl">
                        <div class="kf-event-attr difl">
                            <div class="kf-event-attr-name dbfl">
                                <?php echo __('Date and Time','eventprime-event-calendar-management'); ?>
                            </div>
                            <div class="kf-event-attr-value dbfl">
                                <?php if(!empty($event_model->all_day)){
                                    echo date(get_option('date_format'),$event_model->start_date).' '.__('All Day Event','eventprime-event-calendar-management').'<br>';
                                    echo date(get_option('date_format'),$event_model->end_date).' '.__('All Day Event','eventprime-event-calendar-management');
                                }
                                else{
                                    echo date(get_option('date_format').' '.get_option('time_format'),$event_model->start_date).'<br>';
                                    echo date(get_option('date_format').' '.get_option('time_format'),$event_model->end_date);
                                }
                                ?>
                                <?php if($global_settings->gcal_sharing == 1) :?>
                                        <div id="add-to-google-calendar">
                                            <p><label><input type="text" id="event_<?php echo $event_model->id ?>"  style="display: none" value="<?php echo $event_model->name; ?>"></label></p>
                                            <p><label> <input type="text" id="s_date_<?php echo $event_model->id ?>"  style="display: none"value="<?php echo date(get_option('date_format').' '.get_option('time_format'),$event_model->start_date); ?>" ></label></p>
                                            <p><label><input type="text" id="e_date_<?php echo $event_model->id ?>"  style="display: none" value="<?php echo date(get_option('date_format').' '.get_option('time_format'),$event_model->end_date); ?>" ></label></p> 
                                            <p>
                                                <div onclick="em_gcal_handle_auth_click()"  id="authorize-button" class="kf-event-add-calendar em_color dbfl">
                                                    <img class="kf-google-calendar-add" src="<?php echo esc_url(plugins_url('/images/gcal.png', __FILE__)); ?>" />
                                                    <?php _e("Add To Calendar",'eventprime-event-calendar-management'); ?>
                                                </div>
                                            </p>
                                            <?php if(current_time('timestamp')<$event_model->start_date): ?>
                                            <div class="pm-edit-user pm-difl">
                                                <a href="" class="pm_button pm-dbfl" id="pm-change-password" onclick="return false;">      
                                                    <p>
                                                        <div  onclick="em_add_to_calendar('<?php echo $event_model->id ?>')"  id="addToCalendar" style="display: none;"  class="kf-event-add-calendar em_color dbfl">
                                                            <img class="kf-google-calendar-add" src="<?php echo esc_url(plugins_url('/images/gcal.png', __FILE__)); ?>">
                                                            <?php echo __("Add To Calendar",'eventprime-event-calendar-management'); ?>
                                                        </div>
                                                    </p>
                                                </a>
                                            </div>
                                            <?php endif; ?>
                                            <div class="pm-popup-mask"></div>
                                            <div id="pm-change-password-dialog">
                                                <div class="pm-popup-container">
                                                    <div class="pm-popup-title pm-dbfl pm-bg-lt pm-pad10 pm-border-bt">
                                                        <div class="title"><?php echo __("Event Added",'eventprime-event-calendar-management'); ?>
                                                            <div class="pm-popup-close pm-difr">
                                                                <img src="<?php echo esc_url(plugins_url('/images/popup-close.png', __FILE__)); ?>"  height="24px" width="24px">
                                                            </div>
                                                        </div>
                                                        <div class="pm-popup-action pm-dbfl pm-pad10 pm-bg">
                                                            <div class="pm-login-box GCal-confirm-message">
                                                                <div class="pm-login-box-error pm-pad10" style="display:none;" id="pm_reset_passerror"></div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                <?php endif; ?>          
                            </div>
                        </div>
                        <?php if(!empty($event_model->enable_booking)): ?>
                            <div class="kf-event-attr difl">
                                <div class="kf-event-attr-name dbfl">
                                <?php echo __("Booking Starts",'eventprime-event-calendar-management'); ?>
                                </div>
                                <div class="kf-event-attr-value dbfl">  
                                    <?php echo date(get_option('date_format').' '.get_option('time_format'),$event_model->start_booking_date); ?>
                                </div>

                                <div class="kf-event-attr-name dbfl">
                                    <?php echo __("Booking Ends",'eventprime-event-calendar-management'); ?>
                                </div>
                                <div class="kf-event-attr-value dbfl">  
                                    <?php echo  date(get_option('date_format').' '.get_option('time_format'),$event_model->last_booking_date); ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="dbfl">
                        <?php  
                            $capacity =  em_event_seating_capcity($event_model->id);
                            if(!empty($event_model->enable_booking) && empty($event_model->hide_booking_status) && !empty($capacity)):
                        ?>
                            <div class="kf-event-attr difl">
                                       <div>
                                          <div class="kf-event-attr-name dbfl">
                                              <?php _e('Booking Status','eventprime-event-calendar-management'); ?>
                                          </div>
                                          <div class="kf-event-attr-value dbfl">  
                                              <?php $sum = $event_service->booked_seats($event_model->id); ?>
                                              <?php echo $sum; ?> / <?php echo $capacity; ?> 
                                              <?php $width = ($sum / $capacity) * 100; ?>
                                              <div id="progressbar" class="em_progressbar dbfl">
                                                  <div style="width:<?php echo $width . '%'; ?>" class="em_progressbar_fill em_bg" ></div>
                                              </div>
                                          </div>
                                        </div>
                            </div>
                        <?php endif; ?>
                           <div class="kf-event-attr difl">
                                <div class="kf-event-attr-name dbfl">
                                    <?php echo __("Location",'eventprime-event-calendar-management'); ?>
                                </div>
                                <?php if(!empty($venue_model->id)): ?>
                                    <a href="<?php echo add_query_arg('venue',$event_model->venue,get_permalink($global_settings->venues_page)); ?>"><?php echo $venue_model->address; ?></a><br>
                                <?php endif; ?>
                                <?php if(!empty($venue_model->address)):?>
                                        <div class="kf-event-attr-value dbfl"><?php $venue_model->address; ?></div>
                                <?php else:
                                        echo __("Venue details are not available.",'eventprime-event-calendar-management');
                                endif; ?>
                            </div>
                    </div>
                </div>
            </div>
        <!--Event Header Ends--->

        <div class="kf-event-content kf-event-row dbfl">
            <?php 
                $ages_group = em_get_term_meta($event_model->event_type, 'age_group', true);
                if($ages_group=='custom_group'){
                    $ages_group= em_get_term_meta($event_model->event_type, 'custom_group', true);
                }
                if ((!empty($ages_group) && $ages_group!=='all') || ($event_model->audience_notice) || $event_model->facebook_page ):?>
                    <!--start sidebar -->
                    <div class="kf-event-col2 em_bg difl">
                        <div class="kf-event-col-title em_bg"><?php _e('More Information','eventprime-event-calendar-management'); ?></div>
                        <?php if(!empty($ages_group) && $ages_group!=='all'): ?>
                            <div class="kf-event-attr dbfl">
                                <div class="kf-event-attr-name em_color dbfl">
                                    <?php echo __("Age Group"); ?>
                                </div>
                                <div class="kf-event-attr-value dbfl">  
                                    <?php       
                                        if ($ages_group == "parental_guidance"){
                                            echo __('All ages but parental guidance', 'eventprime-event-calendar-management');
                                        }
                                        else
                                        {
                                            echo str_replace('-', ' to ', $ages_group);  
                                        }

                                    ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php  if(!empty($event_model->audience_notice)):?>
                            <div class="kf-event-attr dbfl">
                                    <div class="kf-event-attr-name em_color dbfl">
                                        <?php  echo __('Note', 'eventprime-event-calendar-management'); ?>
                                    </div>
                                    <div class="kf-event-attr-value dbfl">
                                        <?php  echo $event_model->audience_notice; ?>
                                    </div>
                            </div>
                        <?php endif; ?>

                        <?php if(!empty($event_model->facebook_page)):?>
                            <div class="kf-event-attr dbfl">
                                <div class="kf-event-attr-name em_color dbfl">
                                   <?php  echo __('Facebook Page','eventprime-event-calendar-management'); ?>
                                </div>
                                <div class="kf-event-attr-value kf-fb-link dbfl">  
                                    <?php echo $event_model->facebook_page . "&nbsp; &nbsp;" . "<a target='_blank' href = ". $event_model->facebook_page . "><i class='fa fa-external-link' aria-hidden='true'></i></a>";?>              
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <!--End of Sidebar !-->

            <div class="kf-event-col1 difl">
                <?php if(strlen($event_model->description)>0): ?>
                    <div class="kf-event-attr-name dbfl"><?php _e('Event Details', 'eventprime-event-calendar-management'); ?></div>
                    <span><?php echo do_shortcode(wpautop($event_model->description));?></span>
                <?php endif; ?>
                <?php
                    // Event Gallery section
                    $gallery_ids= $event_model->gallery_image_ids;     
                    if (is_array($gallery_ids) && !empty($gallery_ids)):
                ?>       
                        <div class="kf-event-attr-name dbfl"><?php  echo __('Event Photos', 'eventprime-event-calendar-management'); ?></div>
                        <div class="kf-event-gallery dbfl">
                              <div class="em_photo_gallery dbfl">
                                <?php foreach ($gallery_ids as $id): ?>
                                      <a class="difl" rel="gal" href="<?php echo wp_get_attachment_url($id); ?>"><?php echo wp_get_attachment_image($id, array(50, 50)); ?> </a>
                                <?php endforeach; ?>
                              </div> 
                        </div>                   
                <?php endif;?>
            </div>
        </div>

        <!---Event Content Ends--->
            <?php  if(!empty($event_model->enable_performer) && !empty($event_model->performer)): ?>
                    <div class="kf-event-performers kf-event-row dbfl">
                        <div class="kf-row-heading">
                            <span class="kf-row-title em_color"><i class="fa fa-star-o" aria-hidden="true"></i> <?php  echo __('FEATURING', 'eventprime-event-calendar-management'); ?></span>
                        </div>
                    <?php if(!empty($event_model->match)): ?>
                        <div class="kf-match-performers"> <span class="em_bg"><?php _e('VS','eventprime-event-calendar-management'); ?></span></div>
                    <?php endif;
                           foreach ($event_model->performer as $id):  
                            $performer= $performer_service->load_model_from_db($id);
                            $show_performer = get_post_meta($id, 'em_display_front', true);
                            if (!empty($performer->id) && ($show_performer == 'true' || $show_performer == 1) ):
                    ?> 
                                    <div class="kf-performer-card difl">
                                        <div class="kf-performer-img difl">
                                            <?php if (!empty($performer->feature_image_id)): ?>                               
                                                <a href="<?php echo get_permalink($id); ?>"><?php echo get_the_post_thumbnail($id, 'full'); ?></a>
                                            <?php else : ?>
                                                <a href="<?php echo get_permalink($id); ?>"><img src="<?php echo esc_url(plugins_url('/images/dummy-performer.png', __FILE__)) ?>" alt="Dummy Image" ></a>
                                            <?php endif; ?>
                                        </div>

                                        <div class="kf-performer-details difl">
                                            <div class="kf-performer-name dbfl em_wrap" title="<?php echo $performer->name; ?>">
                    <?php echo $performer->name; ?><a href="<?php echo add_query_arg('performer',$performer->id,get_permalink($global_settings->performers_page)); ?>" target="_blank"><?php echo '<i class="fa fa-external-link" aria-hidden="true"></i>'.'<br>'?></a>         
                                        </div>
                                        <?php
                                            $role = em_get_post_meta($id, 'role', true);
                                            if (!empty($role)):
                                                ?>
                                        <div class="kf-performer-role dbfl em_wrap" title="<?php echo em_get_post_meta($id, 'role', true); ?>">

                        <?php echo em_get_post_meta($id, 'role', true); ?>
                                            </div>
                    <?php endif; ?>

                                        <?php if (!empty($performer->post_content)) { ?>
                                            <div class="kf-performer-description dbfl"><span class="ep-performer-description"><?php echo wp_trim_words($performer->post_content, 4); ?></span> <a href="<?php echo get_permalink($id); ?>" target="_blank"><i class="fa fa-arrow-circle-right" aria-hidden="true"></i></a></div>

                                        <?php
                                    } else {
                                        echo '<span class="kf-performer-nodetails">Performer details are not available</span>';
                                    }
                                    ?>
                                              </div>
                                </div>                            
                            <?php
                            endif;
                            
                 endforeach;
                ?>       
                </div>
         <?php endif; ?>
        <div class="kf-event-venue-area dbfl">
             <div class="kf-event-performers kf-event-row dbfl">
                <div class="kf-row-heading">
                    <span class="kf-row-title em_color"><i class="fa fa-map-o" aria-hidden="true"></i><?php  echo __('Location', 'eventprime-event-calendar-management'); ?></span>
                </div>

                <?php $gmap_api_key= em_global_settings('gmap_api_key');
                  if (!empty($gmap_api_key) && !empty($venue_model->address)): 
                ?>
                    <div class="kf-event-venue-map dbfl">
                        <div>
                            <div data-venue-id="<?php echo $venue_model->id; ?>" id="em_event_map_canvas" style="height: 400px;"</div>
                            </div>
                        </div>

                    </div>
                <?php endif; ?>

            </div>
            <div class="kf-event-venue-details dbfl">
                <div class="kf-event-venue-name dbfl">
                    <?php 
                        // Venue images
                        $gallery_ids = $venue_model->gallery_images;
                        if (!empty($gallery_ids) && is_array($gallery_ids)):
                    ?>                                            
                            <div class="em_venue_images em_block dbfl">
                                <?php
                                for ($i = 0; $i < 3; $i++):
                                    if (isset($gallery_ids[$i])):
                                        echo wp_get_attachment_image($gallery_ids[$i], array(150, 150));
                                    else:
                                        break;
                                    endif;
                                endfor;
                                ?>   
                            </div>
                        <?php endif; // Venue images ends here ?>

                    <?php if (!empty($venue_model->name)): ?>  
                        <i class="fa fa-map-marker" aria-hidden="true"></i>
                        <?php echo $venue_model->name;?>  <a href="<?php echo add_query_arg('venue',$venue_model->id,get_permalink($global_settings->venues_page)); ?>" target="_blank"><?php echo '<i class="fa fa-external-link" aria-hidden="true"></i>'.'<br>'?></a>                  
                    <?php endif;?>
                </div>

                <?php if(!empty($venue_model->address)): ?>
                    <div class="kf-event-venue-address dbfl">
                        <?php echo $venue_model->address; ?>
                    </div>
                <?php else:
                        echo '<span class="kf_no_info">'.__("Venue details are not available.",'eventprime-event-calendar-management').'</span>';
                endif; ?>

                <?php  if(!empty($venue_model->seating_capacity)): ?>
                        <div class="kf-event-venue-capacity em_color dbfl">   
                        <?php echo __("Can hold",'eventprime-event-calendar-management').' '.$venue_model->seating_capacity .' '.__("People",'eventprime-event-calendar-management'); ?>
                        </div> 
                <?php endif;?>

                <?php if(!empty($venue_model->address)): ?>
                    <div class="kf-event-venue-markers dbfl em_color">
                        <a target="blank" href='https://www.google.com/maps?saddr=My+Location&daddr=<?php echo urlencode($venue_model->address); ?>&dirflg=w'>
                            <i class="fa fa-male" aria-hidden="true"></i>
                        </a>
                        <a target="blank" href='https://www.google.com/maps?saddr=My+Location&daddr=<?php echo urlencode($venue_model->address); ?>&dirflg=d'>
                            <i class="fa fa-car" aria-hidden="true"></i>
                        </a>

                        <a target="blank" href='https://www.google.com/maps?saddr=My+Location&daddr=<?php echo urlencode($venue_model->address); ?>&dirflg=r'>
                            <i class="fa fa-bus" aria-hidden="true"></i>
                        </a>
                    </div>
                <?php endif; ?>
           </div>

            <?php if (!empty($venue_model->description)): ?>
                <div class="kf-event-venue-description difl">
                    <?php echo do_shortcode(wp_trim_words(wpautop($venue_model->description), 50, '...')); ?>                             
                    <a href="<?php echo add_query_arg('venue',$venue_model->id,get_permalink($global_settings->venues_page)); ?>" target="_blank"><?php echo '<i class="fa fa-arrow-circle-right" aria-hidden="true"></i>'.'<br>'?></a>                  
                </div> 
            <?php endif;?>

            <div class="kf-event-venue-events em_bg difl">
                <div class="kf-event-attr-name em_bg dbfl">
                    <i class="fa fa-clock-o" aria-hidden="true"></i>
                    <?php echo __('Upcoming Events Here', 'eventprime-event-calendar-management');?>
                </div>
                <div class="kf-upcoming-events dbfl">
                    <?php 
                        $upcoming_events = $venue_service->get_upcoming_events($venue_model->id); 
                            foreach ($upcoming_events as $index=>$ev):
                                if($ev->id==$event_id){
                                    unset($upcoming_events[$index]);
                                    continue;
                                }
                        ?>
                                <div class="dbfl">
                                    <a href="<?php echo get_permalink($ev->id); ?>"><?php echo $ev->name; ?></a>
                                    <?php if(current_time('timestamp') > $ev->start_date && current_time('timestamp') <$ev->end_date): ?>
                                        <span class="kf-live em_color"><?php echo __('Live', 'eventprime-event-calendar-management');?></span>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php echo empty($upcoming_events) ? __('No upcoming events at this venue.', 'eventprime-event-calendar-management') : ''; ?> 
                </div> 
            </div>
        </div>

        <?php do_action('event_magic_event_sponsers',$event_model); ?>
    </div>
</div>

<script>
    document.addEventListener("DOMContentLoaded", function(event) { 
        $= jQuery;
        em_width_adjust(".em_performer");
        $(this).prop("disabled", true);
    });
</script>
