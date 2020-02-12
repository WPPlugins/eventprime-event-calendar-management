<?php

if (!defined('ABSPATH')) {
    exit;
}

class EventM_Booking_Service {
    private $dao;
    private static $instance = null;
    
    public static function get_instance()
    {   
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }
    
    private function __construct() {
        $this->dao = new EventM_Booking_DAO();
    }
    
    public function book_seat() {
        $booking= $this->dao->get(0);
        $response = new stdClass();
                
        $event_service = EventM_Factory::get_service('EventM_Service');
        $venue_service= EventM_Factory::get_service('EventM_Venue_Service');
        
        $event_id = event_m_get_param('event_id', true);
        $booked_seats = absint(em_get_post_meta($event_id, 'booked_seats', true));
        
        $event = $event_service->load_model_from_db($event_id);
        $venue = $venue_service->load_model_from_db($event->venue);
        
        // check if seat is bookable
        if ($event->status=='expired') {
            $error = new WP_Error('em_error_booking_expired',__('Booking expired','eventprime-event-calendar-management'));
            return $error;
        }
        
        $available_seats = $event_service->available_seats($event_id);
        if ($available_seats<=0) {
            $error = new WP_Error('em_error_booking_finished',__('All the seats are booked','eventprime-event-calendar-management'));
            return $error;
        }
       
        $order_info = array('discount_per' => 0, 'discount' => 0);
        $order_info['quantity'] = absint(event_m_get_param('quantity', true));
        $order_info['item_price'] = (float) event_m_get_param('single_price', true);
        if (empty($order_info['item_price'])) {
            $order_info['item_price'] = 0;
        }
        
        $order_info['currency'] = em_currency_symbol();
        if ($order_info['quantity'] >= $event->discount_no_tickets){
            if (!empty($event->allow_discount)){
                $order_info['discount_per'] = event_m_get_param('discount_per', true);
                $total_price = $order_info['quantity'] * $order_info['item_price'];
                $discount = ($total_price * $order_info['discount_per']) / 100;
                $order_info['discount'] = $discount;
            }
        }
        
        $response->discount = $order_info['discount'];
        $user = wp_get_current_user();
        $order_info['user_email'] = $user->user_email;
        if(!empty($venue->id) && $venue->type=="seats"){
            $order_info['seat_sequences'] = event_m_get_param("seat_sequences", true);
            $order_info['seat_pos'] = event_m_get_param("seat_pos", true);

            if (!$this->check_booking_availability($event_id, $order_info)) {
                $error = new WP_Error('seat_conflict', __('Something went wrong. Please try again.', 'eventprime-event-calendar-management'));
                return $error;
            }

            $seats = event_m_get_param("seats", true);
            $order_other_info['seats'] = $seats;
            $booking->name= __('Order','eventprime-event-calendar-management').' '. date("Y-m-d H:i:s");
            $booking->status= 'pending';
            $booking->user= $user->ID;
            $booking->date= current_time('timestamp');
            $booking->event= $event->id;
            $booking->order_info= $order_info;
            $booking= $this->dao->save($booking);
            if (!empty($booking)) {
                $event_service->update_booked_seats($event_id,$booking->order_info['quantity']+$booked_seats);
                $this->dao->set_meta($event->id,'seats',$seats);
                $response->order_id = $booking->id;
                return $response;
            } 
            else
            {
                $error = new WP_Error('seat_conflict', __('Something went wrong. Please try again.', 'eventprime-event-calendar-management'));
                return $error;
            }
            
        } 
        else 
        {
            if (!$this->check_booking_availability($event->id,$order_info)) {
                $error = new WP_Error('error_capacity', __("Booking can't be done as no seats are available.", 'eventprime-event-calendar-management'));
                return $error;
            }
            $booking->name= __('Order','eventprime-event-calendar-management').' '. date("Y-m-d H:i:s");
            $booking->status= 'pending';
            $booking->user= $user->ID;
            $booking->date= current_time('timestamp');
            $booking->event= $event->id;
            $booking->order_info= $order_info;
            $booking= $this->dao->save($booking);
            if (!empty($booking)) {
                $event_service->update_booked_seats($event_id, $order_info['quantity'] + $booked_seats);
                $response->order_id = $booking->id;
                return $response;
            }
            
        }
    }

