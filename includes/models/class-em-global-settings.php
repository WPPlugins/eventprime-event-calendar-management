<?php

class EventM_Global_Settings_Model extends EventM_Array_Model
{
    public $google_cal_client_id;
    public $google_cal_api_key;
    public $fb_api_key;
    public $gmap_api_key;
    public $registration_email_content;
    public $registration_email_subject;
    public $booking_pending_email;
    public $send_booking_confirm_email;
    public $send_booking_cancellation_email;
    public $booking_confirmed_email;
    public $booking_cancelation_email;
    public $booking_refund_email;
    public $reset_password_mail;
    public $social_sharing;
    public $gcal_sharing;
    public $hide_past_events;
    public $performers_page;
    public $venues_page;
    public $events_page;
    public $booking_page;
    public $profile_page;
    public $currency = 'USD';
    public $hide_expired_from_admin = 0;
    public $event_types;
}
