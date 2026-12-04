<?php $__env->startSection('title', __('site.admin.about_page')); ?>

<?php $__env->startSection('content'); ?>
<div class="apl-head">
    <h2 class="apl-title"><i class="fas fa-info-circle apl-title-ico"></i> <?php echo e(__('site.admin.about_page')); ?></h2>
    <nav>
        <ol class="apl-crumb">
            <li><a class="apl-crumb-link" href="<?php echo e(route('admin.dashboard')); ?>"><?php echo e(__('site.admin.dashboard')); ?> /</a></li>
            <li class="apl-crumb-current"><?php echo e(__('site.admin.about_page')); ?></li>
        </ol>
    </nav>
</div>

<div class="apl-tabs-row">
    <div class="apl-tabs">
        <a href="<?php echo e(route('admin.pages.about.edit')); ?>" class="apl-tab active">
            <i class="fas fa-pen-to-square"></i> <?php echo e(__('site.admin.edit')); ?>

        </a>
    </div>
    <div class="apl-tabs-actions">
        <a href="<?php echo e(route('pages.about')); ?>" target="_blank" class="apl-exportbtn">
            <i class="fas fa-arrow-up-right-from-square"></i> <?php echo e(__('site.admin.view_page')); ?>

        </a>
    </div>
</div>

<form method="POST" action="<?php echo e(route('admin.pages.about.update')); ?>">
    <?php echo csrf_field(); ?>
    <?php echo method_field('PUT'); ?>

    <div class="apf-card">
        <h3 class="apf-heading"><i class="fas fa-circle-info apf-heading-ico"></i> <?php echo e(__('site.admin.about_page')); ?></h3>
        <div class="apf-hint" style="margin:-12px 0 16px;"><?php echo e(__('site.admin.site_settings_note')); ?> <?php echo e(__('site.admin.page_content_hint')); ?></div>

        <?php $__currentLoopData = $sections; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $section): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <div class="apf-row">
                <div class="apf-group">
                    <label><?php echo e($section['label']); ?> (EN)</label>
                    <textarea name="<?php echo e($section['key']); ?>" rows="<?php echo e($section['rows']); ?>"><?php echo e(old($section['key'], $section['en'])); ?></textarea>
                </div>
                <div class="apf-group">
                    <label><?php echo e($section['label']); ?> (BN)</label>
                    <textarea name="<?php echo e($section['key']); ?>_bn" rows="<?php echo e($section['rows']); ?>"><?php echo e(old($section['key'] . '_bn', $section['bn'])); ?></textarea>
                </div>
            </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

        <div class="apf-row">
            <div class="apf-group">
                <label><?php echo e(__('site.about.since')); ?></label>
                <input type="text" name="about_since" value="<?php echo e(old('about_since', $since)); ?>">
            </div>
        </div>

        <div class="apf-actions">
            <a href="<?php echo e(route('admin.dashboard')); ?>" class="apf-cancel">
                <i class="fas fa-arrow-left"></i> <?php echo e(__('site.admin.cancel')); ?>

            </a>
            <button type="reset" class="apf-reset">
                <i class="fas fa-undo-alt"></i> <?php echo e(__('site.admin.reset')); ?>

            </button>
            <button type="submit" class="apf-submit">
                <i class="fas fa-save"></i> <?php echo e(__('site.admin.save')); ?>

            </button>
        </div>
    </div>
</form>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('backend.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH F:\...Website 2026\rcb.com.bd\correction_local_server\rcb.com.bd (03.12.26)\resources\views\backend\pages\about.blade.php ENDPATH**/ ?>