    public function check_booking_availability($event_id, $order_info) {
        $event_service = EventM_Factory::get_service('EventM_Service');
        if (!empty($order_info['seat_pos'])) {
            $seats = $this->dao->get_meta($event_id,'seats');

            // Venue does not have any seats
            if (empty($seats) || empty($seats[0])) {
                return false;
            }

            if (!empty($order_info['seat_pos'])) {
                foreach ($order_info['seat_pos'] as $pos) {
                    $positions = explode('-', $pos);
                    $row = $positions[0];
                    $col = $positions[1];

                    if (isset($seats[$row][$col])) {
                        $seat = $seats[$row][$col];
                        if ($seat->type != 'general') {
                            return false;
                        }
                    }
                }
            }
        } 
        else 
        {  
            $event= $event_service->load_model_from_db($event_id);
            // Check if capcity is not given
            if (empty($event->seating_capacity))
                return true;
            $available= $event->seating_capacity-$event->booked_seats;
            return $available>=absint($order_info['quantity']);
        }
        return true;
    }
    
    /* 
     * Removes temporary booking for a user
     */
    public function remove_tmp_bookings_for_user($user_id) {
        $event_service = EventM_Factory::get_service('EventM_Service');
        $bookings = $this->dao->get_tmp_bookings($user_id);
        
        foreach ($bookings as $booking) {
            if (!empty($booking->order_info['seat_pos'])) {
                $this->update_seat_status($booking->event, $booking->order_info['seat_pos'], 'tmp', 'general');
                $booked_seats = $event_service->booked_seats($booking->event);
                if ($booked_seats>0){
                    $event_service->update_booked_seats($booking->event, $booked_seats-$booking->order_info['quantity']);
                }
            }
            else
            {
                // Standing event order
                $booked_seats = $event_service->booked_seats($booking->event);
                if ($booked_seats>0){
                    $event_service->update_booked_seats($booking->event, $booked_seats-$booking->order_info['quantity']);
                }
            }
            $this->dao->delete_post($booking->id);
        }
        
    }

    private function update_seat_status($event_id, $seat_pos, $type_from, $type_to) {
        $seats = em_get_post_meta($event_id, 'seats', true);
        if (!empty($seats) && !empty($seats[0])) {
            if (!empty($seat_pos)) {
                foreach ($seat_pos as $pos) {
                    $positions = explode('-', $pos);
                    $row = $positions[0];
                    $col = $positions[1];

                    if (isset($seats[$row][$col])) {
                        $seat = $seats[$row][$col];
                        if ($seat->type == $type_from) {
                            $seat->type = $type_to;
                        }
                    }
                }
                em_update_post_meta($event_id, 'seats', $seats);
            }
        }
    }

    /*
     * Remove temporary bookings for all. 
     */
    public function remove_all_tmp_bookings() {
        $event_service = EventM_Factory::get_service('EventM_Service');
        $bookings = $this->dao->get_all_tmp_bookings();
        if (!empty($bookings)) {
            foreach ($bookings as $booking) {
                if (isset($booking->order_info['seat_pos'])) {
                    $this->update_seat_status($booking->event,  $booking->order_info['seat_pos'], 'tmp', 'general'); // Reverting Seat status as it was before booking
                }
                // Updating booked seats
                $booked_seats= $event_service->booked_seats($booking->event);
                if($booked_seats>0){
                    $event_service->update_booked_seats($booking->event,$booked_seats - $booking->order_info['quantity']);
                }
                $this->dao->delete_post($booking->id);
            }
        }
    }

