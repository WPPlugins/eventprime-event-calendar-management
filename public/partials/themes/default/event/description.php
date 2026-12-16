<div class="ep-box-row ep-my-2">
  <div class="ep-box-col-12 ep-text-secondary" id="ep_single_event_description">
    <?php

      // If you implemented Option A:
      remove_filter( 'the_content', array( $this, 'ep_load_single_template_dynamic' ), 1000000000 );
	$eventprime_description_fns     = new Eventprime_Basic_Functions();
	$eventprime_description_post    = get_post( $args->post->ID );
	$eventprime_description_content = $eventprime_description_fns->ep_apply_event_content_filters( $eventprime_description_post );
	add_filter( 'the_content', array( $this, 'ep_load_single_template_dynamic' ), 1000000000 );

	// Trusted content is echoed as before; submitter content is also passed through wp_kses_post.
	echo $eventprime_description_fns->ep_event_content_is_trusted( $eventprime_description_post ) ? $eventprime_description_content : wp_kses_post( $eventprime_description_content ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    ?>
  </div>
</div>

<div class="ep-box-col-12 ep-global-tab-wrapper">
    <ul class="ep-global-tab-pills ep-mx-0 ep-p-0 ep-mb-3 " role="tablist">
        <?php do_action('ep_event_tab_after_description', $post); ?>
    </ul>
    <div id="ep-global-tab-container" class="ep-box-w-100">
        <?php do_action('ep_frontend_tab_content_after_description', $post); ?>
    </div>
</div>