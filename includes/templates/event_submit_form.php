<?php
$setting_service = EventM_Factory::get_service('EventM_Setting_Service');
$gs = $setting_service->load_model_from_db();
if(is_user_logged_in()){
    wp_enqueue_script('em-public');
    wp_enqueue_script('em-event-submit-controller');
    wp_enqueue_style('em-public-css');
?>
<script>
jQuery(document).ready(function(){
    jQuery(".em_input_row input#event_start_date, .em_input_row input#event_end_date, .em_input_row input#event_start_booking_date, .em_input_row input#event_last_booking_date").click(function(){
        jQuery("#ui-datepicker-div").addClass("ep-datepicker");
    });
});
</script>
<div class="emagic ep-event-submit-form-page">
    <div ng-app="eventMagicApp" ng-controller="emEventSubmitCtrl" ng-init="initialize()" ng-cloak class="ep-event-submit-form em_block dbfl">
        <div class="em_progress_screen ep-progress-loader" ng-show="requestInProgress"></div>
        <div ng-hide="requestInProgress" class="ep_event_form em_block dbfl">
            <div ng-hide="submitted" >
                <div class="form_errors">
                    <ul>
                        <li class="emfield_error" ng-repeat="error in formErrors">
                            <span>{{error}}</span>
                        </li>
                    </ul>  
                </div>
                <form name="emEventSubmitForm" ng-submit="submitEvent(emEventSubmitForm.$valid)" novalidate>
                    <div class="em_input_row dbfl">
                        <div class="em_input_form_field">
                            <label class="em_input_label"><?php _e('Event Name','eventprime-event-calendar-management'); ?><sup>*</sup></label>
                            <input required type="text" class="em_input_field" name="name" ng-model="data.settings.name">
                            <div class="emfield_error">
                                <span ng-show="emEventSubmitForm.name.$error.required && (showFormErrors || !emEventSubmitForm.name.$pristine)"><?php _e('This is a required field.','eventprime-event-calendar-management'); ?></span>
                            </div>
                        </div>
                    </div>
                    <div class="em_input_row dbfl">
                        <div class="em_input_form_field">
                            <label class="em_input_label"><?php _e('Start Date','eventprime-event-calendar-management'); ?><sup>*</sup></label>
                            <input required readonly="readonly" type="text" id="event_start_date" class="em_input_field" name="start_date" ng-model="data.settings.start_date">
                            <div class="emfield_error">
                                <span ng-show="emEventSubmitForm.start_date.$error.required && (showFormErrors || !emEventSubmitForm.start_date.$pristine)"><?php _e('This is a required field.','eventprime-event-calendar-management'); ?></span>
                            </div>
                        </div>
                    </div>
                    <div class="em_input_row dbfl">
                        <div class="em_input_form_field">
                            <label class="em_input_label"><?php _e('End Date','eventprime-event-calendar-management'); ?><sup>*</sup></label>
                            <input required readonly="readonly" type="text" id="event_end_date" class="em_input_field" name="end_date" ng-model="data.settings.end_date">
                            <div class="emfield_error">
                                <span ng-show="emEventSubmitForm.end_date.$error.required && (showFormErrors || !emEventSubmitForm.end_date.$pristine)"><?php _e('This is a required field.','eventprime-event-calendar-management'); ?></span>
                            </div>
                        </div>
                    </div>
                    <div class="em_input_row dbfl">
                        <div class="em_input_form_field">
                            <label class="em_input_label"><?php _e('All Day','eventprime-event-calendar-management'); ?></label>
                            <input type="checkbox" id="all_day" name="all_day" ng-model="data.settings.all_day" ng-true-value="1" ng-false-value="0">
                        </div>
                    </div>
                    <div class="em_input_row dbfl">
                        <div class="em_input_form_field">
                            <label class="em_input_label"><?php _e('Description','eventprime-event-calendar-management'); ?></label>
                            <?php wp_editor('','event_description',array('media_buttons'=>false)); ?>
                        </div>
                    </div>
                    <div class="em_input_row dbfl">
                        <div class="em_input_form_field">
                            <label class="em_input_label"><?php _e('Enable Bookings','eventprime-event-calendar-management'); ?></label>
                            <input type="checkbox" id="enable_bookings" name="enable_booking" ng-model="data.settings.enable_booking" ng-true-value="1" ng-false-value="0">
                        </div>
                    </div>
                    <div class="em_input_row dbfl" ng-show="data.settings.enable_booking == 1">
                        <div class="em_input_form_field">
                            <label class="em_input_label"><?php _e('Bookings Start Date','eventprime-event-calendar-management'); ?></label>
                            <input readonly="readonly" type="text" id="event_start_booking_date" class="em_input_field" name="start_booking_date" ng-model="data.settings.start_booking_date">
                        </div>
                    </div>
                    <div class="em_input_row dbfl" ng-show="data.settings.enable_booking == 1">
                        <div class="em_input_form_field">
                            <label class="em_input_label"><?php _e('Bookings End Date','eventprime-event-calendar-management'); ?></label>
                            <input readonly="readonly" type="text" id="event_last_booking_date" class="em_input_field" name="last_booking_date" ng-model="data.settings.last_booking_date">
                        </div>
                    </div>
                    <div class="em_input_row dbfl" ng-show="data.settings.enable_booking == 1">
                        <div class="em_input_form_field">
                            <label class="em_input_label"><?php _e('Booking Price','eventprime-event-calendar-management'); ?>({{data.settings.currency}})</label>
                            <input type="number" class="em_input_field" ng-min="0" min="0" step="0.01" name="ticket_price" ng-model="data.settings.ticket_price">
                        </div>
                    </div>
                    <div class="em_input_row dbfl" ng-show="data.settings.event_types.length>0">
                        <div class="em_input_form_field">
                            <label class="em_input_label"><?php _e('Event Type','eventprime-event-calendar-management'); ?></label>
                            <select name="event_type" ng-model="data.settings.event_type" ng-options="event_type.id as event_type.name for event_type in data.settings.event_types"></select>
                        </div>
                    </div>
                    <div class="em_input_row dbfl" ng-show="data.settings.venues.length>0">
                        <div class="em_input_form_field">
                            <label class="em_input_label"><?php _e('Event Site','eventprime-event-calendar-management'); ?></label>
                            <select name="venue" ng-model="data.settings.venue" ng-options="venue.id as venue.name for venue in data.settings.venues"></select>
                        </div>
                    </div>
                    <div class="em_input_row dbfl" ng-show="data.settings.performers.length>0">
                        <div class="em_input_form_field">
                            <label class="em_input_label"><?php _e('Performer(s)','eventprime-event-calendar-management'); ?></label>
                            <select name="performer" multiple ie-select-fix="data.settings.performers" ng-model="data.settings.performer" ng-options="performer.id as performer.name for performer in data.settings.performers"></select>
                        </div>
                    </div>
                    <div class="em_input_row dbfl">
                        <div class="em_input_submit_field">
                            <input type="submit" ng-disabled="emEventSubmitForm.$invalid" value="Submit Event">
                        </div>
                    </div>
                </form>
            </div>
            <div ng-show="submitted" class="ep-success-message">
                <?php echo $gs->ues_confirm_message; ?>
            </div>
        </div>
    </div>
</div>
<?php } else {
    echo '<div class="ep-login-form">';
    echo $gs->ues_login_message; 
    wp_login_form();
    echo '<div>';
}