    /*
     * Called after booking confirmation from payment gateway.
     */
    public function confirm_booking($booking_id,$data = array()) {
        $booking = $this->load_model_from_db($booking_id);
        if (empty($booking->id))
            return;

        $booking->booking_tmp_status = 0;
        if (!empty($booking->order_info['seat_pos'])) {
            $this->update_seat_status($booking->event, $booking->order_info['seat_pos'], 'tmp', 'sold');
        }
        $booking->order_info['payment_gateway'] = $data['payment_gateway'];
        $booking->payment_log = $data;
        $booking->status = $data['payment_status'];
        
        $booking = $this->dao->save($booking);
        if (!empty($booking)) {
            if (strtolower($data['payment_status']) == "completed") {
                EventM_Notification_Service::booking_confirmed($booking);
            } else if (strtolower($data['payment_status']) == "refunded") {
                EventM_Notification_Service::booking_refund($booking);
            } else {
                EventM_Notification_Service::booking_pending($booking);
            }
        }
    }

    public function refund_booking($booking_id) {
        $response = new stdClass();
        $response->msg = __("Something went wrong. Refund transaction was unsuccessful. Please try from merchant interface.", 'eventprime-event-calendar-management');
        
        $booking= $this->load_model_from_db($booking_id);
        if(empty($booking->id)){
            $response->msg = __("Refund process could not be completed.", 'eventprime-event-calendar-management');
            return $response;
        }
        $booking= apply_filters('event_magic_refund_booking',$booking);
        $this->save($booking);
        if($booking->status=='refunded'){
            $response->msg = __("Refund process completed.", 'eventprime-event-calendar-management');
            EventM_Notification_Service::booking_refund($booking->id);
        }
        else
        {
            $response->msg = __("Refund process could not be completed.", 'eventprime-event-calendar-management');
        }
        return $response;
    }

    public function revoke_seats($booking_id, $from = 'sold', $target = 'general') {
        $event_service = EventM_Factory::get_service('EventM_Service');
        $booking= $this->dao->get($booking_id);
        if(empty($booking->id))
            return false;
        $event= $event_service->load_model_from_db($booking->event);
        if(empty($event->id))
            return false;
        $event_service->update_booked_seats($event->id, $event->booked_seats - $booking->order_info['quantity']);

        if (!empty($booking->order_info['seat_pos'])) {
            $this->update_seat_status($event->id, $booking->order_info['seat_pos'], $from, $target);
        }
    }

    public function get_seats($event_ID) {
        $args = array(
            'post_type' => EM_BOOKING_POST_TYPE,
            'meta_query' => array(
                array(
                    'key' => 'em_event_id',
                    'value' => $event_ID,
                    'compare' => '='
                )
        ));
        $my_query = get_posts($args);
        return $my_query;
    }

    public function get_bookings_by_user($user_id) {
        $bookings = $this->dao->get_bookings_by_user($user_id);
        return $bookings;
    }

    public function get_event_by_booking($booking_id) {
        $events = $this->dao->get_event_booking($booking_id);
        return $events;
    }

    public function get_final_price($order_id) {
        $ticket_price = 0;
        $order_info = em_get_post_meta($order_id,'order_info',true);
        $after_discount_price = ($order_info['item_price'] * $order_info['quantity']) - $order_info['discount'];
        return $after_discount_price;
    }

    public function get_single_price($order_id) {
        $order_info = $order_info = em_get_post_meta($order_id,'order_info',true);
        return $order_info['item_price'];
    }

    public function get_price_for_print($order_id) {
        return $this->get_single_price($order_id);
    }
    
