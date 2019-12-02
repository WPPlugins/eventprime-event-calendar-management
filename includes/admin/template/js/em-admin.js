function em_adjust_card_height()
{
    jQuery('.kikfyre').each(function(){  
        var highestBox = 0;
        jQuery(this).find('.kf-card').each(function(){ 
            if(jQuery(this).height() > highestBox){  
                highestBox = jQuery(this).height();  
            }
        })
        jQuery(this).find('.kf-card').height(highestBox);
    });
}

/*
 * Configuring Datepicker to avoid regional settings
 */
function em_set_date_defaults()
{
  jQuery.datepicker.setDefaults(jQuery.datepicker.regional[""]);
}

function em_manager_nav_changed(nav){
    document.location.href= '?page=' + nav;
}

function em_goto_event_dashboard(id){
    url= admin_vars.admin_url + "admin.php?page=em_dashboard&post_id=" + id;
    location.href= url;
}


function em_copy_to_clipboard(target) {
    $= jQuery;
    var text_to_copy = $(target).text();
    var tmp = $("<input id='fd_event_shortcode_input' readonly>");
    var target_html = $(target).html();
    $(target).html('');
    $(target).append(tmp);
    tmp.val(text_to_copy).select();
    var result = document.execCommand("copy");

    if (result != false) {
        $(target).html(target_html);
        $("#em_msg_copied_to_clipboard").fadeIn('slow');
        $("#em_msg_copied_to_clipboard").fadeOut('slow');
    } else {
        $(document).mouseup(function (e) {
            var container = $("#fd_event_shortcode_input");
            if (!container.is(e.target) // if the target of the click isn't the container... 
                    && container.has(e.target).length === 0) // ... nor a descendant of the container 
            {
                $(target).html(target_html);
            }
        });
    }
}

function em_redirect(path){
    url= admin_vars.admin_url + "admin.php" + path;
    location.href= url;
}


function showMore(){
    $=jQuery;
    $('.ep-dashboard-more, .ep_ext_promo_popup').toggle();
}

jQuery(document).ready(function(){
    $=jQuery;
    $(".ep-popup-close").click(function(){
        $(".ep-popup, .ep_ext_promo_popup").hide();
    })
});

function showExtFeatures(obj,id,cls){
    $=jQuery;
    $("." + cls).hide();
    $(".ep-fd-promo-nub").hide();
    $('#' + id).show();
    $(obj).find('.ep-fd-promo-nub').show();
}