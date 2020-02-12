eventMagicApp.controller('emEventSubmitCtrl', function($scope, $http, EMRequest) {
    $scope.data = {};
    $scope.formErrors = new Array();
    $scope.submitted = false;
    $scope.requestInProgress = false;
    $ = jQuery;
   
    $scope.progressStart = function() {
        $scope.requestInProgress = true;
    }
    
    $scope.progressStop = function() {
        $scope.requestInProgress = false;
    }
    
    // Called at initialization
    $scope.initialize = function() {
        $scope.progressStart();

        // HTTP request to load data
        EMRequest.send('em_frontend_event_submit_form_strings',$scope.data).then(function(response){
            var responseBody = response.data;
            if(responseBody.success){
                $scope.data = responseBody.data;
                $scope.data.settings.venue = $scope.data.settings.venues[0].id;
                $scope.data.settings.event_type = $scope.data.settings.event_types[0].id;
                $scope.initializeDateTimePickers();
            }
            $scope.progressStop();
        });
    }
    
    $scope.initializeDateTimePickers = function() {
        var minDate = new Date();
        var maxDate;
        $("#event_start_date").datetimepicker({controlType: 'select',oneLine: true,changeYear: true,timeFormat: 'HH:mm',dateFormat: "mm/dd/yy"});
        $("#event_end_date").datetimepicker({controlType: 'select',oneLine: true,changeYear: true,timeFormat: 'HH:mm',dateFormat: "mm/dd/yy"});
        $("#event_start_booking_date").datetimepicker({controlType: 'select',oneLine: true,timeFormat: 'HH:mm',changeYear: true,dateFormat: "mm/dd/yy"});
        $("#event_last_booking_date").datetimepicker({controlType: 'select',oneLine: true,timeFormat: 'HH:mm',changeYear: true,dateFormat: "mm/dd/yy"});
    }
    
    $scope.submitEvent = function(isValid){
        if(isValid){
            if($('#event_description').is(':visible')){
                $scope.data.settings.description = $('#event_description').val();
            } else {
                if(typeof tinymce!="undefined"){
                    $scope.data.settings.description= tinymce.get('event_description').getContent();
                }
            }
            $scope.progressStart();
            EMRequest.send('em_submit_frontend_event',$scope.data.settings).then(function(response){
                $scope.progressStop();
                var responseBody= response.data;
                if(responseBody.success){
                    EMRequest.send('em_event_submitted_mail',responseBody.data).then(function(response){});
                    $scope.submitted = true;
                } else {
                    if(responseBody.data.hasOwnProperty('errors')){
                        $scope.formErrors= responseBody.data.errors;
                    }
                }
                jQuery('html, body').animate({ scrollTop: 0 }, 'slow');
            });
        }        
    }
});