    public function load_booking() {
        $setting_service = EventM_Factory::get_service('EventM_Setting_Service');
        $options = $setting_service->load_model_from_db();
        
        $booking_id = absint(event_m_get_param('post_id'));
        $booking= $this->load_model_from_db($booking_id);
        if(empty($booking->id)){
            // Booking not available.
        }
        $event_service= EventM_Factory::get_service('EventM_Service');
        $venue_service= EventM_Factory::get_service('EventM_Venue_Service');
        
        $event= $event_service->load_model_from_db($booking->event);
        if(!empty($event->venue)){
            $venue= $venue_service->load_model_from_db($event->venue);
            if(!empty($venue->id)){
                $booking->edit= 1;
                $booking->event_name= $event->name;
                $booking->type= $venue->type;
            }
        }
        if(empty($booking->payment_log)){
            $booking->payment_log= __('No Transaction Log Available','eventprime-event-calendar-management');
        }

        if (!empty($booking->order_info['currency'])){
            $booking->currency_symbol = $booking->order_info['currency'];
        }
        elseif($booking->payment_log['payment_gateway'] == 'paypal'){
            $booking->currency_symbol = $booking->payment_log['mc_currency'];
        }
        $user= get_user_by('id',$booking->user);
        if(!empty($user)){
            $user_info= array('display_name'=>$user->display_name,'email'=>$user->user_email);
            if(isset($user->phone) && $user->phone != '') {
                $user_info['phone'] = $user->phone;
            }
            $booking->user = $user_info;
        }
        else
        {
            $booking->user_notice= __('User information is not available','eventprime-event-calendar-management');
        }
        $booking->booked_on= date(get_option('date_format').' '.get_option('time_format'),$booking->date);
        $booking->confirm_email= !empty($options->send_booking_confirm_email) ? true : false;
        $booking->cancel_email= !empty($options->send_booking_cancellation_email) ? true : false;
        $em= event_magic_instance(); 
        if(in_array('seating',$em->extensions) && !empty($events->en_ticket)){
            $booking->ticket=true;
        }
        else{
            $booking->ticket=true;
        }
        
        $booking->ticket= !empty($event->en_ticket)  ? 1 : 0;
        return $booking;
    }
    
    public function load_bookings(){
        $data= new stdClass();
        $hide_old_bookings = (em_global_settings('hide_old_bookings') == 1) ? true : false;
        $args = array(
            'posts_per_page' => EM_PAGINATION_LIMIT,
            'offset' => ((int)event_m_get_param('paged') - 1) * EM_PAGINATION_LIMIT,
            'numberposts' => -1,
            'post_type' => EM_BOOKING_POST_TYPE,
            'post_status' => 'any',
            'order'=>'DESC'
        );
        $event_service= EventM_Factory::get_service('EventM_Service');
        if($hide_old_bookings) {
            $params = array(
                'numberposts' => -1,
                'post_status' => 'publish',
                'post_type' => EM_EVENT_POST_TYPE,
                'fields' => 'ids'
            );
            $active_event_ids = $event_service->get_events($params);
            $active_event_ids = array_map('intval', $active_event_ids);
            $args['meta_query'] = array(
                array(
                    'key' => em_append_meta_key('event'),
                    'value' => $active_event_ids,
                    'compare' => 'IN',
                    'type' => 'NUMERIC,'
                )
            );
        }
        $filter = array();
        $filter['event'] = event_m_get_param('event');
        $filter['status'] = event_m_get_param('filter_status');
        $filter['filter_between'] = event_m_get_param('filter_between');

        $data->paged = event_m_get_param('paged');
        $data->date_from = event_m_get_param('date_from');
        $data->date_to = event_m_get_param('date_to');
        $data->filter_status = event_m_get_param('filter_status');
        $args = $this->apply_filter($filter, $args,$data);
        $data->selcted_bookings = event_m_get_param('selected_bookings');
        
        $bookings = $this->dao->get_all($args);
        
        foreach ($bookings as $booking) {
            $user = get_user_by('id', $booking->user);
            $booking->user= !empty($user) ? array('display_name'=>$user->display_name,'email'=>$user->user_email) : array('email'=>$booking->order_info['user_email']);
            $booking->no_tickets= $booking->order_info['quantity'];
            $booking->event_name= get_the_title(absint($booking->event));
        }
        $data->posts= $bookings;
        $filter = array(
            'numberposts' => -1,
            'post_status' => 'any',
            'order' => 'DESC',
            'post_type' => EM_EVENT_POST_TYPE,
            'meta_query' => array(
                array(
                    'key' => em_append_meta_key('enable_booking'),
                    'value' => 1,
                    'compare' => '=',
                    'type' => 'NUMERIC,'
                ),
            ),
        );
        
        if ($hide_old_bookings) {
            $filter['post_status'] = 'publish';
        }
        
        $events = $event_service->get_events($filter);
        $data->filter_between = event_m_get_param('filter_between');

        $tmp_status = EventM_Constants::$status;
        $data->status = array();
        $data->status[] = array("key" => "", "label" => __('All', 'eventprime-event-calendar-management'));

        foreach ($tmp_status as $key => $label) {
            $tmp = new stdClass();
            $tmp->key = $key;
            $tmp->label = $label;
            $data->status[] = $tmp;
        }

        $data->events = array();
        $data->events[] = array('id' => 0, 'title' => __('All Events', 'eventprime-event-calendar-management'));
        if (!empty($events)) {
            foreach ($events as $event) {
                $tmp = new stdClass();
                $tmp->id = $event->ID;
                if ($event->post_parent > 0) {
                    $date = em_showDateTime($event_service->get_meta($event->ID,'start_date'),false,"m/d/Y");
                    $tmp->title = $event->post_title . ' - ' . $date;
                } else {
                    $tmp->title = $event->post_title;
                }
                $data->events[] = $tmp;
            }
        }

        /**
         * Return post count 
         */
        // Calculating number of bookings
        $args['offset'] = 0;
        $args['posts_per_page'] = 99999;

        $tmp = get_posts($args);
        $data->total_bookings = range(1, count($tmp));
        $data->pagination_limit = EM_PAGINATION_LIMIT;
        $data->event = (int) event_m_get_param('event');
        return $data;
    }
    
    
    public function load_model_from_db($id)
    {   
        return $this->dao->get($id);
    }
    
