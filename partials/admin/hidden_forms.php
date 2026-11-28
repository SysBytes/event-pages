<!-- Formularios ocultos para eliminaciones seguras (POST + CSRF) -->
<form method="post" action="<?= e($adminUrl) ?>" id="deleteHeroImageForm" class="d-none">
    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
    <input type="hidden" name="action" value="delete_hero_image">
    <input type="hidden" name="image_path" id="deleteHeroImagePath" value="">
</form>

<form method="post" action="<?= e($adminUrl) ?>" id="deleteSponsorForm" class="d-none">
    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
    <input type="hidden" name="action" value="delete_sponsor">
    <input type="hidden" name="sponsor_id" id="deleteSponsorId" value="">
</form>

<form method="post" action="<?= e($adminUrl) ?>" id="deleteRulesPdfForm" class="d-none">
    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
    <input type="hidden" name="action" value="delete_rules_pdf">
</form>
<form method="post" action="<?= e($adminUrl) ?>" id="deleteLayoutImageForm" class="d-none">
    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
    <input type="hidden" name="action" value="delete_layout_image">
    <input type="hidden" name="image_path" id="deleteLayoutImagePath" value="">
</form>

<form method="post" action="<?= e($adminUrl) ?>" id="deleteCategoryForm" class="d-none">
    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
    <input type="hidden" name="action" value="delete_category">
    <input type="hidden" name="cat_id" id="deleteCategoryId" value="">
</form>
