<?php
wp_enqueue_script('em-public');
wp_enqueue_style('em-public-css');
?>
<div class="emagic">
    <div class="em_cards dbfl em_event_type">
<?php if ($type->count > 0) : ?>
    <?php if (!empty($type->color)): ?>        
        <div class="em_card difl" style="border-bottom:3px solid #<?php echo $type->color; ?>">
    <?php else: ?>
        <div class="em_card difl" style="border-bottom:3px solid #000000 ;">                       
    <?php endif; ?>
        <a href="<?php echo add_query_arg(array('em_s' => '1', 'em_types' => $type->id), get_permalink(em_global_settings('events_page'))); ?>">
            <?php echo $type->name . '<span class="em_event_typecount">(' . $type->count . ')</span>'; ?>
        </a>
    </div>
    <?php else : ?>
        <?php if (!empty($type->color)): ?>
            <div class="em_card difl" style="border-bottom:3px solid #<?php echo $type->color; ?>">
        <?php else: ?>
            <div class="em_card difl" style="border-bottom:3px solid #000000 ;">                        
                <?php endif; ?>
            <a> 
                <?php echo $type->name . '<span class="em_event_typecount">(' . $type->count . ')</span>'; ?>
            </a>
        </div>
<?php endif; ?>
    </div>
</div>

              