    protected function apply_filter($filter, $args,$data) {
        $date_query = array();

        switch ($filter['filter_between']) {
            case 'today': $today = getdate();
                $date_query = array(array(
                        'year' => $today['year'],
                        'month' => $today['mon'],
                        'day' => $today['mday']
                ));
                break;
            case 'week': $date_query = array(
                    array(
                        'year' => date('Y'),
                        'week' => date( 'W' )
                    )
                );
                break;
            case 'month':
                $today = getdate();
                $date_query = array(
                    array(
                        'year' => $today['year'],
                        'month' => $today['mon'],
                    ),
                );
                break;
            case 'year': $date_query = array(
                    array(
                        'year' => date('Y'),
                    ),
                );
                break;
            case 'range': $date_query = array(
                    array(
                        'after' => $data->date_from,
                        'before' => date('y-m-d', strtotime('+1 day', strtotime($data->date_to))),
                        'inclusive' => true
                ));
                break;
            default: $date_query = array();
        }



        $args['date_query'] = $date_query;

        // Check for event type
        if (!empty($filter['event'])) {
            $args['meta_query'] = array(
                array(
                    'key' => em_append_meta_key('event'), // Check the start date field
                    'value' => $filter['event'], // Set today's date (note the similar format)
                    'compare' => '=', // Return the ones less than today's date
                    'type' => 'NUMERIC,'
                )
            );
        }

        if (!empty($filter['status'])) {
            $args['post_status'] = $filter['status'];
        }
        return $args;
    }
    
    public function save($model){
        return $this->dao->save($model);
    }  
    
    public function get_all($args=array()){
        return $this->dao->get_all($args);
    }
    
    public function get_by_event($event_id,$args= array()){
        $defaults= array('order'=>'DESC','numberposts'=>5);
        $args = wp_parse_args($args,$defaults );
        $args['meta_query'] = array(
                array(
                    'key' => em_append_meta_key('event'),
                    'value' => $event_id,
                    'compare' => '=',
                    'type' => 'NUMERIC,'
                )
        );
        $bookings= $this->get_all($args);
        return $bookings;
    }
    
    public function export_data(){
        $data= new stdClass();
        $args = array(
            'numberposts' => -1,
            'post_type' => EM_BOOKING_POST_TYPE,
            'post_status' => 'any',
        );
        $event_service= EventM_Factory::get_service('EventM_Service');
        $filter = array();
        $filter['event'] = event_m_get_param('event');
        $filter['status'] = event_m_get_param('filter_status');
        $filter['filter_between'] = event_m_get_param('filter_between');

        $data->date_from = event_m_get_param('date_from');
        $data->date_to = event_m_get_param('date_to');
        $data->filter_status = event_m_get_param('filter_status');
        $args = $this->apply_filter($filter, $args,$data);
        $data->selcted_bookings = event_m_get_param('selected_bookings');
        $bookings = $this->dao->get_all($args);
        return $bookings;
    }
    
}