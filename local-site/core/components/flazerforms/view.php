<?php $field=function($name,$type='text',$required=false)use($s,$formId,$esc){ ?>
<div class="calc-row flazer-field">
 <label class="calc__label" for="<?= $esc($formId.'-'.$name) ?>"><?= $esc($s[$name]) ?></label>
 <?php if($name==='message'): ?><textarea name="message" id="<?= $esc($formId.'-'.$name) ?>" maxlength="3000" rows="3" aria-describedby="<?= $esc($formId.'-'.$name.'-error') ?>"></textarea>
 <?php else: ?><input type="<?= $esc($type) ?>" name="<?= $esc($name) ?>" id="<?= $esc($formId.'-'.$name) ?>" <?= $required?'required':'' ?> <?= $name==='name'?'maxlength="100" autocomplete="name"':($name==='phone'?'maxlength="40" autocomplete="tel"':'maxlength="254" autocomplete="email"') ?> aria-describedby="<?= $esc($formId.'-'.$name.'-error') ?>">
 <?php endif; ?>
 <span class="flazer-field-error" id="<?= $esc($formId.'-'.$name.'-error') ?>" data-field-error="<?= $esc($name) ?>"></span>
</div>
<?php }; ?>
<form method="post" action="<?= $esc(MODX_ASSETS_URL.'apps/forms-action.php') ?>" class="flazer-form <?= $kind==='enquiry'?'yform row':'flazer-callback' ?>" novalidate data-language="<?= $esc($lang) ?>" data-network-message="<?= $esc($s['network']) ?>" data-sending-message="<?= $esc($s['sending']) ?>">
 <input type="hidden" name="form_token" value="<?= $esc($props['formToken']) ?>">
 <input type="hidden" name="form_action" value="<?= $esc($props['formAction']) ?>">
 <input type="hidden" name="form_language" value="<?= $esc($lang) ?>">
 <input type="hidden" name="product_id" value="<?= $esc($props['boundProductId']) ?>">
 <div class="flazer-honeypot" aria-hidden="true"><label><?= $esc($s['website']) ?><input name="company_website" type="text" tabindex="-1" autocomplete="off"></label></div>
 <?php if($kind==='enquiry'): ?>
 <div class="col-md-4"><p class="yform__h"><?= $esc($s['title']) ?></p><p><?= $esc($s['orCall']) ?> <a href="tel:+994502091187">+994 50 209 11 87</a></p>
 <?php if($product): ?><p class="flazer-product"><?= $esc($s['product']) ?>: <strong><?= $esc($productTitle) ?></strong></p><?php endif; ?></div>
 <div class="col-md-4"><?php $field('name','text',true);$field('message'); ?></div>
 <div class="col-md-4"><?php $field('phone','tel',true);$field('email','email'); ?></div>
 <?php else: ?>
 <h2 class="cmi-p" id="callback-title"><?= $esc($s['callback']) ?></h2>
 <?php if($product): ?><p class="flazer-product"><?= $esc($s['product']) ?>: <strong><?= $esc($productTitle) ?></strong></p><?php endif; ?>
 <?php $field('name','text',true);$field('phone','tel',true);$field('email','email');$field('message'); ?>
 <div class="calc-row flazer-now"><label for="<?= $esc($formId.'-now') ?>"><input id="<?= $esc($formId.'-now') ?>" name="now" type="checkbox" value="1" checked> <?= $esc($s['now']) ?></label></div>
 <div class="calc-row"><label class="calc__label" for="<?= $esc($formId.'-date') ?>"><?= $esc($s['date']) ?></label><input type="date" name="date" id="<?= $esc($formId.'-date') ?>" disabled aria-describedby="<?= $esc($formId.'-date-error') ?>"><span class="flazer-field-error" id="<?= $esc($formId.'-date-error') ?>" data-field-error="date"></span></div>
 <div class="calc-row"><label class="calc__label" for="<?= $esc($formId.'-time') ?>"><?= $esc($s['time']) ?></label><input type="time" name="time" id="<?= $esc($formId.'-time') ?>" disabled aria-describedby="<?= $esc($formId.'-time-error') ?>"><span class="flazer-field-error" id="<?= $esc($formId.'-time-error') ?>" data-field-error="time"></span></div>
 <?php endif; ?>
 <div class="flazer-consent <?= $kind==='enquiry'?'col-md-12':'' ?>">
  <label for="<?= $esc($formId.'-consent') ?>"><input id="<?= $esc($formId.'-consent') ?>" type="checkbox" name="consent" value="1" required aria-describedby="<?= $esc($formId.'-consent-error') ?>"> <?= $esc($s['consent']) ?></label>
  <a href="<?= $esc($policyUrl) ?>"><?= $esc($s['policy']) ?></a>
  <span class="flazer-field-error" id="<?= $esc($formId.'-consent-error') ?>" data-field-error="consent"></span>
 </div>
 <div class="flazer-status <?= $kind==='enquiry'?'col-md-12':'' ?>" role="status" aria-live="polite" tabindex="-1"></div>
 <div class="<?= $kind==='enquiry'?'col-md-12':'' ?>"><button class="nmain-btn" type="submit"><?= $esc($s['send']) ?></button></div>
</form>
